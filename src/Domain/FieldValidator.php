<?php
/**
 * Shared validator and sanitizer for B2B checkout fields.
 *
 * @package CodexaWP\CheckoutBridge\Domain
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Domain;

/**
 * Single source of truth for sanitizing and validating B2B checkout inputs.
 */
final class FieldValidator {

	/**
	 * Public field key for VAT / Tax ID.
	 */
	public const FIELD_VAT_ID = 'codexa_vat_id';

	/**
	 * Public field key for Delivery Note.
	 */
	public const FIELD_DELIVERY_NOTE = 'codexa_delivery_note';

	/**
	 * Strict regex for optional EU VAT / Tax ID (2-letter country prefix + 6-14 alphanumerics).
	 */
	public const VAT_REGEX = '/^[A-Z]{2}[A-Z0-9]{6,14}$/i';

	/**
	 * Maximum allowed character length for delivery notes.
	 */
	public const DELIVERY_NOTE_MAX_LENGTH = 200;

	/**
	 * Sanitize and normalize a raw VAT / Tax ID input.
	 *
	 * @param mixed $raw_value Untrusted input value.
	 * @return string Uppercase trimmed plain text.
	 */
	public function sanitize_vat_id( mixed $raw_value ): string {
		if ( ! is_scalar( $raw_value ) ) {
			return '';
		}

		$clean = $this->sanitize_plain_text( (string) $raw_value );

		return strtoupper( $clean );
	}

	/**
	 * Sanitize a raw delivery note input.
	 *
	 * @param mixed $raw_value Untrusted input value.
	 * @return string Sanitized plain text.
	 */
	public function sanitize_delivery_note( mixed $raw_value ): string {
		if ( ! is_scalar( $raw_value ) ) {
			return '';
		}

		return $this->sanitize_plain_text( (string) $raw_value );
	}

	/**
	 * Validate both B2B checkout fields and return an immutable result object.
	 *
	 * @param mixed $raw_vat_id        Untrusted VAT ID input.
	 * @param mixed $raw_delivery_note Untrusted delivery note input.
	 * @return ValidationResult
	 */
	public function validate( mixed $raw_vat_id, mixed $raw_delivery_note ): ValidationResult {
		$vat_id        = $this->sanitize_vat_id( $raw_vat_id );
		$delivery_note = $this->sanitize_delivery_note( $raw_delivery_note );
		$errors        = array();

		if ( '' !== $vat_id && 1 !== preg_match( self::VAT_REGEX, $vat_id ) ) {
			$errors[ self::FIELD_VAT_ID ] = $this->translate(
				'Please enter a valid VAT / Tax ID (2-letter country code followed by 6 to 14 letters or digits, e.g. DE123456789).'
			);
		}

		if ( '' !== $delivery_note && $this->string_length( $delivery_note ) > self::DELIVERY_NOTE_MAX_LENGTH ) {
			$errors[ self::FIELD_DELIVERY_NOTE ] = sprintf(
				/* translators: %d: maximum character length for the delivery note. */
				$this->translate( 'Delivery note must not exceed %d characters.' ),
				self::DELIVERY_NOTE_MAX_LENGTH
			);
		}

		return new ValidationResult( $vat_id, $delivery_note, $errors );
	}

	/**
	 * Sanitize plain text safely in both WordPress and isolated PHPUnit runtimes.
	 *
	 * @param string $value Raw string value.
	 * @return string
	 */
	private function sanitize_plain_text( string $value ): string {
		if ( function_exists( 'sanitize_text_field' ) ) {
			return sanitize_text_field( $value );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Fallback used only outside WordPress runtime.
		$stripped   = strip_tags( $value );
		$normalized = preg_replace( '/[\r\n\t ]+/', ' ', $stripped );

		return trim( is_string( $normalized ) ? $normalized : '' );
	}

	/**
	 * Compute multibyte-safe UTF-8 string length.
	 *
	 * @param string $value Input string.
	 * @return int
	 */
	private function string_length( string $value ): int {
		if ( function_exists( 'mb_strlen' ) ) {
			return mb_strlen( $value, 'UTF-8' );
		}

		return strlen( $value );
	}

	/**
	 * Translate string safely when WordPress i18n functions are available.
	 *
	 * @param string $text Source string.
	 * @return string
	 */
	private function translate( string $text ): string {
		if ( function_exists( '__' ) ) {
			// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- Centralized domain translator wrapper.
			return __( $text, 'woo-blocks-hpos-checkout-bridge' );
		}

		return $text;
	}
}
