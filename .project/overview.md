# Overview

## Purpose

Lets a WooCommerce shop accept IPS Skeniraj payments (instant payment by scanning an IPS QR code in a bank app) through Payten's IPS PGW. Currency is RSD only. Texts shown to users are Serbian with the `djia-ips` text domain.

## Capabilities

- Gateway `djia_ips` on classic checkout (cart and checkout blocks are declared incompatible, HPOS declared compatible), see `src/MainDjiaIps.php`.
- One `djia_ips_attempts` row per payment attempt, so a customer can retry on the same order.
- Payment confirmed from four sources: customer return redirect, Payten callback, scheduled checks (2, 5, 10 minutes), hourly reconcile.
- Payment confirmation block (merchant and transaction data) on the thank you page and in five order emails.
- Staff tools: order metabox with "Proveri status", WooCommerce > IPS transakcije list, WP-CLI commands, admin refund notice.
- Full API traffic log in `djia_ips_api_requests`, pruned after 90 days.

## Boundaries

- Refunds are not sent to Payten. The admin notice says refunds go through the bank; the spec's refund service (`/ips/v2/refund`) is not called anywhere in `src/`.
- No cart and checkout blocks support.
- No automatic retry creation: a new attempt starts only when the customer submits checkout again.

## Users

- Customers: pay at checkout, return from Payten.
- Shop staff with `manage_woocommerce`: metabox, transactions page, AJAX status check.
- Payten: calls `POST /wp-json/djia-ips/v1/callback`.

Details: [architecture.md](architecture.md), [modules/payment.md](modules/payment.md).
