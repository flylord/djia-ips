# Scheduling and order hooks

## Responsibility

Make sure open attempts end in a final state even when the customer never returns and no callback arrives.

## Entry points and key files

- `src/Services/PaymentSchedulerService.php`: group `djia-ips`, hooks `djia_ips_check_attempt`, `djia_ips_expire_attempt`
- `src/Crons/ReconcileAction.php`: recurring `djia_ips_reconcile`
- `src/Crons/ApiLogCleanupAction.php`: recurring `djia_ips_api_log_cleanup`
- `src/Services/OrderHooksService.php`: filter `woocommerce_cancel_unpaid_order`

## Behavior and data flow

- On `djia_ips_attempt_started`: single actions at +2, +5, +10 minutes (`check`: `refresh()` if the attempt is still open) and at +`payment_timeout` minutes (`expire`: `PaymentStatusService::expire()` if still open).
- On `djia_ips_attempt_paid`: unschedule that attempt's check and expire actions.
- Deactivation: unschedule everything in the group.
- Reconcile (every hour, first run about one minute after registration, registered on `init` priority 20 when absent): selects up to 50 attempts that are open and older than the payment timeout, or `failed`, `cancelled`, `expired` created within the last day; open ones go to `expire()`, final ones to `refresh()`. Returns the count (used by `wp djia-ips reconcile`).
- Log cleanup (daily, first run after one hour): deletes API log rows older than 90 days; attempts are never deleted.
- `keep_order_with_open_attempt`: for IPS orders with an open attempt, returns `false` so WooCommerce's unpaid order cancellation skips the order.

## Important constraints

Needs Action Scheduler; without it `schedule()` and `unschedule()` return silently. See [../known-issues.md](../known-issues.md).

## Source references

`PaymentSchedulerService::{init, schedule, unschedule, unscheduleAll, check, expire}`, `ReconcileAction::{schedule, reconcile}`, `AttemptRepository::findForReconcile`.
