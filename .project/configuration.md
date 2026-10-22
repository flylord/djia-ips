# Configuration

## `wp-config.php` constants (required)

Read by `Services\ConfigService`; values are never shown on screen except the TID and the base URL host.

| Constant | Meaning |
|---|---|
| `DJIA_IPS_BASE_URL` | Payten PGW base URL (trailing slash trimmed) |
| `DJIA_IPS_USER_ID` | `userId` for `generateToken` |
| `DJIA_IPS_TID` | Terminal id (`tid`) |

If any is missing or not a non empty string, `IpsGateway::is_available()` is false and the gateway is hidden at checkout. The gateway settings page lists each constant as defined or missing.

## Gateway settings (WooCommerce > Settings > Payments, option `woocommerce_djia_ips_settings`)

| Key | Default | Use |
|---|---|---|
| `enabled` | `no` | |
| `title`, `description` | Serbian texts | Shown at checkout |
| `merchant_account` | empty | "Broj računa trgovca" in the confirmation block |
| `merchant_pib` | empty | "PIB" in the confirmation block |
| `payment_timeout` | 15 (minutes, min 1) | Expiry action delay, reconcile cutoff, `test-ips --wait` deadline. `ConfigService::getPaymentTimeout()` falls back to 15 for values below 1 |

## Code constants

- `DJIA_IPS_VERSION` (`1.0.0`) and `DJIA_IPS_DEVELOP` (`true`, defined with `define()` "because of deploy script" per a comment in `djia-ips.php`).
- Fixed behavior: check delays 2, 5, 10 minutes, reconcile hourly, batch 50, log retention 90 days, API timeout 30 seconds, token cap 3600 seconds.

## Environments

No per environment config files. Test versus production Payten is selected only by the constants.
