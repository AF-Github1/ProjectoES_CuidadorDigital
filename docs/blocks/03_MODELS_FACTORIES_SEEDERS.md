# BLOCK 03 — Eloquent models, relationships, factories and seeders

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 01, 02. Covers: RNF01 (Eloquent), RNF02 (Factories and Seeders), owner directive "Factories for generating data".

## Goal
Every table has a correctly configured model with relationships, a factory with useful states, and a seeder that produces a realistic demo dataset. That dataset must include **about 14 months of rental history**, because the dashboards need it.

## Current state (verified)
- `app/Models/{Admin,AdminActionHistory,Category,Client,Equipment,EquipmentOrder,Location,Order,RentalRecord,Specification,StatusRecord,Technician}.php` are **empty classes**. `Admin` doesn't even `use HasFactory`.
- All factories in `database/factories/*Factory.php` have empty `definition()` arrays.
- All seeders in `database/seeders/*Seeder.php` have empty `run()` methods.
- No `Payment` model or factory exists. There's no pivot model for `order_technician`.

## Required changes

### Models (modify existing + create `Payment`)
For each one set `$table`, `$primaryKey`, `$timestamps` (false for Phase 1 tables; `RentalRecord`, `Order` and `Payment` use the nullable timestamps added in Block 02, so set them to true), `$fillable` and `casts()`. **Important:** because Phase 1 uses custom primary keys (`id_user`, `id_record`, `pin`, `cat_code`, etc.), **always pass explicit foreign key and owner/local key arguments** on every `belongsTo`, `hasMany`, `hasOne`, `belongsToMany` and `hasManyThrough` (e.g., `Client::payments()` must pass `Payment::class, RentalRecord::class, 'id_user', 'id_record', 'id_user', 'id_record'`, and `Order::technicians()` must pass `Technician::class, 'order_technician', 'id_order', 'id_technician'`).

