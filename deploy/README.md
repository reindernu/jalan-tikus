# jalan-tikus deploy

## What a deploy does

A GitHub Actions workflow (`workflow_dispatch`) rsyncs the repo to `/tmp/jalan-tikus-src-<env>/` on the server, then runs `deploy/release.sh` over SSH as `reinder`. The script:

1. checks `shared/.env`, `shared/storage`, the dump credentials and the database name
2. copies the source into `releases/<timestamp>/` and links `shared/.env` and `shared/storage`
3. runs `composer install --no-dev` and builds the frontend **on the server**
4. caches config and routes, then puts the site in maintenance
5. dumps the database to `backups/<timestamp>.sql.gz`
6. migrates, seeds roles, flips the `current` symlink, reloads PHP-FPM, lifts maintenance
7. restarts the queue workers
8. keeps the 3 newest releases and 5 newest dumps

- **Staging:** run "Deploy to Staging" from `dev`, `feature/*` or `hotfix/*`. Tests are not run.
- **Production:** run "Deploy to Production" from `main` or `hotfix/*`. Only deploy a commit with green CI.

## Folders

```
/var/www/jalan-tikus/<env>/
├── releases/<timestamp>/   one per deploy (keep 3)
├── shared/.env             640 reinder:www-data
├── shared/storage/         2770 reinder:www-data (setgid: new files stay group www-data)
├── backups/                700 reinder, pre-migration dumps (keep 5)
└── current -> releases/<latest>
```

## Manual artisan commands

Run artisan as `www-data` from `current/api` (VillaOps):

```bash
cd /var/www/jalan-tikus/<env>/current/api
sudo -u www-data php8.4 artisan <command>
```

Exception: `config:cache` and `optimize` run as `reinder`, because the release's `bootstrap/cache` belongs to `reinder`.

## Seeding and admin users

Run after the first deploy to staging, or after a database reset. From `current/api`, as `www-data`:

```bash
sudo -u www-data php8.4 artisan db:seed --class="Database\Seeders\DevSeeder"
sudo -u www-data php8.4 artisan app:create-admin you@example.com --first-name=Reinder
```

`DevSeeder` throws if `APP_ENV=production`. Running it a second time is safe: every sub-seeder skips rows that already exist.

`app:create-admin` creates a super-admin (prompts for a password) or, if the email is already in the database, promotes that user to super-admin.

**Local (DDEV):**

```bash
ddev exec -d /var/www/html/api php artisan db:seed --class="Database\Seeders\DevSeeder"
ddev exec -d /var/www/html/api php artisan app:create-admin you@example.com --first-name=Reinder
```

## Failed release

If the script prints *"Deploy failed after maintenance mode started"*, the site stays in maintenance on purpose: the database may be half-migrated.

1. Read the log: `tail -100 /var/www/jalan-tikus/<env>/shared/storage/logs/laravel.log`
2. Fix the problem, then re-run the deploy workflow, or lift maintenance by hand:
   ```bash
   cd /var/www/jalan-tikus/<env>/current/api && sudo -u www-data php8.4 artisan up
   ```
3. Restore the pre-migration dump only if the migration damaged data. It replaces the whole database:
   ```bash
   # PostgreSQL
   gunzip -c /var/www/jalan-tikus/<env>/backups/<timestamp>.sql.gz | psql -h 127.0.0.1 -U jalan_tikus <db_name>
   # MySQL
   gunzip -c /var/www/jalan-tikus/<env>/backups/<timestamp>.sql.gz | mysql <db_name>
   ```

If the failure came before maintenance mode, the live site was never touched.

## Rollback (code only)

The rollback script lives at `deploy/rollback.sh` inside every release. Run it from the newest release folder on the server:

```bash
# Find the newest release
NEWEST=$(ls -1 /var/www/jalan-tikus/<env>/releases | sort | tail -1)
SCRIPT="/var/www/jalan-tikus/<env>/releases/$NEWEST/deploy/rollback.sh"
BASE="/var/www/jalan-tikus/<env>"

# List releases and see which is current
bash "$SCRIPT" "$BASE" <env> list

# Roll back to the previous release (default)
bash "$SCRIPT" "$BASE" <env>

# Roll back to a specific release
bash "$SCRIPT" "$BASE" <env> 20261213_120000
```

The script reloads PHP-FPM, restarts the queue workers, hits `GET /api/up`, and prints the old release, new release and HTTP code. If the health check fails it prints the command to switch back.

**GitHub Actions:** use the **Rollback** workflow (`workflow_dispatch`) in the Actions tab. Choose the environment and optionally a release name (blank = previous). Production rollback must be triggered from `main` or `hotfix/*`.

The database is never rolled back. Migrations must work with the previous release: add first, remove one release later.

**Fallback (manual commands):**

```bash
cd /var/www/jalan-tikus/<env>
ls -1t releases/                                   # pick the previous release
ln -sfn /var/www/jalan-tikus/<env>/releases/<previous> current_new && mv -T current_new current
sudo systemctl reload php8.4-fpm
cd current/api && php8.4 artisan queue:restart
```

## Backups

- **Nightly:** `spatie/laravel-backup` to Backblaze B2, production only (`routes/console.php`). It pings `HEARTBEAT_BACKUP_URL` (Healthchecks.io) on success. Failures are mailed to `MAIL_TO`.
- **Per deploy:** the gzip dump in `backups/`. This is a migration safety net, not a backup.
- **Restore test:** once before real data, then regularly. See the kit's step 08.

## GitHub secrets and variables

- **Secret** `DEPLOY_SSH_KEY`: private key for SSH to the server as `reinder`.
- **Variables** `STAGING_HOST`, `PRODUCTION_HOST`.
- **Optional secret** `COMPOSER_DEPLOY_KEY`: read-only deploy key for a private Composer package.

## Scheduler

One cron line per environment, installed by hand in the crontab of user `reinder` on the server (not by `release.sh`):

```
* * * * * umask 002; cd /var/www/jalan-tikus/<env>/current/api && php8.4 artisan schedule:run >> /dev/null 2>&1
```

No schedule tasks are defined yet. The line is in place so tasks can be added without a server change.

## Queue worker: FATAL state after first deploy

`supervisorctl update` will not restart a program already in FATAL state. If the worker is FATAL after a deploy (e.g. the first deploy on a new server), start it by hand:

```bash
sudo supervisorctl start jalan-tikus-worker-<env>:*
```

`start` requires the full sudo password. Passwordless sudo covers only `supervisorctl reread` and `supervisorctl update`.

## Applying an Nginx config change

The configs live in `deploy/nginx/`. Copy the changed file to the server, review the diff, copy it into place, then test and reload:

```bash
scp deploy/nginx/jalan-tikus-<env>.conf <server>:/tmp/
ssh <server>
diff /tmp/jalan-tikus-<env>.conf /etc/nginx/sites-available/jalan-tikus-<env>.conf
sudo cp /tmp/jalan-tikus-<env>.conf /etc/nginx/sites-available/jalan-tikus-<env>.conf
sudo nginx -t && sudo systemctl reload nginx
```

## Production noindex (temporary)

`deploy/nginx/jalan-tikus-production.conf` includes `X-Robots-Tag: noindex` and a `robots.txt` block, both marked `# remove at step 11`. **At step 11**, remove those two parts from the file, then copy it to the server and reload nginx (see "Applying an Nginx config change" above).

## Mail on staging

Staging sends all mail to the server's Mailpit (`MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`, no auth). Read it at `https://staging.balicompass.net/mailpit/` (the Mailpit web interface is proxied in the Bali Compass staging vhost).
