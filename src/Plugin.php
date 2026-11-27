<?php
/**
 * Main plugin orchestrator.
 *
 * @package CodexaWP\CheckoutBridge
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge;

use Automattic\WooCommerce\Blocks\Integrations\IntegrationRegistry;
use CodexaWP\CheckoutBridge\Blocks\CheckoutIntegration;
use CodexaWP\CheckoutBridge\Blocks\StoreApiExtension;
use CodexaWP\CheckoutBridge\Classic\ClassicCheckoutHandler;
use CodexaWP\CheckoutBridge\Cli\VerifyHposCommand;
use CodexaWP\CheckoutBridge\Display\OrderMetaRenderer;
use CodexaWP\CheckoutBridge\Domain\FieldValidator;
use CodexaWP\CheckoutBridge\Domain\OrderMetaRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Singleton composition root wiring the shared domain layer to all adapters.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Shared field validator.
	 *
	 * @var FieldValidator
	 */
	private FieldValidator $validator;

	/**
	 * Shared HPOS-safe order meta repository.
	 *
	 * @var OrderMetaRepository
	 */
	private OrderMetaRepository $repository;

	/**
	 * Initialization guard.
	 *
	 * @var bool
	 */
	private bool $initialized = false;

	/**
	 * Private constructor to enforce singleton lifecycle.
	 */
	private function __construct() {
		$this->validator  = new FieldValidator();
		$this->repository = new OrderMetaRepository();
	}

	/**
	 * Retrieve the singleton instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register all WordPress, WooCommerce, Store API, and WP-CLI hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( $this->initialized ) {
			return;
		}

		$this->initialized = true;

		( new ClassicCheckoutHandler( $this->validator, $this->repository ) )->register();
		( new OrderMetaRenderer( $this->repository ) )->register();

		$store_api_extension = new StoreApiExtension( $this->validator, $this->repository );

		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			$this->register_blocks_adapters( $store_api_extension );
		} else {
			add_action(
				'woocommerce_blocks_loaded',
				function () use ( $store_api_extension ): void {
					$this->register_blocks_adapters( $store_api_extension );
				}
			);
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command(
				'codexa verify-hpos',
				new VerifyHposCommand( $this->validator, $this->repository )
			);
		}
	}

	/**
	 * Register Store API schema extension and Checkout Block frontend integration.
	 *
	 * @param StoreApiExtension $store_api_extension Store API handler instance.
	 * @return void
	 */
	private function register_blocks_adapters( StoreApiExtension $store_api_extension ): void {
		$store_api_extension->register();

		add_action(
			'woocommerce_blocks_checkout_block_registration',
			static function ( IntegrationRegistry $integration_registry ): void {
				$integration_registry->register( new CheckoutIntegration() );
			}
		);
	}
}
