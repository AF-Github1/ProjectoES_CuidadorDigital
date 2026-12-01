# BLOCK 12 — Client dashboard (Chart.js) and the shared `DashboardStats` service

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 10, 11 (needs data from real flows; seeders give history). Covers: RF11, owner directive 9.

## Goal
A personal dashboard with: (1) a **line chart of usage over time**, (2) a **list of rented equipment** with relevant info, (3) **average spend per week / month / year**, plus quick status cards. The stats service is reused for the admin's per-client view and global view in Block 13.

## Chart library decision
**Chart.js** (`npm i chart.js`), imported in `resources/js/charts.js` and registered in `vite.config.js` inputs (or imported from `app.js`). Data is built in PHP (`DashboardStats`) and passed to the view, then rendered into the `x-chart` component as `data-chart='@json($config)'`. A small JS loader finds `[data-chart]` canvases and instantiates `new Chart(...)`.
Why: no PHP package coupling, works offline after `npm run build`, and the data is easy to assert in feature tests (`assertViewHas`). Considered alternatives: ApexCharts, Larapex Charts (PHP wrapper for ApexCharts), IcehouseVentures/laravel-chartjs. They aren't needed.

## Metric definitions (use exactly these)
- **Paid rental** = status in `reserved`, `active`, `returned`. Use `rental_record.price` as the amount, which already includes extensions.
- **Usage over time (line chart):** last 12 calendar months including the current one. For each month, **equipment-days rented** = for each paid rental × each attached unit, the number of days of `[rental_date, (return_date ?? max_return_date)]` falling inside that month. Second dataset (optional, secondary axis): number of rentals started in that month. Labels are pt-PT short months (`jan 2026`), built from a fixed array, not `intl`.
- **Rented equipment list:** every unit from the client's rentals (most recent first, paginated 10, filter current/all): equipment name + brand, category, PIN, rental #, `rental_date`, `max_return_date`, `return_date` or "—", status badge (+ "Em atraso" if overdue), destination (worksite name/municipality or "Armazém"), line price (from quote proportion, or rental price ÷ units if simpler), link to the rental detail.
- **Average spend by period:** `total = sum(price of paid rentals)`. Let `$first` be the earliest paid `rental_date` (startOfDay). If there are no paid rentals, return all zeros (`0.0`). Otherwise compute `$days = $first->isFuture() ? 1 : max(1, (int) $first->diffInDays(today()->startOfDay()) + 1)`, `$weeks = max(1, (int) ceil($days / 7))`, `$months = max(1.0, $days / 30.4375)` (or whole calendar months spanned ≥ 1), `$years = max(1.0, $days / 365.25)`. Then `avg_week = round($total / $weeks, 2)`, `avg_month = round($total / $months, 2)`, `avg_year = round($total / $years, 2)`. Show all 3 as stat cards, plus a small bar or line chart of **spend per month** (last 12 months).
- **Status cards:** active rentals, upcoming reservations, pending payment (with a "Pagar" link), open support orders, overdue count.

## Required changes

### Create
- `app/Services/DashboardStats.php` (all methods accept a `?Client $client`, where null means global/all clients, for Block 13):
  - `usageByMonth(?Client, int $months = 12): array` → `['labels'=>[], 'equipment_days'=>[], 'rentals'=>[]]`
  - `spendByMonth(?Client, int $months = 12): array`
  - `averageSpend(Client): array` → `['week'=>float,'month'=>float,'year'=>float,'total'=>float]`
  - `statusCounts(?Client): array`
  - `rentedEquipment(Client, string $filter = 'all'): LengthAwarePaginator`
  - Compute in PHP with collections over eager-loaded rentals. The data is small, so DB-specific date SQL that differs between MySQL and SQLite isn't needed.
- `app/Http/Controllers/Client/DashboardController.php`: replaces the Block 04 placeholder route `client.dashboard`.
- `resources/views/client/dashboard.blade.php`: greeting, status cards row, usage line chart (full width), average spend cards + spend chart, rented equipment table (responsive: cards on mobile), quick links (Catálogo, Os meus alugueres, As minhas obras, Perfil).
- `resources/views/client/profile/edit.blade.php` + `Client/ProfileController` (`edit`, `update` name/email/phone/address, plus an optional password change that requires the `current_password` rule). This completes "account" basics.
- `resources/js/charts.js` + `x-chart` component (created in Block 08). Use brand tokens via CSS variables (`getComputedStyle(document.documentElement).getPropertyValue('--color-brand-600')`).

## Acceptance criteria
- `cliente@demo.pt` (seeded) sees a populated chart across at least 8 months, a non-empty equipment list and non-zero averages.
- A brand-new client sees empty states ("Ainda não tem alugueres") and zeros. No errors and no division by zero.
- Full suite green.

## Tests to write
- `tests/Feature/Services/DashboardStatsTest.php` (hand-built fixtures with fixed dates; use `Carbon::setTestNow`/`$this->travelTo`):
  - A rental spanning two months splits its equipment-days correctly. Multi-unit rentals multiply. Cancelled and pending rentals are excluded. Returned-early rentals use `return_date`.
  - `averageSpend` with known totals and spans (e.g. €700 over 14 days gives week=350). A new client gives zeros.
  - Global (null client) aggregates across clients.
- `tests/Feature/Client/DashboardTest.php`: client gets 200 and `assertViewHas('usage')` with 12 labels. The equipment list shows own units only, never another client's. Guest gets redirected. Admin can't open it. The page contains a `data-chart` attribute.
- `tests/Feature/Client/ProfileTest.php`: update works. Password change requires the current password. Email unique across client and admin.
- Full suite green.

## Out of scope
Admin dashboard (13).
