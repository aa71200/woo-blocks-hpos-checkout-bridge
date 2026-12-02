<?php
/**
 * WooCommerce Store API extension for Block Checkout B2B fields.
 *
 * @package CodexaWP\CheckoutBridge\Blocks
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Blocks;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Automattic\WooCommerce\StoreApi\Schemas\ExtendSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;
use Automattic\WooCommerce\StoreApi\StoreApi;
use CodexaWP\CheckoutBridge\Domain\FieldValidator;
use CodexaWP\CheckoutBridge\Domain\OrderMetaRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers Store API checkout extension schema and persists incoming data.
 */
final class StoreApiExtension {

	/**
	 * Store API extension namespace.
	 */
	public const NAMESPACE = 'codexa-checkout-bridge';

	/**
	 * Shared field validator.
	 *
	 * @var FieldValidator
	 */
	private FieldValidator $validator;

	/**
	 * Shared order meta repository.
	 *
	 * @var OrderMetaRepository
	 */
	private OrderMetaRepository $repository;

	/**
	 * Share validation and order storage with Classic Checkout.
	 *
	 * @param FieldValidator      $validator  Shared field validator.
	 * @param OrderMetaRepository $repository Shared HPOS repository.
	 */
	public function __construct( FieldValidator $validator, OrderMetaRepository $repository ) {
		$this->validator  = $validator;
		$this->repository = $repository;
	}

	/**
	 * Register ExtendSchema endpoint metadata and checkout persistence hook.
	 *
	 * @return void
	 */
	public function register(): void {
		if ( class_exists( StoreApi::class ) && class_exists( ExtendSchema::class ) && class_exists( CheckoutSchema::class ) ) {
			// Retrieve ExtendSchema service from the Store API container.
			$extend = StoreApi::container()->get( ExtendSchema::class );

			$extend->register_endpoint_data(
				array(
					'endpoint'        => CheckoutSchema::IDENTIFIER,
					'namespace'       => self::NAMESPACE,
					'data_callback'   => array( $this, 'get_default_data' ),
					'schema_callback' => array( $this, 'get_schema' ),
					'schema_type'     => ARRAY_A,
				)
			);
		}

		add_action(
			'woocommerce_store_api_checkout_update_order_from_request',
			array( $this, 'handle_checkout_update_order' ),
			10,
			2
		);
	}

	/**
	 * Provide default extension payload for Store API checkout responses.
	 *
	 * @return array{codexa_vat_id: string, codexa_delivery_note: string}
	 */
	public function get_default_data(): array {
		return array(
			FieldValidator::FIELD_VAT_ID        => '',
			FieldValidator::FIELD_DELIVERY_NOTE => '',
		);
	}

	/**
	 * Define JSON Schema for incoming Store API extension payload.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function get_schema(): array {
		return array(
			FieldValidator::FIELD_VAT_ID        => array(
				'description' => __( 'Optional EU VAT / Tax ID.', 'woo-blocks-hpos-checkout-bridge' ),
				'type'        => array( 'string', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => false,
				'arg_options' => array(
					'sanitize_callback' => array( $this->validator, 'sanitize_vat_id' ),
				),
			),
			FieldValidator::FIELD_DELIVERY_NOTE => array(
				'description' => __( 'Optional short delivery instruction (max 200 characters).', 'woo-blocks-hpos-checkout-bridge' ),
				'type'        => array( 'string', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => false,
				'arg_options' => array(
					'sanitize_callback' => array( $this->validator, 'sanitize_delivery_note' ),
				),
			),
		);
	}

	/**
	 * Validate and persist extension fields during Block Checkout order placement.
	 *
	 * @param \WC_Order        $order   Order being updated by Store API.
	 * @param \WP_REST_Request $request Incoming Store API checkout request.
	 * @return void
	 * @throws RouteException When VAT ID format or delivery note length is invalid.
	 */
	public function handle_checkout_update_order( \WC_Order $order, \WP_REST_Request $request ): void {
		$extensions = $request->get_param( 'extensions' );
		$payload    = array();

		if ( is_array( $extensions ) && isset( $extensions[ self::NAMESPACE ] ) && is_array( $extensions[ self::NAMESPACE ] ) ) {
			$payload = $extensions[ self::NAMESPACE ];
		}

		$raw_vat_id        = $payload[ FieldValidator::FIELD_VAT_ID ] ?? '';
		$raw_delivery_note = $payload[ FieldValidator::FIELD_DELIVERY_NOTE ] ?? '';

		$result = $this->validator->validate( $raw_vat_id, $raw_delivery_note );

		if ( ! $result->is_valid() ) {
			$errors     = $result->get_errors();
			$error_code = isset( $errors[ FieldValidator::FIELD_VAT_ID ] )
				? 'codexa_invalid_vat_id'
				: 'codexa_invalid_delivery_note';

			throw new RouteException(
				esc_html( $error_code ),
				esc_html( $result->get_first_error_message() ),
				400
			);
		}

		// WooCommerce Store API calls $order->save() after this hook; avoid redundant DB write.
		$this->repository->save(
			$order,
			$result->get_vat_id(),
			$result->get_delivery_note(),
			false
		);
	}
}
