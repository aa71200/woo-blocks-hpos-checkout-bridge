# Woo Blocks & HPOS Checkout Bridge

**By [Amirhossein · CodexaWP](https://github.com/aa71200)**

Production-grade WooCommerce plugin demonstrating clean migration and **dual-mode B2B checkout field support** across both **Classic Checkout** (`[woocommerce_checkout]`) and **Block Checkout** (Store API), engineered with **100% HPOS (High-Performance Order Storage)** compatibility and zero duplicated business logic.

---

## Why This Matters for WooCommerce Agencies

Agencies maintaining high-volume B2B WooCommerce stores face a common migration bottleneck: legacy checkout customizations built around `woocommerce_checkout_fields`, `$_POST` hooks, and `update_post_meta()` silently break when stores enable **Block Checkout** or migrate to **HPOS (`custom_order_tables`)**.

This repository provides a battle-tested reference architecture that allows agencies to:

- **Support Classic and Block Checkout simultaneously** during phased store migrations.
- **Eliminate duplicated validation and storage logic** through a shared Domain Layer (`FieldValidator` + `OrderMetaRepository`).
- **Pass HPOS audits cleanly** with zero `wp_postmeta` queries and official `FeaturesUtil` compatibility declarations.
- **Verify production/staging storage integrity** in seconds via `wp codexa verify-hpos`.

---

## Legacy vs. Modern Architecture Comparison

| Capability | Legacy Approach (Breaks on Modern WC) | Modern Bridge Architecture (This Plugin) |
| :--- | :--- | :--- |
| **Checkout UI** | Classic shortcode hooks only (`woocommerce_after_order_notes`) | Dual-mode: Classic Checkout + forced Checkout Inner Block (`IntegrationInterface`) |
| **Data Transport** | Direct `$_POST` reads only | Store API `ExtendSchema` (`codexa-checkout-bridge`) + Classic nonce-verified fallback |
| **Validation** | Inline notices in `woocommerce_checkout_process` | Shared `FieldValidator` feeding both `wc_add_notice()` and Store API `RouteException` |
| **Order Storage** | `update_post_meta()` / `get_post_meta()` (fails under HPOS) | Strictly `WC_Order` CRUD (`update_meta_data`, `get_meta`, `delete_meta_data`, `save`) |
| **Compatibility Flags** | Undeclared (triggers WooCommerce HPOS/Blocks warnings) | Officially declared via `FeaturesUtil::declare_compatibility()` on `before_woocommerce_init` |
| **Verification** | Manual test orders & DB inspection | Automated PHPUnit suite + `wp codexa verify-hpos` CLI smoke test |

---

## Architecture Overview

```text
┌─────────────────────────┐   ┌─────────────────────────────────┐   ┌───────────────────────┐
│  Classic Checkout       │   │  Block Checkout + Store API     │   │  WP-CLI Command       │
│  ClassicCheckoutHandler │   │  CheckoutIntegration +          │   │  VerifyHposCommand    │
│  (Nonce + WC Notices)   │   │  StoreApiExtension (RouteEx.)   │   │  (CRUD Smoke Test)    │
└────────────┬────────────┘   └────────────────┬────────────────┘   └───────────┬───────────┘
             │                                 │                                │
             └────────────────────────┬────────┴────────────────────────────────┘
                                      ▼
                    ┌───────────────────────────────────┐
                    │        Shared Domain Layer        │
                    │  FieldValidator + ValidationResult│
                    │  OrderMetaRepository (WC CRUD)    │
                    └─────────────────┬─────────────────┘
                                      ▼
                    ┌───────────────────────────────────┐
                    │      HPOS-Safe Display Layer      │
                    │  Admin · Thank You Page · Emails  │
                    └───────────────────────────────────┘
```

### Custom B2B Fields

| Field Key | Meta Key | Validation & Normalization |
| :--- | :--- | :--- |
| `codexa_vat_id` | `_codexa_vat_id` | Optional. Trimmed, sanitized plain text, normalized to uppercase, strictly validated against `/^[A-Z]{2}[A-Z0-9]{6,14}$/i`. |
| `codexa_delivery_note` | `_codexa_delivery_note` | Optional. Sanitized plain text, maximum 200 UTF-8 characters. |

---

## Installation

1. Clone or copy `woo-blocks-hpos-checkout-bridge` into `wp-content/plugins/`.
2. *(Optional for development)* Install Composer dev dependencies:
   ```bash
   composer install
   ```
   > Note: The plugin includes a zero-dependency PSR-4 fallback autoloader and pre-built `build/index.js` + `build/index.asset.php`, so it runs immediately without running Composer or npm.
3. Activate **Woo Blocks & HPOS Checkout Bridge** in WordPress Admin (requires WordPress 6.4+, PHP 8.1+, WooCommerce 8.5+).

---

## WP-CLI Verification

Run the built-in HPOS CRUD integrity check on any environment with WooCommerce active:

```bash
wp codexa verify-hpos
```

With custom test values:

```bash
wp codexa verify-hpos --vat=FRAB123456789 --note="Deliver to rear dock before 15:00"
```

The command reports whether HPOS is active, verifies negative validation, creates a temporary order, persists metadata via `OrderMetaRepository`, reloads the order via `wc_get_order()`, asserts exact equality, and permanently deletes the temporary order in a `finally` block.

---

## Testing & Code Standards

Run isolated PHPUnit unit tests (no WordPress database required):

```bash
composer test
```

Run WordPress Coding Standards & PHP 8.1+ compatibility checks:

```bash
composer phpcs
```

Run both checks together:

```bash
composer lint
```

Rebuild Block Checkout frontend assets from `src/Blocks/frontend/index.js`:

```bash
npm install
npm run build
```

---

## License

Licensed under the [GPL-2.0-or-later](LICENSE).
