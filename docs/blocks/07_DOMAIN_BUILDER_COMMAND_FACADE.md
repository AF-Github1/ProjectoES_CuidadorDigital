# BLOCK 07 — Domain core B: Builder, Command and Facade patterns

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 06. Covers: RNF01 (Builder, Command, Facade), RF06, RF07, RF08, RF09, RF10, RF13 (logging through the invoker).

## Goal
Wrap the Block 06 rules into the three remaining patterns, so controllers (web and API) only ever call one facade: `Rentals::...`.

## Required changes (all new files)

### 1. Builder: `app/Builders/RentalBuilder.php`
Fluent, immutable-ish builder producing a **`RentalDraft`** (`app/Support/RentalDraft.php`: client, equipment collection, from, until, destination, description, `PriceQuote`). Accept optional `?AvailabilityService` and `?PricingCalculator` in the constructor (defaulting via `app(...)`), so `RentalBuilder::new()` works statically while unit tests can inject fakes.
```php
RentalBuilder::new()
   ->forClient($client)
   ->addEquipment($equipment)        // repeatable, or ->withEquipment(iterable)
   ->from($date)->until($date)
   ->deliverTo($location)            // must be a worksite owned by the client (or null = levantamento no armazém)
   ->withDescription('...')
   ->build();                        // validates + quotes, returns RentalDraft
```
`build()` validates: client set, ≥1 equipment, `from >= today`, `until >= from`, destination (if given) belongs to the client, every unit is available (`AvailabilityService`). Otherwise it throws `EquipmentUnavailable` or `\InvalidArgumentException` with a pt-PT message. It also computes the quote with `PricingCalculator`.

### 2. Builder: `app/Builders/EquipmentSearchBuilder.php`
Wraps an Eloquent query for the catalogue (Block 09 uses it, but build and test it here):
`->search(?string)` (spec name, brand, description, pin), `->inCategory(?int)`, `->atLocation(?int)`, `->availableBetween(?from, ?until)` (uses `unavailablePins`), `->sortBy('price_asc'|'price_desc'|'name')`, `->paginate(12)`. It eager-loads `specification`, `category` and `location`. Null arguments are no-ops.

### 3. Command pattern: `app/Commands/`
- `Contracts/Command.php`: `execute(): mixed`.
- `Contracts/DescribesAdminAction.php`: `adminDescription(): string` (pt-PT sentence, e.g. "Forçou alteração do aluguer #12 do cliente Ana Silva: estado reserved→cancelled").
- `CommandInvoker.php`: `run(Command $cmd, ?Admin $actor = null): mixed`. It wraps `execute()` in `DB::transaction`. If `$actor` is given and the command implements `DescribesAdminAction`, it writes an `AdminActionHistory` row (`id_admin`, description, `action_date = now()`) **inside the same transaction**. Bind it as a singleton.
- Commands (constructor-injected data, `execute()` does the work):
  | Command | Does |
  |---|---|
  | `CreateRentalCommand(RentalDraft)` | Creates `rental_record` (`pending_payment`, price = quote total, `id_location`) and attaches pins in `equipment_order`. Returns RentalRecord |
  | `PayRentalCommand(RentalRecord, PaymentData)` | Re-checks availability for all pins (ignoring itself). Creates `Payment` (amount = price, last4 only). `state()->pay()` |
  | `CancelRentalCommand(RentalRecord)` | `state()->cancel()`. Implements `DescribesAdminAction` |
  | `DeliverRentalCommand(RentalRecord)` | `state()->deliver()`. Admin action |
  | `ReturnRentalCommand(RentalRecord, Carbon $date)` | `state()->return($date)`. Admin action when an admin runs it |
  | `ExtendRentalCommand(RentalRecord, Carbon $newUntil, PaymentData)` | Availability check for the extra period (ignoring itself). `extensionQuote`. Creates `order` (type extension, status approved, price delta, `requested_return_date`). Creates `Payment` linked to the order. `state()->extend(...)` |
  | `RequestSupportCommand(RentalRecord, string $description, int $technicians = 1, string $supportType = 'avaria')` | Creates `order` (type support, `support_type`, price `config('rentals.support_price')`, status approved if technicians were found, else pending). Assigns N **available** technicians nearest to the rental destination (haversine on each technician's `baseLocation`; if there's no destination, use any available). Sets `order.technician` = the first one and attaches all of them to `order_technician` |
  | `ForceUpdateRentalCommand(RentalRecord, array $changes, string $reason)` | **Bypasses State** (admin override): may set `rental_date`, `max_return_date`, `return_date`, `price`, `order_status`, `description`. Capture the "before" snapshot prior to mutating so `adminDescription()` logs an accurate before→after diff plus `$reason` |
  | `UpdateClientProfileCommand(Client, array $changes)` | Admin edits client data (name, email, phone, address, optional new password). Admin action |
  | `ResolveOrderCommand(Order, string $status, ?array $technicianIds = null)` | Admin approves/rejects/completes a support order, and optionally syncs `order_technician` + lead `order.technician` when `$technicianIds` is provided. Admin action |
