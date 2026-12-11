# Bali Compass — Uncharted: Database schema

Nov 30, 2026 · @Reinder

> **Changed 11 Dec 2026.** Aligned with the project-kit (docs/architecture.md). `users.country` → `country_code char(2)`; `active boolean` added. Roles: `super-admin` and `admin`; riders have no role. `login_tokens.kit_id` → `kit_code varchar nullable` (no FK). `password_reset_tokens` kept by the kit (nothing uses it). Conventions updated: BaseModel (HasUuids), StoresDatesInUtc, starter migrations use `timestampsTz`. Added-by-packages section: `personal_access_tokens` and `activity_log` with uuid morphs.

## Overview and conventions

18 own tables in three layers, plus the tables spatie/laravel-permission and Laravel add. Geography and content are global and reusable; structure is per expedition; riders add entries on top.

| Layer | Tables |
| --- | --- |
| Global (geography and content, by Reinder) | `regions`, `waypoints`, `stories`, `media` |
| Per expedition (structure) | `expeditions`, `expedition_region`, `expedition_waypoint`, `storybook_nodes`, `kits` |
| Riders | `users`, `kit_user`, `entries`, `visits`, `check_ins`, `entry_views`, `entry_reports`, `consents`, `login_tokens` |

**Conventions**

- **Database:** PostgreSQL + PostGIS. Geography columns use SRID 4326, with a GiST index.
- **Primary keys:** `uuid` everywhere through `BaseModel` (`HasUuids`, time-ordered v7).
- **Timestamps:** `timestamptz`. `created_at` / `updated_at` on every table unless noted. Dates stored in UTC through `StoresDatesInUtc`. Starter migrations use `timestampsTz` (PostgreSQL-only project).
- **Soft deletes** (`deleted_at`) on content: expeditions, regions, waypoints, stories, entries, users.
- **Translatable fields** are `jsonb` (spatie/laravel-translatable), marked **(T)**. English first.
- **Enums** as `varchar` + PHP backed enums, so adding a value needs no migration.
- **Morphs** use `*_type` + `*_id` (uuid), with a Laravel morph map so the type column holds short names (`story`, `waypoint`), not class names.

## Global tables

### regions

Areas that ink in. Global, never overlapping; added where expeditions go.

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| slug | varchar unique | `sidemen-valley` |
| name | jsonb (T) |  |
| area | geography(Polygon, 4326) | GiST index; no overlap with other regions |
| timestamps, deleted\_at |  |  |

### waypoints

Places on the map. Global; order and warnings live per expedition.

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| region\_id | uuid FK → regions | Must contain `location` |
| slug | varchar unique |  |
| name | jsonb (T) |  |
| location | geography(Point, 4326) | GiST index |
| google\_maps\_url | varchar, nullable | "Take me there" |
| timestamps, deleted\_at |  |  |

### stories

All content by Reinder, including local voices. No links: placement happens through `storybook_nodes`.

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| type | varchar enum | `intro`, `chapter`, `story`, `local_voice`, `practical` |
| title | jsonb (T) |  |
| body | jsonb (T), nullable | Markdown |
| excerpt | jsonb (T), nullable | Short teaser for map popups |
| contributor\_name | varchar, nullable | For `local_voice`: "Made" |
| contributor\_description | jsonb (T), nullable | "Salt maker in Kusamba" |
| spoken\_language | varchar(5), nullable | Language of the recording: `ban`, `id`, `en` |
| consent\_at | timestamptz, nullable | Required for `local_voice` |
| status | varchar enum | `draft`, `published` |
| timestamps, deleted\_at |  |  |

### media

spatie/laravel-medialibrary's own table (through Reinder's media wrapper). One change to its published migration: `uuidMorphs('model')` instead of `morphs('model')`, because all models use uuid keys.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | spatie default |
| uuid | uuid unique | Public id in URLs |
| model\_type, model\_id | uuid morph | `story`, `entry`, `expedition`, `user` |
| collection\_name | varchar | `photo`, `audio`, `video`, `gpx`, `avatar`, `cover`, `tiles` |
| name | varchar |  |
| file\_name | varchar |  |
| mime\_type | varchar, nullable |  |
| disk | varchar | `local`, later `b2` |
| conversions\_disk | varchar, nullable |  |
| size | bigint | Bytes |
| manipulations | json |  |
| custom\_properties | json | Caption (per locale), EXIF (GPS, taken at), width/height, duration |
| generated\_conversions | json |  |
| responsive\_images | json |  |
| order\_column | integer, nullable | Order within owner and collection |
| timestamps |  |  |

Not built in, added by small listeners or jobs: EXIF extraction on upload, and voice memo conversion to m4a with ffmpeg.

