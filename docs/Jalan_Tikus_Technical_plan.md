# Jalan Tikus: Technical plan

Nov 30, 2026 · @Reinder

> **Changed 11 Dec 2026.** Aligned with the project-kit (docs/architecture.md). `app/Domains/` (plural), `DataTransferObjects/`, `Queries/`, `Http/Controllers/`, `Http/Resources/V1/`, `Routes/api.php`, `Providers/` per domain. `Shared` domain added (`BaseData`, `BaseModel`, `BaseAction`, `ProblemDetails`). Media moved into the app as a domain. Policy check is the first line of `handle()`, not the controller; controller is three steps: DTO → action/query → Resource. Roles: `super-admin` and `admin`. Queue worker from step 1c.

> **Changed 2 Dec 2026 (later).** The rider app is now a standalone Quasar SPA (Vue 3, TypeScript) over a JSON API, replacing Inertia, for a real app feel and a path to Capacitor. Inertia, Ziggy, `vite-plugin-pwa` and `laravel-vue-i18n` are out; Sanctum, Pinia, Vue Query and `vue-i18n` are in. Field rules now live in the DTO (no FormRequests, no `spatie/laravel-data` for now), controllers follow a four-step contract, and TypeScript types are hand-written. Filament keeps its role: content creation and editing, plus moderation. The repository layout and the login hand-off are proposals to settle in the skeleton step. Nothing is built yet, so these are design rules.

> **Changed 7 Dec 2026.** Build step 1 is now deploy first: a blank rider page on staging (`jalan-tikus-staging.balicompass.net`) and production (`jalan-tikus.balicompass.net`), Filament login and CI, before any map work. Environments, CSP and Filament paths added to Hosting. Proposals, not yet confirmed: the Sanctum login hand-off is settled in the Access step instead of the skeleton, and backups with a restore test come before own items (step 6). Nothing is built yet, so these are design rules.

## Summary

A separate Laravel app: a JSON API (`/api/v1`) plus a Filament admin for Reinder, and a standalone Quasar PWA (Vue 3, TypeScript) for riders, on his own VPS. The app is silent while riding: riders open it at stops or in the evening to see the hand-drawn map, story, treasures and their own items.

| Topic | Decision |
| --- | --- |
| Architecture | Separate app; linked to the Bali Compass platform only for selling (kit code). Not a module inside the platform |
| Rider app | Quasar SPA (Quasar CLI, Vue 3, TypeScript), installable PWA, standalone; talks to Laravel only through `/api/v1` |
| Admin | Filament, same Laravel app |
| Access | QR / kit code unlocks the expedition; login with Google, Facebook or email magic link |
| Map | MapLibre; hand-drawn illustration as tiles; regions ink in; drawn icons |
| Location | No background tracking. Auto-ink when the app is opened in a region, or marked by hand |
| Media | Uploaded straight to the server, private by default; upload queue for no signal; share per item; export as zip |
| Placing media | EXIF → timestamp + GPX → timestamp + app log → pin, region or pasted Google Maps link |
| Tips | Own model with type, exact pin, "last checked", moderated, max 2–3 per type per region |
| Packages | Media and Login built as self-contained packages inside the repo, for reuse in future apps |
| Actions | Plain action classes with one public `handle()`, one thin controller per resource (four steps per method). No `lorisleiva/laravel-actions` for now (2 Dec 2026); built so it can be added one action at a time |
| Validation | Field rules live in the DTO's `rules()` (own `BaseData`), no FormRequests. Filament content forms use Filament's own validation. `spatie/laravel-data` not used for now |
| API types | Hand-written TypeScript types next to the typed client, one file per Resource, pinned by a Pest shape test. Generated response types evaluated later |
| Language | English first, all text translatable from the start |
| Hosting | Own VPS, media on disk first, backups to Backblaze, email via Brevo |

## Architecture

&#91;embedded content: architecture · one app, four outside services\]

The rider PWA talks to the Laravel API; Reinder uses the Filament admin in the same Laravel app; outside services only handle login, email, map links and backups.

## Stack and packages

