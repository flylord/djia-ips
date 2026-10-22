# Payment lifecycle

Cross feature flow: checkout, Payten QR, confirmation, expiry. Modules: [payment](../modules/payment.md), [return and callback](../modules/return-and-callback.md), [scheduling](../modules/scheduling.md).

```mermaid
sequenceDiagram
  participant C as Customer
  participant W as WooCommerce plugin
  participant P as Payten
  C->>W: submit checkout (djia_ips)
  W->>W: insert attempt (created)
  W->>P: generateToken (if not cached), eCommerce
  P-->>W: QR URL
  W->>W: attempt pending, schedule checks 2/5/10 min and expiry
  W-->>C: redirect to QR URL
  C->>P: scan and pay in bank app
  par browser
    P-->>C: redirect to success, fail or cancel URL
    C->>W: GET return endpoint
  and server
    P->>W: POST callback
  and time
    W->>W: scheduled check, expiry, hourly reconcile
  end
  W->>P: checkStatus
  P-->>W: responseCode, paymentReference
  alt responseCode 00
    W->>W: attempt paid, order payment_complete, unschedule
  else not paid and return result fail or cancel
    W->>W: attempt failed or cancelled, order failed
  else open at timeout
    W->>W: attempt expired, order failed
  end
```

State summary:

| From | Event | To |
|---|---|---|
| (new) | attempt inserted | `created` |
| `created` | eCommerce ok | `pending` |
| `created` | eCommerce error | `error` |
| open | checkStatus `00` | `paid` |
| open | not paid and return result `fail` | `failed` |
| open | not paid and return result `cancel` | `cancelled` |
| open | expiry or reconcile with no payment | `expired` |
| `failed`, `cancelled`, `expired` | later reconcile finds `00` | `paid` (late payment, order note) |

Order side: paid calls `payment_complete()` (notes when the order status is not eligible, when another attempt is already paid, or when the order was cancelled); failure sets `failed` only for `pending` or `on-hold` orders with no other open or paid attempt; a retry moves a `failed` order back to `pending`.

Failure of the Payten status call at any point leaves state unchanged; the next scheduled check or reconcile retries.