## Per expedition

### expeditions

Short facts only. Background, chapters and practical information are stories in the book.

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| slug | varchar unique | `mountain-to-sea` |
| title | jsonb (T) |  |
| tagline | jsonb (T) | One line |
| summary | jsonb (T) | 2–3 sentences for the product page and kit |
| transport | varchar enum | `motorbike`, `bicycle`, `ebike`, `mixed` |
| days | smallint |  |
| distance\_km | smallint | Exploring distance, excluding transfer |
| difficulty | varchar enum | `easy`, `moderate`, `hard` |
| best\_season | jsonb (T), nullable |  |
| start\_area | jsonb (T) | "Klungkung, via the bypass" |
| bounds | geography(Polygon, 4326), nullable | Map extent |
| tiles\_path | varchar, nullable | Hand-drawn tile set |
| min\_zoom, max\_zoom | smallint |  |
| status | varchar enum | `draft`, `pilot`, `published`, `archived` |
| published\_at | timestamptz, nullable |  |
| timestamps, deleted\_at |  | Cover image via `media` |

### expedition\_region

Which regions are part of an expedition.

| Column | Type | Notes |
| --- | --- | --- |
| expedition\_id | uuid FK | PK together with region\_id |
| region\_id | uuid FK |  |

### expedition\_waypoint

The recommended order and route-specific warnings.

| Column | Type | Notes |
| --- | --- | --- |
| expedition\_id | uuid FK | PK together with waypoint\_id |
| waypoint\_id | uuid FK |  |
| sort\_order | smallint | Recommended order |
| day | smallint, nullable | For multi-day expeditions |
| warning | jsonb (T), nullable | Dead-end warning for this route |
| is\_overnight | boolean, default false | Sleep in or near here |

### storybook\_nodes

The book's tree per expedition, plus placement on the map.

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| expedition\_id | uuid FK → expeditions | Always set: which book |
| story\_id | uuid FK → stories | Which content |
| parent\_id | uuid FK → storybook\_nodes, nullable | Under which node; null = top level |
| waypoint\_id | uuid FK → waypoints, nullable | Placed at a waypoint |
| region\_id | uuid FK → regions, nullable | Placed in a region |
| sort\_order | smallint | Order under the parent |
| timestamps |  |  |

No waypoint and no region = the story applies to the whole expedition.

### kits

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK | In the QR URL |
| code | varchar(12) unique | Human-typeable code printed in the kit |
| expedition\_id | uuid FK |  |
| max\_riders | smallint, default 2 |  |
| source | varchar enum | `pilot_friends`, `pilot_paid`, `villa`, `platform`, `direct` |
| batch | varchar, nullable | Print run |
| activated\_at | timestamptz, nullable | First rider joined |
| expires\_at | timestamptz, nullable |  |
| notes | text, nullable | Admin only |
| timestamps |  |  |

## Riders

### users

Riders, admins and staff (roles via spatie).

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| first\_name, last\_name | varchar, nullable | From social login or profile |
| display\_name | varchar, nullable | Shown on postcards; empty = anonymous |
| email | varchar unique |  |
| email\_verified\_at | timestamptz, nullable | Set by magic link or social login |
| phone | varchar, nullable |  |
| country\_code | char(2), nullable |  |
| active | boolean, default true |  |
| locale | varchar(5), default `en` |  |
| password | varchar, nullable | Only for admin/staff |
| google\_id, facebook\_id | varchar unique, nullable | Socialite |
| last\_login\_at | timestamptz, nullable |  |
| remember\_token, timestamps, deleted\_at |  | Avatar via `media` |

### kit\_user

| Column | Type | Notes |
| --- | --- | --- |
| kit\_id | uuid FK | PK together with user\_id |
| user\_id | uuid FK |  |
| joined\_at | timestamptz |  |

### entries

Everything a rider adds. Files via `media`; type-specific fields in `meta`.

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| user\_id | uuid FK → users | Author |
| kit\_id | uuid FK → kits, nullable | Which trip |
| type | varchar enum | `note`, `photo`, `voice`, `postcard`, `tip` |
| title | varchar, nullable | Tip: the place name |
| body | text, nullable | Note text, description, tip text |
| entryable\_type, entryable\_id | morph, nullable | Belongs to: `expedition`, `region`, `waypoint`, `story` |
| location | geography(Point, 4326), nullable | Exact; never shown to others for postcards |
| location\_source | varchar enum, nullable | `device`, `exif`, `gpx`, `checkin`, `manual`, `maps_link` |
| region\_id | uuid FK → regions, nullable | Derived from location |
| taken\_at | timestamptz, nullable | Photo or recording time |
| visibility | varchar enum, default `private` | `private`, `shared`. Tips and postcards are always `shared` |
| status | varchar enum, nullable | `pending`, `approved`, `rejected`; set when shared |
| moderated\_by | uuid FK → users, nullable |  |
| moderated\_at | timestamptz, nullable |  |
| rejection\_reason | varchar, nullable |  |
| checked\_at | timestamptz, nullable | Tips: last checked |
| expires\_at | timestamptz, nullable | Tips: back to re-check |
| meta | jsonb, default `{}` | Tip: `category`, `maps_url`. Postcard: `message`, `style` |
| timestamps, deleted\_at |  |  |

