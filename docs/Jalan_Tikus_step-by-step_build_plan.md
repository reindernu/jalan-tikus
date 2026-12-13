# Jalan Tikus: step-by-step build plan

Nov 30, 2026 · @Reinder

> **Changed 11 Dec 2026.** Aligned with the project-kit (docs/architecture.md). Step 1a done (feature/skeleton). Kit steps 02 (Shared domain + structure), 03 (quality, Larastan, CI) and 04 (Identity, no password login in the API) done on feature/align-project-kit. 1c remains. CI now runs Pest with a PostgreSQL service. Step 4: JoinKit is an Expedition action triggered by an Identity event; login_tokens.kit_code is varchar (no FK). Before step 6: kit step 06 (backup + Healthchecks ping + restore test); Sentry stays at step 10. Open points added: QueryBuilders folder, PostGIS on Apple Silicon, Filament 5 plugin compatibility, iOS PWA deep-link for magic link.

> **Changed 7 Dec 2026.** Aligned with the Technical plan of 2 Dec: the rider app is a Quasar SPA over `/api/v1` with Sanctum, not Inertia; `vite-plugin-pwa` and `laravel-data` are out. Step 1 is now deploy first (blank page on staging and production, Filament login, CI), the map comes later. Hosts: `jalan-tikus-staging.balicompass.net` and `jalan-tikus.balicompass.net`. Items marked (proposal) are not yet confirmed; they are listed under Open points.

## How to use this plan

The pilot is built in 11 steps, in the order of the Technical plan, one Claude Code session and one feature branch per step. Steps 1 to 5 are enough for your own scouting ride; steps 6 to 9 make it ready for friends and family.

**Per step, always the same routine:**

1. **Size check:** is this step needed for the pilot, and what is the smallest version? Staff-only Filament screens default to basic.
2. **One-page spec** (fields, labels, list columns, mobile, validation, permissions, database changes, new files, Pest tests). You approve it here, in chat. New files are listed as questions.
3. **Read-only Claude Code prompt** that reports how the existing code works (from step 2 onward). Facts only, "unknown" if unsure.
4. **Build prompt** (one fenced block: TOKEN RULES, branch off `dev`, numbered requirements, DO NOT TOUCH, docs updates, report of max 8 lines). Written only when no open questions are left.
5. **Review and commit:** you run the Pest suite, I check the report against the spec, you approve, one commit, no push.
6. **Merge:** `/sync-context` once at the end of the feature, then ff-only merge into `dev`. Start a fresh session for the next step; the approved spec is the handover.

**Limit:** agree a maximum number of prompts per step. At the limit, or when a similar fix has failed twice, we stop and decide whether to cut scope or change approach.

**Decision for you:** the Media and Login packages are built inside the app for now (agreed), so steps 1 to 6 are not slowed down by extraction work.

## Steps 1 to 5: ready for your scouting ride

**Step 1. Skeleton and first deploy (deploy first, map later).** A blank rider page runs on staging and production and installs on your phone as a PWA.

