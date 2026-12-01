# BLOCK 14 — Admin management: inventory CRUD, admins CRUD, audit log

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 05, 07, 08, 13. Covers: RF01 (admin registration), RF03, RF04 (status records), RF13 (log viewing), brief requirement "CRUD per resource" (web side).

## Goal
Standard CRUD screens for every inventory resource, admin account management, and the audit log viewer. Every create/update/delete is logged via `AdminActionLogger`.

## Required changes

### Create: resource controllers in `app/Http/Controllers/Admin/` (`Route::resource`, prefix `/admin/inventario`)
Index/show are open to all admins (`admin.view`). Create/store/edit/update/destroy require `can:admin.manage-inventory`. Each has a FormRequest and pt-PT views (index table with search + pagination, form partial shared by create/edit, delete with `x-modal-confirm`).

| Resource | Notes |
|---|---|
| `EquipmentController` | Fields: pin (create only, unique int), cat_code (select spec), id_category, id_location (warehouses only), acquired_date, description. Show = equipment detail + history (reuse the Block 09 admin partial). Destroy is blocked if it has non-terminal rentals |
| `SpecificationController` | cat_code (create only, unique), name, brand, weight, dimension, consumption_type, time_price, description. Destroy is blocked if any equipment uses it |
| `CategoryController` | name, description. Destroy is blocked if it has equipment. Clear the nav cache on change |
| `LocationController` | name, address, postal_code, type (warehouse/technician; worksites are client-owned and only viewable here), latitude, longitude, id_technician (for technician type). Destroy is blocked if equipment sits there |
| `TechnicianController` | name, phone, status (Disponível/Indisponível), base location (created/updated together, type technician). Show = assigned orders |
| `StatusRecordController` ("Indisponibilidades") | pin, status (manutenção/avaria/inspeção/outro), start_date, end_date nullable, reason. Validation warns (doesn't block) when it overlaps reserved rentals: show the list of affected rentals in a flash |

- Every mutating action calls `app(AdminActionLogger::class)->log(auth()->user(), "Criou o equipamento PIN 12345678")` (or similar).

### Create: admin accounts (`can:admin.manage-admins`, full only)
- `Admin/AdminUserController` (resource, `/admin/administradores`): name, email (unique across admin **and** client), permission (select), password (+ confirmation; optional on edit). A full admin **can't delete or demote themselves** (simple check). Logged.

### Create: audit log (`admin.view`)
- `Admin/ActionHistoryController@index` (`/admin/registo-acoes`): table (date/time, admin name, permission badge, description), filters (admin, date range, text search), pagination 25. Read-only for everyone, including full admins. No edit or delete.

## Acceptance criteria
- Every inventory resource has working create, read, update and delete with validation errors in pt-PT and success flashes.
- Every mutation produces exactly one audit row with the right admin id.
- Partial can manage inventory but not admins. Read-only can only view.
- A deleted category/specification with dependants is refused with a clear message.
- Full suite green.

## Tests to write (`tests/Feature/Admin/Inventory/` and `tests/Feature/Admin/`)
- One test class per resource: index 200 for read-only. Store/update/destroy happy path by partial (`assertDatabaseHas`/`Missing` + audit row). Read-only gets 403 on store/update/destroy. Validation failure (e.g. duplicate pin/cat_code, end_date < start_date). Guarded delete is refused.
- `AdminUserTest`: full creates an admin who can then log in (reuse the auth flow). Email collision with a client fails. Partial gets 403. A full admin can't delete themselves. Permission change is logged.
- `ActionHistoryTest`: lists entries newest first, filters by admin and text, client gets 403, guest redirects to login.
- `StatusRecordAvailabilityTest`: creating an open maintenance record makes the unit disappear from catalogue availability for those dates (integration with Block 09).
- Full suite green.

## Out of scope
API (15).
