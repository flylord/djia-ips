# Djia IPS

IPS Skeniraj payment gateway for WooCommerce, on the Payten IPS PGW API. PHP 8.4, PSR-4 under
`DjiaIps\` (`src/`), service and repository layers, DJIA standard as in `djia-bex`.

Source of truth is the spec at `temp/IPS/IPS_WooCommerce_Plugin_Spec.md`, split into task files
under `temp/IPS/tasks/`.

## Rules

- Rector is FORBIDDEN to run. `rector.php`, the `rector/rector` dependency and the `composer rector` scripts stay untouched.
- All commands run inside the `alteo-wordpress` container, never on the host.
- `src/System/Container.php` and `ContainerNotCreatedException.php` are copied verbatim from `djia-bex`. Never modify them.
- All `$wpdb` access lives in `src/Repositories/`, except `PluginService` (table creation and option cleanup) and the migrations. Dropping a table is `deinstall()` on its repository.
- No new logging. API traffic goes to the `djia_ips_api_requests` table.
- User facing strings are Serbian, wrapped in `__()` with the `djia-ips` text domain.

## Current state

Scaffold, the API layer and `Services\TokenService` (cached token, one retry on HTTP 401, used by `IpsApi::eCommerce()` and `checkStatus()`): container, main class, migrations, both tables, enums, `AttemptRepository` (table definition only), `ApiRequestRepository` (schema and `log()`), `Api\IpsRequestClient`, `Api\IpsApi`, `IpsRequestException`, value objects in `Helpers/ValueObjects`. `Services\ConfigService` (the three `wp-config.php` constants) and `Gateways\IpsGateway` (id `djia_ips`, settings, constants status on the settings page, RSD only, icon). `Services\PaymentService` (`process_payment()`: inserts the attempt, calls `eCommerce`, returns the QR redirect; open attempt refresh is a stub until task 07, fires `djia_ips_attempt_started` for task 10) with `AttemptRepository` insert and lookup methods and the `Attempt` value object. `Services\PaymentStatusService::refresh(Attempt)` (task 07): `checkStatus`, atomic `paid` transition via `AttemptRepository::markPaid()`, order meta and `payment_complete()`, duplicate and late payment notes, `failed` and `cancelled` handling, fires `djia_ips_attempt_paid` for task 10. WooCommerce 11 `payment_complete()` returns `true` for any status, so the service checks the status itself. `Controllers\ReturnController` (task 08): `woocommerce_api_djia_ips_return`, stores `return_result`, runs `refresh()`, redirects to the thank you page, the checkout page (C14 notice) or the order received page ("Plaćanje se proverava"). `Controllers\CallbackController` (task 09): public `POST djia-ips/v1/callback`, logs the raw body (endpoint `callback`), finds the attempt by `orderId`, checks `tid` and `amount`, then only runs `refresh()`; answers `200 {"received": true}`, `400` for non JSON (a `rest_pre_dispatch` filter keeps core from answering first). `Services\PaymentSchedulerService` (task 10): Action Scheduler group `djia-ips`, `djia_ips_check_attempt` at 2, 5, 10 minutes and `djia_ips_expire_attempt` at `payment_timeout`, started by `djia_ips_attempt_started`, unscheduled on `djia_ips_attempt_paid` and on deactivation; `PaymentStatusService::expire()`; `Crons\ReconcileAction` (`djia_ips_reconcile`, hourly); `Services\OrderHooksService` (`woocommerce_cancel_unpaid_order` false while an attempt is open). `Services\PaymentConfirmationService` with `Templates\PaymentConfirmation` (task 11): C13 block on `woocommerce_thankyou_djia_ips` and on `woocommerce_email_after_order_table` for five email ids, C14 text on failure; `Admin\Admin` prints the refund notice on IPS orders. The Bricks thank you template (id 434094) does not call the thank you hook yet. Enhanced (task 13): `Admin\OrderMetabox` (attempts list and "Proveri status"), `Admin\AjaxHandler` (`djia_ips_check_status`, nonce key `security`, `manage_woocommerce`), `Admin\TransactionsPage` (WooCommerce > IPS transakcije), `Commands\IpsCommand` (`wp djia-ips status <order_id>`, `wp djia-ips reconcile`, `wp djia-ips test-ips <order_id> [--wait]`), `Crons\ApiLogCleanupAction` (`djia_ips_api_log_cleanup`, daily, 90 days of request log only). Not yet verified against Payten: the test environment answers `generateToken` with HTTP 401.

## Maintenance

When code is added, modified, or removed, update this file, `README.md` and `UPDATES.md`.

## Repository documentation

The canonical technical reference is [.project/README.md](.project/README.md). Before changing a feature, open the matching page under `.project/modules/` and any linked workflow, database or integration page. Treat it as a map and validate against source. After meaningful changes, update the affected `.project/` pages too.
