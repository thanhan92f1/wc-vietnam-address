<?php
/**
 * Converts saved province values of orders and customers.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress;

use WC_Customer;
use WC_Order;

/**
 * Walks Vietnamese orders and customers in batches and replaces former
 * province values with the current state codes. Wards (the city field) are
 * left untouched: former districts were split, so they cannot be converted
 * reliably.
 */
final class Migrator {

	/**
	 * Running totals.
	 *
	 * @var array{scanned: int, changed: int, unmapped: array<string, int>}
	 */
	private array $report = array(
		'scanned'  => 0,
		'changed'  => 0,
		'unmapped' => array(),
	);

	/**
	 * Creates a migrator.
	 *
	 * @param LegacyStateMapper $mapper  Value mapper.
	 * @param bool              $dry_run Only report, do not save.
	 */
	public function __construct(
		private readonly LegacyStateMapper $mapper,
		private readonly bool $dry_run = true,
	) {
	}

	/**
	 * Migrates every order with a Vietnamese billing or shipping address.
	 *
	 * @param int $batch_size Orders per query.
	 *
	 * @return array{scanned: int, changed: int, unmapped: array<string, int>}
	 */
	public function orders( int $batch_size = 200 ): array {
		$this->reset();
		$seen = array();

		foreach ( array( 'billing_country', 'shipping_country' ) as $field ) {
			for ( $page = 1; ; $page++ ) {
				$ids = wc_get_orders(
					array(
						'type'    => 'shop_order',
						'status'  => array_keys( wc_get_order_statuses() ),
						$field    => Address::COUNTRY,
						'limit'   => max( 1, $batch_size ),
						'page'    => $page,
						'orderby' => 'ID',
						'order'   => 'ASC',
						'return'  => 'ids',
					)
				);
				if ( ! is_array( $ids ) || array() === $ids ) {
					break;
				}

				foreach ( $ids as $id ) {
					// "return => ids" gives IDs, although the stubs declare order objects.
					$id = is_object( $id ) ? $id->get_id() : (int) $id;
					if ( isset( $seen[ $id ] ) ) {
						continue;
					}
					$seen[ $id ] = true;

					$order = wc_get_order( $id );
					if ( $order instanceof WC_Order ) {
						$this->migrate_order( $order );
					}
				}
			}
		}

		return $this->report;
	}

	/**
	 * Migrates every customer with a Vietnamese billing or shipping address.
	 *
	 * @param int $batch_size Users per query.
	 *
	 * @return array{scanned: int, changed: int, unmapped: array<string, int>}
	 */
	public function customers( int $batch_size = 200 ): array {
		$this->reset();

		for ( $page = 1; ; $page++ ) {
			$ids = get_users(
				array(
					'fields'     => 'ID',
					'number'     => max( 1, $batch_size ),
					'paged'      => $page,
					'orderby'    => 'ID',
					'order'      => 'ASC',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-off maintenance command.
					'meta_query' => array(
						'relation' => 'OR',
						array(
							'key'   => 'billing_country',
							'value' => Address::COUNTRY,
						),
						array(
							'key'   => 'shipping_country',
							'value' => Address::COUNTRY,
						),
					),
				)
			);
			if ( array() === $ids ) {
				break;
			}

			foreach ( $ids as $id ) {
				$customer = new WC_Customer( (int) $id );
				$this->migrate_customer( $customer );
			}
		}

		return $this->report;
	}

	/**
	 * Converts one order.
	 *
	 * @param WC_Order $order Order.
	 */
	public function migrate_order( WC_Order $order ): bool {
		++$this->report['scanned'];
		$changed = false;

		if ( Address::COUNTRY === $order->get_billing_country() ) {
			$new = $this->convert( $order->get_billing_state() );
			if ( null !== $new ) {
				$order->set_billing_state( $new );
				$changed = true;
			}
		}
		if ( Address::COUNTRY === $order->get_shipping_country() ) {
			$new = $this->convert( $order->get_shipping_state() );
			if ( null !== $new ) {
				$order->set_shipping_state( $new );
				$changed = true;
			}
		}

		return $this->finish( $changed, static fn () => $order->save() );
	}

	/**
	 * Converts one customer.
	 *
	 * @param WC_Customer $customer Customer.
	 */
	public function migrate_customer( WC_Customer $customer ): bool {
		++$this->report['scanned'];
		$changed = false;

		if ( Address::COUNTRY === $customer->get_billing_country() ) {
			$new = $this->convert( $customer->get_billing_state() );
			if ( null !== $new ) {
				$customer->set_billing_state( $new );
				$changed = true;
			}
		}
		if ( Address::COUNTRY === $customer->get_shipping_country() ) {
			$new = $this->convert( $customer->get_shipping_state() );
			if ( null !== $new ) {
				$customer->set_shipping_state( $new );
				$changed = true;
			}
		}

		return $this->finish( $changed, static fn () => $customer->save() );
	}

	/**
	 * New value for a saved state, or null when nothing changes.
	 * Values that cannot be mapped are counted in the report.
	 *
	 * @param string $state Saved state.
	 */
	private function convert( string $state ): ?string {
		if ( '' === trim( $state ) ) {
			return null;
		}

		$new = $this->mapper->map( $state );
		if ( null === $new ) {
			$this->report['unmapped'][ $state ] = ( $this->report['unmapped'][ $state ] ?? 0 ) + 1;
			return null;
		}

		return $new !== $state ? $new : null;
	}

	/**
	 * Saves (unless dry run) and counts a changed object.
	 *
	 * @param bool     $changed Whether something changed.
	 * @param callable $save    Saves the object.
	 */
	private function finish( bool $changed, callable $save ): bool {
		if ( $changed ) {
			++$this->report['changed'];
			if ( ! $this->dry_run ) {
				$save();
			}
		}

		return $changed;
	}

	/**
	 * Clears the totals.
	 */
	private function reset(): void {
		$this->report = array(
			'scanned'  => 0,
			'changed'  => 0,
			'unmapped' => array(),
		);
	}
}
