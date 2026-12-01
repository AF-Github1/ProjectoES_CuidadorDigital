# Actionable Build Plan — Master Playbook

This directory (`docs/blocks/`) splits the Phase 2 build into **16 self-contained execution blocks** designed to be fed one at a time into a fresh instance of the model, preventing context rot while keeping every block aligned with the Phase 1 codebase, the 2 project PDFs, and all owner directives.

---

## 1. How to execute each block (anti-context-rot workflow)

Start a **new conversation** for each block (or at most 2 closely related small blocks) and paste this exact prompt:

```text
Read `docs/blocks/00_SHARED_CONTEXT.md` and `docs/blocks/00_SHARED_CONTEXT.md` in full, and treat them as your complete specification.
Inspect only the existing files touched by this block (do not scan unrelated files or vendor packages).
Implement everything required by the block, write all specified tests, and run `php artisan test` from `ProjectoProgramacaoWeb/` until the ENTIRE test suite (including all tests from previous blocks) is 100% green.
At the end, give a concise handoff summary: files created/modified/deleted, test results, and any deviations or notes for the next block.
```

> **Before running Block 08 (`08_DESIGN_SYSTEM_LAYOUT.md`):** fill in the `VISUAL IDENTITY` section at the top of `08_DESIGN_SYSTEM_LAYOUT.md` (brand name, logo, palette hex values, fonts, mood, corner radius) so the Tailwind `@theme` tokens are generated directly from your brand.

---

## 2. Execution order & dependency map

Run sequentially (`01 → 16`), or split parallel branches across the 3 group members once the shared foundations land:

| # | Block file | Depends on | Scope |
|---|---|---|---|
| **00** | [`00_SHARED_CONTEXT.md`](00_SHARED_CONTEXT.md) | — | Always loaded first. Env, DB table map, conventions, pattern map, testing rules. |
| **01** | [`01_FOUNDATION.md`](01_FOUNDATION.md) | — | `composer/npm install`, `.env` (MySQL), session/cache/queue tables, pt-PT lang, cleanup of stray/duplicate files. |
| **02** | [`02_SCHEMA_EVOLUTION.md`](02_SCHEMA_EVOLUTION.md) | 01 | Additive migrations closing Phase 1 schema gaps (`remember_token`, `technician.name`, nullable `location.id_technician` + `id_user`, `rental_record.id_location`, `order` fields + `order_technician`, `payment`, `action_date` datetime). |
| **03** | [`03_MODELS_FACTORIES_SEEDERS.md`](03_MODELS_FACTORIES_SEEDERS.md) | 01, 02 | All 13 Eloquent models + explicit custom-PK relationships, enums, factories with states, realistic 14-month demo seeder. |
| **04** | [`04_AUTHENTICATION.md`](04_AUTHENTICATION.md) | 01–03 | Multi-guard Laravel auth (`client` + `admin`), register, single login form, logout, throttling, session regeneration. |
| **05** | [`05_AUTHORIZATION.md`](05_AUTHORIZATION.md) | 04 | Gates, Policies, `full`/`partial`/`read_only` matrix, `not-admin` & `not-client` middleware ("admin can't rent"), 403/404 views. |
| **06** | [`06_DOMAIN_STATE_PRICING_AVAILABILITY.md`](06_DOMAIN_STATE_PRICING_AVAILABILITY.md) | 03 | **State pattern** (`RentalState`), `PricingCalculator` (discounts + Haversine delivery), `AvailabilityService`, domain exceptions. |
| **07** | [`07_DOMAIN_BUILDER_COMMAND_FACADE.md`](07_DOMAIN_BUILDER_COMMAND_FACADE.md) | 06 | **Builder** (`RentalBuilder`, `EquipmentSearchBuilder`), **Command** + `CommandInvoker` (transactions + audit log), **Facade** (`Rentals::`). |
| **08** | [`08_DESIGN_SYSTEM_LAYOUT.md`](08_DESIGN_SYSTEM_LAYOUT.md) | 04, 05 | Tailwind v4 `@theme` tokens (visual identity injected here), United Rentals page structure, Blade components, home page, admin sub-nav. |
| **09** | [`09_CATALOG.md`](09_CATALOG.md) | 06, 07, 08 | Public catalogue, filter sidebar (keyword, category, location, dates), equipment detail + availability check + admin history view. |
| **10** | [`10_CART_CHECKOUT_PAYMENT.md`](10_CART_CHECKOUT_PAYMENT.md) | 07, 08, 09 | Cart, worksites CRUD, checkout + dynamic quote, **prefilled dummy payment form** (validated), confirmation, my rentals & cancel. |
| **11** | [`11_RETURN_EXTENSION_SUPPORT.md`](11_RETURN_EXTENSION_SUPPORT.md) | 10 | Client return registration, rental extension (re-validated + delta payment), technical support request (1–3 nearest technicians, price €0). |
| **12** | [`12_CLIENT_DASHBOARD.md`](12_CLIENT_DASHBOARD.md) | 10, 11 | `DashboardStats` service, Chart.js usage-over-time line chart, rented equipment list, weekly/monthly/yearly average spend, client profile edit. |
| **13** | [`13_ADMIN_OPERATIONS.md`](13_ADMIN_OPERATIONS.md) | 05, 07, 12 | Admin dashboard (global charts + **searchable client list**), per-client analytics view, **force-edit client & rental**, deliver/return/orders, `rentals:activate-due` command. |
| **14** | [`14_ADMIN_MANAGEMENT_CRUD.md`](14_ADMIN_MANAGEMENT_CRUD.md) | 05, 07, 08, 13 | Inventory CRUD (Equipment, Specification, Category, Location, Technician, StatusRecord), Admin users CRUD, Audit log viewer. |
| **15** | [`15_REST_API.md`](15_REST_API.md) | 05, 07, 14 | Laravel Sanctum multi-model auth, `/api/v1` CRUD & rental lifecycle endpoints, API Resources, `docs/API.md`. |
| **16** | [`16_FINAL_VERIFICATION_AND_DEFENCE.md`](16_FINAL_VERIFICATION_AND_DEFENCE.md) | 01–15 | Remove temporary route guards, E2E journey test, MySQL + SQLite parity, Vite build, Pint, manual walkthrough & defence checklist. |

