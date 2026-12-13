#!/usr/bin/env bash
# Server-side rollback script. Switches current to a previous release; code only.
# The database is never rolled back.
# Usage: bash rollback.sh <base> <env> [list|<release>]
#   base    must be /var/www/jalan-tikus/<env>
#   env     staging | production
#   list    print releases folder (oldest to newest), mark current, exit 0
#   release ^[0-9]{8}_[0-9]{6}$ — switch to that exact release
#   (none)  switch to the release immediately older than current
set -euo pipefail

fail() { echo "ERROR: $*" >&2; exit 1; }

# ── 1. Validate arguments ─────────────────────────────────────────────────────
[ $# -ge 2 ] || fail "Usage: bash rollback.sh <base> <env> [list|<release>]"

BASE=$1
ENV=$2
ACTION=${3:-}

case "$ENV" in
    staging|production) ;;
    *) fail "env must be 'staging' or 'production' (got: $ENV)." ;;
esac

EXPECTED_BASE="/var/www/jalan-tikus/$ENV"
[ "$BASE" = "$EXPECTED_BASE" ] \
    || fail "base must be '$EXPECTED_BASE' for env '$ENV' (got: $BASE)."

RELEASES_DIR="$BASE/releases"
CURRENT="$BASE/current"

[ -d "$RELEASES_DIR" ] || fail "Releases directory not found: $RELEASES_DIR"
[ -e "$CURRENT" ]      || fail "current symlink not found: $CURRENT"

env_value() { grep "^$1=" "$BASE/shared/.env" | cut -d'=' -f2- | tr -d '"' | tr -d "'"; }

CURRENT_RELEASE=$(readlink -f "$CURRENT")
CURRENT_NAME=$(basename "$CURRENT_RELEASE")

# ── 2. list mode ──────────────────────────────────────────────────────────────
if [ "$ACTION" = "list" ]; then
    echo "Releases in $RELEASES_DIR (oldest to newest):"
    while IFS= read -r name; do
        if [ "$name" = "$CURRENT_NAME" ]; then
            printf '  %s  <-- current\n' "$name"
        else
            printf '  %s\n' "$name"
        fi
    done < <(ls -1 "$RELEASES_DIR" | sort)
    exit 0
fi

# ── 3. Resolve target release ─────────────────────────────────────────────────
if [ -z "$ACTION" ]; then
    mapfile -t ALL_RELEASES < <(ls -1 "$RELEASES_DIR" | sort)
    TARGET=""
    FOUND=false
    for i in "${!ALL_RELEASES[@]}"; do
        if [ "${ALL_RELEASES[$i]}" = "$CURRENT_NAME" ]; then
            FOUND=true
            if [ "$i" -eq 0 ]; then
                fail "Current release ($CURRENT_NAME) is already the oldest. No previous release to roll back to."
            fi
            TARGET="${ALL_RELEASES[$((i-1))]}"
            break
        fi
    done
    if ! $FOUND; then
        fail "Current release '$CURRENT_NAME' was not found in $RELEASES_DIR."
    fi
else
    if ! [[ "$ACTION" =~ ^[0-9]{8}_[0-9]{6}$ ]]; then
        fail "Release name must match ^[0-9]{8}_[0-9]{6}$ (got: $ACTION)."
    fi
    TARGET="$ACTION"
    [ -d "$RELEASES_DIR/$TARGET" ] || fail "Release directory not found: $RELEASES_DIR/$TARGET"
fi

TARGET_DIR="$RELEASES_DIR/$TARGET"

# ── 4. Atomic symlink switch ──────────────────────────────────────────────────
echo "Switching: $CURRENT_NAME → $TARGET"

ln -sfn "$TARGET_DIR" "$BASE/current_new"
mv -T "$BASE/current_new" "$CURRENT"

# ── 5. Reload services ────────────────────────────────────────────────────────
sudo systemctl reload php8.4-fpm
(cd "$BASE/current/api" && php8.4 artisan queue:restart)

# ── 6. Health check ───────────────────────────────────────────────────────────
APP_URL=$(env_value APP_URL)
[ -n "$APP_URL" ] || fail "APP_URL not found in $BASE/shared/.env"

HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" "$APP_URL/api/up")

echo "Old release : $CURRENT_NAME"
echo "New release : $TARGET"
echo "HTTP /api/up: $HTTP_CODE"
echo "NOTE: The database is not rolled back."

if [ "$HTTP_CODE" != "200" ]; then
    echo "ERROR: Health check returned HTTP $HTTP_CODE. To switch back:" >&2
    echo "  bash $RELEASES_DIR/$CURRENT_NAME/deploy/rollback.sh $BASE $ENV $CURRENT_NAME" >&2
    exit 1
fi

echo "Rollback complete."
