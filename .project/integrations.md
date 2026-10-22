# Integrations

## Payten IPS PGW (outbound)

Base URL from the constant `DJIA_IPS_BASE_URL`, `user_id` from `DJIA_IPS_USER_ID`, terminal id from `DJIA_IPS_TID` (see [configuration.md](configuration.md)). All calls are `POST` with JSON through `Api\IpsRequestClient::post()`, timeout 30 seconds.

| Endpoint | Method in code | Request body | Required response fields |
|---|---|---|---|
| `/res/v1/generateToken` | `TokenService::generate` | `userId`, `tid` | `sessionToken` (`tokenExpiryTime` read, also the misspelled `tokenExpiriyTime`; missing means 0 and no caching) |
| `/ips/v2/eCommerce` | `IpsApi::eCommerce` | `tid`, `amount`, `orderId`, `successSiteURL`, `failSiteURL`, `cancelSiteURL`, optional `callbackURL` | `qrCodeURL`. A non JSON 2xx body is accepted as the bare QR URL |
| `/ips/v2/checkStatus` | `IpsApi::checkStatus` | `tid`, `amount` (2 decimals), `orderId` | `responseCode`, `paymentReference` |

Headers: `Content-Type` and `Accept` `application/json`. With a token: `Authorization: Bearer <token>` and `Terminal-Identification: <tid>`.

Paid means `responseCode === '00'` (`StatusResult::CODE_PAID`). Any other code is "not paid" and is only final when the return URL reported `fail` or `cancel`, or when the attempt expires.

Error handling: HTTP outside 2xx, transport errors, non JSON (except the eCommerce case) and missing fields throw `IpsRequestException` (carries `httpStatus`) after logging. A missing field error names a similarly spelled field Payten sent (Levenshtein 2 or less). `TokenService::call()` retries once with a fresh token on HTTP 401.

Token cache: transient `djia_ips_token_{tid}` for `min(tokenExpiryTime, 3600) - 60` seconds.

Not implemented: refund service (`/ips/v2/refund`) from the spec. Rate limits: not documented in the repo. Spec: `docs/IPS-PGW-Service-Specification.md`.

## Payten (inbound)

Payten POSTs the callback to the URL sent as `callbackURL` (`rest_url('djia-ips/v1/callback')`). Customer browser returns to the three `*SiteURL`s built by `PaymentService::returnUrl()` (`WC()->api_request_url('djia_ips_return')` plus `result` and `ref`).

## WooCommerce and WordPress

- `WC_Payment_Gateway` subclass, `wc_get_order`, `payment_complete()`, order notes, `update_status('failed')`, order meta, HPOS compatible API only.
- Emails: `woocommerce_email_after_order_table` for `customer_processing_order`, `customer_completed_order`, `customer_on_hold_order`, `customer_failed_order`, `new_order`.
- Action Scheduler (`as_schedule_single_action`, `as_schedule_recurring_action`, `as_unschedule_all_actions`, `as_has_scheduled_action`); every call is guarded by `function_exists`, so without Action Scheduler scheduling silently does nothing.
- Bricks thank you template 434094 (from `CLAUDE.md`): does not call `woocommerce_thankyou` hooks yet. Not verified, outside the plugin.
