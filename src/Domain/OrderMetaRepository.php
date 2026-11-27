<?php
/**
 * HPOS-safe repository for reading and persisting B2B order metadata.
 *
 * @package CodexaWP\CheckoutBridge\Domain
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Domain;

/**
 * Strictly uses WooCommerce WC_Order CRUD methods; never calls post_meta APIs.
 */
final class OrderMetaRepository {

	/**
	 * Private order meta key for VAT / Tax ID.
	 */
	public const META_VAT_ID = '_codexa_vat_id';

	/**
	 * Private order meta key for Delivery Note.
	 */
	public const META_DELIVERY_NOTE = '_codexa_delivery_note';

	/**
	 * Write or clear B2B fields on a WC_Order instance using HPOS-safe CRUD.
	 *
	 * @param \WC_Order $order         WooCommerce order object.
	 * @param string    $vat_id        Normalized VAT / Tax ID.
	 * @param string    $delivery_note Sanitized delivery note.
	 * @param bool      $persist       Whether to call $order->save() immediately.
	 * @return void
	 */
	public function save( \WC_Order $order, string $vat_id, string $delivery_note, bool $persist = true ): void {
		if ( '' !== $vat_id ) {
			$order->update_meta_data( self::META_VAT_ID, $vat_id );
		} else {
			$order->delete_meta_data( self::META_VAT_ID );
		}

		if ( '' !== $delivery_note ) {
			$order->update_meta_data( self::META_DELIVERY_NOTE, $delivery_note );
		} else {
			$order->delete_meta_data( self::META_DELIVERY_NOTE );
		}

		if ( $persist ) {
			$order->save();
		}
	}

	/**
	 * Read the saved VAT / Tax ID from an order.
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return string
	 */
	public function get_vat_id( \WC_Order $order ): string {
		$value = $order->get_meta( self::META_VAT_ID, true );

		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Read the saved delivery note from an order.
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return string
	 */
	public function get_delivery_note( \WC_Order $order ): string {
		$value = $order->get_meta( self::META_DELIVERY_NOTE, true );

		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Read both B2B fields as a keyed array.
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return array{codexa_vat_id: string, codexa_delivery_note: string}
	 */
	public function get_all( \WC_Order $order ): array {
		return array(
			FieldValidator::FIELD_VAT_ID        => $this->get_vat_id( $order ),
			FieldValidator::FIELD_DELIVERY_NOTE => $this->get_delivery_note( $order ),
		);
	}

	/**
	 * Determine whether the order contains at least one non-empty B2B field.
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return bool
	 */
	public function has_meta( \WC_Order $order ): bool {
		return '' !== $this->get_vat_id( $order ) || '' !== $this->get_delivery_note( $order );
	}
}
