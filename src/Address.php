<?php
/**
 * Vietnamese address fields for WooCommerce.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress;

/**
 * States, field locale and address format for country "VN".
 */
final class Address {

	public const COUNTRY = 'VN';

	/**
	 * Registers the 34 provinces as WooCommerce states, sorted by name.
	 *
	 * Province names are shown without the unit type ("Hà Nội", not
	 * "Thành phố Hà Nội"), as customers type and read them.
	 *
	 * @param mixed $states States of all countries.
	 *
	 * @return array<int|string, mixed>
	 */
	public static function states( $states ): array {
		$states = is_array( $states ) ? $states : array();

		$provinces = array();
		foreach ( Data::provinces() as $state => $province ) {
			$provinces[ $state ] = $province['short_name'];
		}
		uasort( $provinces, static fn ( string $a, string $b ): int => strcmp( Names::sort_key( $a ), Names::sort_key( $b ) ) );

		/**
		 * Filters the Vietnamese provinces offered as WooCommerce states.
		 *
		 * @param array<string, string> $provinces State code => name.
		 */
		$states[ self::COUNTRY ] = apply_filters( 'wc_vn_address_states', $provinces );

		return $states;
	}

	/**
	 * Field order, labels and requirements for Vietnamese addresses:
	 * province, then ward/commune, then street; no postcode.
	 *
	 * @param mixed $locale Locale settings of all countries.
	 *
	 * @return array<int|string, mixed>
	 */
	public static function locale( $locale ): array {
		$locale  = is_array( $locale ) ? $locale : array();
		$current = isset( $locale[ self::COUNTRY ] ) && is_array( $locale[ self::COUNTRY ] ) ? $locale[ self::COUNTRY ] : array();

		$locale[ self::COUNTRY ] = array_replace_recursive(
			$current,
			array(
				'state'     => array(
					'label'    => __( 'Province / City', 'wc-vietnam-address' ),
					'required' => true,
					'hidden'   => false,
					'priority' => 42,
				),
				'city'      => array(
					'label'    => __( 'Ward / Commune', 'wc-vietnam-address' ),
					'required' => true,
					'hidden'   => false,
					'priority' => 44,
				),
				'address_1' => array(
					'priority' => 46,
				),
				'address_2' => array(
					'priority' => 48,
				),
				'postcode'  => array(
					'required' => false,
					'hidden'   => true,
				),
			)
		);

		return $locale;
	}

	/**
	 * Address format: street, ward, province (no postcode).
	 *
	 * @param mixed $formats Formats of all countries.
	 *
	 * @return array<int|string, mixed>
	 */
	public static function formats( $formats ): array {
		$formats                   = is_array( $formats ) ? $formats : array();
		$formats[ self::COUNTRY ] = "{name}\n{company}\n{address_1}\n{address_2}\n{city}\n{state}\n{country}";

		return $formats;
	}
}
