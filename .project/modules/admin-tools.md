# Admin tools

## Responsibility

Let staff see and recheck attempts without touching the database.

## Entry points and key files

- `src/Admin/Admin.php`: wires the three parts, prints the refund notice on IPS order screens
- `src/Admin/OrderMetabox.php`: side metabox `djia_ips_attempts`, enqueues `public/js/djia-ips-admin.js` and `public/css/djia-ips-admin.css` on the order screen only
- `src/Admin/AjaxHandler.php`: `djia_ips_check_status`
- `src/Admin/TransactionsPage.php` with `src/Templates/TransactionsGrid.php` and `AttemptsTable.php`
- `src/Commands/IpsCommand.php`: WP-CLI

## Behavior and data flow

Metabox lists the order's attempts (number, `orderId`, status with response code, RP reference). "Proveri status" posts `order_id`, `action` and `security` (nonce) to `admin-ajax.php`; the handler refreshes every attempt of the order and returns the re-rendered table. The transactions page filters `djia_ips_attempts` by status, order id, `orderId` or reference text, and dates. Details and commands: [../api.md](../api.md).

## Business rules and edge cases

- Admin classes are only built when `is_admin()`; the WP-CLI command only when `WP_CLI` is defined.
- Refund notice: "Povraćaj IPS uplate se radi preko banke. WooCommerce povraćaj samo beleži iznos, novac ne vraća."
- `test-ips` creates a real attempt (and a Payten call); it adds an `error` row when Payten fails.

## Source references

`OrderMetabox::{register, render, enqueue}`, `AjaxHandler::check_status`, `TransactionsPage::{admin_menu, render, filters}`, `IpsCommand::{status, test_ips, reconcile}`.