**Parallelization opportunities** (optional, if working with the 3-person group):
- After Block 03: **Branch A** (`04 → 05 → 08`) and **Branch B** (`06 → 07`) are independent.
- After Block 11: **12** (client dashboard) can be tested in parallel with starting **14** (inventory CRUD), and **15** (API) only depends on `05`, `07`, and `14`'s policies/patterns.

---

## 3. Existing codebase components that must be changed

Summary of every existing item in `ProjectoProgramacaoWeb/` that the blocks modify, populate, or delete:

| Existing file(s) | Action | Block | Reason |
|---|---|---|---|
| `ProjectoProgramacaoWeb/laravel` | **Delete** | 01 | Accidental 128 KB SQLite file committed to repo. |
| `app/Models/{Equipamento,EquipamentoPedido,HistoricoAcaoAdmin,Local,Registo,Utilizador}.php` | **Delete** | 01 | Empty duplicate Portuguese models with no matching tables. |
| `app/Models/User.php`, `database/factories/UserFactory.php` | **Delete** | 01 | Default Laravel `users` table was removed in Phase 1; auth uses `Client` and `Admin`. |
| `database/migrations/2026_11_03_*.php` (12 files) | **Keep untouched** | 01–02 | Phase 1 deliverable; all schema fixes are added as new migrations in Block 02. |
| `.env.example`, `config/app.php` | **Modify** | 01 | Switch dev DB to MySQL, set `Atlantic/Azores` timezone and `pt` / `pt_PT` locales. |
| `app/Models/{Admin,AdminActionHistory,Category,Client,Equipment,EquipmentOrder,Location,Order,RentalRecord,Specification,StatusRecord,Technician}.php` | **Populate** | 03 (04, 15) | Currently empty classes (`Admin` even lacks `HasFactory`). Add `$table`, `$primaryKey`, `$timestamps`, casts, relationships, `Authenticatable` (04), `HasApiTokens` (15). |
| `database/factories/*Factory.php` (12 files) | **Populate** | 03 | Currently empty `definition()` arrays. |
| `database/seeders/*Seeder.php` (13 files) | **Populate** | 01, 03 | Currently empty (`DatabaseSeeder` references deleted `User`). Populate 14-month realistic demo data + fixed accounts. |
| `config/auth.php`, `bootstrap/app.php` | **Modify** | 04, 05, 06, 15 | Multi-guard auth (`client`/`admin`), redirect rules, `not-admin`/`not-client` middleware, exception rendering, `routes/api.php`. |
| `app/Providers/AppServiceProvider.php` | **Modify** | 05, 07, 08 | Register Gates, `RentalManager`/`CommandInvoker` singletons, and `NavigationComposer`. |
| `resources/css/app.css`, `resources/js/app.js`, `vite.config.js` | **Modify** | 08, 12 | `@theme` visual identity tokens, Alpine.js/minimal UI scripts, Chart.js loader. |
| `resources/views/welcome.blade.php`, `routes/web.php` | **Replace** | 04, 08–14 | Default 82 KB Laravel welcome page replaced by real home page & full route groups. |
| `tests/Feature/ExampleTest.php` | **Modify** | 01, 08 | Add `RefreshDatabase`, then evolve into `HomePageTest`. |

