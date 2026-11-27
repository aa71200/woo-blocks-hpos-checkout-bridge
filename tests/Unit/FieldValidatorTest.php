<?php
/**
 * Unit tests for FieldValidator.
 *
 * @package CodexaWP\CheckoutBridge\Tests\Unit
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Tests\Unit;

use CodexaWP\CheckoutBridge\Domain\FieldValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FieldValidatorTest extends TestCase {

	private FieldValidator $validator;

	protected function setUp(): void {
		parent::setUp();
		$this->validator = new FieldValidator();
	}

	public function test_empty_optional_fields_are_valid(): void {
		$result = $this->validator->validate( '', '' );

		$this->assertTrue( $result->is_valid() );
		$this->assertSame( '', $result->get_vat_id() );
		$this->assertSame( '', $result->get_delivery_note() );
		$this->assertSame( array(), $result->get_errors() );
	}

	#[DataProvider( 'valid_vat_provider' )]
	public function test_valid_vat_ids_pass_and_normalize_to_uppercase( string $input, string $expected ): void {
		$result = $this->validator->validate( $input, 'Leave with reception.' );

		$this->assertTrue( $result->is_valid() );
		$this->assertSame( $expected, $result->get_vat_id() );
	}

	/**
	 * Provide valid VAT ID inputs and expected normalized outputs.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function valid_vat_provider(): array {
		return array(
			'german_lowercase'    => array( 'de123456789', 'DE123456789' ),
			'french_alphanumeric' => array( ' frAB123456789 ', 'FRAB123456789' ),
			'dutch_vat'           => array( 'NL123456789B01', 'NL123456789B01' ),
			'minimum_length_8'    => array( 'AT123456', 'AT123456' ),
			'maximum_length_16'   => array( 'ES12345678901234', 'ES12345678901234' ),
		);
	}

	#[DataProvider( 'invalid_vat_provider' )]
	public function test_invalid_vat_ids_fail_validation( string $input ): void {
		$result = $this->validator->validate( $input, '' );

		$this->assertFalse( $result->is_valid() );
		$this->assertArrayHasKey( FieldValidator::FIELD_VAT_ID, $result->get_errors() );
		$this->assertNotSame( '', $result->get_first_error_message() );
	}

	/**
	 * Provide invalid VAT ID inputs expected to fail validation.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function invalid_vat_provider(): array {
		return array(
			'missing_country_prefix' => array( '123456789' ),
			'too_short'              => array( 'DE12345' ),
			'too_long'               => array( 'DE123456789012345' ),
			'contains_hyphen'        => array( 'DE-123456789' ),
			'contains_spaces'        => array( 'DE 123456789' ),
			'special_characters'     => array( 'DE12345$789' ),
		);
	}

	public function test_delivery_note_sanitizes_html_and_whitespace(): void {
		$result = $this->validator->validate(
			'',
			"  <b>Ring bell</b>\n\tat   loading dock #4  "
		);

		$this->assertTrue( $result->is_valid() );
		$this->assertSame( 'Ring bell at loading dock #4', $result->get_delivery_note() );
	}

	public function test_delivery_note_at_exact_max_length_is_valid(): void {
		$note   = str_repeat( 'A', FieldValidator::DELIVERY_NOTE_MAX_LENGTH );
		$result = $this->validator->validate( '', $note );

		$this->assertTrue( $result->is_valid() );
		$this->assertSame( $note, $result->get_delivery_note() );
	}

	public function test_delivery_note_exceeding_max_length_fails_validation(): void {
		$note   = str_repeat( 'B', FieldValidator::DELIVERY_NOTE_MAX_LENGTH + 1 );
		$result = $this->validator->validate( '', $note );

		$this->assertFalse( $result->is_valid() );
		$this->assertArrayHasKey( FieldValidator::FIELD_DELIVERY_NOTE, $result->get_errors() );
	}

	public function test_non_scalar_inputs_default_safely_to_empty_strings(): void {
		$result = $this->validator->validate( array( 'DE123456789' ), null );

		$this->assertTrue( $result->is_valid() );
		$this->assertSame( '', $result->get_vat_id() );
		$this->assertSame( '', $result->get_delivery_note() );
	}
}
