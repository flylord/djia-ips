# Known issues and open questions

Observations verified in source unless marked otherwise.

1. **Stub left in `PaymentService::refreshOpenAttempts()`**: it still has the comment "Stub until task 07", loads open attempts and returns `false`. Task 07 (`PaymentStatusService`) exists, so open attempts are not refreshed before a new attempt starts. A late payment on an older open attempt is still caught later by `applyPaid()` (`hasOtherPaid` adds a duplicate payment note).
2. **Payten success path unverified**: the test environment answered `generateToken` with HTTP 401 (`CLAUDE.md`, `UPDATES.md`).
3. **`error` attempts are never retried or reconciled**: `findForReconcile()` selects open attempts and failed, cancelled, expired ones from the last day only.
4. **Paid attempts are never rechecked**: `refresh()` returns early for `paid`.
5. **Not paid with no `fail` or `cancel` return result stays open** until the expiry action or reconcile marks it `expired` (`PaymentStatusService::applyNotPaid`).
6. **Uninstall leaves** the `woocommerce_djia_ips_settings` option (name does not match `djia_ips_%`) and the order meta `_djia_ips_*`.
7. **`PluginService::deactivate()` is empty**; scheduled actions are removed by `MainDjiaIps::deactivate()`.
8. **Empty or placeholder directories**: `src/Ajax/`, `languages/` (no translations).
9. **`README.md` is stale**: it says the plugin only creates tables and the gateway is "added in later steps", which the code contradicts.
10. **`CLAUDE.md` refers to `temp/IPS/...` spec and task files** that are not in this checkout.
11. **Without Action Scheduler** all scheduling is skipped silently (`function_exists` guards); only the return and callback paths confirm payments then.
12. **Bricks thank you template 434094 does not call the thank you hook** (from `CLAUDE.md`, not verifiable here), so the C13 block would not show on that template.
13. **`djia_ips_api_requests` has no index on `created_at` or `ips_order_id`**; cleanup and lookups scan the table. Fine at small volume, hypothesis for large.
14. **Refund**: no Payten refund call; staff refund through the bank (admin notice).
