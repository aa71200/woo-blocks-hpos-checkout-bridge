<?php
/**
 * Classic shortcode checkout adapter.
 *
 * @package CodexaWP\CheckoutBridge\Classic
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Classic;

use CodexaWP\CheckoutBridge\Domain\FieldValidator;
use CodexaWP\CheckoutBridge\Domain\OrderMetaRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders, validates, and persists B2B fields on Classic Checkout.
 */
final class ClassicCheckoutHandler {

	/**
	 * Nonce action name.
	 */
	private const NONCE_ACTION = 'codexa_classic_checkout_fields';

	/**
	 * Nonce input field name.
	 */
	private const NONCE_FIELD = 'codexa_checkout_nonce';

	/**
	 * Shared field validator.
	 *
	 * @var FieldValidator
	 */
	private FieldValidator $validator;

	/**
	 * Shared HPOS order meta repository.
	 *
	 * @var OrderMetaRepository
	 */
	private OrderMetaRepository $repository;

	/**
	 * Apply the shared field rules to the shortcode checkout.
	 *
	 * @param FieldValidator      $validator  Shared field validator.
	 * @param OrderMetaRepository $repository Shared HPOS repository.
	 */
	public function __construct( FieldValidator $validator, OrderMetaRepository $repository ) {
		$this->validator  = $validator;
		$this->repository = $repository;
	}

	/**
	 * Register WooCommerce Classic Checkout hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'woocommerce_after_order_notes', array( $this, 'render_fields' ) );
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_fields' ) );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_fields' ), 10, 2 );
	}

	/**
	 * Render custom B2B fields after order notes on Classic Checkout.
	 *
	 * @param \WC_Checkout $checkout WooCommerce checkout instance.
	 * @return void
	 */
	public function render_fields( \WC_Checkout $checkout ): void {
		echo '<div id="codexa_b2b_checkout_fields">';
		echo '<h3>' . esc_html__( 'B2B Tax & Delivery Details', 'woo-blocks-hpos-checkout-bridge' ) . '</h3>';

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		woocommerce_form_field(
			FieldValidator::FIELD_VAT_ID,
			array(
				'type'        => 'text',
				'class'       => array( 'form-row-wide' ),
				'label'       => __( 'VAT / Tax ID', 'woo-blocks-hpos-checkout-bridge' ),
				'placeholder' => __( 'e.g. DE123456789', 'woo-blocks-hpos-checkout-bridge' ),
				'required'    => false,
			),
			$checkout->get_value( FieldValidator::FIELD_VAT_ID )
		);

		woocommerce_form_field(
			FieldValidator::FIELD_DELIVERY_NOTE,
			array(
				'type'              => 'textarea',
				'class'             => array( 'form-row-wide' ),
				'label'             => __( 'Delivery Note', 'woo-blocks-hpos-checkout-bridge' ),
				'placeholder'       => __( 'Gate code, dock hours, or receiving contact (max 200 chars)', 'woo-blocks-hpos-checkout-bridge' ),
				'required'          => false,
				'custom_attributes' => array(
					'maxlength' => (string) FieldValidator::DELIVERY_NOTE_MAX_LENGTH,
					'rows'      => '2',
				),
			),
			$checkout->get_value( FieldValidator::FIELD_DELIVERY_NOTE )
		);

		echo '</div>';
	}

	/**
	 * Validate submitted Classic Checkout fields via shared FieldValidator.
	 *
	 * @return void
	 */
	public function validate_fields(): void {
		if ( ! $this->has_valid_nonce() ) {
			return;
		}

		$raw_input = $this->extract_post_input();
		$result    = $this->validator->validate(
			$raw_input[ FieldValidator::FIELD_VAT_ID ],
			$raw_input[ FieldValidator::FIELD_DELIVERY_NOTE ]
		);

		if ( ! $result->is_valid() ) {
			foreach ( $result->get_errors() as $error_message ) {
				wc_add_notice( $error_message, 'error' );
			}
		}
	}

	/**
	 * Persist validated B2B fields onto the order object before WooCommerce saves it.
	 *
	 * @param \WC_Order            $order Order instance being created.
	 * @param array<string, mixed> $data  Posted checkout data array.
	 * @return void
	 */
	public function save_fields( \WC_Order $order, array $data ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Required by WooCommerce hook signature.
		if ( ! $this->has_valid_nonce() ) {
			return;
		}

		$raw_input = $this->extract_post_input();
		$result    = $this->validator->validate(
			$raw_input[ FieldValidator::FIELD_VAT_ID ],
			$raw_input[ FieldValidator::FIELD_DELIVERY_NOTE ]
		);

		if ( ! $result->is_valid() ) {
			return;
		}

		// WooCommerce calls $order->save() immediately after woocommerce_checkout_create_order.
		$this->repository->save(
			$order,
			$result->get_vat_id(),
			$result->get_delivery_note(),
			false
		);
	}

	/**
	 * Verify the custom B2B fields nonce present in Classic Checkout POST payload.
	 *
	 * @return bool
	 */
	private function has_valid_nonce(): bool {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return false;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_FIELD ] ) );

		return false !== wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}

	/**
	 * Safely extract unslashed POST inputs after nonce verification.
	 *
	 * @return array{codexa_vat_id: string, codexa_delivery_note: string}
	 */
	private function extract_post_input(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified via has_valid_nonce() prior to call.
		$vat_id        = isset( $_POST[ FieldValidator::FIELD_VAT_ID ] )
			? sanitize_text_field( wp_unslash( (string) $_POST[ FieldValidator::FIELD_VAT_ID ] ) )
			: '';
		$delivery_note = isset( $_POST[ FieldValidator::FIELD_DELIVERY_NOTE ] )
			? sanitize_textarea_field( wp_unslash( (string) $_POST[ FieldValidator::FIELD_DELIVERY_NOTE ] ) )
			: '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return array(
			FieldValidator::FIELD_VAT_ID        => $vat_id,
			FieldValidator::FIELD_DELIVERY_NOTE => $delivery_note,
		);
	}
}
