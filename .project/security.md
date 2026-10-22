# Security

No security audit was performed; this lists observed controls.

- Public inputs: the return endpoint (`ref` token, `result`) and the REST callback (JSON body). Neither is authenticated beyond that.
- Callback is not trusted for the paid decision: it only triggers `refresh()`, which asks Payten with the stored `tid`, `amount` and `orderId`. Mismatches in `tid` or `amount` are logged and ignored.
- Return token is 128 bit random, unique, stored per attempt. An unknown token redirects to the cart.
- Admin AJAX: nonce plus `manage_woocommerce`. Transactions page: `manage_woocommerce`, filters sanitized, dates checked with a regex. SQL goes through `$wpdb->prepare` with placeholders (`LIKE` uses `esc_like`).
- Secrets: credentials live in `wp-config.php` constants. The session token is masked in logged bodies and headers. The TID and API user id are sent to Payten; the user id is not displayed.
- The API log stores full request and response bodies (order ids, amounts, payment references) for 90 days. It does not hold customer names or addresses (the request carries none).
- Output escaping: templates use `esc_*`; the confirmation block is escaped in the template and passed through `wp_kses_post` for HTML.
- Redirects use `wp_safe_redirect`.
- Observation: the callback endpoint answers 200 with `received: true` for unknown orders, so it does not reveal which `orderId`s exist.
