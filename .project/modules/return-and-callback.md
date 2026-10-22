# Return and callback

## Responsibility

Receives the two Payten signals (customer browser return, server callback) and routes them to `PaymentStatusService::refresh()`. Neither signal decides the payment outcome.

## Entry points and key files

- `src/Controllers/ReturnController.php`: hook `woocommerce_api_djia_ips_return`
- `src/Controllers/CallbackController.php`: REST route `djia-ips/v1/callback`, `rest_pre_dispatch` filter
- `src/Helpers/ValueObjects/CallbackPayload.php`, `src/Enums/ReturnResult.php`

## Behavior and data flow

Return: read `ref` and `result` from the query (via Symfony `Request`), find the attempt by `return_token`, load the order. Unknown: cart URL with error notice "Povratak sa plaćanja nije prepoznat". Known: store `return_result` (when valid), reload the attempt, run `refresh()` and redirect by resulting status:

| Status | Redirect |
|---|---|
| `paid` | Gateway `get_return_url()` (thank you), fallback order received URL |
| `failed`, `cancelled` | `wc_get_checkout_url()` with error notice (C14 text) |
| anything else | Order received URL with notice "Plaćanje se proverava. Potvrdu ćete dobiti e-mailom." |

Notices are added after ensuring a WooCommerce session cookie exists.

Callback: read raw body, decode JSON, build `CallbackPayload`, find the attempt by `orderId`, check `tid` and `amount`, write a log row with endpoint `callback`, and on a clean match call `refresh()`. Always `200 {"received": true}` except non JSON, which is `400`.

## Business rules and edge cases

- Callback `ips_order_id` in the log is cut to 20 characters.
- `responseCode` and `paymentReference` from the callback are not used; status comes from `checkStatus`.
- A `fail` or `cancel` return result is what lets `refresh()` mark an unpaid attempt final.

## Source references

`ReturnController::{handle, paidUrl, redirect}`, `CallbackController::{handle, mismatch, record, intercept_invalid_json}`.
