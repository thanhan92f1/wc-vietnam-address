<?php
/**
 * States, locale, format and shipping zones for Viet Nam.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress\Tests\Integration;

use WC_Shipping_Zone;
use WC_Shipping_Zones;
use WP_UnitTestCase;

/**
 * @covers \WcVnAddress\Address
 */
final class AddressTest extends WP_UnitTestCase {

	/**
	 * The 34 provinces are WooCommerce states, sorted by name.
	 */
	public function test_states(): void {
		$states = WC()->countries->get_states( 'VN' );

		$this->assertIsArray( $states );
		$this->assertCount( 34, $states );
		$this->assertSame( 'Hà Nội', $states['VN01'] );
		$this->assertSame( 'Hồ Chí Minh', $states['VN79'] );
		$this->assertSame( 'An Giang', reset( $states ) );
		$this->assertSame( 'Vĩnh Long', end( $states ) );
		$this->assertArrayNotHasKey( 'VN02', $states, 'Hà Giang no longer exists' );
	}

	/**
	 * Other countries are untouched.
	 */
	public function test_other_countries_keep_their_states(): void {
		$this->assertArrayHasKey( 'CA', (array) WC()->countries->get_states( 'US' ) );
	}

	/**
	 * Province before ward before street; no postcode.
	 */
	public function test_address_fields(): void {
		$fields = WC()->countries->get_address_fields( 'VN', 'billing_' );

		$this->assertTrue( $fields['billing_state']['required'] );
		$this->assertTrue( $fields['billing_city']['required'] );
		$this->assertSame( 'Province / City', $fields['billing_state']['label'] );
		$this->assertSame( 'Ward / Commune', $fields['billing_city']['label'] );
		$this->assertLessThan( $fields['billing_city']['priority'], $fields['billing_state']['priority'] );
		$this->assertLessThan( $fields['billing_address_1']['priority'], $fields['billing_city']['priority'] );

		$this->assertFalse( $fields['billing_postcode']['required'] );

		// The checkout scripts hide fields from the locale data.
		$locale = WC()->countries->get_country_locale();
		$this->assertTrue( $locale['VN']['postcode']['hidden'] );
		$this->assertFalse( $locale['VN']['state']['hidden'] );
	}

	/**
	 * Formatted addresses read street, ward, province.
	 */
	public function test_formatted_address(): void {
		$address = WC()->countries->get_formatted_address(
			array(
				'first_name' => 'An',
				'last_name'  => 'Nguyen',
				'address_1'  => '1 Example Street',
				'city'       => 'Phường Sài Gòn',
				'state'      => 'VN79',
				'postcode'   => '700000',
				'country'    => 'VN',
			)
		);

		$lines = explode( '<br/>', $address );

		$this->assertSame( array( 'An Nguyen', '1 Example Street', 'Phường Sài Gòn', 'Hồ Chí Minh' ), array_slice( $lines, 0, 4 ) );
		$this->assertStringNotContainsString( '700000', $address );
	}

	/**
	 * Shipping zones can be limited to a province.
	 */
	public function test_shipping_zone_by_province(): void {
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( 'Hồ Chí Minh' );
		$zone->add_location( 'VN:VN79', 'state' );
		$zone->save();

		$package = array(
			'destination' => array(
				'country'   => 'VN',
				'state'     => 'VN79',
				'postcode'  => '',
				'city'      => 'Phường Sài Gòn',
				'address'   => '',
				'address_2' => '',
			),
		);
		$this->assertSame( $zone->get_id(), WC_Shipping_Zones::get_zone_matching_package( $package )->get_id() );

		$package['destination']['state'] = 'VN01';
		$this->assertSame( 0, WC_Shipping_Zones::get_zone_matching_package( $package )->get_id(), 'other provinces fall through' );
	}
}
