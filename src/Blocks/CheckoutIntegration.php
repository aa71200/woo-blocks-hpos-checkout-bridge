<?php
/**
 * WooCommerce Blocks IntegrationInterface implementation.
 *
 * @package CodexaWP\CheckoutBridge\Blocks
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Blocks;

use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;
use CodexaWP\CheckoutBridge\Domain\FieldValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers Block Checkout inner block metadata and pre-built frontend script assets.
 */
final class CheckoutIntegration implements IntegrationInterface {

	/**
	 * Script handle for frontend and editor bundles.
	 */
	private const SCRIPT_HANDLE = 'codexa-checkout-bridge-blocks';

	/**
	 * Integration identifier used by WooCommerce Blocks.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return StoreApiExtension::NAMESPACE;
	}

	/**
	 * Register block metadata and script handles.
	 *
	 * @return void
	 */
	public function initialize(): void {
		$this->register_script();
		$this->register_block();
	}

	/**
	 * Script handles to enqueue on the frontend Checkout Block.
	 *
	 * @return array<int, string>
	 */
	public function get_script_handles(): array {
		return array( self::SCRIPT_HANDLE );
	}

	/**
	 * Script handles to enqueue inside the block editor.
	 *
	 * @return array<int, string>
	 */
	public function get_editor_script_handles(): array {
		return array( self::SCRIPT_HANDLE );
	}

	/**
	 * Data exposed to JS via wcSettings.getSetting( 'codexa-checkout-bridge_data' ).
	 *
	 * @return array<string, mixed>
	 */
	public function get_script_data(): array {
		return array(
			'namespace'            => StoreApiExtension::NAMESPACE,
			'vatFieldKey'          => FieldValidator::FIELD_VAT_ID,
			'deliveryNoteFieldKey' => FieldValidator::FIELD_DELIVERY_NOTE,
			'vatRegexSource'       => '^[A-Z]{2}[A-Z0-9]{6,14}$',
			'deliveryNoteMaxLen'   => FieldValidator::DELIVERY_NOTE_MAX_LENGTH,
		);
	}

	/**
	 * Register compiled script asset using build/index.asset.php metadata.
	 *
	 * @return void
	 */
	private function register_script(): void {
		$asset_path = CODEXA_BRIDGE_PATH . 'build/index.asset.php';
		$asset      = file_exists( $asset_path )
			? require $asset_path
			: array(
				'dependencies' => array( 'wc-blocks-checkout', 'wc-settings', 'wp-data', 'wp-element', 'wp-i18n' ),
				'version'      => CODEXA_BRIDGE_VERSION,
			);

		wp_register_script(
			self::SCRIPT_HANDLE,
			CODEXA_BRIDGE_URL . 'build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations(
				self::SCRIPT_HANDLE,
				'woo-blocks-hpos-checkout-bridge',
				CODEXA_BRIDGE_PATH . 'languages'
			);
		}
	}

	/**
	 * Register inner block metadata with WordPress block registry.
	 *
	 * @return void
	 */
	private function register_block(): void {
		$block_json_dir = CODEXA_BRIDGE_PATH . 'build';

		if ( ! file_exists( $block_json_dir . '/block.json' ) ) {
			return;
		}

		$registry = \WP_Block_Type_Registry::get_instance();
		if ( ! $registry->is_registered( 'codexa/checkout-b2b-fields' ) ) {
			register_block_type( $block_json_dir );
		}
	}
}
