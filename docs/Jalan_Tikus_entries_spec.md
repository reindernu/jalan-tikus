# Jalan Tikus: Entries spec (postcards, tips, own notes; regions dropped)

Approved 22 Dec 2026 · @Reinder

Status: approved design, not built. The repo docs (Technical plan, Database schema, build plan, overview) were updated to match on 22 Dec 2026 in the commit "docs: drop regions, entries spec". Where anything differs, this spec wins.

Verified by Claude Code report (22 Dec 2026): nothing of regions, visits, check_ins, entries or the Media package is built. Regions exist only in docs and design mockups.

## Decisions

- Regions are dropped completely: no region polygons, no inking in, no `visits`. The paper map may still show drawn regions and stamps as a purely physical feature.
- Postcard and tip are separate entry types in `entries`, with one shared add flow.
- An entry with no radius is always shown. With a radius it is shown when the rider is within that radius.
- All approved entries of an expedition are cached on the device; the radius check runs on the device, so it works offline. Postcard positions are cached too (accepted: small risk). The privacy statement must not promise that exact positions are never on the device.
- The app never shows a postcard's position. Tips show "open in Google Maps", not a pin on the map. The map shows waypoints only (plus the rider's own items).
- Voice memos and the existing `photo` and `voice` entry types are not touched by this spec: they stay as private own items. Voice memos cannot be shared as postcards.

## Rules by type

| | Note (own) | Postcard | Tip |
|---|---|---|---|
| Visibility | private | shared after approval | shared after approval |
| Pictures | 0-5 | exactly 1, required | 0-5, optional |
| Message | text | text, no business names | text, business names allowed |
| Name (`title`) | no | no | optional; helper text: name of the warung, place to stay or viewpoint |
| Category | no | no | required: eat, stay, view, walk, other |
| Position | optional | required | required |
| Radius (`meta.radius_m`) | n/a | default 1.5 km (guess, tune on the scouting ride) | default per category: stay empty (always shown), others 1.5 km (guess) |
| Shown to riders | own list | inside the radius: picture and message, no map button | tip list, with "open in Google Maps" |
| Freshness | no | none | last checked, expiry after 1 year, "still there?" |

## Add flow (pwa/)

1. Choose postcard or tip.
2. Pictures from camera or gallery, resized on the phone.
3. Message; for a tip also an optional name and the required category.
4. Position: EXIF prefilled and confirmed on a map; otherwise a pasted Google Maps link or a tap on the map.
5. Submit (pending) or Save private (draft).

Draft = private. Submit = shared + pending. A shared entry needs a position; a private note may go without. If an author edits an approved entry it goes back to pending.

## Showing entries

- The API returns all approved entries of the expedition with coordinates; the device caches them and filters by radius.
- Tip button: `meta.maps_url` if the rider pasted a link, otherwise a link built from the coordinates (exact URL format to verify before building).
- Location denied: entries with a radius stay hidden; the app says "Turn on location to see tips and postcards near you. Stays are always shown." and offers a retry.
- Volume: fine for the pilot. Revisit if postcards pile up (not verified).

## Moderation (Filament)

Queue of pending postcards and tips. Reinder sees the position, checks it is a public place and not a private home, may lightly edit the message, sets or overrides the radius, then approves or rejects. The cap of 2-3 per category is an editorial choice, not enforced in code. Check an existing Filament map package before custom code (unverified which).

## Schema

No new tables. Radius and `maps_url` in `meta`; name in `entries.title` (nullable); pictures in a media collection (tips max 5, postcard exactly 1). Remove: `regions`, `expedition_region`, `visits`, and `region_id` on `entries`, `waypoints`, `storybook_nodes`. Keep `check_ins` (photo placement).

## Tests (basic)

- A private entry is never returned to another rider.
- A pending or rejected entry is never returned.
- A tip with 6 pictures, and a postcard with 0 or 2 pictures, are rejected.
- A postcard shows no position or map button in the app.

## Docs updated 22 Dec 2026

Schema doc (removals above); Technical plan (map layers, inking in, Postcards and tips, data model rows Region, RegionVisit, Tip, TipReport, offline cache by expedition bounds, Actions list without RecordVisit); build plan (step 2 without regions and GeoJSON import, step 3 without polygons, step 5 becomes check-ins and offline cache, steps 7 and 8 rewritten); overview (map section, treasures, new decisions-log entry superseding "Map look"); design mockups mention regions (content unverified).
