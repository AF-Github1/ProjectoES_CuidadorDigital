# BLOCK 10 — Cart, checkout, worksites, dummy payment, my rentals

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 07, 08, 09. Covers: RF06, RF07, RF04 (own history), owner directives 6, 10, 12.

## Goal
The full client rental flow: add to cart → checkout (dates and destination) → order summary → **dummy payment** → confirmation → my rentals list/detail → cancel. Admins are blocked from all of it.

## Flow
```
catalog.show ──add──▶ cart.index ──▶ checkout.create (dates + worksite) ──POST──▶ Rentals::create (pending_payment)
      ▲                  │remove/clear                                                       │
      └──────────────────┘                                                                   ▼
client.rentals.show ◀── payment.confirmation ◀──POST── payment.create (dummy prefilled form) ◀┘
      │ cancel (pending/reserved)
```

## Required changes

### Create
- `app/Services/CartService.php` (session key `cart`): `add(int $pin)`, `remove(int $pin)`, `clear()`, `pins(): array`, `items(): Collection<Equipment>`, `count()`, `has(int $pin)`. No quantities, because each unit is a unique physical item (PIN). Update the `NavigationComposer` `$cartCount`.
- Controllers in `app/Http/Controllers/Client/`:
  - `CartController`: `index`, `store` (pin), `destroy` (pin), `clear`. Flash messages in pt-PT.
  - `CheckoutController`: `create` (cart items, date inputs, worksite select from `auth()->user()->worksites`, option "Levantamento no armazém" (= null destination), inline "Nova obra" fields, and a live **quote preview** after "Calcular preço" (GET with params) via `Rentals::quote`). `store(CheckoutRequest)` creates the worksite if new fields were sent (municipality from `config('rentals.municipalities')` gives lat/lng, `type=worksite`, `id_user`), calls `Rentals::create(...)`, clears the cart and redirects to `payment.create`.
  - `PaymentController`: `create(RentalRecord)` (policy `view` + state must be pending_payment) shows the order summary and the **dummy payment form**. `store(PaymentRequest, RentalRecord)` calls `Rentals::pay(new PaymentData(...))` and redirects to `payment.confirmation`. `confirmation(RentalRecord)`.
  - `RentalController` (client side): `index` (tabs/filters: Ativos, Reservados, Pendentes de pagamento, Histórico; paginated), `show` (equipment lines, dates, destination, price breakdown, payments, orders, status badge, available actions by state: Pagar/Cancelar/Prolongar/Pedir assistência/Devolver, the last 3 wired in Block 11), `cancel` (policy `cancel` → `Rentals::cancel`).
  - `WorksiteController`: `index`, `create`, `store`, `edit`, `update`, `destroy` for the client's own locations (`type=worksite`). Destroy is blocked if a non-terminal rental uses it.
- FormRequests: `CheckoutRequest` (`from` after_or_equal today, `until` after_or_equal from, `id_location` nullable and must be the client's own worksite, or new-worksite fields `address`/`postal_code`/`municipality` in the config keys), `PaymentRequest`, `WorksiteRequest`.
- **Dummy payment form** (`payments/create.blade.php`) with the `x-dummy-data-notice` component at the top. It's a prominent banner: **"Pagamento simulado — os dados abaixo são fictícios e nenhum valor será cobrado."** Extract the card inputs into a reusable partial (`payments/_dummy-card-fields.blade.php`) so Block 11's extension page reuses it. Fields come **prefilled**: holder = client name, number `4242 4242 4242 4242`, expiry 2 years ahead (`MM/AA`), CVC `123`. Validation: holder required. Number required, 16 digits once spaces are stripped. Expiry regex `/^(0[1-9]|1[0-2])\/\d{2}$/` and `Carbon::createFromFormat('m/y', $v)->endOfMonth()->isFuture()`. CVC 3 digits. Users can edit the values and validation still applies. Only the last 4 digits are stored.
- Routes: group `['not-admin', 'auth:client', 'can:rent']`:
  - `/carrinho` (`cart.index`), `POST /carrinho/{equipment}` (`cart.add`), `DELETE /carrinho/{equipment}` (`cart.remove`), `DELETE /carrinho` (`cart.clear`)
  - `/checkout` (`checkout.create`), `POST /checkout` (`checkout.store`)
  - `/alugueres/{rental}/pagamento` (`payment.create`), `POST` same (`payment.store`), `/alugueres/{rental}/confirmacao` (`payment.confirmation`)
  - Within `['not-admin', 'auth:client']` (prefix `/conta`): `/conta/alugueres` (`client.rentals.index`), `/conta/alugueres/{rental}` (`client.rentals.show`), `POST /conta/alugueres/{rental}/cancelar` (`client.rentals.cancel`), `resource /conta/obras` (`client.worksites.*`)
  - Route model binding: `{rental}` → `RentalRecord` (key `id_record`). Every client route authorizes with `RentalRecordPolicy`.
- Guest hitting `GET /carrinho` or `GET /checkout` is redirected to login and returns via `intended`. (Guests on `catalog.show` see the GET "Entrar para alugar" link from Block 09 rather than a POST button, avoiding post-login 405s.)

## Acceptance criteria
- End-to-end in the browser: login as `cliente@demo.pt`, add 2 units, checkout with a new worksite, see a quote with discount and delivery, pay with the prefilled dummy card, see the confirmation, then the rental appears as "Reservado". Those units now show as unavailable for those dates in the catalogue. Cancel the rental and they're available again.
- Admin hitting any of these routes gets 403 with the message. No cart UI for admins.
- Full suite green.

## Tests to write (`tests/Feature/Rental/`)
- `CartTest`: add, remove, clear, count shown in the header, the same pin twice is stored once, guest gets redirected to login, admin gets 403.
- `CheckoutTest`: page lists cart items. Quote preview shows the total. Store creates a `pending_payment` rental with the correct pins, price and destination, clears the cart and redirects to payment. Creating a new worksite saves its coordinates. Another client's worksite fails validation. Unavailable unit returns with an error flash. Empty cart redirects to the cart with an error.
- `PaymentTest`: the form is prefilled and shows the dummy notice text. Valid submit creates a payment with last4 `4242` (and the full number is NOT in the DB, `assertDatabaseMissing`), the rental becomes `reserved` and the confirmation renders. Invalid expiry/CVC/number shows errors. Paying an already-reserved rental fails. Paying another client's rental gets 403. Payment fails if another rental reserved the same unit in the meantime.
- `ClientRentalsTest`: index shows only own rentals by tab. Show own gets 200, another's gets 403. Cancel a pending or reserved rental becomes cancelled and frees availability. Cancelling a returned rental shows an error.
- `WorksiteTest`: CRUD own. Can't edit another's (403). Can't delete one in use.
- `AdminCannotRentTest` (replace the temporary route test from Block 05 with real routes): admin gets 403 on `cart.index`, `cart.add`, `checkout.create` and `checkout.store`.
- Full suite green.

## Out of scope
Return, extension and support (11). Dashboards (12).
