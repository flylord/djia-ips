# Interfaces exposed by the plugin

For outbound Payten calls see [integrations.md](integrations.md).

## HTTP

| Endpoint | Method | Auth | Handler |
|---|---|---|---|
| `/wc-api/djia_ips_return?result=success|fail|cancel&ref={return_token}` | GET (browser redirect) | Unguessable `ref` token | `Controllers\ReturnController::handle` via `woocommerce_api_djia_ips_return` |
| `/wp-json/djia-ips/v1/callback` | POST, JSON | Public (`permission_callback` is `__return_true`) | `Controllers\CallbackController::handle` |
| `admin-ajax.php?action=djia_ips_check_status` | POST | Nonce (action `djia_ips_check_status`, field `security`) and `manage_woocommerce`. Registered with `wp_ajax_` only, logged in users | `Admin\AjaxHandler::check_status` |

Callback contract (`CallbackPayload`): all of `tid`, `amount`, `orderId`, `responseCode`, `paymentReference` must be present scalar non empty strings.

- Body not JSON: `400 {"received": false}`, logged with error `Body is not JSON`. A `rest_pre_dispatch` filter answers before core's own JSON error.
- Anything else: `200 {"received": true}`, including unknown `orderId`, `tid` mismatch, amount mismatch or missing fields. The reason is stored in the `error` column of the log row; only a clean match triggers `PaymentStatusService::refresh()`.

Return endpoint outcomes: paid goes to the gateway return URL (thank you page); failed or cancelled to the checkout page with a notice; anything else to the order received page with a "Plaćanje se proverava" notice; unknown or missing token goes to the cart with an error notice.

AJAX response: `{success: true, data: {html}}` with the refreshed attempts table; errors 403 (bad nonce or capability) and 404 (no attempts).

## Admin pages

- WooCommerce > IPS transakcije, slug `djia-ips-transactions`, capability `manage_woocommerce`. Query filters: `status`, `order_id`, `term`, `date_from`, `date_to`, `paged`; 50 per page.
- Order screen metabox `djia_ips_attempts` titled "IPS Skeniraj".

## WP-CLI (`wp djia-ips`)

| Command | Behavior |
|---|---|
| `status <order_id>` | Refreshes every attempt of the order, prints a table |
| `reconcile` | Runs `ReconcileAction::reconcile()` now |
| `test-ips <order_id> [--wait] [--interval=<s>]` | Refuses missing or paid orders, calls `PaymentService::start()`, prints attempt, IPS order id and QR link; on failure prints each API log row written during the call; `--wait` polls until a final status or the payment timeout |

## WordPress actions fired

`djia_ips_attempt_started`, `djia_ips_attempt_paid` (see [architecture.md](architecture.md)). Filters used: `woocommerce_cancel_unpaid_order`, `rest_pre_dispatch`, `woocommerce_valid_order_statuses_for_payment_complete`.
