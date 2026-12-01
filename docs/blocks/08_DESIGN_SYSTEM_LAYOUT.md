# BLOCK 08 — Design system, layout and home page (United Rentals structure, own identity)

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 04, 05. Covers: RNF05, owner directives 1, 2, 10.
> **Before running this block, paste the visual identity into the `VISUAL IDENTITY` section below.**

## VISUAL IDENTITY (to be filled by the owner at build time)
```
Brand name:        Alugueres Construção Civil Lda.
Logo:              Black square, to be later replaced by an actual image
Primary colour:    {{#fc9003}}   Secondary: {{#1a1816}}   Accent: {{#f5f5f5}}
Neutrals:          {{Tailwind stone}}
Status colours:    reserved {{orange}} active {{yellow}} returned {{green}} cancelled {{brown}} pending {{grey}} overdue {{red}}
Typography:        headings {{}}  body {{FONT}}  (self-host or Bunny Fonts)
Tone / mood:       {{clean, with usage of light oranges blacks and whites for contrasts}}
Corner radius:     {{sharp}}
```
If any field is still a placeholder, pick neutral defaults and keep them **only** in `@theme`, so they can be swapped by editing one file.

## Goal
Replace the temporary Block 04 layout with a complete, responsive, reusable Blade component system and the home page. The **structure** mirrors United Rentals. The **look** comes only from the tokens above. Don't reuse United Rentals' blue, logo, imagery or copy.

## Structure to reproduce (United Rentals pattern → our version)
1. **Utility bar** (thin, top): contact phone, "Locais" (warehouses), language placeholder (pt), and on the right the account area: "Entrar / Registar", or the client name + "A minha conta", or the admin name + "Administração" badge.
2. **Main header**: logo/brand, a big **search input** (submits to the catalogue `?q=`), cart icon with count badge (clients and guests only, **hidden for admins**), account dropdown (Painel, Os meus alugueres, Perfil, Terminar sessão).
3. **Category nav bar**: horizontal list of categories (from DB, cached), collapsible into a hamburger menu on mobile.
4. **Hero** (home): headline plus a **rental search panel**: equipment/keyword, category select, location select, date from/to, "Pesquisar" button → catalogue with filters prefilled.
5. **Home sections**: category tiles grid (icon/placeholder image + name + unit count), "Como funciona" (3 steps: Escolha → Reserve e pague → Receba em obra), featured equipment (cards), CTA strip ("Precisa de assistência técnica?").
6. **Footer**: multi-column (Empresa, Equipamento, Apoio, Conta), warehouse addresses, copyright, and a line saying it's an academic project.
7. **Admin chrome**: the same header with an extra **admin sub-nav** (Painel, Clientes, Alugueres, Pedidos, Inventário ▸ [Equipamentos, Especificações, Categorias, Locais, Técnicos, Indisponibilidades], Administradores, Registo de ações), with items filtered by `@can`.

## Required changes

### Modify
- `resources/css/app.css`: extend `@theme` with tokens: `--color-brand-50…950`, `--color-accent-*`, `--color-surface`, `--color-ink`, the status colours (`--color-status-reserved` etc.), `--font-sans`, `--font-display`, `--radius-card`. Add a few `@layer components` classes only where they genuinely reduce repetition (`.btn`, `.btn-primary`, `.input`, `.card`). Prefer Blade components.
- `resources/views/layouts/app.blade.php`: rebuild with the structure above. Split it into partials: `partials/utility-bar`, `partials/header`, `partials/category-nav`, `partials/admin-nav`, `partials/footer`, `partials/flash`.
- `resources/views/auth/login.blade.php` and `register.blade.php`: restyle with the components (centred card, brand side panel on desktop).
- `routes/web.php`: `/` becomes `HomeController@index` (`home`). Delete `resources/views/welcome.blade.php` if it still exists.
- `tests/Feature/ExampleTest.php`: keep it, or replace it with the home test below.

### Create
- `app/Http/Controllers/HomeController.php`: passes categories with equipment counts, 8 featured equipment, warehouses.
- `app/View/Composers/NavigationComposer.php`, registered in `AppServiceProvider` for `layouts.app`: shares `$navCategories` (cached 10 min) and `$cartCount` (`count(session('cart', []))` here; Block 10 switches it to `CartService::count()`).
- **Important for incremental blocks:** in `header`, `hero`, `category-nav` and `admin-nav`, guard any route belonging to a later block (`catalog.*`, `cart.*`, `client.rentals.*`, `admin.clients.*`, etc.) with `Route::has('name') ? route('name') : '#'` so pages never throw `RouteNotFoundException` before those blocks land.
- Blade components (`resources/views/components/`): `button` (variants primary/secondary/danger/ghost, as `<a>` or `<button>`), `input`, `select`, `textarea`, `label`, `field-error`, `card`, `badge` (by status enum), `alert` (success/error/info/warning), `table` (responsive wrapper), `stat-card`, `empty-state`, `breadcrumbs`, `modal-confirm` (for destructive actions), `price` (formats € without `intl`), `equipment-card`, `dummy-data-notice` (used in Block 10), `chart` (canvas wrapper with `data-chart` JSON, used in Block 12).
- `resources/js/app.js`: small vanilla JS (or **Alpine.js**, `npm i alpinejs`) for mobile menu, dropdowns and confirm modals. Keep it minimal.
- Placeholder equipment imagery: one SVG icon per category in `public/images/categories/` (simple generic shapes), or a neutral placeholder. No uploads in this project.

## Decisions already made
- Blade + Tailwind only (no Livewire, no Inertia). Alpine.js is allowed for interactivity.
- Mobile-first. It must look correct at 375 px, 768 px and 1280 px.
- Every page sets `<title>` via `@section('title')` or a component slot.

## Acceptance criteria
- Every existing page (home, login, register, both placeholder dashboards, 403, 404) uses the new layout.
- The cart icon and any "Alugar"/"Adicionar ao carrinho" action are **never rendered for admins**.
- No hard-coded hex colours in Blade files (`Select-String -Path resources\views\**\*.blade.php -Pattern '#[0-9a-fA-F]{6}'` returns nothing).
- `npm run build` succeeds. Full suite green.

## Tests to write (`tests/Feature/UI/`)
- `HomePageTest`: guest gets 200 and sees categories and featured equipment (seed with factories). Hero search form renders (Block 09 adds the assertion that its action points to `route('catalog.index')`).
- `NavigationTest`: guest sees "Entrar" and "Registar". Client sees their name, "Terminar sessão" and the cart. Admin sees "Administração" and the admin nav, and **does not** see the cart. A read-only admin doesn't see "Administradores" in the nav.
- `ErrorPagesTest`: 404 page renders in pt-PT.
- Full suite green.

## Out of scope
Catalogue pages (09), cart (10), dashboards (12–13).
