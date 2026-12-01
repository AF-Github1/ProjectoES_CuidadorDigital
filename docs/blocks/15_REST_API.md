# BLOCK 15 — RESTful API (CRUD) with Laravel Sanctum

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 05, 07, 14. Covers: RNF03, the brief's "API RESTful com operações CRUD", and "each member owns one resource end to end (DB → web → API)".

## Goal
A versioned JSON API (`/api/v1`) exposing CRUD for the main resources, authenticated with Sanctum personal access tokens. It reuses the same Policies/Gates, FormRequests (or API-specific ones) and the `Rentals::` facade. No business logic is duplicated.

## Current state
- There's no `routes/api.php`, and `bootstrap/app.php` registers only web and console routes.

## Required changes

### Setup
- `php artisan install:api` (installs `laravel/sanctum`, creates `routes/api.php` and the `personal_access_tokens` migration, and wires `bootstrap/app.php`). This needs network.
- `Client` and `Admin` models: `use Laravel\Sanctum\HasApiTokens;`. Tokens are polymorphic (`tokenable`), so both work.
- `config/sanctum.php`: `'guard' => ['client', 'admin']`.
- Exception rendering for `api/*` returns JSON (`$exceptions->shouldRenderJsonWhen(fn ($r) => $r->is('api/*'))`). The Block 06 domain exceptions return 422 JSON.

### Endpoints (`routes/api.php`, prefix `v1`, name `api.`)
| Method & path | Auth | Purpose |
|---|---|---|
| `POST /auth/login` | public, throttled | email + password + device_name. Tries client then admin (`Hash::check`). Returns `{token, type: "client"\|"admin", user}` |
| `POST /auth/logout` | sanctum | Revoke the current token |
| `GET /auth/me` | sanctum | Current user + type |
| `apiResource equipment` (key `pin`) | index/show public. store/update/destroy: admin + `admin.manage-inventory` | Filters on index use `EquipmentSearchBuilder` (`q, category, location, from, until`) |
| `apiResource categories`, `specifications`, `locations` (warehouses), `technicians` | same rule as equipment (technicians: sanctum admin only for index too) | |
| `apiResource status-records` | admin; write = manage-inventory | |
| `GET /rentals` | sanctum | Client: own rentals. Admin: all (filters) |
| `POST /rentals` | client only (`rent` gate; admin token gets 403) | Body: pins[], from, until, id_location? → `Rentals::create` → 201 |
| `GET /rentals/{rental}` | policy view | |
| `PUT/PATCH /rentals/{rental}` | full admin → `Rentals::forceUpdate` (reason required) | |
| `DELETE /rentals/{rental}` | owner client or full admin → `Rentals::cancel` (soft: status cancelled, 200) | |
| `POST /rentals/{rental}/pay` | owner client, dummy card fields → `Rentals::pay` | |
| `POST /rentals/{rental}/return`, `/extend`, `/support` | as in the web policies (`/support` accepts `support_type`, `description`, `technicians_requested`) | |
| `apiResource clients` | admin. update/destroy: full | Destroy is blocked if the client has non-terminal rentals |

- API Resources (`app/Http/Resources/*Resource.php`) for every model, with consistent snake_case fields, nested `specification`/`category`/`location` when loaded, dates in ISO-8601, money as numbers, rental `status` + `status_label`. Never expose password, remember_token or the full card number.
- Pagination: standard Laravel resource collections (`data`, `links`, `meta`).
- Write actions by admins are logged exactly as on the web (same commands / `AdminActionLogger`).
- Add a short `docs/API.md` in the Laravel root listing endpoints, auth and example `curl` calls (the report needs it).

## Suggested ownership (for the report/defence: each member owns one resource end to end)
- None. Its all done by one person in this case. There are no additional group members

## Acceptance criteria
- Every endpoint returns correct status codes: 200/201 on success, 401 unauthenticated, 403 forbidden, 404 not found, 422 validation/domain error.
- Full suite green.

## Tests to write (`tests/Feature/Api/`)
- `ApiAuthTest`: client and admin get tokens. Wrong credentials give 422. `me` returns the type. Logout revokes the token (the next call gets 401).
- `EquipmentApiTest`: public index with filters and show. Partial admin store/update/destroy (logged). Read-only admin gets 403. Client gets 403. Validation 422.
- `CategoryApiTest`, `SpecificationApiTest`, `LocationApiTest`: CRUD happy path + 403 per role (use `Sanctum::actingAs($user)`).
- `RentalApiTest`: client creates (201, pending_payment), pays (reserved), lists only own, can't see others (403), cancels. Admin token gets 403 on create. Full admin force-updates. Unavailable gives 422.
- `ClientApiTest`: admin lists. Full updates. Partial gets 403 on update.
- JSON structure assertions (`assertJsonStructure`) for one resource of each type. `assertJsonMissing(['password'])`.
- Full suite green.

## Out of scope
SPA/front-end consumption of the API, and OAuth.
