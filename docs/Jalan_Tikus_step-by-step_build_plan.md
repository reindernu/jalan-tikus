# Jalan Tikus: step-by-step build plan

Nov 30, 2026 · @Reinder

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
- Three sub-steps, each on its own branch off `dev`, prompt limit 10 in total (proposal): **1a skeleton** (3 prompts), **1b CI** (2, done), **1c deploy** (5, done).
- Contents 1a (done): Laravel `api/` on PHP 8.4, PostgreSQL (DDEV locally), Filament with one seeded admin user, Quasar CLI `pwa/` shell in PWA mode (blank page), Pest, Pint, Larastan, ESLint, `vue-tsc`, English lang files. `Shared` domain: `BaseModel`, `BaseData`, `BaseAction`. `Identity` domain: `User`, `CreateUserAction`, `LogoutAction`, `CreateUserData`, `MeQuery`, `UserResource`, `Routes/api.php`, 4 migrations; `laravel/sanctum` installed; logout endpoint exists. The Sanctum login hand-off (issuing the device token) is step 4. Service worker navigation fallback excludes `/admin`, `/livewire`, `/filament`, `/api`; PWA title, description and apple-touch-icon set.
- Contents 1b (done): `ci.yml` (`composer check`, `npm run check`, app build) and `security-audit.yml`. No Pest or Playwright in CI.
- Contents 1c (done): `release.sh`, `rollback.sh`, Nginx configs, manual staging, production and rollback workflows, one scheduler cron line per environment.
- Questions for you first: the repo as one repo with `api/` and `pwa/` (proposal, as in VillaOps), and whether Claude Code creates `CLAUDE.md`, `docs/`, `deploy/` and the four workflow files. All are new files, so you decide.
- Done when: both hosts show a blank rider page over HTTPS, the page installs to the home screen, an installed app picks up an update, you can log in to Filament on both, and CI is green.
- Done 13 Dec 2026: all conditions met. noindex and robots.txt Disallow added to both environments. Queue worker under Supervisor running on staging and production. Rollback list checked on production; back and forward tested on staging.
- Left out of step 1: the map, PostGIS tables, and backups (see step 6).
- Verified on the ground: PostGIS 3.7 enabled in both databases at step 1 (PostgreSQL 18.7). The exact paths Nginx must send to Laravel for Filament (`/api`, `/admin`, plus Filament and Livewire assets): confirmed after Filament was installed.

**Step 2. Schema and admin content.** Seven tables: `expeditions`, `waypoints`, `expedition_waypoint`, `stories`, `voices`, `practicals`, `expedition_practical` (`storybook_nodes` built then dropped; see Done entries). You can enter the Mountain to Sea content. The `media` table and the `uuidMorphs` change come with the first feature that uploads a file.

- Contents: migrations for the tables above, models with UUIDs and soft deletes, morph map, Filament resources for Waypoint, Story (book tree), Expedition, Voice and Practical.
- Spec decides: which list columns and filters each Filament screen needs (basic by default).
- Done when: one expedition with waypoints and a few stories can be created in the admin, and a few basic Pest tests pass.
- Done 24 Dec 2026: all conditions met. Filament resources for Waypoint, Story and Expedition, waypoint attachment, and a flat book table (no tree view yet). DevSeeder seeds Mountain to Sea.
- Done 27 Dec 2026: Book tab replaced by a drag-and-drop tree page (`BookPage` via `openplain/filament-tree-view`). Nodes are reorderable up to 3 levels. `Story` uses `HasTreeStructure`; dragging saves immediately (autoSave) with a success notification. DevSeeder seeds Mountain to Sea chapters and one waypoint story.
- Done 28 Dec 2026: Info domain. `App\Domains\Story` replaced by `App\Domains\Info`, which holds `Story`, `Voice`, and `Practical` models with migrations, factories, seeders, events, and `InfoServiceProvider`. `StorybookNode` removed; `Story` is now the tree node via `HasTreeStructure`. Filament resources for `Practical` and `Voice` added. New tables: `voices`, `practicals`, `expedition_practical`. Dependency chain: Shared ← Identity ← Info ← Expedition.

**Step 3. Map.** The rider sees waypoints on a MapLibre map.

- Contents: OpenStreetMap placeholder base, waypoint icons, tap shows the story excerpt, read endpoints under `/api/v1` (Query class, Resource) with hand-written TypeScript types pinned by Pest shape tests.
- Not yet: hand-drawn tiles (swapped in when the illustration is ready).
- Check before this step: OpenStreetMap's tile usage policy for the placeholder base, because step 5 caches tiles offline (unverified; if it does not allow that, step 5 needs another tile source).
- Done when: the map works on your phone with real data from step 2.

**Step 4. Access.** A kit code unlocks the expedition and riders log in.

