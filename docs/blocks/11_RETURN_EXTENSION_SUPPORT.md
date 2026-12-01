# BLOCK 11 — Rental lifecycle: return, extension, technical support (client side)

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 10. Covers: RF08 (client part), RF09, RF10.

## Goal
Wire the remaining client actions on `client.rentals.show`. Each is a full working flow with confirmation, feedback and its effect visible elsewhere (availability, dashboard, admin lists).

## Required changes

### Create
- `app/Http/Controllers/Client/ReturnController.php`: `store(RentalRecord)`. Policy `return` (owner) + state `active`. Calls `Rentals::return($rental, today())`. Flash "Devolução registada. Obrigado!". The equipment is available again right away, because `returned` is a non-blocking status in `AvailabilityService`. Confirm this with a test and don't add new logic for it.
- `app/Http/Controllers/Client/ExtensionController.php`:
  - `create(RentalRecord)`: policy `extend` + state reserved/active. Form with a new max return date (min = current max + 1). "Calcular" shows `Rentals::quoteExtension` (extra days, discount tier, delta) and, if available, the **dummy payment form** (reuse the partial from Block 10, prefilled, with the notice).
  - `store(ExtensionRequest, RentalRecord)`: `Rentals::extend($rental, $newUntil, PaymentData)`. On `EquipmentUnavailable`, go back with "Não é possível prolongar: o equipamento já está reservado a partir de dd/mm/aaaa." On success, flash + redirect to show (new max date, new price, the extension order and the extra payment are listed).
- `app/Http/Controllers/Client/SupportRequestController.php`:
  - `create(RentalRecord)`: policy `requestSupport` + state reserved/active. Form: `support_type` select (`avaria` Avaria, `manutencao` Manutenção, `operacao` Apoio à operação, `outro` Outro), description (required, min 10), technicians requested (1–3 select), notice "O custo da assistência está incluído no contrato."
  - `store(SupportRequest, RentalRecord)`: `Rentals::requestSupport($rental, $desc, $count, $supportType)`. Flash says how many technicians were assigned (names), or "Pedido registado; aguarda atribuição de técnico." when it's pending.
- FormRequests: `ExtensionRequest` (`new_until` date `after:` current max, plus payment fields), `SupportRequest`.
- Routes (inside `['not-admin','auth:client','can:rent']`, prefix `/conta/alugueres/{rental}`): `POST devolver` (`client.rentals.return`), `GET/POST prolongar` (`client.rentals.extend.create/store`), `GET/POST assistencia` (`client.rentals.support.create/store`).
- `client/rentals/show.blade.php`: an action bar showing only the buttons allowed by `state()->can(...)` **and** the policy. A "Pedidos" section lists orders (type, status badge, technicians, price or "Incluído", date). Overdue rentals show an "Em atraso" badge.

## Acceptance criteria
- Each action is reachable only in the states listed. Otherwise the button is hidden and a direct POST returns an error flash (`InvalidRentalTransition`) or 403 (policy).
- After an extension, the catalogue shows the unit unavailable for the extended period.
- Full suite green.

## Tests to write (`tests/Feature/Rental/`)
- `ReturnTest`: owner returns an active rental, which becomes `returned` with `return_date` = today, and the unit shows as available again for the remaining days of the original period. Returning a reserved rental (not delivered) shows an error. Another client gets 403. Admin gets 403 on this client route.
- `ExtensionTest`: the quote page shows the delta for the extra days. Successful extension updates `max_return_date` and `price` and creates an extension order (approved, price = delta) plus a payment linked to the order. Blocked by the next renter gives an error and no order or payment. A date not after the current max gives a validation error. A returned rental can't be extended.
- `SupportRequestTest`: creates a support order with price 0 and N available technicians attached (nearest first, lead technician set). Unavailable technicians aren't assigned. With no technicians available the order is `pending` with none attached. Validation of description and count. Another client gets 403.
- Full suite green.

## Out of scope
Admin-side processing of returns/deliveries/orders (13).
