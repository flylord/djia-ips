# Payment

## Responsibility

Registers the `djia_ips` gateway, creates a payment attempt, obtains the QR URL from Payten, and turns a Payten status into attempt and order state. Does not talk HTTP itself ([ips-api.md](ips-api.md)) and does not schedule jobs ([scheduling.md](scheduling.md)).

## Entry points and key files

- `src/Gateways/IpsGateway.php`: `WC_Payment_Gateway`, id `djia_ips`, settings form, `is_available()`, `process_payment()`
- `src/Services/PaymentService.php`: `start()` creates the attempt and calls `eCommerce`
- `src/Services/PaymentStatusService.php`: `refresh()`, `expire()`, paid and failed handling
- `src/Services/ConfigService.php`: constants and timeout
- `src/Repositories/AttemptRepository.php`, `src/Helpers/ValueObjects/Attempt.php`, `src/Enums/*`

## Behavior and data flow

`process_payment($order_id)` loads the order (failure notice if missing) and calls `PaymentService::start($order, $this->get_return_url($order))`.

`start()`:

1. `refreshOpenAttempts()`: stub, always false (see [../known-issues.md](../known-issues.md)).
2. `createAttempt()`: `nextAttemptNumber`, insert with `ips_order_id = {order}N{n}`, config TID, random `return_token`, order total.
3. `IpsApi::eCommerce()` with the return URLs (`result` = `success`, `fail`, `cancel`, plus `ref`) and `rest_url('djia-ips/v1/callback')`.
4. On `IpsRequestException`: `markError`, customer notice "IPS plaćanje trenutno nije dostupno...", result `failure`.
5. On success: `markPending` with the QR URL, order note "IPS plaćanje pokrenuto, pokušaj N", a `failed` order goes back to `pending`, fires `djia_ips_attempt_started`, returns redirect to the QR URL.

`refresh(Attempt)`:

- `paid` attempts return immediately.
- `checkStatus` throwing returns the unchanged status (no state change, error already logged).
- `markChecked` stores `response_code` and `last_checked_at`.
- Code `00`: `applyPaid()`. `markPaid()` is atomic; only the winner continues, fires `djia_ips_attempt_paid`, then:
  - another attempt of the order is already paid: note "Dvostruka IPS uplata, potreban povraćaj preko banke", order untouched
  - otherwise `completeOrder()`: save the three order meta keys; if the order status is not valid for payment complete, or `payment_complete()` returns false, set transaction id and add note "IPS uplata primljena za porudžbinu u statusu X, proveriti."; else note with the RP reference, plus "Kasna IPS uplata za otkazanu porudžbinu, proveriti zalihe." when the order was `cancelled`
- Other code: final only if the attempt is open and `return_result` is `fail` (becomes `failed`) or `cancel` (becomes `cancelled`); then `failOrder()`. Otherwise stays open.

`expire(Attempt)`: runs `refresh()`; if still open and re-read from the database still open, marks `expired` and `failOrder()` with "IPS plaćanje je isteklo".

`failOrder()` sets the order to `failed` only when it is `pending` or `on-hold` and no other attempt of the order is open or paid.

## Business rules and edge cases

- Gateway available only when the three constants are set and the current currency is `RSD` (order currency on the order pay endpoint).
- Amount is formatted `number_format(x, 2, '.', '')` (`Helpers\Amount`).
- `ips_order_id` max 20 characters (column and callback logging truncate).
- Gateway supports `products` only; no refunds through Payten.

## Dependencies

[ips-api.md](ips-api.md), [scheduling.md](scheduling.md) (via the two actions), [confirmation.md](confirmation.md) (reads order meta), WooCommerce.

## Tests and verification

None automated, see [../testing.md](../testing.md).

## Source references

`IpsGateway::is_available`, `PaymentService::start`, `PaymentStatusService::{refresh, applyPaid, completeOrder, applyNotPaid, expire, failOrder}`, `AttemptRepository::{insert, markPending, markError, markPaid, markFinal, hasOtherPaid, hasOtherOpenOrPaid}`.
