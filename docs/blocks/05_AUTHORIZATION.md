# BLOCK 05 — Authorization (Gates, Policies, permission profiles, "admin can't rent")

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 04. Covers: RF02, RF03, RF04 (clients see only their data), RNF04, owner directive 10.

## Goal
Centralise all access rules in Laravel Gates and Policies, so later blocks only call `can:` middleware, `$this->authorize()`/`Gate::authorize()` and `@can`.

## Permission matrix (source of truth)
| Ability | Guest | Client | Admin read_only | Admin partial | Admin full |
|---|---|---|---|---|---|
| Browse catalogue / equipment detail | ✔ | ✔ | ✔ | ✔ | ✔ |
| Use cart, checkout, pay, cancel own rental, extend, request support, return own | ✘ (redirect to login) | ✔ (own only) | ✘ 403 | ✘ 403 | ✘ 403 |
| View own rentals / dashboard | ✘ | ✔ own | — | — | — |
| `admin.view` (admin dashboard, lists, client detail, audit log) | ✘ | ✘ | ✔ | ✔ | ✔ |
| `admin.manage-inventory` (CRUD equipment, specs, categories, locations, technicians, status records) | ✘ | ✘ | ✘ | ✔ | ✔ |
| `admin.process-rentals` (register delivery, register return, approve/reject orders, assign technicians) | ✘ | ✘ | ✘ | ✔ | ✔ |
| `admin.force-edit-clients` (edit client profile, force-edit rental fields/status, cancel any rental) | ✘ | ✘ | ✘ | ✘ | ✔ |
| `admin.manage-admins` (create/edit/delete admins) | ✘ | ✘ | ✘ | ✘ | ✔ |

## Required changes

### Modify
- `app/Providers/AppServiceProvider.php` → `boot()`: define the Gates above. Each gate receives `$user` and must return `false` unless `$user instanceof Admin` with the right permission. Define a `rent` gate: `$user instanceof Client`.
- `routes/web.php`: wrap the admin group sub-sections with `can:admin.view` (whole admin area) and later sub-groups with `can:admin.manage-inventory` and similar. The client group already uses `auth:client`. Add `can:rent` to cart/checkout routes when they appear (Blocks 10–11). Document this in a comment at the top of `routes/web.php`.

### Create
- `app/Policies/RentalRecordPolicy.php`:
  - `view(Client|Admin $user, RentalRecord $r)`: client owns it, or the user is any admin.
  - `cancel`: owner client and state allows it, or a full admin.
  - `extend`, `requestSupport`, `return`: owner client only (admins return via `admin.process-rentals`).
  - `forceUpdate`: full admin only.
  - Register with `Gate::policy()`, or rely on auto-discovery (the model is `App\Models\RentalRecord`, the policy is `App\Policies\RentalRecordPolicy`, so auto-discovery works).
- `app/Policies/ClientPolicy.php`: `view` (self or any admin), `update` (self or full admin).
- `app/Http/Middleware/EnsureNotAdmin.php` (**required**, alias `not-admin` registered in `bootstrap/app.php`): if `auth('admin')->check()`, `abort(403, 'Contas de administração não podem efetuar alugueres.')`. Apply `not-admin` ahead of `auth:client` on both `/conta` and rent routes (`['not-admin', 'auth:client', 'can:rent']`), so an admin gets a direct 403 instead of being bounced through `/login`.
- `app/Http/Middleware/EnsureNotClient.php` (**required**, alias `not-client` registered in `bootstrap/app.php`): if `auth('client')->check()`, `abort(403, 'Acesso restrito a administradores.')`. Apply `not-client` ahead of `auth:admin` on the `/admin` group (`['not-client', 'auth:admin', 'can:admin.view']`), so guests redirect to `/login` while logged-in clients get a clean 403 instead of a double redirect. **Update Block 04's `AccessTest`** so client→`/admin` and admin→`/conta` assert 403 (while guest→either still asserts redirect to `/login`).
- `resources/views/errors/403.blade.php` and `404.blade.php`: simple pages extending the layout, pt-PT text, link back home.
- A Blade-level convention: buttons and links for abilities the user lacks are **hidden** (`@can`), and routes still enforce (403).

## Pitfall to respect
Gates resolve the user from the *current default guard*. Inside `auth:admin` routes this is the admin, because the middleware calls `shouldUse`. **On public routes** (catalogue), `@can('rent')` would check the client guard only, and that's the correct behaviour for "rent". For admin-only buttons on public pages, use `@if(auth('admin')->user()?->can('admin.manage-inventory'))`.

## Acceptance criteria
- Every route group has an explicit guard plus ability.
- Read-only admins can open every admin "view" page, but every POST/PUT/DELETE admin route returns 403 for them.
- A client trying to view another client's rental gets 403.

## Tests to write (`tests/Feature/Authorization/`)
- `GatesTest` (unit-like): matrix assertions with `Gate::forUser($x)->allows(...)` for client, each admin profile and null.
- `RentalRecordPolicyTest`: owner can view, other client can't, admin can view, only a full admin can `forceUpdate`.
- `AdminCannotRentTest`: the rent routes don't exist yet (Block 10), so register a test-only route inside the test (`Route::middleware(['web','not-admin','auth:client','can:rent'])->get('/_t', fn () => 'ok')`). Assert: admin gets 403 with the message, client gets 200, guest is redirected to login.
- Full suite green.

## Out of scope
The actual admin pages (Blocks 13–14).
