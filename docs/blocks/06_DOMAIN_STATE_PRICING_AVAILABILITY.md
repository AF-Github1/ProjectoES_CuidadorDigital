# BLOCK 06 — Domain core A: State pattern, pricing and availability

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 03. Covers: RNF01 (State pattern), RF05 (availability rules), RF07 (blocking), report intro ("preço dinâmico dependendo do tempo do contrato e local").

## Goal
Build the pure business rules that every later flow uses, with no controllers or views. Everything is unit- or feature-tested in isolation.

## Required changes (all new files)

### 1. Configuration: `config/rentals.php`
```php
return [
  'discounts' => [ // applied to the equipment subtotal by rental length (days, inclusive)
      ['min_days' => 28, 'rate' => 0.25],
      ['min_days' => 7,  'rate' => 0.10],
  ],
  'delivery_fee_per_km' => 1.50, // € per km, charged round-trip (×2) per equipment unit
  'delivery_min_fee'    => 25.00, // per unit
  'support_price'       => 0.00,  // "incluído no contrato" (RF10)
  'municipalities' => [ // used for worksite creation; name => [lat, lng]
      'Ponta Delgada' => [37.7412, -25.6756], 'Ribeira Grande' => [37.8210, -25.5214],
      'Lagoa' => [37.7451, -25.5728], 'Vila Franca do Campo' => [37.7167, -25.4333],
      'Povoação' => [37.7473, -25.2457], 'Nordeste' => [37.8317, -25.1446],
      'Angra do Heroísmo' => [38.6550, -27.2167], 'Praia da Vitória' => [38.7333, -27.0667],
  ],
];
```

### 2. Pricing: `app/Services/PricingCalculator.php`
- `quote(iterable $equipment, Carbon $from, Carbon $until, ?Location $destination): PriceQuote`
- `days = from.diffInDays(until) + 1` (minimum 1).
- Per unit: `subtotal = days × specification.time_price`. Apply the largest matching discount. Delivery fee = `max(min_fee, haversineKm(unit.location, destination) × 2 × fee_per_km)`, or 0 if `$destination` is null.
- `app/Support/PriceQuote.php` (readonly DTO): `days`, `lines` (array per pin: name, daily, subtotal, discount, delivery, total), `subtotal`, `discount`, `delivery`, `total`. Round to 2 decimals.
- `extensionQuote(RentalRecord $r, Carbon $newUntil): PriceQuote` covers only the extra days (`extraDays = (int) $r->max_return_date->startOfDay()->diffInDays($newUntil->startOfDay())`). Discount tier rate is chosen from the **new total length** (`newTotalDays = $r->days() + $extraDays`), and each unit's extension cost is `extraDays * daily * (1 - tierRate(newTotalDays))` (always positive, even when crossing a discount tier). No delivery fee.
- `app/Support/Geo.php::haversineKm(lat1, lng1, lat2, lng2): float`.

### 3. Availability: `app/Services/AvailabilityService.php`
- `isAvailable(Equipment $e, Carbon $from, Carbon $until, ?int $ignoreRecordId = null): bool`. It's false if:
  - there's a **blocking** rental (`reserved` or `active`) overlapping `[from, until]` that contains this pin (excluding `$ignoreRecordId`, which is used for extensions), or
  - there's a `status_record` overlapping the range (`start_date <= until` and (`end_date` null or `end_date >= from`)).
- `unavailablePins(Carbon $from, Carbon $until): Collection<int>` is the set version, used by catalogue filtering in a single query, not N+1.
- `currentStatus(Equipment $e): string` returns `'available' | 'rented' | 'maintenance'` (today), plus a pt-PT label. Used by RF04.
- Overlap rule: ranges are inclusive dates. `[a,b]` overlaps `[c,d]` iff `a <= d && c <= b`.

### 4. State pattern: `app/States/Rental/`
- `RentalState` (abstract): constructor takes `RentalRecord`. Methods `name(): RentalStatus`, `label(): string`, `badgeColor(): string` (a design-token class name, e.g. `'status-reserved'`). Transition methods `pay()`, `deliver()`, `return(Carbon $date)`, `extend(Carbon $newUntil, float $extraPrice)`, `cancel()`. Each throws `App\Exceptions\InvalidRentalTransition` by default. Also `can(string $action): bool`.
- `PendingPaymentState`: `pay()` → reserved. `cancel()` → cancelled.
- `ReservedState`: `deliver()` → active. `cancel()` → cancelled. `extend()` allowed (updates `max_return_date` and adds to `price`).
- `ActiveState`: `return($date)` → returned (sets `return_date`). `extend()` allowed.
- `ReturnedState` and `CancelledState`: terminal. Every transition throws.
- `RentalStateFactory::for(RentalRecord $r): RentalState` maps the enum to a class.
- `RentalRecord::state(): RentalState` (method on the model) and `RentalRecord::isOverdue(): bool` (active and `max_return_date < today`). Overdue is a derived flag, not a state.
- State classes **mutate and save** the model (`$this->rental->order_status = ...; ->save()`). They don't check availability or create payments. That's the commands' job (Block 07).

### 5. Exceptions
`app/Exceptions/InvalidRentalTransition.php` and `app/Exceptions/EquipmentUnavailable.php` (carries the offending pins). In `bootstrap/app.php` `withExceptions`, render both as a redirect back with a pt-PT error flash for web requests and JSON 422 for API requests.

## Decisions already made
- `specification.time_price` = **daily** rate in €.
- `pending_payment` does NOT block equipment. Availability is re-checked at payment time (Block 07).
- Weekly and monthly prices shown in the UI are derived: 7 × daily × 0.90 and 28 × daily × 0.75.

## Acceptance criteria
- No controller or view code in this block.
- Full suite green.

## Tests to write
- `tests/Unit/Pricing/PricingCalculatorTest.php`: 1-day rental. 7 days gets 10%. 28+ days gets 25%. Multiple units sum correctly. Delivery fee uses the minimum when the destination is near and the distance when it's far. A null destination means zero delivery. Extension quote covers only the extra days.
- `tests/Unit/Support/GeoTest.php`: Ponta Delgada → Angra ≈ 170 km (±10).
- `tests/Feature/Services/AvailabilityServiceTest.php`: free equipment is available. Reserved overlap means unavailable. Active overlap means unavailable. Pending/cancelled/returned overlaps don't block. Open status record blocks. Closed past status record doesn't. Touching boundary days count as overlap. `ignoreRecordId` works. `unavailablePins` matches `isAvailable`. `currentStatus` returns all 3 values.
- `tests/Feature/States/RentalStateTest.php`: every allowed transition updates status (and `return_date`/`max_return_date`/`price` where applicable). Every forbidden transition throws `InvalidRentalTransition` (table-driven with a data provider). `RentalStateFactory` maps all 5 statuses. `isOverdue`.
- Full suite green.

## Out of scope
Builder, commands, facade (Block 07). UI.
