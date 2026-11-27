<?php
/**
 * Isolated PHPUnit bootstrap for running unit tests without a WordPress DB.
 *
 * @package CodexaWP\CheckoutBridge\Tests
 */

declare(strict_types=1);

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! class_exists( 'WC_Order' ) ) {
	/**
	 * Lightweight WC_Order stub for isolated unit testing.
	 */
	class WC_Order {

		/**
		 * In-memory order metadata storage.
		 *
		 * @var array<string, mixed>
		 */
		protected array $meta_store = array();

		/**
		 * Persist counter.
		 *
		 * @var int
		 */
		protected int $save_count = 0;

		/**
		 * Update order meta value.
		 *
		 * @param string $key   Meta key.
		 * @param mixed  $value Meta value.
		 * @return void
		 */
		public function update_meta_data( string $key, mixed $value ): void {
			$this->meta_store[ $key ] = $value;
		}

		/**
		 * Delete order meta value.
		 *
		 * @param string $key Meta key.
		 * @return void
		 */
		public function delete_meta_data( string $key ): void {
			unset( $this->meta_store[ $key ] );
		}

		/**
		 * Retrieve order meta value.
		 *
		 * @param string $key    Meta key.
		 * @param bool   $single Return single value.
		 * @return mixed
		 */
		public function get_meta( string $key = '', bool $single = true ): mixed {
			if ( '' === $key ) {
				return $this->meta_store;
			}

			if ( ! array_key_exists( $key, $this->meta_store ) ) {
				return $single ? '' : array();
			}

			return $single ? $this->meta_store[ $key ] : array( $this->meta_store[ $key ] );
		}

		/**
		 * Simulate persisting order changes.
		 *
		 * @return int
		 */
		public function save(): int {
			++$this->save_count;
			return 1;
		}
	}
}
