# Architecture

## Boot sequence

1. `djia-ips.php` defines `DJIA_IPS_VERSION` and `DJIA_IPS_DEVELOP`, includes `djia-ips-config.php`, and only continues when `woocommerce/woocommerce.php` is active (otherwise an admin notice).
2. `djia_ips_config()` builds the `Container` with a registry: `Symfony\Component\HttpFoundation\Request`, `wpdb`, and the string params `plugin_file`, `plugin_path`, `plugin_url`.
3. `MainDjiaIps::init()` registers activation and deactivation hooks, runs the migrations on every load, then `actions()`.
4. `actions()` wires: `plugins_loaded` text domain, `before_woocommerce_init` compatibility, `woocommerce_payment_gateways` (adds `IpsGateway::init()`), `Admin` (admin only), `ReturnController`, `CallbackController`, then `PaymentSchedulerService`, `ReconcileAction`, `ApiLogCleanupAction`, `OrderHooksService`, `PaymentConfirmationService`, and the WP-CLI command when `WP_CLI` is defined.

## Container

`src/System/Container.php` autowires by reflection: class type hints resolve through `get()`, builtin typed constructor params resolve from the registry by parameter name (`$plugin_url`, `$plugin_path`, `$plugin_file`). Copied verbatim from `djia-bex`, never modified. Observation: `set()` only overwrites keys already in the registry, so autowired classes are not cached and each `get()` builds a new instance. Services are stateless `readonly` classes, so this has no visible effect.

## Layers

| Layer | Namespace | Role |
|---|---|---|
| Entry | `MainDjiaIps`, `Gateways\IpsGateway` | WordPress and WooCommerce wiring |
| Controllers | `Controllers\` | Return redirect, REST callback |
| Services | `Services\` | Payment flow, status, scheduling, token, config, confirmation |
| API | `Api\` | `IpsApi` (two business calls), `IpsRequestClient` (HTTP, logging) |
| Repositories | `Repositories\` | All `$wpdb` access for the two tables |
| Value objects and enums | `Helpers\ValueObjects`, `Enums\` | `Attempt`, request and result objects, `AttemptStatus`, `ReturnResult` |
| Admin | `Admin\`, `Templates\` | Metabox, page, AJAX, HTML templates |
| Background | `Crons\`, `Services\PaymentSchedulerService` | Action Scheduler jobs |

## Core data flow

```mermaid
flowchart LR
  C[Checkout] --> G[IpsGateway::process_payment]
  G --> P[PaymentService::start]
  P --> A[(djia_ips_attempts)]
  P --> I[IpsApi::eCommerce]
  I --> Y[Payten]
  P -->|redirect to QR URL| Q[Customer scans QR]
  Q --> R[ReturnController]
  Y -->|callback| CB[CallbackController]
  S[Action Scheduler and reconcile] --> PS
  R --> PS[PaymentStatusService::refresh]
  CB --> PS
  PS --> K[IpsApi::checkStatus]
  PS --> O[WC order: payment_complete / failed]
```

Every confirmation path ends in `PaymentStatusService::refresh()`, which asks Payten (`checkStatus`) and never trusts the redirect or callback payload for the paid decision. See [workflows/payment-lifecycle.md](workflows/payment-lifecycle.md).

## Internal events

- `djia_ips_attempt_started` (attempt id), fired by `PaymentService::start()`, listened by `PaymentSchedulerService::schedule`.
- `djia_ips_attempt_paid` (attempt id), fired by `PaymentStatusService::applyPaid()`, listened by `PaymentSchedulerService::unschedule`.

## Design notes

- Payment completion is idempotent at the database level: `AttemptRepository::markPaid()` updates `WHERE status <> 'paid'` and returns true only for the one caller that changed exactly one row.
- WooCommerce 11 `payment_complete()` returns `true` for any status, so `PaymentStatusService::completeOrder()` checks the order status against `woocommerce_valid_order_statuses_for_payment_complete` itself (from `CLAUDE.md`, consistent with code).
