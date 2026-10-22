# Tech stack

| Item | Version | Source |
|---|---|---|
| PHP | 8.4 (typed class constants, `readonly` classes, `never`) | `composer.json`, `Dockerfile` (`php:8.4-cli`) |
| WordPress | 6.2 or newer | `djia-ips.php` header, `update-info.json` |
| WooCommerce | 11.0 or newer, `Requires Plugins: woocommerce` | `djia-ips.php` header |
| `symfony/http-foundation` | `^6.4`, locked v6.4.48 | `composer.json`, `composer.lock` |
| `rector/rector` (dev) | `^2.0`, locked 2.7.0 | `composer.lock`. FORBIDDEN to run, see `CLAUDE.md` |
| Action Scheduler | Provided by WooCommerce, used through `as_*` functions | `PaymentSchedulerService` |
| WP-CLI | Optional | `Commands\IpsCommand` |
| jQuery | WordPress bundled, admin metabox script | `public/js/djia-ips-admin.js` |

Autoload: PSR-4 `DjiaIps\` to `src/` (`composer.json`). `vendor/` is git ignored.

The `Dockerfile` in the repo root is a PHP 8.4 CLI image with intl, gd, zip, pdo_mysql, curl and Composer. The commands run in the `alteo-wordpress` container per `CLAUDE.md`; that container's definition is not in this repo.
