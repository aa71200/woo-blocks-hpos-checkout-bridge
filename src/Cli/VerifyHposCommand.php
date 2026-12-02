<?php
/**
 * WP-CLI verification command for HPOS CRUD integrity.
 *
 * @package CodexaWP\CheckoutBridge\Cli
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Cli;

use Automattic\WooCommerce\Utilities\OrderUtil;
use CodexaWP\CheckoutBridge\Domain\FieldValidator;
use CodexaWP\CheckoutBridge\Domain\OrderMetaRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides the `wp codexa verify-hpos` command.
 */
final class VerifyHposCommand {

	/**
	 * Shared field validator.
	 *
	 * @var FieldValidator
	 */
	private FieldValidator $validator;

	/**
	 * Shared HPOS repository.
	 *
	 * @var OrderMetaRepository
	 */
	private OrderMetaRepository $repository;

	/**
	 * Use the checkout services for the temporary-order check.
	 *
	 * @param FieldValidator      $validator  Shared field validator.
	 * @param OrderMetaRepository $repository Shared HPOS repository.
	 */
	public function __construct( FieldValidator $validator, OrderMetaRepository $repository ) {
		$this->validator  = $validator;
		$this->repository = $repository;
	}

	/**
	 * Verify HPOS CRUD integrity by creating, validating, reloading, and cleaning up a test order.
	 *
	 * ## OPTIONS
	 *
	 * [--vat=<vat>]
	 * : Sample VAT ID to persist and verify.
	 * ---
	 * default: de123456789
	 * ---
	 *
	 * [--note=<note>]
	 * : Sample delivery note to persist and verify.
	 * ---
	 * default: Deliver to loading dock B before 16:00.
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp codexa verify-hpos
	 *     wp codexa verify-hpos --vat=FR12345678901 --note="Call warehouse manager"
	 *
	 * @param array<int, string>    $args       Positional arguments.
	 * @param array<string, string> $assoc_args Named options.
	 * @return void
	 */
	public function __invoke( array $args, array $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Required by WP-CLI signature.
		$hpos_enabled = class_exists( OrderUtil::class ) && OrderUtil::custom_orders_table_usage_is_enabled();

		\WP_CLI::log(
			sprintf(
				'Order Storage Mode: %s',
				$hpos_enabled ? 'HPOS (Custom Order Tables Active)' : 'Legacy Posts Storage (WC CRUD Safe)'
			)
		);

		$raw_vat  = $assoc_args['vat'] ?? 'de123456789';
		$raw_note = $assoc_args['note'] ?? 'Deliver to loading dock B before 16:00.';

		$validation = $this->validator->validate( $raw_vat, $raw_note );

		if ( ! $validation->is_valid() ) {
			\WP_CLI::error( 'Input validation failed: ' . $validation->get_first_error_message() );
		}

		// Negative assertion: ensure invalid VAT ID is reliably rejected by shared domain validator.
		$negative_check = $this->validator->validate( 'INVALID-VAT', '' );
		if ( $negative_check->is_valid() ) {
			\WP_CLI::error( 'Validator integrity failure: invalid VAT ID was unexpectedly accepted.' );
		}

		$order = wc_create_order();

		if ( is_wp_error( $order ) || ! $order instanceof \WC_Order ) {
			\WP_CLI::error( 'Failed to create temporary WooCommerce test order.' );
		}

		$order_id = $order->get_id();

		try {
			$order->set_status( 'pending' );
			$order->add_order_note( 'Temporary order created by wp codexa verify-hpos.' );

			$this->repository->save(
				$order,
				$validation->get_vat_id(),
				$validation->get_delivery_note(),
				true
			);

			$reloaded_order = wc_get_order( $order_id );

			if ( ! $reloaded_order instanceof \WC_Order ) {
				\WP_CLI::error( sprintf( 'Failed to reload order #%d via wc_get_order().', $order_id ) );
			}

			$persisted_vat  = $this->repository->get_vat_id( $reloaded_order );
			$persisted_note = $this->repository->get_delivery_note( $reloaded_order );

			if ( $persisted_vat !== $validation->get_vat_id() ) {
				\WP_CLI::error(
					sprintf(
						'VAT ID mismatch on reloaded order #%d. Expected "%s", got "%s".',
						$order_id,
						$validation->get_vat_id(),
						$persisted_vat
					)
				);
			}

			if ( $persisted_note !== $validation->get_delivery_note() ) {
				\WP_CLI::error(
					sprintf(
						'Delivery note mismatch on reloaded order #%d. Expected "%s", got "%s".',
						$order_id,
						$validation->get_delivery_note(),
						$persisted_note
					)
				);
			}

			\WP_CLI::log( sprintf( 'Verified Order #%d -> VAT ID: %s', $order_id, $persisted_vat ) );
			\WP_CLI::log( sprintf( 'Verified Order #%d -> Delivery Note: %s', $order_id, $persisted_note ) );
			\WP_CLI::success( 'HPOS CRUD verification passed and test order cleaned up.' );
		} finally {
			$cleanup_order = wc_get_order( $order_id );
			if ( $cleanup_order instanceof \WC_Order ) {
				$cleanup_order->delete( true );
			}
		}//end try
	}
}
