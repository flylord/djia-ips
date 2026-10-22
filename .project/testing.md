# Testing

- No automated tests, no PHPUnit config, no CI workflow in the repo.
- Rector is configured (`rector.php`, `composer rector`, `composer rector-fix`) but is FORBIDDEN to run (`CLAUDE.md`). Do not use it as a check.
- Manual and operational checks: `wp djia-ips test-ips <order_id> --wait` (live Payten), `wp djia-ips status <order_id>`, `wp djia-ips reconcile`, the order metabox button, WooCommerce > IPS transakcije, and the `djia_ips_api_requests` table.
- `UPDATES.md` records ad hoc container verification (migration columns, failing `generateToken` path, order 661370). The Payten success path and `--wait` are recorded as not verified.
- Run PHP commands inside the `alteo-wordpress` container.

Gaps: no tests for status transitions, duplicate payment, late payment, callback validation, or the reconcile selection.
