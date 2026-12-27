<?php
/**
 * Migration of addresses saved with the 63 former provinces.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress\Tests\Integration;

use WC_Customer;
use WC_Order;
use WcVnAddress\LegacyStateMapper;
use WcVnAddress\Migrator;
use WP_UnitTestCase;

/**
 * @covers \WcVnAddress\Migrator
 */
final class MigratorTest extends WP_UnitTestCase {

	/**
	 * Saves an order with the given billing and shipping country/state.
	 *
	 * @param string $country        Billing country.
	 * @param string $state          Billing state as saved by an older setup.
	 * @param string $shipping_state Shipping state (country VN), empty for none.
	 */
	private function order( string $country, string $state, string $shipping_state = '' ): int {
		$order = wc_create_order();
		$this->assertInstanceOf( WC_Order::class, $order );
		$order->set_billing_country( $country );
		$order->set_billing_state( $state );
		$order->set_billing_city( 'Unchanged ward' );
		if ( '' !== $shipping_state ) {
			$order->set_shipping_country( 'VN' );
			$order->set_shipping_state( $shipping_state );
		}

		return $order->save();
	}

	/**
	 * Reads an order back from the database.
	 *
	 * @param int $id Order ID.
	 */
	private function reload( int $id ): WC_Order {
		$order = wc_get_order( $id );
		$this->assertInstanceOf( WC_Order::class, $order );

		return $order;
	}

	/**
	 * Dry run reports without saving; the real run converts.
	 */
	public function test_orders(): void {
		$old_code = $this->order( 'VN', '02' );
		$old_name = $this->order( 'VN', 'Bình Dương', 'Tỉnh Bà Rịa - Vũng Tàu' );
		$current  = $this->order( 'VN', 'VN01' );
		$unknown  = $this->order( 'VN', 'Atlantis' );
		$foreign  = $this->order( 'US', 'CA' );
		$shipping = $this->order( 'US', 'NY', 'Hậu Giang' );

		$dry = ( new Migrator( new LegacyStateMapper(), true ) )->orders( 2 );
		$this->assertSame( 5, $dry['scanned'] );
		$this->assertSame( 3, $dry['changed'] );
		$this->assertSame( array( 'Atlantis' => 1 ), $dry['unmapped'] );
		$this->assertSame( '02', $this->reload( $old_code )->get_billing_state(), 'dry run saves nothing' );

		$real = ( new Migrator( new LegacyStateMapper(), false ) )->orders( 2 );
		$this->assertSame( $dry, $real );

		$this->assertSame( 'VN08', $this->reload( $old_code )->get_billing_state() );
		$this->assertSame( 'VN79', $this->reload( $old_name )->get_billing_state() );
		$this->assertSame( 'VN79', $this->reload( $old_name )->get_shipping_state() );
		$this->assertSame( 'VN01', $this->reload( $current )->get_billing_state() );
		$this->assertSame( 'Atlantis', $this->reload( $unknown )->get_billing_state() );
		$this->assertSame( 'CA', $this->reload( $foreign )->get_billing_state() );
		$this->assertSame( 'NY', $this->reload( $shipping )->get_billing_state() );
		$this->assertSame( 'VN92', $this->reload( $shipping )->get_shipping_state() );
		$this->assertSame( 'Unchanged ward', $this->reload( $old_code )->get_billing_city(), 'wards are not touched' );

		$again = ( new Migrator( new LegacyStateMapper(), false ) )->orders();
		$this->assertSame( 0, $again['changed'], 'running twice changes nothing' );
	}

	/**
	 * Customer addresses are converted too.
	 */
	public function test_customers(): void {
		$ids = array();
		foreach ( array( 'Hà Giang', 'VN79', 'US' ) as $state ) {
			$customer = new WC_Customer();
			$customer->set_email( sanitize_title( $state ) . '@example.com' );
			$customer->set_billing_country( 'US' === $state ? 'US' : 'VN' );
			$customer->set_billing_state( 'US' === $state ? 'CA' : $state );
			$ids[ $state ] = $customer->save();
		}

		$report = ( new Migrator( new LegacyStateMapper(), false ) )->customers( 1 );

		$this->assertSame( 2, $report['scanned'] );
		$this->assertSame( 1, $report['changed'] );
		$this->assertSame( 'VN08', ( new WC_Customer( $ids['Hà Giang'] ) )->get_billing_state() );
		$this->assertSame( 'VN79', ( new WC_Customer( $ids['VN79'] ) )->get_billing_state() );
		$this->assertSame( 'CA', ( new WC_Customer( $ids['US'] ) )->get_billing_state() );
	}

	/**
	 * Merchant mappings handle codes from other plugins.
	 */
	public function test_custom_mapping(): void {
		$id = $this->order( 'VN', 'HN-OLD' );

		$report = ( new Migrator( new LegacyStateMapper( array( 'HN-OLD' => 'VN01' ) ), false ) )->orders();

		$this->assertSame( array(), $report['unmapped'] );
		$this->assertSame( 'VN01', $this->reload( $id )->get_billing_state() );
	}
}
