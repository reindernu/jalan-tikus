#!/usr/bin/env bash
# Server-side release script, called via SSH by the deploy workflows after the source rsync.
# Args: $1 = base path (e.g. /var/www/jalan-tikus/staging)
#       $2 = environment (staging | production)
#
# Source: VillaOps deploy/release.sh (preflight, umask, maintenance guard, gzip dump, prune),
# plus from Bali Compass: storage:link, SSR restart + check, queue:restart, supervisorctl reread/update.
# Builds on the server (both projects do). Runs as reinder; passwordless sudo covers only
# `systemctl reload php8.4-fpm` and `supervisorctl reread|update` (/etc/sudoers.d).
set -euo pipefail
umask 002

APP="jalan-tikus"
VARIANT="pwa"            # pwa | inertia
DB_NAME_PRODUCTION="jalan_tikus"
DB_NAME_STAGING="jalan_tikus_staging"

BASE=$1
ENV=$2
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
RELEASE_DIR="$BASE/releases/$TIMESTAMP"
SHARED_DIR="$BASE/shared"
CURRENT="$BASE/current"
BACKUP_DIR="$BASE/backups"
SRC_DIR="/tmp/${APP}-src-${ENV}"

# ── Maintenance-mode guard (VillaOps) ────────────────────────────────────────
# If the script fails after artisan down, the site stays in maintenance on purpose:
# the database may be half-migrated. The trap only prints what to do.
DOWN=false
on_error() {
    if $DOWN; then
        echo "ERROR: Deploy failed after maintenance mode started. The site stays in maintenance. See deploy/README.md, section Failed release." >&2
    fi
}
trap on_error ERR

fail() { echo "ERROR: $*" >&2; exit 1; }

# ── 1. Preflight ─────────────────────────────────────────────────────────────
[ -f "$SHARED_DIR/.env" ]    || fail "shared/.env not found."
[ -d "$SHARED_DIR/storage" ] || fail "shared/storage not found."

env_value() { grep "^$1=" "$SHARED_DIR/.env" | cut -d'=' -f2- | tr -d '"' | tr -d "'"; }
DB_CONNECTION=$(env_value DB_CONNECTION)
DB_HOST=$(env_value DB_HOST)
DB_PORT=$(env_value DB_PORT)
DB_DATABASE=$(env_value DB_DATABASE)
DB_USERNAME=$(env_value DB_USERNAME)

[ "$DB_HOST" = "127.0.0.1" ] \
    || fail "DB_HOST must be 127.0.0.1 (got: ${DB_HOST:-empty}). Dump credentials (~/.pgpass or ~/.my.cnf-jalan-tikus) are for 127.0.0.1 only."

case "$ENV" in
    staging)    [ "$DB_DATABASE" = "$DB_NAME_STAGING" ]    || fail "DB_DATABASE must be '$DB_NAME_STAGING' for staging (got: ${DB_DATABASE:-empty})." ;;
    production) [ "$DB_DATABASE" = "$DB_NAME_PRODUCTION" ] || fail "DB_DATABASE must be '$DB_NAME_PRODUCTION' for production (got: ${DB_DATABASE:-empty})." ;;
    *)          fail "Unknown environment: $ENV. Use 'staging' or 'production'." ;;
esac

case "$DB_CONNECTION" in
    pgsql) [ -f "$HOME/.pgpass" ]  || fail "~/.pgpass not found." ;;
    mysql) [ -f "$HOME/.my.cnf-$APP" ] || fail "~/.my.cnf-$APP not found (per-app file, so other apps' ~/.my.cnf stays untouched)." ;;
    *)     fail "DB_CONNECTION must be pgsql or mysql (got: ${DB_CONNECTION:-empty})." ;;
esac

# ── 2. Create release dir and copy uploaded source ───────────────────────────
mkdir -p "$RELEASE_DIR"
rsync -a "$SRC_DIR/" "$RELEASE_DIR/"

# ── 3. Symlinks, dirs, log file ──────────────────────────────────────────────
[ -e "$RELEASE_DIR/api/storage" ] && rm -rf "$RELEASE_DIR/api/storage"
ln -sfn "$SHARED_DIR/storage" "$RELEASE_DIR/api/storage"
ln -sfn "$SHARED_DIR/.env"    "$RELEASE_DIR/api/.env"
mkdir -p "$RELEASE_DIR/api/bootstrap/cache"
chmod g+w "$RELEASE_DIR/api/bootstrap/cache"
touch "$SHARED_DIR/storage/logs/laravel.log"
chmod 664 "$SHARED_DIR/storage/logs/laravel.log"