- Contents: kit codes and printable QR in the admin, `JoinKit`, magic link (`login_tokens`, signed route, 15 minutes, single use, Brevo), Google login with Socialite, max riders per kit.
- The Sanctum login hand-off (login ends with a token for that device, via a short-lived one-time code) is settled in this step's spec, not in step 1 (proposal). `BaseData` is built with the first endpoint that needs a DTO.
- Not yet: Facebook (needs a Meta app and a privacy policy URL).
- Done when: you scan a QR, log in with Google or email, and see the expedition on a second device.

**Step 5. Check-ins and offline cache.** The app records check-ins; the expedition's content works in airplane mode.

- Contents: `RecordCheckIn` on app open and waypoint tap; offline cache of the expedition's tiles and approved entries.
- Done when: a check-in is recorded on app open and waypoint tap; the cached expedition still opens in airplane mode.

**Gate: scouting ride.** Ride with steps 1 to 5 before building step 6. The offline map, the PWA and the location check carry most of the risk; what breaks on the road changes the later specs.

## Steps 6 to 9: ready for friends and family

**Step 6. Own items.** Riders add photos, voice memos and notes, and see them on the map.

- Before this step (proposal): backups to Backblaze with `spatie/laravel-backup`, encrypted, with a restore test on a scratch database and folder, because real rider photos start here. Production only. Needs a new private Backblaze bucket.
- Also before this step: the queue worker under Supervisor for the ffmpeg job.
- Contents: Media wrapper inside the app, `SubmitEntry`, EXIF read in the browser before shrinking (`exifr`, `browser-image-compression`), `MediaRecorder` voice memos, ffmpeg conversion to m4a as a job, upload queue in IndexedDB (`idb-keyval`).
- Placement, in order: EXIF location, the app's check-in log, then by hand (tap the map or pasted Google Maps link via `ParseMapsLink`).
- Spec decides: the bulk evening flow (select many photos, suggest, correct) and what is cut for the first version.
- Done when: a note with photos added later from the gallery is placed on the map; an upload made offline arrives when signal returns (test on iPhone, which has no Background Sync).

**Step 7. Postcards.** A rider adds a postcard; you approve it.

- Contents: add flow (exactly 1 picture, message, position: EXIF prefilled and confirmed on a map, or pasted Google Maps link, or tap the map), submit (pending) or save private, moderation queue in Filament (position check, set radius), `ApproveEntry` and `RejectEntry`, email to you, radius check on the device.
- Filament edits to entries (approve, reject, set radius) go through the same `Dto` and `Action` as the API. No second set of field rules.
- Done when: an approved postcard appears within its radius with no position or map button; pending and rejected entries are not returned; a postcard with 0 or 2 pictures is rejected.

**Step 8. Tips.** Riders submit tips; you choose which are shown.

- Contents: the same add flow with optional name, required category (eat, stay, view, walk, other) and 0–5 pictures; shown in a list with "open in Google Maps"; radius default per category (stay: always shown); last checked, `ExpireTips` (1 year), "still there?" reports, re-check queue.
- **Stays list:** a dedicated list of all approved stay tips for the expedition, nearest first. Distance is straight-line, calculated on device (Haversine) — works offline. Without location permission the list appears without distance.
- Done when: a submitted tip goes through the queue, shows in the list and returns to the queue when reported; a tip with 6 pictures is rejected; stays appear nearest-first with distance, and without distance when location is denied.

**Step 9. Voice audio and player.** The `Voice` model, migrations, and Filament admin form (without audio upload) are built (Step 2, 28 Dec 2026). What remains: audio upload and media storage in the Filament admin, and the rider-facing player in the app.

- Contents: audio file upload in the `VoiceResource` admin (`audio` media collection, m4a conversion via ffmpeg), and the voice player in the PWA.
- Done when: a voice plays on a waypoint in the app; a voice without `consent_at` cannot be published.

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
- Step 1: CSP decided 13 Dec 2026: on all paths; `/admin`, `/livewire` and `/filament` use a relaxed `script-src` because Filament needs inline and eval scripts. Checked on staging (admin login works); `deploy/nginx/jalan-tikus-staging.conf` and `deploy/nginx/jalan-tikus-production.conf` set it per location. Known cosmetic issue: Filament's default avatar image from ui-avatars.com is blocked by `img-src`.
- Step 1: the certificate and any existing `balicompass.net` Nginx block (see the check under Step 1).
- Step 1: prompt limit of 10 (1a 3, 1b 2, 1c 5).
- Step 4: Sanctum login hand-off settled in that step's spec.
- Step 6: backups and restore test before this step.
- Before step 3: OpenStreetMap tile policy and offline tile caching.
- Hand-drawn tiles: who prepares the georeferenced illustration, and when.