---

## 4. Requirements traceability matrix

### A. Report 1 Functional & Non-Functional Requirements

| ID | Requirement summary | Blocks | Verified by tests |
|---|---|---|---|
| **RF01** | Register, login, logout (Clients & Admins) | 02, 04, 14 | `RegistrationTest`, `LoginTest`, `LogoutTest`, `AdminUserTest` |
| **RF02** | Permission-based access control on all actions/routes | 05, 09–15 | `GatesTest`, `RentalRecordPolicyTest`, `AccessTest`, `AdminCannotRentTest` + per-feature 403 tests |
| **RF03** | Admin permission profiles (`full`, `partial`, `read_only`) | 03, 05, 13, 14 | `GatesTest`, `AdminDashboardTest`, `AdminClientTest`, `AdminRentalTest`, `AdminUserTest` |
| **RF04** | Equipment status & usage history (own for clients, global for admins) | 06, 09, 10, 12, 13, 14 | `AvailabilityServiceTest`, `EquipmentShowTest`, `ClientRentalsTest`, `AdminClientTest` |
| **RF05** | Catalogue search & filter by period, category, location | 06, 07, 09 | `EquipmentSearchBuilderTest`, `CatalogIndexTest` |
| **RF06** | Rental submission (1+ equipment, date range, destination) | 02, 07, 10 | `RentalBuilderTest`, `CartTest`, `CheckoutTest` |
| **RF07** | Payment & reservation blocking for other users | 02, 06, 07, 10 | `AvailabilityServiceTest`, `PayRentalCommandTest`, `PaymentTest` |
| **RF08** | Register actual return date & free equipment | 06, 07, 11, 13 | `ReturnTest`, `AdminRentalTest` |
| **RF09** | Extend active rental (availability validation + price update) | 02, 06, 07, 11 | `PricingCalculatorTest`, `ExtensionTest` |
| **RF10** | Request technical support (assign 1+ technicians, included in contract) | 02, 07, 11, 13 | `SupportRequestTest`, `AdminOrderTest` |
| **RF11** | Client personal dashboard (status, reservations, history, analytics) | 12 | `DashboardStatsTest`, `Client/DashboardTest` |
| **RF12** | Admin dashboard (global stats + specific client reservations/history) | 12, 13 | `DashboardStatsTest`, `AdminDashboardTest`, `AdminClientTest` |
| **RF13** | Log all admin actions (admin id, description, timestamp) | 02, 07, 13, 14 | `CommandInvokerTest`, `AdminRentalTest`, `AdminClientTest`, `ActionHistoryTest` |
| **RNF01** | PHP/Laravel + Eloquent ORM + Design Patterns | 03, 06, 07 | `RelationshipsTest`, `RentalStateTest`, `RentalBuilderTest`, `Commands/*Test`, `RentalManagerTest` |
| **RNF02** | SQL DB via Migrations + Factories & Seeders | 01, 02, 03 | `MigrationsTest`, `FactoriesTest`, `SeederTest` |
| **RNF03** | RESTful API with CRUD over resources | 15 | `ApiAuthTest`, `EquipmentApiTest`, `Category/Spec/LocationApiTest`, `RentalApiTest`, `ClientApiTest` |
| **RNF04** | Cryptographic password hashing + route permission checks | 03, 04, 05, 15 | `RegistrationTest` (`Hash::check`), `GatesTest`, per-route 403/401 tests |
| **RNF05** | Responsive Laravel Blade + TailwindCSS UI | 08–14, 16 | `HomePageTest`, `NavigationTest`, `ErrorPagesTest`, manual responsive check |