# ── 4. Composer install ──────────────────────────────────────────────────────
cd "$RELEASE_DIR/api"
# Private Composer package over SSH (VillaOps): uncomment and set the key name.
# GIT_SSH_COMMAND='ssh -i ~/.ssh/jalan-tikus_composer -o IdentitiesOnly=yes' \
php8.4 "$(which composer)" install --no-dev --optimize-autoloader --no-interaction

# ── 5. Frontend build ────────────────────────────────────────────────────────
if [ "$VARIANT" = "pwa" ]; then
    cd "$RELEASE_DIR/pwa"
    npm ci
    if [ -f "$RELEASE_DIR/pwa/src-pwa/package.json" ]; then
        (cd "$RELEASE_DIR/pwa/src-pwa" && npm ci)
    fi
    npm run build
    [ -f "$RELEASE_DIR/pwa/dist/pwa/index.html" ] \
        || fail "pwa/dist/pwa/index.html not found after build."
    rm -rf "$RELEASE_DIR/pwa/node_modules"
else
    cd "$RELEASE_DIR/api"
    npm ci
    npm run build          # client bundle
    npm run build:ssr      # bootstrap/ssr/ssr.js (Bali Compass)
    [ -f "$RELEASE_DIR/api/bootstrap/ssr/ssr.js" ] \
        || fail "api/bootstrap/ssr/ssr.js not found after build."
    rm -rf "$RELEASE_DIR/api/node_modules"
fi

# ── 6. Storage link and caches ───────────────────────────────────────────────
cd "$RELEASE_DIR/api"
php8.4 artisan storage:link
php8.4 artisan optimize

# ── 7. Maintenance mode on ───────────────────────────────────────────────────
php8.4 artisan down
DOWN=true

# ── 8. Database dump ─────────────────────────────────────────────────────────
mkdir -p "$BACKUP_DIR"
if [ "$DB_CONNECTION" = "pgsql" ]; then
    pg_dump -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" "$DB_DATABASE" | gzip > "$BACKUP_DIR/$TIMESTAMP.sql.gz"
else
    mysqldump --defaults-extra-file="$HOME/.my.cnf-$APP" --single-transaction "$DB_DATABASE" | gzip > "$BACKUP_DIR/$TIMESTAMP.sql.gz"
fi
if [ ! -s "$BACKUP_DIR/$TIMESTAMP.sql.gz" ]; then
    echo "ERROR: Database backup is empty, aborting." >&2
    false
fi

# ── 9. Migrate and seed roles (RoleSeeder is idempotent) ─────────────────────
php8.4 artisan migrate --force
php8.4 artisan db:seed --class='App\Domains\Identity\Database\Seeders\RoleSeeder' --force

# ── 10. Atomic symlink flip ──────────────────────────────────────────────────
ln -sfn "$RELEASE_DIR" "$BASE/current_new"
mv -T "$BASE/current_new" "$CURRENT"

# ── 11. Reload PHP-FPM ───────────────────────────────────────────────────────
sudo systemctl reload php8.4-fpm

# ── 12. Maintenance mode off ─────────────────────────────────────────────────
cd "$CURRENT/api"
php8.4 artisan up
DOWN=false

# ── 13. SSR restart (inertia, Bali Compass) ──────────────────────────────────
if [ "$VARIANT" = "inertia" ]; then
    php8.4 artisan inertia:stop-ssr || true      # Supervisor restarts it from the new current/
    SSR_UP=false
    for i in 1 2 3 4 5; do
        sleep 2
        if php8.4 artisan inertia:check-ssr 2>/dev/null; then SSR_UP=true; break; fi
    done
    $SSR_UP || echo "WARNING: SSR server did not come up. The site falls back to client rendering."
fi

# ── 14. Queue workers pick up the new code ───────────────────────────────────
php8.4 artisan queue:restart
sudo supervisorctl reread
sudo supervisorctl update

# ── 15. Prune: keep 3 releases and 5 dumps ───────────────────────────────────
CURRENT_RELEASE=$(readlink -f "$CURRENT" 2>/dev/null || true)
ls -1dt "$BASE/releases/"*/ 2>/dev/null | tail -n +4 | grep -Fv "$CURRENT_RELEASE" | xargs -r rm -rf || true
ls -1t  "$BACKUP_DIR/"*.sql.gz 2>/dev/null | tail -n +6 | xargs -r rm -f || true

echo "Deploy complete: release $TIMESTAMP is live."
