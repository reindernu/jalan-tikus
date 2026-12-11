# pwa/: frontend rules

Source: VillaOps pwa/CLAUDE.md, without the VillaOps inventory.

Quasar 2, TypeScript (strict), Composition API with `<script setup>`, PWA mode (GenerateSW). The app reaches the server only through `/api/v1`.

## Architecture

- Only the typed client in `src/boot/api.ts` (`request<T>`) uses `fetch`. No raw fetch anywhere else.
- Server data goes through query hooks in `src/domains/<domain>/queries.ts` (TanStack Vue Query).
- Pages never call the API directly and hold no business rules.
- Token and last user live in IndexedDB (`src/platform/storage.ts`, idb-keyval), never in localStorage or cookies.

## Where to find what

| What | Where |
| --- | --- |
| Domain code | `src/domains/<domain>/` (`api.ts`, `queries.ts`, `routes.ts`, `store.ts`, `types/`, `pages/`) |
| Shared components | `src/components/` |
| Shared behaviour | `src/composables/` |
| App-wide state | `src/stores/` (Pinia) |
| Colors | `src/css/quasar.variables.scss` |
| Texts | `src/i18n/en.json`, `src/i18n/id.json` |

## UI rules

- Forms open in dialogs. Every confirmation uses one shared ConfirmDialog via `$q.dialog`.
- No horizontal scrolling at 390px. Phone first.
- No hard-coded colors outside `quasar.variables.scss`. Status is never shown by color alone.

## Code rules

- No `any`. Every API response has a type in `types/` that mirrors its Resource; both change in the same commit.
- All UI strings go through vue-i18n; no hard-coded English in templates.
- Keep it Capacitor-ready: no browser-only API without a check.

## Before reporting a task done

`ddev exec -d /var/www/html/pwa npm run check` (ESLint, Stylelint, Prettier, vue-tsc, Vitest), then `npm run build`.