- `app/Support/PaymentData.php` (readonly DTO): `holder`, `number`, `expiry`, `cvc`. Exposes `last4()` only. Never persists number or cvc.

### 4. Facade: `app/Services/RentalManager.php` + `app/Facades/Rentals.php`
`RentalManager` is the single entry point and hides builder, commands, invoker, pricing, availability and states:
```php
quote(Client, array $pins, $from, $until, ?Location): PriceQuote      // for checkout preview (uses builder, no save)
create(Client, array $pins, $from, $until, ?Location, ?string $desc): RentalRecord
pay(RentalRecord, PaymentData): Payment
cancel(RentalRecord, ?Admin $by = null): RentalRecord
deliver(RentalRecord, Admin $by): RentalRecord
return(RentalRecord, ?Carbon $date = null, ?Admin $by = null): RentalRecord
quoteExtension(RentalRecord, $newUntil): PriceQuote
extend(RentalRecord, $newUntil, PaymentData): Order
requestSupport(RentalRecord, string $desc, int $technicians = 1, string $supportType = 'avaria'): Order
forceUpdate(RentalRecord, array $changes, string $reason, Admin $by): RentalRecord
updateClient(Client, array $changes, Admin $by): Client
resolveOrder(Order, string $status, Admin $by, ?array $technicianIds = null): Order
isAvailable(Equipment, $from, $until): bool
```
- Register `RentalManager` as a singleton in `AppServiceProvider::register()`. `App\Facades\Rentals extends Illuminate\Support\Facades\Facade` with `getFacadeAccessor()` returning `RentalManager::class`. Optional alias in `config/app.php`.
- `app/Services/AdminActionLogger.php`: `log(Admin $admin, string $description)` for simple admin CRUD that doesn't go through a command (used in Block 14). The invoker can reuse it internally.

## Decisions already made
- Extension is **auto-approved** when available. The price delta is paid immediately via the dummy payment form (Block 11). If it's unavailable, throw `EquipmentUnavailable` and don't create an order.
- Support requests can ask for 1–3 technicians. If fewer are available, assign those available. If none are, the order stays `pending` for an admin to resolve.
- Admin force-edits intentionally bypass the State machine, but are always logged.

## Acceptance criteria
- Controllers in later blocks need **only** `Rentals::` (plus `EquipmentSearchBuilder` for the catalogue).
- Every admin-actor command writes exactly one `admin_action_history` row. Client-actor commands write none.
- Full suite green.

## Tests to write
- `tests/Unit/Builders/RentalBuilderTest.php` (needs DB, so use `RefreshDatabase`): a valid build gives a draft with the correct quote. Missing equipment throws. Past `from` throws. `until < from` throws. Another client's worksite throws. Unavailable unit throws `EquipmentUnavailable`.
- `tests/Feature/Builders/EquipmentSearchBuilderTest.php`: each filter alone, combined, and `availableBetween` excludes reserved/maintenance units.
- `tests/Feature/Commands/*Test.php`: one file per command, covering the happy path and the main failure (e.g. Pay fails if someone else paid an overlapping rental first, Return on a reserved rental throws, Extend fails when the next renter blocks).
- `tests/Feature/Commands/CommandInvokerTest.php`: logs for an admin actor, no log for a client, rolls back on exception (no partial rows).
- `tests/Feature/Services/RentalManagerTest.php`: full lifecycle through the facade: create → pay → deliver → extend → requestSupport → return. Status, prices, payments and orders all correct. Plus create → cancel. `Rentals::` facade resolves to the singleton.
- Full suite green.

## Out of scope
HTTP layer and views.
