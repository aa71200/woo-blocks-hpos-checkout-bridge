<?php
/**
 * Immutable validation result DTO.
 *
 * @package CodexaWP\CheckoutBridge\Domain
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Domain;

/**
 * Holds normalized field values and any validation error messages.
 */
final class ValidationResult {

	/**
	 * Normalized VAT / Tax ID.
	 *
	 * @var string
	 */
	private string $vat_id;

	/**
	 * Sanitized delivery note.
	 *
	 * @var string
	 */
	private string $delivery_note;

	/**
	 * Validation errors keyed by field identifier.
	 *
	 * @var array<string, string>
	 */
	private array $errors;

	/**
	 * Constructor.
	 *
	 * @param string                $vat_id        Normalized VAT ID.
	 * @param string                $delivery_note Sanitized delivery note.
	 * @param array<string, string> $errors        Field-keyed validation errors.
	 */
	public function __construct( string $vat_id, string $delivery_note, array $errors = array() ) {
		$this->vat_id        = $vat_id;
		$this->delivery_note = $delivery_note;
		$this->errors        = $errors;
	}

	/**
	 * Check whether validation passed with zero errors.
	 *
	 * @return bool
	 */
	public function is_valid(): bool {
		return empty( $this->errors );
	}

	/**
	 * Get normalized VAT ID.
	 *
	 * @return string
	 */
	public function get_vat_id(): string {
		return $this->vat_id;
	}

	/**
	 * Get sanitized delivery note.
	 *
	 * @return string
	 */
	public function get_delivery_note(): string {
		return $this->delivery_note;
	}

	/**
	 * Get all field-keyed validation errors.
	 *
	 * @return array<string, string>
	 */
	public function get_errors(): array {
		return $this->errors;
	}

	/**
	 * Get the first validation error message, if any.
	 *
	 * @return string
	 */
	public function get_first_error_message(): string {
		if ( empty( $this->errors ) ) {
			return '';
		}

		$first = reset( $this->errors );

		return is_string( $first ) ? $first : '';
	}
}
