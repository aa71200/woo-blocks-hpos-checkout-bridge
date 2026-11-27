<?php
/**
 * Unit tests for OrderMetaRepository using FakeOrder stub.
 *
 * @package CodexaWP\CheckoutBridge\Tests\Unit
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Tests\Unit;

use CodexaWP\CheckoutBridge\Domain\FieldValidator;
use CodexaWP\CheckoutBridge\Domain\OrderMetaRepository;
use CodexaWP\CheckoutBridge\Tests\Stubs\FakeOrder;
use PHPUnit\Framework\TestCase;

final class OrderMetaRepositoryTest extends TestCase {

	private OrderMetaRepository $repository;

	protected function setUp(): void {
		parent::setUp();
		$this->repository = new OrderMetaRepository();
	}

	public function test_save_and_read_persists_meta_via_wc_order_crud(): void {
		$order = new FakeOrder();

		$this->repository->save( $order, 'DE123456789', 'Gate code 4820', true );

		$this->assertSame( 1, $order->get_save_count() );
		$this->assertTrue( $this->repository->has_meta( $order ) );
		$this->assertSame( 'DE123456789', $this->repository->get_vat_id( $order ) );
		$this->assertSame( 'Gate code 4820', $this->repository->get_delivery_note( $order ) );
		$this->assertSame(
			array(
				FieldValidator::FIELD_VAT_ID        => 'DE123456789',
				FieldValidator::FIELD_DELIVERY_NOTE => 'Gate code 4820',
			),
			$this->repository->get_all( $order )
		);
	}

	public function test_save_with_persist_false_skips_redundant_order_save(): void {
		$order = new FakeOrder();

		$this->repository->save( $order, 'FRAB123456789', '', false );

		$this->assertSame( 0, $order->get_save_count() );
		$this->assertSame( 'FRAB123456789', $this->repository->get_vat_id( $order ) );
		$this->assertSame( '', $this->repository->get_delivery_note( $order ) );
	}

	public function test_empty_values_delete_previously_saved_meta_keys(): void {
		$order = new FakeOrder();

		$this->repository->save( $order, 'NL123456789B01', 'Call reception', true );
		$this->assertTrue( $this->repository->has_meta( $order ) );

		$this->repository->save( $order, '', '', true );

		$this->assertSame( 2, $order->get_save_count() );
		$this->assertFalse( $this->repository->has_meta( $order ) );
		$this->assertSame( array(), $order->get_raw_meta() );
	}
}
