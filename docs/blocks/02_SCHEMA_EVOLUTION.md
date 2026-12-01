# BLOCK 02 — Schema evolution (new migrations only)

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 01. Covers: RF01 (remember me), RF06 (destination), RF07 (payment), RF09/RF10 (order types, multiple technicians), RF13 (timestamped log).

## Goal
Close the gaps between the Phase 1 schema and the features the report requires. **Add new migration files.** Don't edit the Phase 1 migrations, because they were the Phase 1 deliverable and the history should stay readable. Laravel 12 supports `->change()` natively on SQLite and MySQL, so no `doctrine/dbal` is needed.

## Gaps found (verified against current migrations)
| Gap | Why it matters |
|---|---|
| `client` and `admin` have no `remember_token` | `Auth::attempt($creds, $remember)` needs it |
| `technician` has only `id_technician` and `status`, no name | You can't show which technician was assigned (RF10) |
| `location.id_technician` is NOT NULL | Warehouses and client worksites have no technician. Only `type=technician` locations do |
| `location` has no owner | Client worksites (rental destinations) must belong to a client |
| `rental_record` has no destination location | The report's price depends on "local para onde o equipamento será deslocado" |
| `order` has no type, status, description, requested date or timestamps | "Pedido" is a generalisation of Suporte and Extensão (domain model) |
| `order.technician` is a single FK | RF10 says "um ou mais técnicos" |
| No payment storage | RF07 plus dashboard pricing stats |
| `admin_action_history.action_date` is `date` | The audit log needs a time for ordering |

## Required changes (create, timestamps after `2026_11_03_134616`)
1. `..._add_remember_token_to_client_and_admin.php`: `$table->rememberToken()` on `client` and `admin`.
2. `..._add_details_to_technician.php`: `name` string (nullable at DB level for safety), `phone` string nullable. Document `status` as `1 = disponível`, `0 = indisponível`.
3. `..._alter_location_for_owners.php`: drop the existing FK on `id_technician` (`$table->dropForeign(['id_technician'])`), alter `id_technician` to `->nullable()->change()`, and re-add the FK referencing `technician.id_technician` with `->nullOnDelete()` (avoids MySQL FK-alter errors and stops technician deletion from cascading into equipment locations). Add nullable integer `id_user` FK → `client.id_user` (`nullOnDelete`) for client worksites. Implement `down()` in reverse order.
4. `..._add_destination_to_rental_record.php`: nullable integer `id_location` FK → `location.id_location` (`nullOnDelete`). Add nullable `created_at`/`updated_at` (`$table->nullableTimestamps()`).
5. `..._extend_order_table.php`: `type` string default `'support'` (`support|extension`), `support_type` string nullable (matches `Suporte.tipoSuporte` in the domain model: `avaria|manutencao|operacao|outro`), `status` string default `'pending'` (`pending|approved|rejected|completed`), `description` text nullable, `requested_return_date` date nullable (extensions), `technicians_requested` unsignedTinyInteger default 1, `nullableTimestamps()`.
6. `..._create_order_technician_table.php`: pivot with `id_order` int FK → `order.id` (cascade), `id_technician` int FK → `technician.id_technician` (cascade), unique pair. Note the FK columns must be `integer` to match the Phase 1 `integer()->autoIncrement()` PKs, not `foreignId`/`unsignedBigInteger`.
7. `..._create_payment_table.php`: `id_payment` auto PK (integer, same style as Phase 1), `id_record` int FK → `rental_record` (cascade), `id_order` int nullable FK → `order.id` (nullOnDelete, for extension payments), `amount` decimal(10,2), `method` string default `'card'`, `card_holder` string, `card_last4` char(4), `paid_at` dateTime, `nullableTimestamps()`. **Never store the full card number or CVC.**
8. `..._alter_admin_action_history_action_date.php`: `action_date` becomes `->dateTime()->change()`.

### Modify
- None of the Phase 1 files.
- Extend `tests/Feature/Infrastructure/MigrationsTest.php` from Block 01.

## Decisions already made
- `order.technician` stays and means the **lead technician** (first assigned). All assigned technicians, lead included, go in `order_technician`.
- Support orders store `price = 0` ("incluído no contrato"). Extension orders store the price delta.
- Integer FK columns must match Phase 1 PK types (`integer`). Using `foreignId()` would create `bigint unsigned` and fail on MySQL.

## Acceptance criteria
- `php artisan migrate:fresh` works on MySQL and SQLite. `php artisan migrate:rollback` all the way back works (every `down()` is implemented).
- Full test suite is green.

## Tests to write
- Extend `MigrationsTest`: assert the new columns with `Schema::hasColumns` (`client.remember_token`, `admin.remember_token`, `technician.name`, `location.id_user`, `rental_record.id_location`, `order.type`, `order.status`, `order.requested_return_date`, `payment.card_last4`) and the `order_technician` table.
- `test_location_can_be_inserted_without_technician` (raw insert with `id_technician = null` succeeds).

## Out of scope
Models and relationships (Block 03).

## Handoff
List the new migration filenames and columns so Block 03 can map them into models.
