# 00 — SHARED CONTEXT (paste above every block)

You are implementing one block of a university Laravel project. This file is the shared context. The block that follows it is your only task. Do not do work from other blocks.

## 1. Project

- **Name:** Plataforma Web em Laravel para aluguer de equipamento e veículos de construção (Grupo 3, Programação Web 2026/27, Universidade dos Açores).
- **Phase 2 deliverable (from the brief):** business layer, Eloquent models, web interface, test data through Factories and Seeders, a RESTful API with CRUD, and a responsive UI with TailwindCSS. Each of the 3 group members must own at least one resource end to end (DB → web UI → API CRUD).
- **What it does:** clients browse a catalogue of construction equipment, rent one or more units for a period, pay (dummy payment), extend rentals, ask for technical support, and return equipment. Admins manage the platform, see global stats, see the client list and can force-edit a client's data. It runs locally but must behave like a full working site: every flow has its inverse (login/logout, create/cancel, rent/return).

## 2. Paths and environment (verified)

- Repo root: `c:\Users\Antonio\Desktop\ProjectoProgramacaoWeb`
- **Laravel app root (run every artisan/composer/npm command from here):** `c:\Users\Antonio\Desktop\ProjectoProgramacaoWeb\ProjectoProgramacaoWeb`
- OS is Windows and the shell is PowerShell. PHP is 8.2.12 (XAMPP, `C:\xampp\php`), Composer is 2.10, Node is v24. XAMPP MySQL is at `C:\xampp\mysql\bin\mysql.exe`.
- Laravel ^12, PHPUnit ^11.5. Tailwind v4 is already wired through `@tailwindcss/vite` in `vite.config.js`, with `resources/css/app.css` using `@import 'tailwindcss'` and an `@theme` block.
- PHP extensions: `pdo_mysql` and `pdo_sqlite` are present. **`intl` is NOT installed**, so never use `Illuminate\Support\Number::currency/format/percentage` or `NumberFormatter`. Use `number_format($v, 2, ',', '.') . ' €'`, ideally behind a Blade helper or component. `zip` is also missing; Composer still works.
- Dev DB: MySQL (the brief requires MySQL). Test DB: SQLite `:memory:`, already configured in `phpunit.xml`. Every migration must run on both.

## 3. Current database (Phase 1, all tables exist as migrations)

All tables use **singular names, custom primary keys and no timestamps**.