| Model | Key config | Relationships |
|---|---|---|
| `Technician` | `technician`, `id_technician` | `baseLocation(): hasOne(Location, 'id_technician', 'id_technician')`, `orders(): belongsToMany(Order, 'order_technician', 'id_technician', 'id_order')`, scope `available()` (status = 1) |
| `Category` | `category`, `id_category` | `equipment(): hasMany(Equipment, 'id_category', 'id_category')` |
| `Location` | `location`, `id_location`, casts lat/lng `decimal:7` | `technician(): belongsTo(Technician, 'id_technician', 'id_technician')`, `owner(): belongsTo(Client, 'id_user', 'id_user')`, `equipment(): hasMany(Equipment, 'id_location', 'id_location')`, scopes `warehouses()`, `worksites()` |
| `Specification` | `specification`, `cat_code`, `$incrementing=false`, `$keyType='int'` | `equipment(): hasMany(Equipment, 'cat_code', 'cat_code')` |
| `Equipment` | `equipment`, `pin`, `$incrementing=false`, `$keyType='int'`, `acquired_date` date | `specification()`, `location()`, `category()`, `statusRecords()`, `rentals(): belongsToMany(RentalRecord, 'equipment_order', 'pin', 'id_record')`. Accessor `name` (spec name + brand) and `daily_price` (= `specification.time_price`) |
| `StatusRecord` | `status_record`, `id_status_record`, datetime casts | `equipment(): belongsTo(Equipment, 'pin', 'pin')`. Scope `activeBetween($from, $to)` |
| `Client` | `client`, `id_user`, hidden `password` and `remember_token`, cast `password => hashed` | `rentals(): hasMany(RentalRecord, 'id_user', 'id_user')`, `orders(): hasMany(Order, 'user', 'id_user')`, `worksites(): hasMany(Location, 'id_user', 'id_user')`, `payments(): hasManyThrough(Payment, RentalRecord, 'id_user', 'id_record', 'id_user', 'id_record')` |
| `RentalRecord` | `rental_record`, `id_record`, date casts, `price decimal:2` | `client(): belongsTo(Client, 'id_user', 'id_user')`, `equipment(): belongsToMany(Equipment, 'equipment_order', 'id_record', 'pin')`, `destination(): belongsTo(Location, 'id_location', 'id_location')`, `orders(): hasMany(Order, 'id_record', 'id_record')`, `payments(): hasMany(Payment, 'id_record', 'id_record')`. Scopes `blocking()` (status in reserved/active), `overlapping($from, $to)`. Helper `days()` |
| `EquipmentOrder` | `equipment_order`, `id_order` (it's the pivot table; keep the model for the factory and API use) | `equipment(): belongsTo(Equipment, 'pin', 'pin')`, `rental(): belongsTo(RentalRecord, 'id_record', 'id_record')` |
| `Order` | `order`, `id` | `client(): belongsTo(Client, 'user', 'id_user')`, `leadTechnician(): belongsTo(Technician, 'technician', 'id_technician')`, `technicians(): belongsToMany(Technician, 'order_technician', 'id_order', 'id_technician')`, `rental(): belongsTo(RentalRecord, 'id_record', 'id_record')`. Scopes `support()`, `extension()` |
| `Payment` (new) | `payment`, `id_payment`, `paid_at` datetime, `amount decimal:2` | `rental(): belongsTo(RentalRecord, 'id_record', 'id_record')`, `order(): belongsTo(Order, 'id_order', 'id')` |
| `Admin` | `admin`, `id_admin`, `use HasFactory`, hidden password/remember_token, `password => hashed` | `actions(): hasMany(AdminActionHistory, 'id_admin', 'id_admin')`. Helpers `isFull()`, `isPartial()`, `isReadOnly()` |
| `AdminActionHistory` | `admin_action_history`, `id_action`, `action_date` datetime | `admin(): belongsTo(Admin, 'id_admin', 'id_admin')` |

Note: `Client` and `Admin` will extend `Illuminate\Foundation\Auth\User` in Block 04. You can make them extend `Authenticatable` here already. It does no harm.

Add `app/Enums/RentalStatus.php` (string-backed enum: `PendingPayment='pending_payment'`, `Reserved`, `Active`, `Returned`, `Cancelled`, with `label()` in pt-PT) and `app/Enums/AdminPermission.php` (`Full`, `Partial`, `ReadOnly` + `label()`). Cast `order_status` and `permission` to these enums.

### Factories (fill all + create `PaymentFactory`)
Use `fake()` with locale `pt_PT`. Keep the data realistic for construction equipment in the Azores.
- `TechnicianFactory`: name, phone, `status=1`. State `unavailable()`.
- `CategoryFactory`: pick from Escavadoras, Mini-escavadoras, Bulldozers, Plataformas elevatórias, Gruas, Compactadores, Geradores, Empilhadores, Dumpers, Retroescavadoras. Use `unique()`.
- `LocationFactory`: Azores coordinates (São Miguel lat 37.70–37.85, lng −25.85 to −25.15; Terceira lat 38.65–38.80, lng −27.35 to −27.05). Default `type=warehouse`, `id_technician=null`. States `warehouse()`, `worksite(Client $c = null)`, `technicianBase()` (creates a Technician).
- `SpecificationFactory`: `cat_code` = `fake()->unique()->numberBetween(1000, 99999)`, brand from Caterpillar/Komatsu/JCB/Volvo/Liebherr/Bobcat/Hitachi/Manitou/Genie, `consumption_type` diesel/elétrico/híbrido, weight 500–40000 kg, dimension `"L x W x H m"`, `time_price` 60–1200 (daily rate, €).
- `EquipmentFactory`: `pin` = `fake()->unique()->numberBetween(10000000, 99999999)`, related spec/location(warehouse)/category through factories, `acquired_date` within the last 6 years.
- `StatusRecordFactory`: status maintenance/breakdown/inspection with a reason. States `open()` (end_date null, started in the past) and `closed()`.
- `ClientFactory`: name, unique safeEmail, password `Hash::make('password')` cached in a static, phone `9########`, address.
- `AdminFactory`: states `full()`, `partial()`, `readOnly()`.
- `RentalRecordFactory`: default `reserved` in the future. States `pendingPayment()`, `reserved()`, `active()` (started ≤ today, max ≥ today), `returned()` (in the past, `return_date` set), `cancelled()`, `overdue()` (active and max < today). Add a `withEquipment(int $n = 1)` helper that attaches equipment via `hasAttached` or `afterCreating`. Price is computed in `afterCreating` from attached equipment as days × daily price. Block 05 replaces this with `PricingCalculator`, so keep it simple here.
- `EquipmentOrderFactory`, `OrderFactory` (states `support()` with price 0 and `extension()` with `requested_return_date`), `PaymentFactory` (last4 `4242`, holder name, `paid_at`), `AdminActionHistoryFactory`.

### Seeders (fill)
`DatabaseSeeder::run()` calls the seeders in FK order: Technician → Category → Location → Specification → Equipment → StatusRecord → Client → RentalRecord (+ EquipmentOrder + Payment) → Order → Admin → AdminActionHistory.
- Fixed demo accounts from shared context §9.
- About 8 technicians (each with a `technicianBase` location), 4 warehouses (São Miguel ×3, Terceira ×1), 10 categories, about 30 specifications, about 80 equipment units, about 10 open/closed status records, about 20 clients, each with 1–3 worksites.
- Rental history: spread over the **last 14 months**. For each equipment unit, walk the timeline and create non-overlapping rentals (best effort, no need for perfection) with mostly `returned` in the past, some `active`, some `reserved` in the future, a few `cancelled` and `pending_payment`. Every paid rental (reserved/active/returned) gets a `Payment` row. `cliente@demo.pt` must have at least 10 rentals across at least 8 different months.
- About 10 support/extension orders with technicians attached.
- About 30 admin action history rows.
- `php artisan migrate:fresh --seed` must finish in a reasonable time (< 30 s).

## Acceptance criteria
- `php artisan migrate:fresh --seed` works on MySQL and SQLite.
- `php artisan tinker` sanity: `Client::first()->rentals->first()->equipment->first()->specification` resolves.
- Full test suite is green.

## Tests to write
- `tests/Unit/Models/RelationshipsTest.php` (uses `RefreshDatabase`, so technically a feature test, but it's fine in Unit or Feature): one test per relationship listed above, built with factories.
- `tests/Feature/Database/FactoriesTest.php`: every factory and every state creates a valid row (`assertDatabaseHas`). `RentalRecordFactory::returned()` has `return_date`. `overdue()` has max < today.
- `tests/Feature/Database/SeederTest.php`: `$this->seed()` then assert the demo accounts exist, counts are above minimums, `cliente@demo.pt` has ≥10 rentals across ≥8 months, and every reserved/active/returned rental has a payment.
- Scope tests: `RentalRecord::blocking()` excludes pending/cancelled/returned. `overlapping()` behaves correctly for inside, outside and touching ranges.

## Out of scope
Auth logic, pricing rules beyond the simple factory calculation, UI.