| Layer | Choice | Notes |
| --- | --- | --- |
| Backend | Laravel, PHP 8.4 | Separate app, own database |
| Rider frontend | Quasar CLI (Vite) + Vue 3 + TypeScript, Pinia, Vue Router, TanStack Vue Query | Standalone SPA; mobile-first; Capacitor path for a later native app |
| PWA | Quasar PWA mode (Workbox) | Install to home screen, offline cache, upload queue |
| Map | MapLibre GL JS | Hand-drawn raster tiles + GeoJSON layers |
| Admin | Filament | Livewire-based, same app |
| Social login | Laravel Socialite | Google, Facebook |
| API auth | Laravel Sanctum | Per-device tokens for the SPA (hand-off after social or magic-link login, see Access and login) |
| Queue | Laravel queue worker | Media conversion, notifications |
| Media conversion | ffmpeg (audio), image library for resizing | Voice to m4a |
| Translations | `vue-i18n` for app text, translatable content fields served by the API, Laravel lang files for emails and admin | English first |

**Self-contained packages** (in `packages/` inside the repo, extractable later):

- **Media:** Reinder's wrapper around spatie/laravel-medialibrary: conventions, EXIF extraction, audio conversion, export. Reusable in future apps.
- **Login:** kit code, magic link, social login. For future apps; not for Bali Compass (its onboarding flow is too complex).

**Package list.** Use existing packages wherever one exists.

| Package | For | When |
| --- | --- | --- |
| `laravel/sanctum` | API tokens for the SPA | Pilot |
| `filament/filament` | Admin | Pilot |
| `spatie/laravel-medialibrary` (+ wrapper) | Files, collections, conversions | Pilot |
| `spatie/laravel-translatable` | Translatable jsonb fields | Pilot |
| `spatie/laravel-permission` | Roles: `super-admin` and `admin` | Pilot |
| `spatie/laravel-backup` | Backups to Backblaze | Pilot |
| `spatie/laravel-sluggable` | Slugs | Pilot |
| `spatie/laravel-activitylog` | Moderation and admin history | Pilot |
| `league/flysystem-aws-s3-v3` | Backblaze B2 as a disk | Pilot |
| `clickbar/laravel-magellan` | PostGIS in Eloquent | Pilot |
| `laravel/socialite` | Google and Facebook login | Pilot |
| `endroid/qr-code` | Kit QR codes | Pilot |
| `pbmedia/laravel-ffmpeg` (or `Process` + ffmpeg) | Voice memos to m4a | Pilot |
| `sibyx/phpgpx` | GPX parsing | Later |
| `sentry/sentry-laravel` | Error tracking | Later |
| Filament: media library plugin, translatable plugin (check the v4-compatible one), `bezhansalleh/filament-shield`, `dotswan/filament-map-picker` | Admin uploads, translations, roles, map pin | Pilot |
| npm: `vue`, `quasar`, `@quasar/app-vite`, `pinia`, `vue-router`, `@tanstack/vue-query`, `vue-i18n`, `maplibre-gl`, `exifr`, `browser-image-compression`, `idb-keyval`, `@vueuse/core` | Rider app | Pilot |
| Dev: `pestphp/pest`, `larastan/larastan`, `laravel/pint` | Tests and code quality | Pilot |

No package needed: magic links (`login_tokens` + signed route), voice recording (`MediaRecorder`), Google Maps link parsing (HTTP client + regex). Read EXIF with `exifr` **before** shrinking a photo in the browser, because shrinking strips it. iPhone has no Background Sync, so the upload queue in IndexedDB retries when the app is back online.

**Note:** Kit core Location is not used. Geography is a business domain built on PostGIS via `clickbar/laravel-magellan`.

## Code architecture

Domain-oriented (DDD-lite): business logic lives in plain action classes inside domains; controllers, Filament pages, jobs and commands only call them.

**Structure**

