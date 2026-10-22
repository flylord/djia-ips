# Payten API client

## Responsibility

Authenticated JSON calls to Payten with logging of every exchange. No order or attempt logic.

## Entry points and key files

- `src/Api/IpsApi.php`: `eCommerce()`, `checkStatus()`
- `src/Api/IpsRequestClient.php`: `post()` HTTP, validation, logging
- `src/Services/TokenService.php`: token cache, 401 retry
- `src/Repositories/ApiRequestRepository.php`: `log()` and masking
- `src/Helpers/ValueObjects/{AuthorizationRequest,AuthorizationResult,StatusResult,TokenResult}.php`, `src/Exceptions/IpsRequestException.php`

## Behavior and data flow

`IpsApi` wraps each call in `TokenService::call()`: get a cached or new token, run the request, on `httpStatus === 401` forget the token and run once more with a new one. `IpsRequestClient::post()` builds headers, `wp_remote_post`, measures duration, then in all outcomes writes one `djia_ips_api_requests` row: transport error, non 2xx, invalid JSON, missing required field, success. Endpoints, bodies and fields are in [../integrations.md](../integrations.md).

## Business rules and edge cases

- `eCommerce` accepts a plain text 2xx body as the QR URL; the other two endpoints require JSON.
- `required_fields` must be present, scalar and non empty.
- `tokenExpiryTime` falls back to the misspelled `tokenExpiriyTime`; a lifetime of 0 or less after the 60 second margin means the token is not cached.
- Order id given to the log is the `ips_order_id` (null for `generateToken`).

## Important constraints

- Do not add other logging; this table is the API log ([../conventions.md](../conventions.md)).
- Tokens are masked in stored bodies and headers.

## Source references

`TokenService::{getToken, call, generate}`, `IpsRequestClient::{post, findSimilarField, formatHeaders}`, `ApiRequestRepository::mask_token`.
