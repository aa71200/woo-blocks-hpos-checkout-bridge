<?php
/**
 * Plugin Name:       Woo Blocks & HPOS Checkout Bridge
 * Plugin URI:        https://github.com/aa71200/woo-blocks-hpos-checkout-bridge
 * Description:       Dual-mode Classic and Block Checkout (Store API) B2B fields bridge with 100% HPOS CRUD compatibility.
 * Version:           1.0.0
 * Author:            Amirhossein · CodexaWP
 * Author URI:        https://github.com/aa71200
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       woo-blocks-hpos-checkout-bridge
 * Domain Path:       /languages
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.5
 * WC tested up to:   9.6
 *
 * @package CodexaWP\CheckoutBridge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CODEXA_BRIDGE_VERSION', '1.0.0' );
define( 'CODEXA_BRIDGE_FILE', __FILE__ );
define( 'CODEXA_BRIDGE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CODEXA_BRIDGE_URL', plugin_dir_url( __FILE__ ) );

if ( file_exists( CODEXA_BRIDGE_PATH . 'vendor/autoload.php' ) ) {
	require_once CODEXA_BRIDGE_PATH . 'vendor/autoload.php';
} else {
	spl_autoload_register(
		static function ( string $class_name ): void {
			$prefix = 'CodexaWP\\CheckoutBridge\\';

			if ( 0 !== strpos( $class_name, $prefix ) ) {
				return;
			}

			$relative_class = substr( $class_name, strlen( $prefix ) );
			$file           = CODEXA_BRIDGE_PATH . 'src/' . str_replace( '\\', '/', $relative_class ) . '.php';

			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
	);
}

/**
 * Declare official compatibility with WooCommerce HPOS and Cart/Checkout Blocks.
 *
 * @return void
 */
function codexa_bridge_declare_wc_compatibility(): void {
	if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		return;
	}

	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
		'custom_order_tables',
		CODEXA_BRIDGE_FILE,
		true
	);

	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
		'cart_checkout_blocks',
		CODEXA_BRIDGE_FILE,
		true
	);
}
add_action( 'before_woocommerce_init', 'codexa_bridge_declare_wc_compatibility' );

/**
 * Bootstrap the plugin after all active plugins are loaded.
 *
 * @return void
 */
function codexa_bridge_boot(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action(
			'admin_notices',
			static function (): void {
				if ( ! current_user_can( 'activate_plugins' ) ) {
					return;
				}
				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					esc_html__(
						'Woo Blocks & HPOS Checkout Bridge requires WooCommerce to be installed and active.',
						'woo-blocks-hpos-checkout-bridge'
					)
				);
			}
		);
		return;
	}

	load_plugin_textdomain(
		'woo-blocks-hpos-checkout-bridge',
		false,
		dirname( plugin_basename( CODEXA_BRIDGE_FILE ) ) . '/languages'
	);

	\CodexaWP\CheckoutBridge\Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'codexa_bridge_boot', 20 );
