# Woo Blocks & HPOS Checkout Bridge

[![Portfolio checks](https://github.com/aa71200/woo-blocks-hpos-checkout-bridge/actions/workflows/checks.yml/badge.svg)](https://github.com/aa71200/woo-blocks-hpos-checkout-bridge/actions/workflows/checks.yml)

Add an optional VAT ID and delivery note to WooCommerce checkout. Both checkout paths use `FieldValidator` and `OrderMetaRepository`. The repository reads and writes order metadata with `WC_Order` CRUD.

## Where the fields go

| Checkout | Integration |
| --- | --- |
| Classic shortcode | Fields registered on `woocommerce_after_order_notes` are validated under the plugin's Classic checkout nonce and saved during order creation. |
| Checkout Block | `CheckoutIntegration` loads the inner block. `ExtendSchema` registers `codexa-checkout-bridge` on the Store API checkout route. `woocommerce_store_api_checkout_update_order_from_request` validates and attaches the values before WooCommerce saves the order. |

The order keys are `_codexa_vat_id` and `_codexa_delivery_note`. VAT validation checks format. Delivery notes are limited to 200 characters. Saved values are displayed in the order admin, order details and emails.

## Install and verify

Install the plugin folder on a WooCommerce site with WordPress 6.4+, PHP 8.1+ and WooCommerce 8.5+. The tracked `build/` assets and PHP fallback autoloader are included. On a disposable site, `wp codexa verify-hpos` checks validation and storage with a temporary order, then deletes it.

- `composer install`, `composer test`, `composer phpcs`
- `npm install`, `npm run build`, `node --check build/index.js`

Local end-to-end verification on WordPress 7.1.5 and WooCommerce 11.3.1 covered order completion and persisted HPOS fields in Classic Checkout and the Checkout Block. On WordPress 6.4 and WooCommerce 8.5, the Classic flow and HPOS smoke check passed. Block Checkout completion on 8.5 remains unverified.

[GPL-2.0-or-later](LICENSE)
