<?php
/**
 * Inspectable FakeOrder stub extending WC_Order for unit test assertions.
 *
 * @package CodexaWP\CheckoutBridge\Tests\Stubs
 */

declare(strict_types=1);

namespace CodexaWP\CheckoutBridge\Tests\Stubs;

/**
 * Exposes save counts and raw meta store inspection for repository tests.
 */
final class FakeOrder extends \WC_Order {

	/**
	 * Return how many times save() was called.
	 *
	 * @return int
	 */
	public function get_save_count(): int {
		return $this->save_count;
	}

	/**
	 * Return raw internal meta map.
	 *
	 * @return array<string, mixed>
	 */
	public function get_raw_meta(): array {
		return $this->meta_store;
	}
}
