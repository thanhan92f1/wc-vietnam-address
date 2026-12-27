<?php
/**
 * Ward/commune validation and storage.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress;

use WC_Order;
use WP_Error;

/**
 * The ward is saved in WooCommerce's city field (so every address printout,
 * e-mail and shipping label shows it) and its official code in order meta.
 */
final class Wards {

	public const META_BILLING  = '_billing_vn_ward_code';
	public const META_SHIPPING = '_shipping_vn_ward_code';

	/**
	 * Rejects a classic checkout whose ward does not belong to the province.
	 *
	 * Hooked to woocommerce_after_checkout_validation.
	 *
	 * @param mixed $data   Posted checkout data.
	 * @param mixed $errors Errors collected so far.
	 */
	public static function validate_checkout( $data, $errors ): void {
		if ( ! is_array( $data ) || ! $errors instanceof WP_Error ) {
			return;
		}

		/**
		 * Whether the ward must be one of the official wards of the province.
		 * Return false to accept free text.
		 *
		 * @param bool $required Default true.
		 */
		if ( ! apply_filters( 'wc_vn_address_require_known_ward', true ) ) {
			return;
		}

		$types = array( 'billing' );
		if ( ! empty( $data['ship_to_different_address'] ) ) {
			$types[] = 'shipping';
		}

		foreach ( $types as $type ) {
			$country = isset( $data[ "{$type}_country" ] ) && is_string( $data[ "{$type}_country" ] ) ? $data[ "{$type}_country" ] : '';
			$state   = isset( $data[ "{$type}_state" ] ) && is_string( $data[ "{$type}_state" ] ) ? $data[ "{$type}_state" ] : '';
			$city    = isset( $data[ "{$type}_city" ] ) && is_string( $data[ "{$type}_city" ] ) ? $data[ "{$type}_city" ] : '';

			$province = Data::province( $state );
			if ( Address::COUNTRY !== $country || null === $province || '' === trim( $city ) ) {
				// Unknown provinces and empty fields are reported by WooCommerce itself.
				continue;
			}

			if ( null === Data::find_ward( $state, $city ) ) {
				$errors->add(
					"{$type}_city_validation",
					sprintf(
						/* translators: 1: ward name as entered, 2: province name. */
						__( '"%1$s" is not a ward or commune of %2$s. Please choose one from the list.', 'wc-vietnam-address' ),
						esc_html( $city ),
						esc_html( $province['short_name'] )
					),
					array( 'id' => "{$type}_city" )
				);
			}
		}
	}

	/**
	 * Stores the official ward codes on the order and normalises the ward
	 * name to its official spelling ("phuong ba dinh" -> "Phường Ba Đình").
	 *
	 * Hooked to woocommerce_checkout_create_order (classic checkout) and
	 * woocommerce_store_api_checkout_update_order_from_request (blocks).
	 *
	 * @param mixed $order Order being created.
	 */
	public static function store_codes( $order ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$billing = Address::COUNTRY === $order->get_billing_country() ? Data::find_ward( $order->get_billing_state(), $order->get_billing_city() ) : null;
		if ( null !== $billing ) {
			$order->set_billing_city( $billing['name'] );
			$order->update_meta_data( self::META_BILLING, $billing['code'] );
		} else {
			$order->delete_meta_data( self::META_BILLING );
		}

		$shipping = Address::COUNTRY === $order->get_shipping_country() ? Data::find_ward( $order->get_shipping_state(), $order->get_shipping_city() ) : null;
		if ( null !== $shipping ) {
			$order->set_shipping_city( $shipping['name'] );
			$order->update_meta_data( self::META_SHIPPING, $shipping['code'] );
		} else {
			$order->delete_meta_data( self::META_SHIPPING );
		}
	}
}