### visits

First visit per rider per region or waypoint. Drives inking in.

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| user\_id | uuid FK |  |
| visitable\_type, visitable\_id | morph | `region`, `waypoint` |
| method | varchar enum | `open`, `tap`, `manual`, `photo` |
| visited\_at | timestamptz |  |

Unique (user\_id, visitable\_type, visitable\_id). A waypoint visit also writes its region visit.

### check\_ins

Raw log of every app open, waypoint tap and manual mark. Feeds placement step 3 (timestamp between two check-ins).

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| user\_id | uuid FK |  |
| location | geography(Point, 4326), nullable |  |
| source | varchar enum | `open`, `tap`, `manual` |
| created\_at | timestamptz | No updated\_at |

### entry\_views

Which shared entries a rider has opened, for "new" markers.

| Column | Type | Notes |
| --- | --- | --- |
| user\_id | uuid FK | PK together with entry\_id |
| entry\_id | uuid FK |  |
| viewed\_at | timestamptz |  |

### entry\_reports

"Still there?" and inappropriate-content reports.

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| entry\_id | uuid FK |  |
| user\_id | uuid FK | Reporter |
| reason | varchar enum | `closed`, `changed`, `inappropriate`, `other` |
| note | text, nullable |  |
| resolved\_at | timestamptz, nullable |  |
| timestamps |  |  |

### consents

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| user\_id | uuid FK |  |
| document | varchar enum | `privacy`, `terms` |
| version | varchar |  |
| accepted\_at | timestamptz |  |

## Auth and system tables

### login\_tokens

Single-use magic links. A signed URL alone can't be made single-use, so the token is stored.

| Column | Type | Notes |
| --- | --- | --- |
| id | uuid PK |  |
| email | varchar | User may not exist yet |
| token\_hash | varchar unique | SHA-256 of the token in the link |
| kit\_code | varchar, nullable | Kit code scanned before login; no FK |
| expires\_at | timestamptz | \~15 minutes |
| used\_at | timestamptz, nullable |  |
| created\_at | timestamptz |  |

### Added by packages

- **spatie/laravel-permission:** `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`. Roles: `super-admin`, `admin`. Riders have no role. Morph key set to `model_uuid` (uuid) in config.
- **Laravel Sanctum:** `personal_access_tokens` with `uuidMorphs('tokenable')`.
- **Laravel:** `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`. The kit creates `password_reset_tokens` and it stays in place; nothing in this app uses it.

* **spatie/laravel-medialibrary:** `media` (above).
- **spatie/laravel-activitylog:** `activity_log` with `uuidMorphs('subject')` and `uuidMorphs('causer')`. History of moderation and admin changes (who approved what, when). Replaces a custom moderation log.

## Rules enforced in the app or database

| Rule | Where |
| --- | --- |
| Regions never overlap | App validation with PostGIS `ST_Overlaps` on save |
| A waypoint's location lies inside its region | App validation with `ST_Covers` |
| `entries.region_id` = the region covering `location` | Set on save with `ST_Covers` |
| A storybook node has a waypoint or a region, not both | DB `CHECK (waypoint_id IS NULL OR region_id IS NULL)` |
| A node's waypoint/region belongs to the same expedition | App validation (via `expedition_waypoint` / `expedition_region`) |
| A node's parent is in the same expedition | App validation |
| `local_voice` stories need `consent_at` | App validation |
| Tips need a category and location; postcards need a message | App validation per entry type |
| Tips and postcards are always shared and start as `pending` | App, on create |
| Shared entries show region only, never the exact location | API resources |
| A kit never has more riders than `max_riders` | App, on join |
| One visit per rider per region or waypoint | DB unique index |
| Tips past `expires_at` go back to the re-check queue | Scheduled job |

**Indexes beyond PKs and FKs:** GiST on all geography columns; `entries (type, status)`, `entries (entryable_type, entryable_id)`, `storybook_nodes (expedition_id, parent_id, sort_order)`, `check_ins (user_id, created_at)`.