### B. Owner Directives

| Directive | How it is addressed | Block(s) |
|---|---|---|
| TailwindCSS UI | Tailwind v4 via `@tailwindcss/vite` + `@theme` tokens + Blade components | 08–14 |
| United Rentals structure, own visual identity later | Structure mirrored (utility bar, search header, category nav, hero search, filter sidebar, product rent panel, cart→checkout, dashboard); visual tokens isolated in `@theme` with placeholder brief in Block 08 | 08, 09, 10, 16 |
| Command, Builder, Facade, State, MVC patterns | MVC (controllers/models/views), State (`app/States/Rental`), Builder (`RentalBuilder`, `EquipmentSearchBuilder`), Command (`app/Commands` + `CommandInvoker`), Facade (`Rentals::` → `RentalManager`) | 06, 07, 08–15 |
| Factories for generating data | All 13 models have realistic `pt_PT` factories with states + 14-month seeder | 03 |
| Laravel-specific auth functions | Multi-guard `Auth::attempt/login/logout`, `Authenticatable`, `hashed` cast, session regenerate/invalidate, `RateLimiter`, `auth`/`guest`/`can` middleware, Gates & Policies, Sanctum | 04, 05, 15 |
| Full working local site (every action has its inverse) | Login↔Logout, Register, Cart Add↔Remove/Clear, Rent↔Cancel/Return, Extend, Support↔Resolve, CRUD Create↔Edit↔Delete | 04, 10, 11, 13, 14 |
| Test every component (happy path, access, full-suite regression) | Dedicated test list in every block; every block ends with full `php artisan test` green + E2E test in Block 16 | 01–16 |
| Skip super-rare production edge cases | Explicitly scoped out (no password reset emails, no real payment gateway, no file uploads, no race-condition locking, no OAuth) | 00, 04, 08, 10, 15 |
| Dashboard graphs & metrics (line graph usage over time, rented equipment list, weekly/monthly/yearly average spend) | **Chart.js** (npm) + `DashboardStats` service passing JSON to `x-chart` | 12, 13 |
| Shared frontend; admin sees extra pages but cannot rent | Single layout with `@can` admin sub-nav; cart/rent UI hidden for admins; `not-admin` + `can:rent` enforces 403 on web & API | 05, 08, 09, 10, 15 |
| Admin can force-edit client instances + client list on admin dashboard | Searchable client list widget on admin dashboard; `Admin/ClientController@edit/update` and `Admin/RentalController@edit/update` (`ForceUpdateRentalCommand`, logged with reason) | 07, 13 |
| Prefilled dummy payment form, clearly labelled, still validated | `x-dummy-data-notice` banner + prefilled `payments/_dummy-card-fields.blade.php` (`4242...`), validated via `PaymentRequest`, only `last4` saved | 10, 11 |

---

## 5. Pre-execution checklist for the owner

1. **Start XAMPP MySQL** before running Block 01 so `aluguer_equipamentos` can be created and verified alongside SQLite tests (if MySQL isn't running, Block 01 still proceeds with SQLite tests).
2. **Prepare your Visual Identity brief** before running Block 08 (brand name, logo/SVG, hex palette, font choice, mood, corner radius) and paste it into the `VISUAL IDENTITY` box in [`08_DESIGN_SYSTEM_LAYOUT.md`](08_DESIGN_SYSTEM_LAYOUT.md).
3. **Confirm the 3-member resource split** (suggested in Block 15: Member A = Equipment/Spec/Category, Member B = Rentals/Payments/Orders, Member C = Clients/Locations/Dashboards/Admins) for GitHub Kanban tracking and the final individual defence.
