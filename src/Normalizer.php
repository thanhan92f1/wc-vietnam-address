<?php
/**
 * Text normalisation for Vietnamese place names.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress;

/**
 * Comparison keys for place names typed in many ways: with or without
 * diacritics ("Hòa Bình", "Hoà Bình", "Hoa Binh"), with or without the unit
 * type ("Tỉnh Đắk Lắk", "TP. Hồ Chí Minh"), in any case and spacing.
 *
 * No WordPress dependency: also used by bin/generate-data.php.
 */
final class Normalizer {

	/**
	 * Vietnamese letters with diacritics and their ASCII base letters.
	 *
	 * @var array<string, string>
	 */
	private const LETTERS = array(
		'a' => 'àáảãạăằắẳẵặâầấẩẫậ',
		'A' => 'ÀÁẢÃẠĂẰẮẲẴẶÂẦẤẨẪẬ',
		'd' => 'đ',
		'D' => 'Đ',
		'e' => 'èéẻẽẹêềếểễệ',
		'E' => 'ÈÉẺẼẸÊỀẾỂỄỆ',
		'i' => 'ìíỉĩị',
		'I' => 'ÌÍỈĨỊ',
		'o' => 'òóỏõọôồốổỗộơờớởỡợ',
		'O' => 'ÒÓỎÕỌÔỒỐỔỖỘƠỜỚỞỠỢ',
		'u' => 'ùúủũụưừứửữự',
		'U' => 'ÙÚỦŨỤƯỪỨỬỮỰ',
		'y' => 'ỳýỷỹỵ',
		'Y' => 'ỲÝỶỸỴ',
	);

	/**
	 * Removes Vietnamese diacritics, also when typed as combining marks.
	 *
	 * @param string $text UTF-8 text.
	 */
	public static function ascii( string $text ): string {
		static $map = null;
		if ( null === $map ) {
			$map = array();
			foreach ( self::LETTERS as $ascii => $letters ) {
				foreach ( mb_str_split( $letters, 1, 'UTF-8' ) as $letter ) {
					$map[ $letter ] = $ascii;
				}
			}
		}

		$text = (string) preg_replace( '/[\x{0300}-\x{036F}]/u', '', $text );

		return strtr( $text, $map );
	}

	/**
	 * Lower-case ASCII letters and digits only ("Phường Ba Đình" -> "phuongbadinh").
	 *
	 * @param string $text UTF-8 text.
	 */
	public static function key( string $text ): string {
		return (string) preg_replace( '/[^a-z0-9]+/', '', strtolower( self::ascii( $text ) ) );
	}

	/**
	 * Key of a province name without its unit type
	 * ("Thành phố Hồ Chí Minh", "TP. HCM" and "tp ho chi minh" -> "hochiminh" / "hcm").
	 *
	 * @param string $name Province name as typed.
	 */
	public static function province_key( string $name ): string {
		$name = strtolower( trim( (string) preg_replace( '/\s+/u', ' ', self::ascii( $name ) ) ) );
		$name = (string) preg_replace( '/^(?:tinh|thanh pho|tp)(?:\.\s*|\s+)/', '', $name );

		return (string) preg_replace( '/[^a-z0-9]+/', '', $name );
	}

	/**
	 * Ward name without its unit type ("Phường Ba Đình" -> "Ba Đình", "xa an
	 * phu" -> "an phu"). Only a leading "Phường", "Xã" or "Đặc khu" (with or
	 * without diacritics, any case) is removed.
	 *
	 * @param string $name Ward name as typed.
	 */
	public static function without_ward_type( string $name ): string {
		return trim( (string) preg_replace( '/^\s*(?:(?:phường|phuong|xã|xa|đặc khu|dac khu)\s+|[px]\.\s*)/iu', '', $name ) );
	}

	/**
	 * Sort key: ASCII lower case first, so "Đ" sorts with "D" and "Ơ" with
	 * "O", then the original text to keep the order total and stable.
	 *
	 * @param string $text UTF-8 text.
	 */
	public static function sort_key( string $text ): string {
		return strtolower( self::ascii( $text ) ) . "\0" . $text;
	}
}