- Hosts: staging `jalan-tikus-staging.balicompass.net`, production `jalan-tikus.balicompass.net`. Each has its own database.
- By hand first, no prompt: private GitHub repo with `main` and `dev` pushed and the default branch set (manual deploy buttons need the workflows there); DNS records for both hosts; a database and user per environment; `/var/www/jalan-tikus/{staging,production}`; Nginx server blocks and the certificate. Before that, check whether a certificate already covers these hosts and whether an existing `balicompass.net` Nginx block (wildcard or catch-all) would catch them. Do not touch other sites.
- Three sub-steps: **1a skeleton** (done: feature/skeleton + kit steps 02, 03, 04 on feature/align-project-kit), **1b CI** (done on feature/align-project-kit), **1c deploy** (remains: kit steps 07 server by hand + 08 deploy). The prompt limit for step 1 is decided in the 1c spec.
- Contents 1a: Laravel `api/` on PHP ^8.4, PostgreSQL (DDEV locally), Filament with one seeded admin user, Quasar CLI `pwa/` shell in PWA mode (blank page), `Shared` domain (`BaseData`, `BaseModel`, `BaseAction`, `ProblemDetails`), `Identity` domain (no password login in the API), Pest, Pint, Larastan, ESLint, `vue-tsc`, English lang files. PostGIS: config in place (postgresql-18-postgis-3); fails on Apple Silicon (see Open points).
- Contents 1b: `ci.yml` (`composer check`, Pest with a PostgreSQL service, `npm run check`, app build) and `security-audit.yml`. No Playwright in CI.
- Contents 1c: `release.sh`, Nginx configs, manual staging and production workflows, one scheduler cron line per environment.
- Questions for you first: the repo as one repo with `api/` and `pwa/` (proposal, as in VillaOps), and whether Claude Code creates `CLAUDE.md`, `docs/`, `deploy/` and the four workflow files. All are new files, so you decide.
- Done when: both hosts show a blank rider page over HTTPS, the page installs to the home screen, an installed app picks up an update, you can log in to Filament on both, and CI is green.
- Left out of step 1: the map, PostGIS tables, the queue worker (only verify that Supervisor is available) and backups (see step 6).
- Verify on the ground: PostGIS is available for the installed PostgreSQL version (check on the VPS, then enable it per database at step 2, not before); the exact paths Nginx must send to Laravel for Filament (`/api`, `/admin`, plus Filament and Livewire assets) after Filament is installed.

**Step 2. Schema and admin content.** All 18 tables exist and you can enter the Mountain to Sea content.

- Contents: migrations as in the Database schema doc, models with UUIDs and soft deletes, morph map, Filament resources for regions (GeoJSON import), waypoints, stories and the storybook tree, expedition fields, the medialibrary migration change to `uuidMorphs`.
- Spec decides: which list columns and filters each Filament screen needs (basic by default).
- Done when: one expedition with regions, waypoints and a few stories can be created in the admin, and a few basic Pest tests pass.

**Step 3. Map.** The rider sees regions and waypoints on a MapLibre map.

- Contents: OpenStreetMap placeholder base, region polygons faded, waypoint icons, tap shows the story excerpt, read endpoints under `/api/v1` (Query class, Resource) with hand-written TypeScript types pinned by Pest shape tests.
- Not yet: hand-drawn tiles (swapped in when the illustration is ready).
- Check before this step: OpenStreetMap's tile usage policy for the placeholder base, because step 5 caches tiles offline (unverified; if it does not allow that, step 5 needs another tile source).
- Done when: the map works on your phone with real data from step 2.

**Step 4. Access.** A kit code unlocks the expedition and riders log in.

- Contents: kit codes and printable QR in the admin, `JoinKit` (Expedition action triggered by an Identity event after login), magic link (`login_tokens` with `kit_code varchar` nullable, no FK; signed route, 15 minutes, single use, Brevo), Google login with Socialite, max riders per kit.
- The Sanctum login hand-off (login ends with a token for that device, via a short-lived one-time code) is settled in this step's spec, not in step 1 (proposal).
- Not yet: Facebook (needs a Meta app and a privacy policy URL).
- Done when: you scan a QR, log in with Google or email, and see the expedition on a second device.

**Step 5. Inking in and check-ins.** Regions ink in when the rider opens the app inside them.

- Contents: `RecordCheckIn`, `RecordVisit`, region lookup in PostGIS, tap-a-waypoint and "I was here", offline cache of tiles, GeoJSON and story text.
- Done when: regions ink in on open, and the cached region still opens in airplane mode.

**Gate: scouting ride.** Ride with steps 1 to 5 before building step 6. The offline map, the PWA and the location check carry most of the risk; what breaks on the road changes the later specs.

## Steps 6 to 9: ready for friends and family

**Step 6. Own items.** Riders add photos, voice memos and notes, and see them on the map.

