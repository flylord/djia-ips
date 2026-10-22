# Djia IPS

IPS Skeniraj payment gateway for WooCommerce (Payten IPS PGW). Under construction: the plugin
currently activates, creates its tables and declares WooCommerce compatibility. The gateway
itself is added in later steps.

## Requirements

- PHP 8.4
- WordPress 6.2 or newer
- WooCommerce 11.0 or newer

## Installation

```
composer install
```

Activate the plugin in WordPress. The tables are created on activation and by the migrations on the next load.

## Tables

| Table | Purpose |
|---|---|
| `{prefix}djia_ips_attempts` | One row per payment attempt |
| `{prefix}djia_ips_api_requests` | Log of API traffic (endpoint, method, full URL, bodies, status) |

Executed migrations are tracked in the option `djia_ips_executed_migrations`.

## WooCommerce compatibility

Declared on `before_woocommerce_init`: custom order tables (HPOS) compatible, cart and checkout blocks incompatible.

## Staff tools

- Order screen metabox "IPS Skeniraj": all attempts and a "Proveri status" button.
- WooCommerce > IPS transakcije: filterable list of attempts for reconciliation.
- `wp djia-ips status <order_id>`, `wp djia-ips reconcile` and `wp djia-ips test-ips <order_id> [--wait]` (starts an IPS payment, prints the QR link, with `--wait` polls until the attempt is final, on failure prints the API error, request and response).
- Daily Action Scheduler action `djia_ips_api_log_cleanup` deletes API log rows older than 90 days. Attempts are never deleted.

## Uninstall

Deleting the plugin drops both tables and removes every `djia_ips_*` option and transient.
