# Jalan Tikus API: Claude Code rules

## Endpoint shape (VO D27)

Every endpoint, no exceptions for simple resources:
1. DTO: `Dto::fromRequest($request)` validates (rules live only in the DTO)
2. Action (write) or Query (read)
3. Resource (response shape)

## Action contract (VO D28)

- One public method: `handle(Dto $dto, User $actor)`.
- `handle()` and everything it calls know nothing about HTTP: no `Request`, no response, no session, no `Auth` facade.
- Authorization: the first line of `handle()` is the policy check, `Gate::forUser($actor)->authorize(...)`.
- Writes run inside `$this->transact(...)` (BaseAction), never in a method that wraps `handle()`.
- Jobs, commands and listeners call the same `handle()`.
- Do NOT add `lorisleiva/laravel-actions` or `AsAction` (D28).

## Query contract

- Reads used by controllers. One public method, taking `User $actor` (or `?User $actor` for public reads) first.
- Authorization is the first line, like Actions: `Gate::forUser($actor)->authorize('viewAny', Model::class)`.
- Exception: a Query that reads only the authenticated actor's own data (for example `MeQuery`) needs no policy check.
- No HTTP, no writes.

## DTO contract (VO)

- One readonly DTO per input, extending `Shared\DataTransferObjects\BaseData`.
- `rules()` is the only place field rules exist. No FormRequests, no `validate()` in controllers or Actions.
- `fromRequest()` (HTTP), `fromArray()` (jobs, imports), `validateSubset()` (PATCH).
- Override `fromArray()` when you need enum casts, int casts or defaults (BC ServiceData).
- Property names are snake_case, equal to the request keys, so the default `fromArray()` works.

## Controller contract (VO)

- One controller per resource, CRUD methods. Routes point at controller methods.
- Every method: DTO, one Action or Query, return a Resource. Inject Actions; never `new FooAction()`.
- Zero Eloquent, zero `DB::`, zero validation, zero role checks, zero `abort_if` (BC).

## Jalan Tikus rules

- Auth: Sanctum device tokens.
- Rider content is private by default: reachable only by its owner unless that item has an explicit share. Shared items never expose an exact location. Test this for every endpoint that returns rider content or locations.
- Waypoints have a recommended order, there is no fixed route.
- Filament may write pure content models directly. Anything with business rules (moderation, kit codes, rider-created items) goes through an Action.
- Schema follows the Database schema doc. Schema changes are Reinder's decision.
- Media through Reinder's Media package on spatie/laravel-medialibrary (media id is the one non-UUID key).
- Every Resource has a hand-written TypeScript type in `pwa/src/domains/<domain>/types/`, one file per Resource, pinned by a Pest shape test.

## Common mistakes (BC)

- Never `int $id` at public boundaries: accept a model or a `string` uuid.
- No implicit nullable parameters: `?string $x = null`. `declare(strict_types=1)` in every file.
- Never import domain classes in migrations.
- New migrations: `make:migration ... --path=app/Domains/<Domain>/Database/Migrations` (normal timestamp). Order is by file name across all domains; a foreign key needs a later timestamp than its target table.
- Never import models from another domain in actions, resources or traits for writes; call that domain's Action or dispatch an event.
- `DB::table()` morph queries use the morph alias, never `Model::class`.
- Never pass a JsonResource directly to `Inertia::render()`: use `->resolve()` (inertia variant).
- Dates: `BaseModel` stores datetimes in UTC. Naive strings still need `Carbon::parse($str, 'Asia/Makassar')->utc()`.
- Images: always pass the collection name to `getPrimaryImageUrl()` and `getMedia()`.
- Translatable fields in Resources: resolved string plus `<field>_translations` map.

## Before reporting a task done

1. `ddev exec -d /var/www/html/api composer check` (Pint, Larastan, composer audit).
2. Run the test files you touched; ask Reinder to run the full suite before committing PHP changes.
3. Every Resource change updates its TypeScript type (`pwa/src/domains/<domain>/types/`) in the same commit (pwa variant).
