# BLOCK 01 — Foundation, environment and cleanup

> Prepend `00_SHARED_CONTEXT.md`. Depends on: nothing. Covers: RNF02 (partially), test infrastructure.

## Goal
Get the app installable, migratable (MySQL dev + SQLite tests) and testable. Remove leftovers from Phase 1 that would confuse later blocks.

## Current state (verified)
- `vendor/`, `node_modules/` and `.env` don't exist. Composer and npm deps have never been installed.
- The default Laravel migrations (`users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`) **were deleted**. `.env.example` still sets `SESSION_DRIVER=database`, `CACHE_STORE=database` and `QUEUE_CONNECTION=database`, so the app will crash on the first request.
- Stray file `ProjectoProgramacaoWeb/laravel` (128 KB) is an **SQLite database file** created by accident. Delete it.
- There are duplicate empty Portuguese models with no tables: `app/Models/Equipamento.php`, `EquipamentoPedido.php`, `HistoricoAcaoAdmin.php`, `Local.php`, `Registo.php`, `Utilizador.php`. Delete them.
- `app/Models/User.php` and `database/factories/UserFactory.php` point to a `users` table that doesn't exist. `DatabaseSeeder` creates a User. `config/auth.php` uses `App\Models\User`.
- `tests/Feature/ExampleTest.php` hits `/` without `RefreshDatabase`. `tests/Unit/ExampleTest.php` is the default.
- `resources/views/welcome.blade.php` is the 82 KB default Laravel page.

## Required changes
### Modify
1. `.env.example`: switch to MySQL for dev (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=aluguer_equipamentos`, `DB_USERNAME=root`, `DB_PASSWORD=`). Set `APP_NAME` (placeholder brand name until the visual identity arrives), `APP_LOCALE=pt`, `APP_FALLBACK_LOCALE=en`, `APP_FAKER_LOCALE=pt_PT`. Keep `SESSION_DRIVER=database` and `CACHE_STORE=database`. Set `QUEUE_CONNECTION=sync`.
2. `config/app.php` line 68: `'timezone' => 'UTC'` becomes `'timezone' => 'Atlantic/Azores'`. `locale` already reads `APP_LOCALE`.
3. `database/seeders/DatabaseSeeder.php`: remove the `User` usage and leave an empty `run()` (Block 03 fills it).
4. `tests/Feature/ExampleTest.php`: add `RefreshDatabase` so it keeps passing once `/` reads the DB.

### Create
1. Session, cache and jobs migrations via `php artisan make:session-table`, `php artisan make:cache-table` and `php artisan make:queue-table` (Laravel 12 commands). They will naturally sort after the `2026_11_03_*` Phase 1 migrations, which is fine because none of them create DB foreign key constraints (`sessions.user_id` is just a nullable indexed column).
2. `lang/pt/` validation messages: run `php artisan lang:publish`, then add a minimal `lang/pt/validation.php` (translate the common rules: required, email, unique, min, max, date, after_or_equal, confirmed, digits, numeric, exists) and `lang/pt/auth.php` (`failed`, `throttle`).
3. `.env` copied from `.env.example`, then `php artisan key:generate`.

### Delete
- `ProjectoProgramacaoWeb/laravel` (stray SQLite file).
- The 6 Portuguese duplicate models listed above.
- `app/Models/User.php` and `database/factories/UserFactory.php`. Leave `config/auth.php` alone for now. Block 04 rewrites it. To keep config loading, temporarily point `AUTH_MODEL` at `App\Models\Client`, or just accept that it isn't resolved until Block 04, as long as no test touches auth.

## Commands to run (need network, may require sandbox bypass)
```
composer install
npm install
npm run build
```
Create the MySQL database `aluguer_equipamentos` (XAMPP: `C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS aluguer_equipamentos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"`). MySQL must be running in the XAMPP control panel. If it isn't running, report that and continue with SQLite verification only.

## Decisions already made
- Don't recreate a `users` table. Auth uses the existing `client` and `admin` tables (Block 04).
- Don't edit the Phase 1 migration files in this block.

## Acceptance criteria
- `php artisan migrate:fresh` succeeds on MySQL (if running) and on SQLite (`DB_CONNECTION=sqlite DB_DATABASE=:memory:` through the test suite).
- `php artisan test` is green.
- `npm run build` succeeds.
- No references to the deleted models remain (`Select-String -Path app\**\*.php,database\**\*.php,routes\**\*.php,tests\**\*.php -Pattern 'Utilizador|Equipamento|HistoricoAcaoAdmin|Registo|Local::|Models\\User'` returns nothing; `config/auth.php` is rewritten in Block 04).

## Tests to write
- `tests/Feature/Infrastructure/MigrationsTest.php`: after `RefreshDatabase`, assert `Schema::hasTable` for every Phase 1 table plus `sessions`, `cache` and `jobs`.

## Out of scope
Models, relationships, auth, UI.

## Handoff
Report the final migration list and anything that didn't install.
