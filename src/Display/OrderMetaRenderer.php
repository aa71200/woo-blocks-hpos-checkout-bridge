<?php
/**
 * HPOS-safe renderer for admin order screen, Thank You page, and emails.
 *
 * @package CodexaWP\CheckoutBridge\Display
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Display;

use CodexaWP\CheckoutBridge\Domain\OrderMetaRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Displays B2B order metadata strictly from WC_Order CRUD accessors.
 */
final class OrderMetaRenderer {

	/**
	 * Shared order meta repository.
	 *
	 * @var OrderMetaRepository
	 */
	private OrderMetaRepository $repository;

	/**
	 * Read display values through the order metadata repository.
	 *
	 * @param OrderMetaRepository $repository Shared HPOS repository.
	 */
	public function __construct( OrderMetaRepository $repository ) {
		$this->repository = $repository;
	}

	/**
	 * Attach display hooks for admin, customer Thank You page, and emails.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'render_admin_order_meta' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_customer_order_meta' ) );
		add_action( 'woocommerce_email_after_order_table', array( $this, 'render_email_order_meta' ), 10, 4 );
	}

	/**
	 * Render B2B metadata on the Admin Order Edit screen (HPOS & legacy compatible).
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return void
	 */
	public function render_admin_order_meta( \WC_Order $order ): void {
		if ( ! $this->repository->has_meta( $order ) ) {
			return;
		}

		$vat_id        = $this->repository->get_vat_id( $order );
		$delivery_note = $this->repository->get_delivery_note( $order );

		echo '<div class="codexa-admin-order-meta">';
		echo '<h3>' . esc_html__( 'B2B Tax & Delivery Details', 'woo-blocks-hpos-checkout-bridge' ) . '</h3>';

		if ( '' !== $vat_id ) {
			printf(
				'<p><strong>%s:</strong> %s</p>',
				esc_html__( 'VAT / Tax ID', 'woo-blocks-hpos-checkout-bridge' ),
				esc_html( $vat_id )
			);
		}

		if ( '' !== $delivery_note ) {
			printf(
				'<p><strong>%s:</strong> %s</p>',
				esc_html__( 'Delivery Note', 'woo-blocks-hpos-checkout-bridge' ),
				esc_html( $delivery_note )
			);
		}

		echo '</div>';
	}

	/**
	 * Render B2B metadata on the Customer Thank You / Order Received page and order view.
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return void
	 */
	public function render_customer_order_meta( \WC_Order $order ): void {
		if ( ! $this->repository->has_meta( $order ) ) {
			return;
		}

		$vat_id        = $this->repository->get_vat_id( $order );
		$delivery_note = $this->repository->get_delivery_note( $order );

		echo '<section class="woocommerce-codexa-b2b-details">';
		echo '<h2 class="woocommerce-column__title">' . esc_html__( 'B2B Tax & Delivery Details', 'woo-blocks-hpos-checkout-bridge' ) . '</h2>';
		echo '<table class="woocommerce-table shop_table codexa_b2b_details"><tbody>';

		if ( '' !== $vat_id ) {
			printf(
				'<tr><th>%s</th><td>%s</td></tr>',
				esc_html__( 'VAT / Tax ID', 'woo-blocks-hpos-checkout-bridge' ),
				esc_html( $vat_id )
			);
		}

		if ( '' !== $delivery_note ) {
			printf(
				'<tr><th>%s</th><td>%s</td></tr>',
				esc_html__( 'Delivery Note', 'woo-blocks-hpos-checkout-bridge' ),
				esc_html( $delivery_note )
			);
		}

		echo '</tbody></table>';
		echo '</section>';
	}

	/**
	 * Render B2B metadata inside WooCommerce transactional emails (HTML and plain text).
	 *
	 * @param \WC_Order $order         WooCommerce order object.
	 * @param bool      $sent_to_admin Whether email is sent to store admin.
	 * @param bool      $plain_text    Whether email is rendered as plain text.
	 * @param \WC_Email $email         WooCommerce email object.
	 * @return void
	 */
	public function render_email_order_meta( \WC_Order $order, bool $sent_to_admin, bool $plain_text, \WC_Email $email ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Required by WooCommerce email hook.
		if ( ! $this->repository->has_meta( $order ) ) {
			return;
		}

		$vat_id        = $this->repository->get_vat_id( $order );
		$delivery_note = $this->repository->get_delivery_note( $order );

		if ( $plain_text ) {
			echo "\n" . esc_html( strtoupper( __( 'B2B Tax & Delivery Details', 'woo-blocks-hpos-checkout-bridge' ) ) ) . "\n";

			if ( '' !== $vat_id ) {
				echo esc_html__( 'VAT / Tax ID', 'woo-blocks-hpos-checkout-bridge' ) . ': ' . esc_html( $vat_id ) . "\n";
			}

			if ( '' !== $delivery_note ) {
				echo esc_html__( 'Delivery Note', 'woo-blocks-hpos-checkout-bridge' ) . ': ' . esc_html( $delivery_note ) . "\n";
			}

			echo "\n";
			return;
		}

		echo '<div style="margin-bottom: 24px;">';
		echo '<h2>' . esc_html__( 'B2B Tax & Delivery Details', 'woo-blocks-hpos-checkout-bridge' ) . '</h2>';
		echo '<table class="td" cellspacing="0" cellpadding="6" style="width: 100%; border: 1px solid #e5e5e5;" border="1"><tbody>';

		if ( '' !== $vat_id ) {
			printf(
				'<tr><th class="td" scope="row" style="text-align: left;">%s</th><td class="td">%s</td></tr>',
				esc_html__( 'VAT / Tax ID', 'woo-blocks-hpos-checkout-bridge' ),
				esc_html( $vat_id )
			);
		}

		if ( '' !== $delivery_note ) {
			printf(
				'<tr><th class="td" scope="row" style="text-align: left;">%s</th><td class="td">%s</td></tr>',
				esc_html__( 'Delivery Note', 'woo-blocks-hpos-checkout-bridge' ),
				esc_html( $delivery_note )
			);
		}

		echo '</tbody></table>';
		echo '</div>';
	}
}
