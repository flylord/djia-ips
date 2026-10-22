# Djia IPS: project documentation

IPS Skeniraj payment gateway for WooCommerce on the Payten IPS PGW API. A WordPress plugin (PHP 8.4, PSR-4 under `DjiaIps\` in `src/`) that registers one gateway (`djia_ips`), creates a payment attempt per checkout, sends the customer to a Payten QR page, and confirms payment through the return redirect, a Payten callback, scheduled checks and an hourly reconcile. Verified against source at commit `11ecde3` plus the uncommitted working tree of 2026-10-22.

## Contents

| Page | What it covers |
|---|---|
| [overview.md](overview.md) | Purpose, capabilities, boundaries |
| [architecture.md](architecture.md) | Components, boot sequence, container, data flow |
| [tech-stack.md](tech-stack.md) | Versions and dependencies |
| [directory-structure.md](directory-structure.md) | Directories and entry points |
| [database.md](database.md) | Two custom tables, migrations, order meta, options |
| [api.md](api.md) | Inbound endpoints, AJAX action, WP-CLI, hooks fired |
| [integrations.md](integrations.md) | Payten IPS PGW calls, WooCommerce, Action Scheduler |
| [configuration.md](configuration.md) | `wp-config.php` constants, gateway settings |
| [deployment.md](deployment.md) | Install, activate, uninstall, container |
| [security.md](security.md) | Trust boundaries, masking, permissions |
| [testing.md](testing.md) | What exists (nothing automated) and manual tools |
| [conventions.md](conventions.md) | Enforced and observed conventions |
| [known-issues.md](known-issues.md) | Verified limitations and unverified items |

Modules (feature-first):

- [modules/payment.md](modules/payment.md): gateway, attempt creation, status refresh, order completion
- [modules/ips-api.md](modules/ips-api.md): token, request client, API log
- [modules/return-and-callback.md](modules/return-and-callback.md): customer return and Payten callback
- [modules/scheduling.md](modules/scheduling.md): Action Scheduler checks, expiry, reconcile, log cleanup, order hooks
- [modules/confirmation.md](modules/confirmation.md): C13 and C14 payment confirmation block
- [modules/admin-tools.md](modules/admin-tools.md): order metabox, transactions page, refund notice, WP-CLI

Workflows:

- [workflows/payment-lifecycle.md](workflows/payment-lifecycle.md): checkout to paid, failed, cancelled or expired

## Where to read before changing

- Payment state or order completion: [modules/payment.md](modules/payment.md), then [workflows/payment-lifecycle.md](workflows/payment-lifecycle.md)
- Payten requests, headers, token: [modules/ips-api.md](modules/ips-api.md), [integrations.md](integrations.md)
- Schema or migrations: [database.md](database.md)
- Redirects and callback: [modules/return-and-callback.md](modules/return-and-callback.md)
- Background jobs: [modules/scheduling.md](modules/scheduling.md)
- Anything: [conventions.md](conventions.md) and the rules in the root `CLAUDE.md`

## Source documents in the repo

- `docs/IPS-PGW-Service-Specification.md`: Payten spec 1.5 transcription (with a 1.6 callback row)
- `README.md`, `UPDATES.md`: user facing readme and dated change log
- The task files `temp/IPS/IPS_WooCommerce_Plugin_Spec.md` and `temp/IPS/tasks/` named in `CLAUDE.md` are not in this checkout. Task numbers in the docs (07, 08, 09, 10, 11, 13) come from `CLAUDE.md`.

## Verification gaps

- No live Payten success path observed: `UPDATES.md` records that the test environment answers `generateToken` with HTTP 401.
- Deploy script and CI are not in the repo. Not verified.
- Bricks thank you template (id 434094) lives outside the plugin. Not verified.
- No automated tests exist.
