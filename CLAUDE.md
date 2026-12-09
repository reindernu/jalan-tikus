# Jalan Tikus

Jalan Tikus is a self-guided, story-led exploration kit for Bali (a printed kit plus a quiet web app). This repo is the web app: a Laravel JSON API + Filament admin in `api/`, a Quasar PWA in `pwa/`, and project docs in `docs/`.

## Layout

```
api/        Laravel 13 (PHP 8.4) + Filament admin
pwa/        Quasar PWA (Vue 3, TypeScript)
docs/       Source-of-truth specs and plans (read-only for Claude Code)
.ddev/      Local dev environment (postgres:18, nginx proxy, Quasar daemon)
```

Domain folders are created only when used. Today only `app/Domain/Identity/` exists.

## Commands

```bash
ddev start                                  # start local environment

# API (run inside DDEV)
ddev exec -d /var/www/html/api composer check   # lint + stan + audit
ddev exec -d /var/www/html/api php artisan test  # Pest (runs against db_test)
ddev exec -d /var/www/html/api php artisan migrate --seed   # needs ADMIN_EMAIL and ADMIN_PASSWORD in api/.env (creates a superadmin)

# PWA (run inside DDEV)
ddev exec -d /var/www/html/pwa npm run check     # lint + types + test
ddev exec -d /var/www/html/pwa npm run build     # production PWA build
ddev exec -d /var/www/html/pwa npm test          # vitest only
```

Dev URLs (all via nginx proxy at one host):

- `https://jalan-tikus.ddev.site` — Quasar PWA (dev server, hot-reload)
- `https://jalan-tikus.ddev.site/admin` — Filament admin
- `https://jalan-tikus.ddev.site/api` — Laravel (no API routes yet)

## Rules

- PHP 8.4, `declare(strict_types=1)` in every PHP file.
- Nullable parameters: `?string $x = null`, not `string $x = null`.
- UUID primary keys (`HasUuids`); `timestampsTz` on all tables.
- Roles: `superadmin` and `admin` (spatie/laravel-permission).
- API tests run against the separate PostgreSQL `db_test` database. Never SQLite. Never wipe the dev database.
- Do not commit `.env`, `.env-*`, generated Filament assets (`public/js/filament`, `public/css/filament`, `public/fonts/filament`), `node_modules/`, `dist/`, or `.quasar/`.
- The PWA never hand-writes `fetch` calls; use the typed client (none exists yet).
- `docs/` is the source of truth and is not edited by Claude Code.
- Commits: one concern per commit, explicit `git add` paths, no `Co-Authored-By`, no push without approval.

## Reading the docs

Each build prompt names which doc files to read. Do not read all of `docs/` at once.