```
app/
  Domains/
    Shared/       BaseAction, BaseData, BaseModel, ProblemDetails
    Expedition/   Expedition, StorybookNode, ExpeditionWaypoint, Kit
    Geography/    Region, Waypoint, region lookup (PostGIS)
    Story/        Story
    Entry/        Entry, moderation, reports, views, placement
    Visit/        Visit, CheckIn
    Identity/     User, magic links or login codes, social login, consents
    Media/        Reinder's wrapper around spatie/laravel-medialibrary
      each domain: Models/ Actions/ DataTransferObjects/ Enums/ Policies/ Events/ Listeners/ Queries/ Http/Controllers/ Http/Resources/V1/ Routes/api.php/ Providers/
  Filament/       Admin resources and pages: call domain actions, no logic of their own
```

Note: JoinKit is an Expedition action, triggered by an Identity event after login.

**One request path:** route → controller → `Dto::fromRequest()` (validates against the DTO's `rules()`) → action or query `handle(Dto, Actor)` (policy check is first, then business rules) → models → JSON Resource. Filament pages skip the controller and call `handle()` directly.

**Dependency order (proposal, enforced by arch tests):** Entry → Visit, Expedition, Geography, Identity. Visit → Geography, Identity. Expedition → Geography, Story, Identity. Geography and Story → Identity or Shared only. Identity → Shared only.

**Decision (2 Dec 2026): plain action classes, no `lorisleiva/laravel-actions` for now.**

Reasoning:

- Permissions are in policies, field rules are in the DTO and business rules are checked in the action. The package's `rules()` and `authorize()` therefore add nothing.
- The only saving left is the controller and job/command wrappers. With a handful of JSON endpoints and a Filament backend, that is small.
- Filament pages call `handle()` directly anyway.
- The package relies on trait and method-name conventions, is a dependency to keep compatible, and puts HTTP concerns in the domain class.
- "Action" also means a UI button in Filament, which is confusing.
- The choice is cheap to reverse, because `handle()` is identical in both versions.
- Routes pointing straight at action classes were considered. The SPA is separate, but the API still needs an HTTP entry class, so the choice is a controller file or `asController()` inside the action. With the four-step controller contract the saving is small, and going from plain to package later is a per-action change while going back is not. Starting plain keeps the cheap direction open.
- Trigger check: no operation here needs three entry points. Moderation is Filament only, expiry is scheduled only, and upload and conversion are HTTP plus a job.

**House rules**

1. An action has one public method, `handle(Dto $dto, User $actor)`. No `__invoke`.
2. `handle()` and what it calls know nothing about HTTP: no request, no response, no session, no `auth()`. The actor is passed in.
3. The policy check is the first line of `handle()`: `Gate::forUser($actor)->authorize(...)`. The controller builds the DTO, calls the action or query, and returns the Resource. Exception: a Query that reads only the actor's own data (e.g. `MeQuery`) needs no policy check. Policies live in their domain.
4. Filament pages, jobs and commands call the same `handle()`. No second code path.
5. Queries live in custom QueryBuilders (`Entry::query()->sharedInRegion($region)`), not as scopes stuffed into models. **Open point:** Kit has Queries/ for read use cases, no QueryBuilders folder. Decide: add QueryBuilders/ to the kit's allowed folders.
6. Domains talk through actions and events, never through each other's internals (e.g. `EntryApproved` → notification).
7. API responses are Resources. The app's TypeScript types are hand-written next to the typed client, one file per Resource, and each Resource has a Pest shape test that catches drift. Generated response types (Scramble, responses only) are evaluated once the first endpoints exist.
8. Don't add `AsAction` or the package until the same operation is regularly needed from three entry points and the wrapper classes start repeating.
9. If you convert, do it one action at a time: add the trait and an `asController()` that builds the DTO with `Dto::fromRequest()`, checks the policy and calls `handle()`. Then repoint that one route and delete the controller method. Plain and converted actions can coexist.
10. One controller per resource, with a method per endpoint. Every method does three things in order: `Dto::fromRequest()`, one action's or query's `handle()`, return a Resource. No inline `validate()` and no FormRequests (arch-tested).
11. Field rules live only in the DTO's `rules()`. Other callers (jobs, imports, actions called from Filament) use `Dto::fromArray()`; PATCH uses `Dto::validateSubset()`.
12. Filament may write pure content models directly (expeditions, regions, waypoints, content), with Filament's own form validation. Anything with business rules goes through an action: moderation (approve, reject, re-check), kit codes, and everything riders create through the API. Riders create items in the app; Filament only moderates them.

**Example actions:** `JoinKit`, `SendMagicLink`, `RecordCheckIn`, `RecordVisit`, `SubmitEntry`, `PlaceEntry`, `ShareEntry`, `ApproveEntry`, `RejectEntry`, `ReportEntry`, `ParseMapsLink`, `ConvertVoiceMemo`, `ExtractExif`, `ExpireTips`.

**Packages for this:** none beyond the list above. DTOs use `BaseData` from the kit (`Shared` domain), with `fromRequest()` (validates via `Validator::make`), `fromArray()` and `validateSubset()`. `spatie/laravel-data` and `spatie/laravel-typescript-transformer` are deferred. Revisit them if inputs become deeply nested, name mapping gets heavy, or generated TypeScript types from objects become worth the dependency.

## Access and login

The kit code unlocks an expedition; the login ties a rider's items to them.

1. Rider scans the QR code in the kit (URL with the kit code).
2. The app asks them to log in: **Google**, **Facebook** or **email magic link**.
3. The kit is linked to their account: Identity dispatches an event after login; a listener in the Expedition domain calls `JoinKit` with the kit code. A kit allows a set number of riders (e.g. 2).
4. Next time, on any device, they log in the same way and see their items again.

**Magic link:** a signed URL, single use, expires after about 15 minutes, sent via Brevo.

**SPA hand-off (to settle in the Access step, build step 4; proposal):** the PWA is a separate client, so login ends with a Sanctum token for that device, not a session. Social login returns to the API, which sends the rider back to the PWA with a short-lived one-time code to exchange for a token; the magic link opens the PWA the same way. Tokens are per device and revocable.

**Notes**

- Facebook needs a Meta developer app, a privacy policy URL and live mode. If time is short, launch with Google and email, add Facebook after.
- A later native iOS app must also offer Sign in with Apple (App Store rule when Google/Facebook login is offered).
- Kit codes are generated in the admin, with a printable QR.

## Map

The digital map is the paper map: the same illustration, with live layers on top.

**Layers, bottom to top**

1. **Hand-drawn base:** the illustration for the expedition region, georeferenced and cut into tiles (gdal2tiles) for 2–3 zoom levels. Outside the region the map stays muted.
2. **Regions:** GeoJSON polygons. Faded until visited, then inked in.
3. **Waypoints:** drawn icons.
4. **Treasures:** postcards, voice memos and tips as drawn icons, visible once their region is inked in.
5. **Own items:** the rider's photos, memos and notes.
6. **Position:** a dot, only while the app is open.

**Inking in a region happens when**

- the rider opens the app inside the region (position check on open), or
- the rider taps a waypoint in the region, or
- the rider marks the region by hand ("I was here"), or
- an uploaded photo has a location inside the region.

**Offline:** on first open, the service worker caches the region's tiles (a few MB), GeoJSON and story text. Check OpenStreetMap's tile usage policy before caching its placeholder tiles (unverified); if it does not allow that, use another tile source for the offline cache.

**Admin input:** regions drawn in geojson.io and imported; waypoints by map pin or pasted coordinates.

## Media and placing items

Most photos and voice memos will be added later, from the phone's gallery, not taken in the app. So placing them on the map can't rely on the phone's GPS at the moment of upload.

**Item types**

| Type | Details |
| --- | --- |
| Photo | Chosen from the gallery (or taken in the app). Resized on the phone to \~2000 px before upload |
| Voice memo | Recorded in the browser (MediaRecorder) or uploaded later. Max 3 minutes. Converted to m4a on the server |
| Note | Plain text, optionally with a pin |
| Rider video | Not in the pilot |

**Placing an item (tried in order, stops at the first that works)**

1. **EXIF location in the file.** Often stripped by iPhone and newer Android pickers; iPhone users can turn it back on via Options → Location in the photo picker (tip in the book).
2. **Timestamp + GPX track** (Strava, Komoot or any tracker). Google Maps Timeline export: experiment only, later.
3. **Timestamp + the app's own log.** Every app open, waypoint tap and region mark is saved with time and position. The app suggests the region between two check-ins.
4. **By hand:** tap the map, pick a region, or paste a Google Maps link (place or dropped pin).

**Bulk flow:** in the evening the rider selects many photos at once; the app places what it can, suggests the rest, and the rider corrects.

**Upload and sharing**

- Straight to the server, private by default.
- Upload queue in the service worker for when there is no signal.
- "Share as postcard" toggle per item → moderation queue.
- Shared items show region only; exact location and EXIF data are stripped.
- Export: all own items as a zip (photos, audio, notes as text).

**Google Maps link parsing:** the server follows the short link (`maps.app.goo.gl/…`) and reads coordinates from the full URL. One shared function for media and tips. Not officially supported by Google, so a pin on the map is always the fallback.

## Postcards and tips

Two separate channels with different rules.

**Postcards** are shared media items (photo, voice memo or note) that a rider toggled to share. Region only, no business names, no ratings or replies. Moderated before they appear.

**Tips** are their own model:

| Field | Rule |
| --- | --- |
| Type | Viewpoint, food, place to stay, shop, other. Drawn icon per type |
| Name + text | Max \~300 characters, "why go", not a review |
| Location | Exact pin (on the spot, or from a pasted Google Maps link) |
| Photo | Optional, one |
| Google Maps link | Optional, for "take me there" |
| Status | Pending → approved / rejected |
| Last checked | Date set on approval or re-check |
| Expiry | After 1 year back to the moderation queue |

**Showing tips:** icons on the map once the region is inked in; max 2–3 per type per region, chosen by Reinder. Tap shows name, text, last checked and an "open in Google Maps" button.

**Freshness:** a "still there?" button lets riders report closed or changed; the tip goes back to the queue. No paid placements, no ratings, no likes.

Private tips are not a separate feature: a note with a pin covers it.

## Admin and moderation

One Filament panel for Reinder.

- **Content:** expeditions, regions (GeoJSON import from geojson.io), waypoints, story chapters, voices and videos from locals.
- **Kits:** generate kit codes and printable QR codes; see riders per kit; reset a kit.
- **Moderation queue:** shared postcards and submitted tips. Approve, reject or lightly edit. Choose which tips are shown per region.
- **Re-check queue:** tips that expired or were reported as closed or changed.
- **Users:** riders, their kits; resend a login link.
- **Notifications:** email to Reinder when something enters the moderation queue. Telegram optional later.

## Data model

Main entities for the pilot. Translatable text fields are marked (T).

| Entity | Key fields | Relations |
| --- | --- | --- |
| Expedition | slug, title (T), intro (T), transport, days, map tiles path, bounds | has many Regions, Waypoints, Kits |
| Region | name (T), polygon (GeoJSON) | belongs to Expedition; has many Waypoints, Tips |
| Waypoint | name (T), story (T), lat/lng, recommended order, dead-end warning (T) | belongs to Expedition, Region; has many Voices |
| Voice | contributor name, credit, consent date, media file, transcript (T) | belongs to Waypoint |
| Kit | code, max riders | belongs to Expedition; has many Users |
| User | name, email, social provider ids | belongs to many Kits |
| RegionVisit | how (open / waypoint / manual / photo), visited at | User × Region |
| CheckIn | lat/lng, time, source (open / waypoint tap / region mark) | belongs to User; feeds placement step 3 |
| MediaItem | type (photo / voice / note), file, text, taken at, lat/lng, placement source, visibility (private / shared), moderation status | belongs to User, Region (optional) |
| Track | GPX file, parsed points | belongs to User; feeds placement step 2 |
| Tip | type, name, text, lat/lng, photo, maps link, status, last checked, expires at, shown | belongs to Region; submitted by User |
| TipReport | reason (closed / changed), note | belongs to Tip, User |

## Hosting, privacy and backups

| Topic | Decision |
| --- | --- |
| Server | Own VPS (Ubuntu 24.04, PHP ^8.4), separate site and database |
| Layout (proposal) | One repository with `api/` (Laravel, Filament) and `pwa/` (Quasar), one web address: Nginx passes `/api` and the admin to Laravel and serves the built PWA for everything else, as in VillaOps. The exact path list for Laravel (`/api`, `/admin`, Filament and Livewire assets) comes from a Claude Code report after Filament is installed; Filament on a third subdomain is the alternative |
| Environments | Staging `jalan-tikus-staging.balicompass.net` (Nginx basic auth + `noindex`; `/api/`, `/manifest.json` and `/icons/` excluded from basic auth) and production `jalan-tikus.balicompass.net`, each with its own database. Release folders under `/var/www/jalan-tikus/{staging,production}`, deploys started by hand in GitHub, as in VillaOps (proposal). One OS user `reinder` with `www-data` as group on storage (proposal) |
| CSP (proposal) | On the PWA paths only, not on `/admin` (Filament needs inline scripts and styles; unverified). If it needs more than 3 rounds of fine-tuning on staging, remove it |
| Media storage | On the VPS disk first; move to Backblaze B2 (S3-compatible) when it grows, via Laravel's filesystem config |
| Backups | Daily database and media backups to Backblaze, encrypted, production only. Set up with a restore test before own items (step 6), because real rider data starts there (proposal) |
| Email | Brevo SMTP now, Amazon SES later |
| Queue | Laravel queue worker (Supervisor), from step 1c (kit default, database driver); handles ffmpeg conversion, image processing, emails |
| Access | Riders: no password; magic link or Google/Facebook login via Sanctum tokens. Admins: Filament password login (session) |
| Privacy | Privacy statement; private by default; shared items without exact location or EXIF; export and account deletion on request |
| Consent | Per item for sharing; written consent for every local contributor |

## Build order for the pilot

Each step ends with something you can use or test.

1. **Skeleton and deploy (deploy first):** Laravel API, Filament with one admin, Quasar PWA shell, PWA install, CI, deploy to staging and production. The `Shared` domain (`BaseData`, `BaseModel`, `BaseAction`, `ProblemDetails`) and arch tests are part of the skeleton. The Sanctum login hand-off is settled in step 4 (proposal).
2. **Content in the admin:** expeditions, regions (GeoJSON import), waypoints, story chapters. Enter the Mountain to Sea content.
3. **Map:** MapLibre with a placeholder base (OpenStreetMap), regions and waypoints. Swap in the hand-drawn tiles when the illustration is ready.
4. **Access:** kit codes + QR, magic link, Google login. Facebook after.
5. **Inking in + check-ins:** auto on open, waypoint tap, manual mark; offline cache of the region.
6. **Own items:** photo, voice memo and note upload with the queue; placement steps 1, 3 and 4 including Google Maps link parsing. Backups with a restore test and the queue worker are in place before this step (proposal).
7. **Sharing + moderation:** share toggle, moderation queue, postcards on the map.
8. **Tips:** submit, moderate, show, "still there?".
9. **Voices from locals:** upload in admin, play on tap.
10. **Export, GPX import, privacy statement.**
11. **Friends-and-family pilot**, fix what they find, then the paid pilot.

Steps 1–5 are enough for Reinder's own scouting ride; 6–9 make it ready for the friends-and-family pilot.

## Later, not in the pilot

| Feature | Why later | Trigger to build it |
| --- | --- | --- |
| Native app (Quasar's Capacitor mode, or NativePHP Mobile) | Background location needs native; more to build and maintain | Pilot riders miss route logging or stop notices |
| Built-in route logging | Needs native | Same |
| Quiet notice when stopping near a treasure | Needs native | Same |
| Sign in with Apple | Only required for a native iOS app | When going native |
| Google Maps Timeline import | Undocumented, changing file format | Riders actually ask for it |
| Speech to text for voice memos | Browser support unreliable on iPhone; server-side (e.g. Whisper) costs effort | Many voice memos shared as postcards |
| Printed postcards | Needs a print partner | After the paid pilot |
| Telegram notifications | Email is enough for a small queue | Queue gets busy |
| Rider video | Large files, fiddly upload queue | Clear demand |
| More languages | English first; text is already translatable | New audience |
