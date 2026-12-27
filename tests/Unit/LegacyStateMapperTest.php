<?php
/**
 * Tests for LegacyStateMapper.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use WcVnAddress\Data;
use WcVnAddress\LegacyStateMapper;

/**
 * @covers \WcVnAddress\LegacyStateMapper
 */
final class LegacyStateMapperTest extends TestCase {

	/**
	 * The merge table covers exactly the 63 former provinces and points only
	 * to current provinces.
	 */
	public function test_merge_table_is_complete(): void {
		$merges = LegacyStateMapper::merges();
		$from   = array_column( $merges, 0 );
		$to     = array_unique( array_column( $merges, 1 ) );
		sort( $to );

		$legacy = array_column( Data::legacy_provinces(), 'code' );
		sort( $legacy );

		$this->assertSame( $legacy, $from, 'one entry per former province, in code order' );
		$this->assertSame( array_column( array_values( Data::provinces() ), 'code' ), array_values( $to ), 'every current province receives at least one former one' );
	}

	/**
	 * Every current code was also a former code, of a province that went into
	 * the province now using it.
	 */
	public function test_current_codes_map_to_themselves(): void {
		foreach ( Data::provinces() as $province ) {
			$this->assertSame( $province['code'], LegacyStateMapper::new_code( $province['code'] ), $province['name'] );
		}
	}

	/**
	 * Number of former provinces per current province (Resolution 202/2025/QH15).
	 */
	public function test_merge_group_sizes(): void {
		$sizes = array_count_values( array_column( LegacyStateMapper::merges(), 1 ) );

		$this->assertSame( 23, count( array_filter( $sizes, static fn ( int $n ): bool => $n > 1 ) ), '23 new provinces were formed by merging' );
		$this->assertSame( 11, count( array_filter( $sizes, static fn ( int $n ): bool => 1 === $n ) ), '11 provinces were not merged' );
		$this->assertSame( 3, $sizes['79'], 'Hồ Chí Minh City, Bình Dương, Bà Rịa - Vũng Tàu' );
		$this->assertSame( 3, $sizes['92'], 'Cần Thơ, Sóc Trăng, Hậu Giang' );
	}

	/**
	 * Saved values in many forms.
	 *
	 * @dataProvider value_provider
	 *
	 * @param string      $value    Saved value.
	 * @param string|null $expected Current state code.
	 */
	public function test_map( string $value, ?string $expected ): void {
		$this->assertSame( $expected, ( new LegacyStateMapper() )->map( $value ) );
	}

	/**
	 * Saved values.
	 *
	 * @return array<string, array{string, string|null}>
	 */
	public static function value_provider(): array {
		return array(
			'current state code'      => array( 'VN79', 'VN79' ),
			'old code'                => array( '02', 'VN08' ),
			'old code without zero'   => array( '2', 'VN08' ),
			'old code, same new code' => array( '01', 'VN01' ),
			'old name'                => array( 'Hà Giang', 'VN08' ),
			'old name, upper ascii'   => array( 'HA GIANG', 'VN08' ),
			'old name with unit'      => array( 'Tỉnh Hà Giang', 'VN08' ),
			'old name, no spaces'     => array( 'hagiang', 'VN08' ),
			'old tone marks'          => array( 'Hoà Bình', 'VN25' ),
			'merged into a city'      => array( 'Bình Dương', 'VN79' ),
			'hyphenated name'         => array( 'Bà Rịa - Vũng Tàu', 'VN79' ),
			'abbreviation'            => array( 'BRVT', 'VN79' ),
			'city with unit'          => array( 'Thành phố Hồ Chí Minh', 'VN79' ),
			'city abbreviation'       => array( 'TP. HCM', 'VN79' ),
			'city nickname'           => array( 'Sài Gòn', 'VN79' ),
			'former name of Huế'      => array( 'Thừa Thiên Huế', 'VN46' ),
			'name kept, code changed' => array( 'Lào Cai', 'VN15' ),
			'old Lào Cai code'        => array( '10', 'VN15' ),
			'Yên Bái'                 => array( 'Yên Bái', 'VN15' ),
			'Kon Tum'                 => array( 'Kon Tum', 'VN51' ),
			'Bạc Liêu'                => array( 'Bạc Liêu', 'VN96' ),
			'Quảng Bình'              => array( 'Quảng Bình', 'VN44' ),
			'Đắk Nông'                => array( 'Đắk Nông', 'VN68' ),
			'surrounding spaces'      => array( '  Đắk Lắk ', 'VN66' ),
			'empty'                   => array( '', null ),
			'unknown name'            => array( 'Atlantis', null ),
			'unknown code'            => array( '99', null ),
			'three digits'            => array( '101', null ),
			'unknown state code'      => array( 'VN02', null ),
		);
	}

	/**
	 * Every former province name maps to the province it went into.
	 */
	public function test_every_former_name_is_mapped(): void {
		$mapper = new LegacyStateMapper();
		foreach ( Data::legacy_provinces() as $province ) {
			$this->assertSame(
				'VN' . LegacyStateMapper::new_code( $province['code'] ),
				$mapper->map( $province['name'] ),
				$province['name']
			);
		}
	}

	/**
	 * Every current province name maps to itself.
	 */
	public function test_every_current_name_is_mapped(): void {
		$mapper = new LegacyStateMapper();
		foreach ( Data::provinces() as $state => $province ) {
			$this->assertSame( $state, $mapper->map( $province['name'] ), $province['name'] );
			$this->assertSame( $state, $mapper->map( $province['short_name'] ), $province['short_name'] );
		}
	}

	/**
	 * Merchant mappings win and are case-insensitive.
	 */
	public function test_custom_mapping(): void {
		$mapper = new LegacyStateMapper(
			array(
				'HANOI-OLD' => 'VN01',
				'02'        => 'VN79',
			)
		);

		$this->assertSame( 'VN01', $mapper->map( 'hanoi-old' ) );
		$this->assertSame( 'VN79', $mapper->map( '02' ) );
		$this->assertSame( 'VN08', $mapper->map( 'Hà Giang' ) );
	}

	/**
	 * Mappings must point to a current state code.
	 */
	public function test_custom_mapping_rejects_unknown_targets(): void {
		$this->expectException( InvalidArgumentException::class );

		new LegacyStateMapper( array( 'X' => 'VN02' ) );
	}
}
