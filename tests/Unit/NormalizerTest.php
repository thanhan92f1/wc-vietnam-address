<?php
/**
 * Tests for Normalizer.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WcVnAddress\Normalizer;

/**
 * @covers \WcVnAddress\Normalizer
 */
final class NormalizerTest extends TestCase {

	/**
	 * Every Vietnamese letter loses its diacritics.
	 */
	public function test_ascii_removes_all_vietnamese_diacritics(): void {
		$this->assertSame(
			'aaaaaaaaaaaaaaaaaa AAAAAAAAAAAAAAAAAA d D eeeeeeeeeeee iiiiii oooooooooooooooooo uuuuuuuuuuuu yyyyyy',
			Normalizer::ascii( 'aàáảãạăằắẳẵặâầấẩẫậ AÀÁẢÃẠĂẰẮẲẴẶÂẦẤẨẪẬ đ Đ eèéẻẽẹêềếểễệ iìíỉĩị oòóỏõọôồốổỗộơờớởỡợ uùúủũụưừứửữự yỳýỷỹỵ' )
		);
	}

	/**
	 * Text typed with combining marks (decomposed form) gives the same result.
	 */
	public function test_ascii_handles_combining_marks(): void {
		// "Hòa" written as H, o, U+0300 (combining grave), a.
		$this->assertSame( 'Hoa', Normalizer::ascii( "Ho\u{0300}a" ) );
	}

	/**
	 * Keys ignore case, diacritics, spaces and punctuation.
	 *
	 * @dataProvider same_key_provider
	 *
	 * @param string $a One spelling.
	 * @param string $b Another spelling.
	 */
	public function test_key_matches_spelling_variants( string $a, string $b ): void {
		$this->assertSame( Normalizer::key( $a ), Normalizer::key( $b ) );
	}

	/**
	 * Spelling variants.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function same_key_provider(): array {
		return array(
			'diacritics'      => array( 'Phường Ba Đình', 'phuong ba dinh' ),
			'old tone marks'  => array( 'Hòa Bình', 'Hoà Bình' ),
			'case and spaces' => array( 'THỊ TRẤN  ', 'thị trấn' ),
			'punctuation'     => array( 'Bà Rịa - Vũng Tàu', 'Ba Ria Vung Tau' ),
		);
	}

	/**
	 * Province keys drop the unit type.
	 *
	 * @dataProvider province_key_provider
	 *
	 * @param string $input    Typed name.
	 * @param string $expected Key.
	 */
	public function test_province_key( string $input, string $expected ): void {
		$this->assertSame( $expected, Normalizer::province_key( $input ) );
	}

	/**
	 * Province names.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function province_key_provider(): array {
		return array(
			'province'         => array( 'Tỉnh Đắk Lắk', 'daklak' ),
			'city'             => array( 'Thành phố Hồ Chí Minh', 'hochiminh' ),
			'abbreviation'     => array( 'TP. Hồ Chí Minh', 'hochiminh' ),
			'abbreviation 2'   => array( 'tp ho chi minh', 'hochiminh' ),
			'no unit'          => array( 'Hà Nội', 'hanoi' ),
			'upper case'       => array( 'TỈNH HÀ GIANG', 'hagiang' ),
			'type in middle'   => array( 'Bà Rịa - Vũng Tàu', 'bariavungtau' ),
			'starts like tinh' => array( 'Tinhxyz', 'tinhxyz' ),
		);
	}

	/**
	 * The unit type of a ward name is removed only at the start.
	 *
	 * @dataProvider ward_type_provider
	 *
	 * @param string $input    Typed name.
	 * @param string $expected Name without type.
	 */
	public function test_without_ward_type( string $input, string $expected ): void {
		$this->assertSame( $expected, Normalizer::without_ward_type( $input ) );
	}

	/**
	 * Ward names.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function ward_type_provider(): array {
		return array(
			'ward'             => array( 'Phường Ba Đình', 'Ba Đình' ),
			'commune'          => array( 'Xã An Phú', 'An Phú' ),
			'special zone'     => array( 'Đặc khu Phú Quốc', 'Phú Quốc' ),
			'upper case'       => array( 'PHƯỜNG SÀI GÒN', 'SÀI GÒN' ),
			'ascii'            => array( 'xa an phu', 'an phu' ),
			'abbreviation'     => array( 'P. Hoàn Kiếm', 'Hoàn Kiếm' ),
			'no type'          => array( 'Ba Đình', 'Ba Đình' ),
			'word starting xa' => array( 'Xanh', 'Xanh' ),
			'type in middle'   => array( 'Tân Phường', 'Tân Phường' ),
		);
	}

	/**
	 * Sorting puts "Đ" with "D" and keeps the order total.
	 */
	public function test_sort_key_orders_vietnamese_names_naturally(): void {
		$names = array( 'Đồng Nai', 'Cà Mau', 'Điện Biên', 'Dak', 'Ân' );
		usort( $names, static fn ( string $a, string $b ): int => strcmp( Normalizer::sort_key( $a ), Normalizer::sort_key( $b ) ) );

		$this->assertSame( array( 'Ân', 'Cà Mau', 'Dak', 'Điện Biên', 'Đồng Nai' ), $names );
	}
}
