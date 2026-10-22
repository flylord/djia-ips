# Payment confirmation block

## Responsibility

Prints the "IPS Skeniraj potvrda o plaćanju" block: outcome, merchant data and transaction data (spec items C13 for success, C14 for failure text).

## Entry points and key files

- `src/Services/PaymentConfirmationService.php`: hooks and data assembly (`build()`)
- `src/Templates/PaymentConfirmation.php`: HTML and plain text rendering

## Behavior and data flow

Hooks: `woocommerce_thankyou_djia_ips` and `woocommerce_email_after_order_table` (only for the email ids `customer_processing_order`, `customer_completed_order`, `customer_on_hold_order`, `customer_failed_order`, `new_order`, and only IPS orders).

`build()` decides the outcome:

- paid: order meta `_djia_ips_payment_reference` is non empty, text "Plaćanje je izvršeno"
- failed: not paid and (order status `failed` or latest attempt `failed`, `cancelled` or `expired`), C14 text
- otherwise "Plaćanje se proverava"

Merchant rows: site name, PIB (gateway setting), address from WooCommerce store options, from email. Transaction rows: order number, amount, order status, merchant account, and when paid the RP reference and paid date. Empty values are dropped.

## Important constraints

The Bricks thank you template does not call the hook yet, so the block depends on the theme template (see [../known-issues.md](../known-issues.md)).

## Source references

`PaymentConfirmationService::{render_thankyou, render_email, build, merchant}`, `PaymentConfirmation::render`.
