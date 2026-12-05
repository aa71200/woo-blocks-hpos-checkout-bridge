# Woo Blocks & HPOS Checkout Bridge

[![Portfolio checks](https://github.com/aa71200/woo-blocks-hpos-checkout-bridge/actions/workflows/checks.yml/badge.svg)](https://github.com/aa71200/woo-blocks-hpos-checkout-bridge/actions/workflows/checks.yml)

Adds an optional **VAT ID** (`_codexa_vat_id`) and **Delivery Note** (`_codexa_delivery_note`, max 200 chars) to WooCommerce across both **Classic Checkout** and **Checkout Block (Store API)**, storing everything through `WC_Order` CRUD so it works cleanly with HPOS enabled.

## Architecture

```mermaid
flowchart TD
  C["Classic Shortcode Checkout (woocommerce_after_order_notes + nonce)"] --> V["FieldValidator"]
  B["Checkout Block (CheckoutIntegration + Store API codexa-checkout-bridge)"] --> V
  V --> R["OrderMetaRepository (WC_Order CRUD / HPOS-safe)"]
  R --> O["Order Admin, Customer Details & Emails"]
```

| Checkout Path | How Fields Are Wired |
| --- | --- |
| **Classic Shortcode** | Registered on `woocommerce_after_order_notes`, verified with a checkout nonce, and saved on order creation. |
| **Checkout Block** | `CheckoutIntegration` renders the inner block, `ExtendSchema` exposes `codexa-checkout-bridge` on Store API, and `woocommerce_store_api_checkout_update_order_from_request` validates and persists data before save. |

## Install & quick verification

Requires WordPress `6.4+`, PHP `8.1+`, and WooCommerce `8.5+` (includes compiled `build/` assets and a PSR-4 autoloader fallback).

On a staging/disposable site, you can run the built-in WP-CLI smoke check (creates a temporary order, validates storage, and cleans it up):

```bash
wp codexa verify-hpos
```

## Development & checks

```bash
# PHP unit tests & coding standards
composer install
composer test
composer phpcs

# Block assets build & syntax check
npm install
npm run build
node --check build/index.js
```

> Tested end-to-end on WordPress 7.1.5 / WooCommerce 11.3.1 (Classic + Block Checkout) and WordPress 6.4 / WooCommerce 8.5 (Classic flow + HPOS smoke check; Block Checkout on 8.5 unverified).

[GPL-2.0-or-later](LICENSE)