- Before this step: kit step 06 — backups to Backblaze with `spatie/laravel-backup` (encrypted) and a Healthchecks.io ping, with a restore test on a scratch database and folder, because real rider photos start here. Production only. Needs a new private Backblaze bucket. Sentry stays at step 10.
- Also before this step: the queue worker under Supervisor for the ffmpeg job.
- Contents: Media wrapper inside the app, `SubmitEntry`, EXIF read in the browser before shrinking (`exifr`, `browser-image-compression`), `MediaRecorder` voice memos, ffmpeg conversion to m4a as a job, upload queue in IndexedDB (`idb-keyval`).
- Placement, in order: EXIF location, the app's check-in log, then by hand (map tap, region, or pasted Google Maps link via `ParseMapsLink`).
- Spec decides: the bulk evening flow (select many photos, suggest, correct) and what is cut for the first version.
- Done when: a photo added later from the gallery lands in the right region, and an upload made offline arrives when signal returns (test on iPhone, which has no Background Sync).

**Step 7. Sharing and moderation.** A rider can share an item as a postcard; you approve it.

- Contents: share toggle per item, moderation queue in Filament, `ApproveEntry` and `RejectEntry`, email to you on new items, postcards on the map showing region only, EXIF and exact location stripped.
- Done when: a shared photo appears for other riders only after approval and shows no exact position.

**Step 8. Tips.** Riders submit tips; you choose which are shown.

- Contents: tip types with icons, exact pin, last checked, expiry after one year (`ExpireTips`), "still there?" reports, re-check queue, max 2 to 3 per type per region.
- Note: the Technical plan has a Tip model; the Database schema doc stores tips as `entries`. Check which one applies before the spec (schema changes are your decision).
- Done when: a submitted tip goes through the queue, shows on the map and returns to the queue when reported.

**Step 9. Local voices.** Recordings from locals play on tap at a waypoint.

- Contents: `local_voice` stories with audio, contributor name and description, spoken language, required consent date, player on the waypoint.
- Done when: a voice plays on a waypoint, and a voice without consent cannot be published.

## Steps 10 and 11: ready for the paid pilot

**Step 10. Export, GPX and privacy.**

- Contents: export of all own items as a zip, account deletion on request, GPX import (`sibyx/phpgpx`) as placement step 2, privacy statement page, a restore re-check on real data (the backups themselves are set up before step 6), Sentry.
- Done when: you restore a backup on a test database and a rider export opens correctly.

**Step 11. Friends-and-family pilot.**

- Contents: fix what riders find, then the paid pilot. Facebook login and the hand-drawn tiles are added here if not done earlier.
- Done when: you decide the pilot is good enough to sell.

**Open points that need your decision before the matching step**

- Step 1: one repo with `api/` and `pwa/`, and the new files (`CLAUDE.md`, `docs/`, `deploy/`, four workflow files).
- Step 1: VPS user `reinder` with `www-data` as group on storage, as in VillaOps (proposal).
- Step 1: Filament on the same host as the PWA, with Nginx sending `/api`, `/admin` and Filament's asset paths to Laravel (proposal); the alternative is a third subdomain.
- Step 1: Implemented 13 Dec 2026: CSP on all paths; /admin, /livewire and /filament use a relaxed script-src ('unsafe-inline' 'unsafe-eval') because Filament's Alpine needs them. See deploy/nginx/pwa.conf. Staging verification pending.
- Step 1: the certificate and any existing `balicompass.net` Nginx block (see the check under Step 1).
- Step 1: prompt limit of 10 (1a 3, 1b 2, 1c 5).
- Step 4: Sanctum login hand-off settled in that step's spec.
- Step 6: backups and restore test before this step.
- Step 8: Tip model versus `entries` in the schema.
- Before step 3: OpenStreetMap tile policy and offline tile caching.
- Hand-drawn tiles: who prepares the georeferenced illustration, and when.
- QueryBuilders folder: kit has Queries/ for read use cases; no QueryBuilders folder in the kit pattern. Decide: add QueryBuilders/ to the kit's allowed folders.
- PostGIS in DDEV on Apple Silicon: postgresql-18-postgis-3 fails to load (undefined symbol heap_datum_check), works in CI. To be solved before step 2.
- Filament 5 plugin compatibility: verify filament-shield (bezhansalleh), translatable plugin and map-picker (dotswan) before step 2.
- Login method for riders: social plus either a magic link or an emailed 6-digit code. On iOS an installed PWA does not share storage with Safari, so a link opened from Mail may not reach the installed app (unverified; test on an iPhone before step 4).
