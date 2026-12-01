# BLOCK 09 — Catalogue: search, filters, equipment detail

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 06, 07, 08. Covers: RF04 (equipment status and history), RF05.

## Goal
Public catalogue modelled on the United Rentals listing and product pages, backed by `EquipmentSearchBuilder` and `AvailabilityService`.

## Required changes

### Create
- `app/Http/Controllers/CatalogController.php`:
  - `index(CatalogFilterRequest)` → `catalog.index`. Query params `q`, `category`, `location`, `from`, `until`, `sort`, `page`. Uses `EquipmentSearchBuilder`. Passes categories and warehouses for the filters and keeps the query string through pagination (`->withQueryString()`).
  - `category(Category $category)` → same view with the category preselected (pretty URL `/equipamentos/categoria/{category}`).
  - `show(Equipment $equipment)` → `catalog.show`.
- `app/Http/Requests/CatalogFilterRequest.php`: everything is nullable. `from` is `nullable|date|after_or_equal:today|required_with:until`. `until` is `nullable|date|after_or_equal:from|required_with:from`. `category` exists in `category,id_category`. `location` exists in `location,id_location`.
- Routes (public): `GET /equipamentos` (`catalog.index`), `GET /equipamentos/categoria/{category}` (`catalog.category`) — **must be registered before** `GET /equipamentos/{equipment}` (`catalog.show`, constrained with `->whereNumber('equipment')` since `pin` is an integer). The `Equipment` route key is `pin`, which is already the PK.
- Views:
  - `catalog/index.blade.php`: breadcrumbs, **left filter sidebar** (keyword, category radio list with counts, warehouse select, date range, "Aplicar"/"Limpar"), results header ("N equipamentos", sort select), responsive grid of `x-equipment-card` (placeholder image, name, brand, category, from-price per day, availability badge for the chosen dates or "today", "Ver detalhes"), pagination, empty state. On mobile the sidebar collapses into a "Filtros" toggle.
  - `catalog/show.blade.php`: breadcrumbs, image placeholder, name/brand/category/PIN, **specification table** (weight, dimension, consumption, description), **price box** (per day; per week = 7×daily×0.9; per month = 28×daily×0.75), **current status badge** (`AvailabilityService::currentStatus`), the warehouse it sits in, and a **rent panel**:
    - Guest: date inputs + "Entrar para alugar" (GET link to `route('login')` — store `session(['url.intended' => route('catalog.show', $equipment)])` when rendering or via a safe `?intended=` GET redirect so login returns to this equipment page, never to a POST cart URL).
    - Client: date inputs + "Verificar disponibilidade" (GET to the same page with `from`/`until`, which shows available/unavailable and a quick price estimate via `PricingCalculator` without delivery) and "Adicionar ao carrinho" (Block 10 route; render the button now and point it at the route name `cart.add`, guarded with `Route::has` until Block 10 exists).
    - Admin: no rent panel. Instead, an "Histórico do equipamento" section (RF04): table of past/current rentals (client name links to the admin client page, dates, status) and status records. Plus an "Editar" button if `admin.manage-inventory` (route from Block 14, guarded with `Route::has`).
  - Upcoming unavailable periods list (blocking rentals and status records from today onward). Show dates only, never client names, to non-admins.
- Header search and hero search (Block 08) submit to `catalog.index`.

## Acceptance criteria
- Filters combine correctly and survive pagination.
- Availability badges reflect reservations and maintenance for the chosen period.
- The admin view of the detail page shows history. Client and guest views never show other clients' data.
- Full suite green.

## Tests to write (`tests/Feature/Catalog/`)
- `CatalogIndexTest`: lists equipment. Keyword search by brand/name. Category filter. Location filter. Date filter excludes a unit with a reserved overlapping rental and a unit with an open status record, but includes a unit with a cancelled rental. Pagination keeps the query string. Invalid dates (until < from) give validation errors. Sort by price asc.
- `EquipmentShowTest`: guest sees "Entrar para alugar". Client sees "Adicionar ao carrinho". Admin sees no rent panel but sees the history with the client name. Client does not see other clients' names. Availability check with dates shows "Indisponível" for a blocked range and a price estimate for a free range. 404 for an unknown pin.
- Full suite green.

## Out of scope
Cart and checkout (10). Admin inventory CRUD (14).
