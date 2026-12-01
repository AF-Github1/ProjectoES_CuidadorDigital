# BLOCK 13 — Admin area: dashboard, clients, rentals, orders, force-edit

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 05, 07, 12. Covers: RF08 (admin part), RF10 (admin resolve), RF12, RF13, RF04 (admin), owner directive 11.

## Goal
The admin side of operations: global dashboard, **client list on the dashboard**, client detail with the same charts as the client dashboard, rentals management (deliver, return, cancel, **force-edit**), and the support/extension orders queue. Every mutating action goes through `Rentals::` with the admin as actor, so it's logged (RF13).

## Required changes

### Create (all routes inside `['not-client', 'auth:admin', 'can:admin.view']`, prefix `/admin`, name `admin.`)
- `Admin/DashboardController` (replaces the placeholder):
  - Stat cards: total equipment, available today, rented today, in maintenance, active rentals, overdue, pending payments, open support orders, revenue this month and the last 12 months.
  - Charts (`DashboardStats` with a null client): **usage line chart** (equipment-days per month, global), revenue per month, top 5 categories by equipment-days (bar or doughnut).
  - **Client list widget**: table of clients (name, email, phone, # rentals, active now, total spent, last rental date) with search by name/email, sorting, pagination 10, and a "Ver" link. Plus a "Ver todos" link to the full list.
  - "Alugueres em atraso" and "Pedidos pendentes" short lists.
- `Admin/ClientController`:
  - `index`: full searchable, paginated client list.
  - `show(Client)`: profile card, the **same widgets as the client dashboard for that client** (usage chart, average spend week/month/year, rented equipment list, status cards), the client's rentals table and orders. Read-only for `read_only`/`partial`.
  - `edit(Client)` / `update(AdminClientUpdateRequest, Client)`: `can:admin.force-edit-clients`. Calls `Rentals::updateClient(...)`. A new password is optional.
- `Admin/RentalController`:
  - `index`: filters by status, client, date range, overdue only, pin. Pagination.
  - `show(RentalRecord)`: same detail as the client view plus the admin action bar.
  - `deliver` (reserved → active) and `return` (active → returned, date input defaulting to today): `can:admin.process-rentals`.
  - `cancel`: `can:admin.force-edit-clients`.
  - `edit` / `update(ForceUpdateRentalRequest)`: `can:admin.force-edit-clients`. **Force-edit form**: rental_date, max_return_date, return_date, price, status (any enum value), description, and a **required "Motivo"** (reason). It shows a warning banner "Alteração forçada: ignora as regras de estado e fica registada." Calls `Rentals::forceUpdate(...)`. Optionally it can also change the attached equipment, but that's NOT required (skip it).
- `Admin/OrderController`: `index` (type/status filters), `show`, `update` (approve/reject/complete, reassign technicians multi-select from available technicians): `can:admin.process-rentals` → `Rentals::resolveOrder($order, $status, auth()->user(), $technicianIds)`.
- Views in `resources/views/admin/...` using the admin sub-nav from Block 08. Every mutating button is wrapped in `@can`.
- Console command `app/Console/Commands/ActivateDueRentals.php` (`rentals:activate-due`): reserved rentals whose `rental_date <= today` become active (system actor, no admin log). Schedule it daily in `routes/console.php`. Admins can also deliver manually.

## Acceptance criteria
- A full admin can open a client, force-change a rental's dates/price/status with a reason, and see a new row in the audit log (Block 14 builds the log page, so check the DB row here).
- A partial admin can deliver and return but gets 403 on client edit and rental force-edit.
- A read-only admin sees every page and no mutating buttons. Every POST/PUT returns 403.
- Admin dashboard client list search works.
- Full suite green.

## Tests to write (`tests/Feature/Admin/`)
- `AdminDashboardTest`: 200 for all three profiles. Client gets 403; guest redirects to login. Stat values match factory data in a controlled fixture. The client list shows clients and search filters them. `assertViewHas('usage')`.
- `AdminClientTest`: index/show for all profiles. Show displays that client's averages and rentals only. Full admin updates the client, which is logged in `admin_action_history` with the admin id. Partial and read-only get 403 on edit/update. The email-uniqueness rule applies.
- `AdminRentalTest`: filters work. Deliver/return by partial updates status and logs. Read-only gets 403. Force-update by full changes fields, ignoring the state machine (e.g. returned → reserved), and logs a description containing the reason. Force-update without a reason fails validation. Partial gets 403 on force-update. Cancel by full is logged.
- `AdminOrderTest`: approve/reject/complete and technician reassignment by partial, all logged. Read-only gets 403.
- `ActivateDueRentalsCommandTest`: `artisan rentals:activate-due` moves only due reserved rentals.
- Full suite green.

## Out of scope
Inventory CRUD, admin management, audit log page (14).
