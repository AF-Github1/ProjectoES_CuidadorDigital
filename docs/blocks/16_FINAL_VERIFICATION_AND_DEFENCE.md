# BLOCK 16 — Final integration, verification and defence readiness

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 01–15. Covers: end-to-end regression check, MySQL parity, UI polish, Phase 2 deliverable readiness.

## Goal
Verify that all 15 blocks work together as a single cohesive local application on **both** SQLite (automated tests) and MySQL (XAMPP dev database), remove any temporary stubs/guards left from incremental building, and leave the project ready for the Phase 2 submission and individual defence.

## Required checks & fixes

### 1. Remove incremental scaffolds
- Inspect `resources/views/layouts/partials/` and `catalog/show.blade.php` for any leftover `Route::has(...) ? route(...) : '#'` placeholders or `#` links introduced during Blocks 08–09. Replace them with real `route(...)` calls now that every route exists, so broken route names fail loudly instead of silently linking to `#`.
- Run `php artisan route:list` and confirm:
  - Every web route under `/conta` has `not-admin` + `auth:client`.
  - Every rent/cart/checkout route has `not-admin` + `auth:client` + `can:rent`.
  - Every route under `/admin` has `not-client` + `auth:admin` + `can:admin.view` (plus stricter `can:` on mutations).
  - Every mutating API route under `/api/v1` has `auth:sanctum` and the right `can:` ability.

### 2. Visual & code hygiene
- Confirm the owner's visual identity has been applied in `resources/css/app.css` `@theme` (no leftover `{{...}}` placeholders in views or config, and `APP_NAME` is set in `.env` / `.env.example`).
- Verify no hard-coded hex colours exist in Blade views:
  `Select-String -Path resources\views\**\*.blade.php -Pattern '#[0-9a-fA-F]{6}'`
- Verify `npm run build` succeeds cleanly and assets load without console errors.
- Run `./vendor/bin/pint --test` (or `./vendor/bin/pint` to fix formatting) on `app/`, `database/`, `routes/`, `tests/`.

### 3. Database & seeder verification (both engines)
- **MySQL (dev):** `php artisan migrate:fresh --seed` succeeds cleanly, then `php artisan migrate:rollback` + `php artisan migrate --seed` also succeeds.
- **SQLite (tests):** `php artisan test` runs the entire suite (`Unit` + `Feature`) with 0 failures and 0 skipped tests.

### 4. End-to-end integration test (`tests/Feature/EndToEndJourneyTest.php`)
Write one comprehensive feature test covering the whole platform story in a single flow:
1. Guest browses `/` and `/equipamentos`, filters by dates/category/location, views equipment detail.
2. Guest registers as a new client, logs out, logs back in.
3. Client adds 2 units to cart, checks out with a new worksite, pays with the dummy form (`4242...`), and verifies availability is now blocked in the catalogue.
4. Client requests technical support (assigned to available technician, price 0).
5. Partial admin logs in, confirms they **cannot** access `/carrinho` (403), delivers the rental (`reserved` → `active`), and sees the action logged.
6. Client extends the active rental (pays delta), sees updated price/dates and updated dashboard stats (`DashboardStats`), then returns the rental (`active` → `returned`), freeing availability.
7. Full admin logs in, views the client on the admin dashboard, force-edits the rental with a reason, and verifies the diff and reason appear on `/admin/registo-acoes`.
8. Read-only admin logs in, views dashboards and audit log (200), and is blocked (403) on force-edit and inventory write routes.
9. API smoke check: client gets Sanctum token, lists own rentals, admin token gets 403 on `POST /api/v1/rentals`.

### 5. Manual browser walkthrough (local server)
Run `php artisan serve` (plus `npm run build` or `npm run dev`) and sanity-check on desktop (~1280 px) and mobile (~375 px):
- Home → Catalogue search → Detail → Register/Login (`cliente@demo.pt`) → Cart → Checkout → Prefilled dummy payment → Confirmation → Client dashboard (Chart.js usage line chart, rented equipment table, weekly/monthly/yearly averages) → Return / Extend / Support → Logout.
- Login as `admin@demo.pt` (full) → Admin dashboard (global charts + client list search) → Client detail → Force-edit rental → Inventory CRUD → Audit log → Logout.
- Login as `gestor@demo.pt` (partial) and `leitura@demo.pt` (read_only) → verify hidden buttons and 403 on direct forbidden URLs.

### 6. Update root `README.md` (optional, short)
Document setup steps (`composer install`, `npm install`, `npm run build`, `.env`, `php artisan migrate:fresh --seed`, `php artisan test`, demo credentials from `00_SHARED_CONTEXT.md` §9, and link to `docs/API.md`).

## Defence & Phase 2 PDF report notes (checklist for the team, not code)
- Update the Phase 2 PDF report with:
  - Schema evolution from Phase 1 (the Block 02 migrations and why each was added).
  - Design patterns implemented and exact file paths (MVC, State, Builder, Command, Facade, plus Factories/Seeders).
  - Multi-guard Laravel auth + Gates/Policies permission matrix.
  - RESTful API summary (from `docs/API.md`).
  - Individual contribution breakdown matching the 3-member resource split (e.g. Equipment / Rentals / Clients & Locations).

## Acceptance criteria
- `php artisan test` is 100% green (all Unit, Feature and EndToEnd tests).
- `php artisan migrate:fresh --seed` succeeds on MySQL.
- `npm run build` succeeds.
- Zero broken routes, zero placeholder `{{...}}` tokens, zero hard-coded hex colours in Blade.