| Table | PK | Columns / FKs |
|---|---|---|
| `technician` | `id_technician` (auto) | `status` int |
| `category` | `id_category` (auto) | `name`, `description?` |
| `location` | `id_location` (auto) | `address`, `name?`, `type`, `postal_code?`, `latitude`, `longitude` (decimal 10,7), `id_technician` → technician (NOT NULL today) |
| `specification` | `cat_code` (int, **not auto-increment**) | `name`, `weight`, `consumption_type`, `description?`, `brand`, `dimension`, `time_price` decimal |
| `equipment` | `pin` (int, **not auto-increment**) | `cat_code` → specification, `id_location` → location, `id_category` → category, `acquired_date`, `description?` |
| `status_record` | `id_status_record` | `pin` → equipment, `status`, `start_date` datetime, `end_date?`, `reason?` (unavailability periods: maintenance, breakdown…) |
| `client` | `id_user` | `name`, `email` unique, `password`, `phone`, `address?` |
| `rental_record` | `id_record` | `id_user` → client, `order_status`, `rental_date`, `return_date?`, `max_return_date`, `price?`, `description?` |
| `equipment_order` | `id_order` | `pin` → equipment, `id_record` → rental_record (**pivot: rental ↔ equipment**) |
| `order` | `id` | `user` → client.id_user, `technician?` → technician, `price`, `id_record` → rental_record (the report's "Pedido": support or extension requests) |
| `admin` | `id_admin` | `name`, `email` unique, `password`, `permission` |
| `admin_action_history` | `id_action` | `id_admin` → admin, `description`, `action_date` |

`order` is an SQL reserved word. Eloquent quotes it, but always use the model or `DB::table('order')` and never raw SQL.

## 4. Requirements from the Phase 1 report (must all be satisfied by the end)

- **RF01:** register, login and logout for Clients and Admins (admins are created by a full admin).
- **RF02:** every action and route is restricted by permissions.
- **RF03:** admin permission profiles: `full`, `partial`, `read_only`.
- **RF04:** clients and admins see equipment status and usage history. Clients see only their own data.
- **RF05:** search the catalogue and filter by period (availability), type (category) and location.
- **RF06:** a client creates a rental with one or more equipment units, between a rental date and a max return date.
- **RF07:** payment. After payment the equipment is reserved for that period and blocked for others.
- **RF08:** register the actual return date. This updates the status and frees the equipment.
- **RF09:** a client extends an active rental, subject to availability, and the price is updated.
- **RF10:** a client requests technical support and the system assigns one or more technicians. The price is included in the contract.
- **RF11:** client dashboard showing current rentals, reservations and usage history.
- **RF12:** admin dashboard with global stats, plus the reservations and history of specific clients.
- **RF13:** every admin action is logged with the admin id, a description and a date.
- **RNF01:** Laravel and Eloquent plus design patterns. **RNF02:** migrations, factories and seeders. **RNF03:** REST API. **RNF04:** hashed passwords and permission checks on every route. **RNF05:** responsive Blade + TailwindCSS.

## 5. Owner directives (binding)

1. Use **TailwindCSS** for the UI (v4, already installed).
2. Page *structure* follows United Rentals (utility bar, header with search, category nav, hero search, catalogue with filter sidebar, product page with a rent panel, cart → checkout, account dashboard). The *styling* must NOT copy United Rentals. The visual identity (brand name, palette, fonts, logo) will be given when the UI is built. Until then, use the design tokens in `resources/css/app.css` (`@theme`) and never hard-code brand colours in views.
3. Implement these design patterns: **Command, Builder, Facade, State, MVC** (see §7).
4. Implement **Eloquent Factories** to generate data for every model.
5. Use **Laravel's own auth features**: guards, `Auth::attempt`, `Auth::logout`, session regenerate/invalidate, `Hash`, the `hashed` cast, the `auth`/`guest` middleware, Gates/Policies, `can` middleware and `@can`.
6. It must behave like a **full working site**. Every action has its counterpart (login ↔ logout, add to cart ↔ remove, rent ↔ cancel/return).
7. **Test every component.** For each feature, test the happy path, the access rules (who can and cannot) and that the full suite still passes.
8. **Don't spend effort on very rare edge cases.** This is not production.
9. The dashboard has a **line chart of usage over time**, a **list of rented equipment** with the relevant info, and the client's **average pricing per week / month / year**. The library is **Chart.js** (npm), with data passed from the controller as JSON.
10. Admins and clients share one frontend. Admins see pages clients can't, and **admins cannot rent** with their own account.
11. Admins can **force-edit a client's instances** (profile, rentals). The admin dashboard lists clients.
12. **Payment uses a dummy form, prefilled** with clearly labelled fake data. It is still validated.

## 6. Conventions

- **Models** for Phase 1 tables must declare `$table`, `$primaryKey`, `public $timestamps = false`, plus `$incrementing = false` and `$keyType = 'int'` for `Equipment` (`pin`) and `Specification` (`cat_code`). Use `$fillable` and `casts()`.
- **Language:** code identifiers and DB in English. **All UI text in Portuguese (pt-PT).**
- **MVC:** controllers stay thin (validate → call a service/facade → return a view or redirect). Validation goes in **FormRequest** classes. Business logic never lives in controllers or Blade.
- **Routes:** always named. Group them by area: public, `auth:client` (client area), `auth:admin` (admin area), `routes/api.php` (API).
- **Guards:** `client` (default guard, provider `clients` → `App\Models\Client`) and `admin` (provider `admins` → `App\Models\Admin`). Inside `auth:admin` routes `auth()->user()` is the Admin, because Laravel's Authenticate middleware calls `shouldUse`. On public pages, check `auth('admin')->check()` or `auth('client')->check()` explicitly.
- **Money:** use `decimal(10,2)` columns, `decimal:2` casts and the format helper above.
- **Dates (Carbon 3 / Laravel 12 warning):** `rental_date` and `max_return_date` are inclusive days. In Carbon 3, `diffInDays()` returns a **signed float**, not an unsigned int. Always normalize with `startOfDay()` and cast: `(int) $rental_date->startOfDay()->diffInDays($max_return_date->startOfDay()) + 1`.
- **Shell commands:** OS is Windows (PowerShell). Use `git grep` or `Select-String` instead of Unix `grep`.
- **Rental statuses** (`rental_record.order_status`): `pending_payment`, `reserved`, `active`, `returned`, `cancelled`. Only `reserved` and `active` block availability.
- **Admin permissions** (`admin.permission`): `full`, `partial`, `read_only`.
- **Location types** (`location.type`): `warehouse`, `worksite`, `technician`.

## 7. Architecture map (where each pattern lives)

| Pattern | Location | Role |
|---|---|---|
| MVC | `app/Http/Controllers/{Auth,Client,Admin,Api}`, `resources/views`, `app/Models` | Framework-level structure. Controllers are thin. |
| State | `app/States/Rental/*` | `RentalState` base + one class per status. Controls allowed transitions (pay, deliver, return, extend, cancel). |
| Builder | `app/Builders/RentalBuilder.php`, `app/Builders/EquipmentSearchBuilder.php` | Step-by-step creation of a rental draft and quote; fluent catalogue search. |
| Command | `app/Commands/*`, `app/Commands/CommandInvoker.php` | Each business action is a command object. The invoker runs it in a DB transaction and logs admin actions (RF13). |
| Facade | `app/Services/RentalManager.php` + `app/Facades/Rentals.php` (Laravel Facade) | One simple entry point that hides builder, commands, states, pricing and availability. Controllers and API only talk to `Rentals::`. |
| Factories | `database/factories/*` (+ `database/seeders/*`) | Realistic test and demo data with states. |
| Support services | `app/Services/PricingCalculator.php`, `AvailabilityService.php`, `DashboardStats.php`, `CartService.php`, `AdminActionLogger.php` | Plain classes injected through the container. |

## 8. Testing rules

- Feature tests use `RefreshDatabase`. Unit tests cover pure classes (State, Builder, Pricing).
- Auth in tests: `$this->actingAs($client, 'client')`, `$this->actingAs($admin, 'admin')`, `assertAuthenticatedAs($x, 'client')`, `assertGuest('admin')`.
- Every block ends with `php artisan test` **fully green**, including all earlier tests. Don't delete or weaken earlier tests to make them pass. Fix the cause.
- Test names are descriptive snake_case (`test_client_cannot_view_other_clients_rental`).
- Don't write tests for super rare edge cases.

## 9. Demo accounts (created by the seeder, password `password`)

`cliente@demo.pt` (client with history), `admin@demo.pt` (full), `gestor@demo.pt` (partial), `leitura@demo.pt` (read_only).
