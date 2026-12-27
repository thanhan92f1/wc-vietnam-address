<?php
/**
 * Ward validation and storage on orders.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress\Tests\Integration;

use WC_Order;
use WcVnAddress\Data;
use WcVnAddress\Wards;
use WP_Error;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * @covers \WcVnAddress\Wards
 */
final class WardsTest extends WP_UnitTestCase {

	/**
	 * Runs the classic checkout validation hook.
	 *
	 * @param array<string, string> $data Posted data.
	 *
	 * @return list<string|int> Error codes.
	 */
	private function validate( array $data ): array {
		$errors = new WP_Error();
		do_action( 'woocommerce_after_checkout_validation', $data, $errors );

		return $errors->get_error_codes();
	}

	/**
	 * A ward of the chosen province passes.
	 */
	public function test_ward_of_the_province_passes(): void {
		$this->assertSame(
			array(),
			$this->validate(
				array(
					'billing_country' => 'VN',
					'billing_state'   => 'VN79',
					'billing_city'    => 'Phường Sài Gòn',
				)
			)
		);
	}

	/**
	 * A ward of another province is rejected, for billing and shipping.
	 */
	public function test_ward_of_another_province_is_rejected(): void {
		$this->assertSame(
			array( 'billing_city_validation', 'shipping_city_validation' ),
			$this->validate(
				array(
					'billing_country'           => 'VN',
					'billing_state'             => 'VN79',
					'billing_city'              => 'Phường Hoàn Kiếm',
					'ship_to_different_address' => '1',
					'shipping_country'          => 'VN',
					'shipping_state'            => 'VN79',
					'shipping_city'             => 'Free text',
				)
			)
		);
	}

	/**
	 * The shipping address is ignored when it is not used.
	 */
	public function test_unused_shipping_address_is_ignored(): void {
		$this->assertSame(
			array(),
			$this->validate(
				array(
					'billing_country'  => 'VN',
					'billing_state'    => 'VN01',
					'billing_city'     => 'Phường Hoàn Kiếm',
					'shipping_country' => 'VN',
					'shipping_state'   => 'VN79',
					'shipping_city'    => 'Free text',
				)
			)
		);
	}

	/**
	 * Other countries, unknown provinces and empty fields are left to WooCommerce.
	 */
	public function test_other_cases_are_left_to_woocommerce(): void {
		$this->assertSame(
			array(),
			$this->validate(
				array(
					'billing_country' => 'US',
					'billing_state'   => 'CA',
					'billing_city'    => 'Anywhere',
				)
			)
		);
		$this->assertSame(
			array(),
			$this->validate(
				array(
					'billing_country' => 'VN',
					'billing_state'   => 'VN79',
					'billing_city'    => '',
				)
			)
		);
	}

	/**
	 * Shops can accept free text.
	 */
	public function test_free_text_can_be_allowed(): void {
		add_filter( 'wc_vn_address_require_known_ward', '__return_false' );

		$this->assertSame(
			array(),
			$this->validate(
				array(
					'billing_country' => 'VN',
					'billing_state'   => 'VN79',
					'billing_city'    => 'Free text',
				)
			)
		);
	}

	/**
	 * Creates an order with Vietnamese addresses.
	 *
	 * @param string $billing_city  Billing ward as entered.
	 * @param string $shipping_city Shipping ward as entered.
	 */
	private function order( string $billing_city, string $shipping_city ): WC_Order {
		$order = wc_create_order();
		$this->assertInstanceOf( WC_Order::class, $order );
		$order->set_billing_country( 'VN' );
		$order->set_billing_state( 'VN01' );
		$order->set_billing_city( $billing_city );
		$order->set_shipping_country( 'VN' );
		$order->set_shipping_state( 'VN79' );
		$order->set_shipping_city( $shipping_city );

		return $order;
	}

	/**
	 * Classic checkout: official spelling and ward codes are stored.
	 */
	public function test_classic_checkout_stores_codes(): void {
		$order = $this->order( 'phuong hoan kiem', 'Phường Sài Gòn' );
		do_action( 'woocommerce_checkout_create_order', $order, array() );

		$hoan_kiem = Data::find_ward( 'VN01', 'Phường Hoàn Kiếm' );
		$sai_gon   = Data::find_ward( 'VN79', 'Phường Sài Gòn' );
		$this->assertNotNull( $hoan_kiem );
		$this->assertNotNull( $sai_gon );

		$this->assertSame( 'Phường Hoàn Kiếm', $order->get_billing_city() );
		$this->assertSame( $hoan_kiem['code'], $order->get_meta( Wards::META_BILLING ) );
		$this->assertSame( $sai_gon['code'], $order->get_meta( Wards::META_SHIPPING ) );
	}

	/**
	 * Checkout blocks: the city stays free text, matches are normalised.
	 */
	public function test_store_api_checkout_stores_codes_when_the_ward_matches(): void {
		$order = $this->order( 'Hoàn Kiếm', 'somewhere' );
		$order->update_meta_data( Wards::META_SHIPPING, 'stale' );
		do_action( 'woocommerce_store_api_checkout_update_order_from_request', $order, new WP_REST_Request() );

		$this->assertSame( 'Phường Hoàn Kiếm', $order->get_billing_city() );
		$this->assertNotSame( '', $order->get_meta( Wards::META_BILLING ) );
		$this->assertSame( 'somewhere', $order->get_shipping_city() );
		$this->assertSame( '', $order->get_meta( Wards::META_SHIPPING ), 'a stale code is removed' );
	}

	/**
	 * Non-Vietnamese addresses get no code.
	 */
	public function test_other_countries_get_no_code(): void {
		$order = $this->order( 'Phường Hoàn Kiếm', 'Phường Sài Gòn' );
		$order->set_billing_country( 'US' );
		do_action( 'woocommerce_checkout_create_order', $order, array() );

		$this->assertSame( '', $order->get_meta( Wards::META_BILLING ) );
		$this->assertSame( 'Phường Hoàn Kiếm', $order->get_billing_city() );
	}
}
