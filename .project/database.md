# Database

Two custom tables created with `dbDelta`, prefix from `$wpdb->prefix`. All access is in `src/Repositories/`.

## `{prefix}djia_ips_attempts` (`AttemptRepository::schema()`)

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `order_id` | BIGINT UNSIGNED | WooCommerce order id, indexed |
| `attempt` | SMALLINT UNSIGNED | 1 based per order, `MAX(attempt)+1` |
| `ips_order_id` | VARCHAR(20) UNIQUE | `{order_id}N{attempt}`, sent to Payten as `orderId` |
| `tid` | VARCHAR(16) | Terminal id at creation time |
| `return_token` | CHAR(32) UNIQUE | `bin2hex(random_bytes(16))`, carried in the return URLs as `ref` |
| `amount` | DECIMAL(12,2) | Order total, `wc_format_decimal(..., 2)` |
| `status` | VARCHAR(20) | `AttemptStatus` value |
| `response_code` | VARCHAR(10) | Last `checkStatus` responseCode |
| `payment_reference` | VARCHAR(64) | Payten `paymentReference` (RP reference) |
| `qr_code_url` | VARCHAR(500) | |
| `return_result` | VARCHAR(10) | `success`, `fail`, `cancel` from the return URL |
| `created_at`, `updated_at` | DATETIME | `current_time('mysql')` |
| `paid_at`, `last_checked_at` | DATETIME NULL | |

Indexes: `ips_order_id` unique, `return_token` unique, `order_id`, `status_created_at (status, created_at)`.

Statuses (`Enums\AttemptStatus`): `created`, `error`, `pending`, `paid`, `failed`, `cancelled`, `expired`. Open means `created` or `pending` (`isOpen()`).

Status transitions in code:

- insert: `created`
- `markPending` after a successful `eCommerce`; `markError` when the API call throws
- `markPaid` (atomic, any status except `paid`), `markFinal` for `failed`, `cancelled`, `expired`

## `{prefix}djia_ips_api_requests` (`ApiRequestRepository::schema()`)

Columns: `id`, `endpoint` (`generateToken`, `eCommerce`, `checkStatus`, `callback`), `method`, `url` (cut to 500), `ips_order_id`, `http_status`, `request_headers`, `request_body`, `response_body`, `error` (cut to 500), `duration_ms`, `created_at`. No indexes besides the primary key. Rows older than 90 days are deleted daily ([modules/scheduling.md](modules/scheduling.md)). `sessionToken` values in bodies are replaced by `***`; the bearer header is logged as `Bearer *** (N chars)`.

## Migrations

`DatabaseMigrationService` runs registered migrations on every plugin load and records executed ids in the option `djia_ips_executed_migrations`. A failing migration stops the run and shows an admin notice for `manage_options` users.

| Id | Effect |
|---|---|
| `create_attempts_table` | dbDelta attempts table, checks it exists |
| `create_api_requests_table` | dbDelta API log table |
| `add_method_url_to_api_requests` | dbDelta again, checks `method` and `url` columns |
| `add_request_headers_to_api_requests` | dbDelta again, checks `request_headers` |

Activation also calls `install()` on both repositories.

## Order meta (written by `PaymentStatusService::completeOrder()`)

`_djia_ips_ips_order_id`, `_djia_ips_payment_reference`, `_djia_ips_paid_at`. The confirmation block treats a non empty `_djia_ips_payment_reference` as "paid".

## Options and transients

| Name | Purpose |
|---|---|
| `djia_ips_executed_migrations` | Migration ledger |
| `woocommerce_djia_ips_settings` | Gateway settings (WooCommerce standard) |
| transient `djia_ips_token_{tid}` | Cached Payten session token |

## Lifecycle

`PluginService::uninstall()` drops both tables (`deinstall()` on each repository) and deletes options and transients matching `djia_ips_%`. The gateway settings option and order meta are not matched, see [known-issues.md](known-issues.md).
