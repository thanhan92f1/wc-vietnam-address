<?php
/**
 * Integrity checks of the bundled administrative unit data.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WcVnAddress\Data;
use WcVnAddress\Names;

/**
 * @covers \WcVnAddress\Data
 */
final class DataIntegrityTest extends TestCase {

	/**
	 * The 34 official province codes (Decision 19/2025/QĐ-TTg).
	 */
	private const PROVINCE_CODES = array( '01', '04', '08', '11', '12', '14', '15', '19', '20', '22', '24', '25', '31', '33', '37', '38', '40', '42', '44', '46', '48', '51', '52', '56', '66', '68', '75', '79', '80', '82', '86', '91', '92', '96' );

	/**
	 * Centrally governed cities in the snapshot: the six of 1 July 2025 plus
	 * Quảng Ninh (22), Bắc Ninh (24) and Đồng Nai (75), which the source lists
	 * as "Thành phố" with type "Thành phố Trung ương".
	 */
	private const CITY_CODES = array( '01', '22', '24', '31', '46', '48', '75', '79', '92' );

	/**
	 * Repository root.
	 */
	private static function root(): string {
		return dirname( __DIR__, 2 );
	}

	/**
	 * The checksums written by the generator still match: nobody edited the
	 * files by hand.
	 */
	public function test_checksums_match(): void {
		$sums = file( self::root() . '/data/SHA256SUMS', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
		$this->assertIsArray( $sums );
		$this->assertCount( 2, $sums );

		foreach ( $sums as $line ) {
			$this->assertMatchesRegularExpression( '/^[0-9a-f]{64}  \S+$/D', $line );
			list( $hash, $file ) = explode( '  ', $line, 2 );
			$this->assertSame( $hash, hash_file( 'sha256', self::root() . '/' . $file ), $file );
		}
	}

	/**
	 * Snapshot metadata.
	 */
	public function test_metadata(): void {
		$raw = Data::raw();

		$this->assertSame( '2026-12-27', $raw['as_of'] );
		$this->assertSame( '2025-06-30', $raw['legacy_as_of'] );
		$this->assertSame( 'https://danhmuchanhchinh.nso.gov.vn/DMDVHC.asmx', $raw['source'] );
		$this->assertSame( '2026-12-27', Data::as_of() );
	}

	/**
	 * Exactly the 34 official provinces, in code order.
	 */
	public function test_provinces(): void {
		$provinces = Data::provinces();

		$this->assertCount( 34, $provinces );
		$this->assertSame( self::PROVINCE_CODES, array_column( array_values( $provinces ), 'code' ) );

		foreach ( $provinces as $state => $province ) {
			$this->assertSame( 'VN' . $province['code'], $state );
			$this->assertMatchesRegularExpression( '/^(Tỉnh|Thành phố) \S/u', $province['name'] );
			$this->assertStringEndsWith( $province['short_name'], $province['name'] );
			$this->assertDoesNotMatchRegularExpression( '/^(Tỉnh|Thành phố)\s/u', $province['short_name'] );
			$this->assertNotSame( '', $province['type'] );

			$is_city = in_array( $province['code'], self::CITY_CODES, true );
			$this->assertSame( $is_city, str_starts_with( $province['name'], 'Thành phố ' ), $province['name'] );
			$this->assertSame( $is_city ? 'Thành phố Trung ương' : 'Tỉnh', $province['type'], $province['name'] );
		}

		$this->assertSame( 'Hà Nội', Data::province( 'VN01' )['short_name'] ?? null );
		$this->assertSame( 'Hồ Chí Minh', Data::province( 'VN79' )['short_name'] ?? null );
		$this->assertNull( Data::province( 'VN02' ) );
		$this->assertNull( Data::province( '79' ) );
	}

	/**
	 * 3,321 ward-level units with unique, well-formed codes.
	 */
	public function test_wards(): void {
		$rows = Data::raw()['wards'];
		$this->assertCount( 3321, $rows );
		$this->assertSame( 3321, Data::ward_count() );

		$codes = array_column( $rows, 0 );
		$this->assertCount( 3321, array_unique( $codes ), 'ward codes are unique' );

		$types = array();
		$total = 0;
		foreach ( Data::provinces() as $state => $province ) {
			$wards = Data::wards( $state );
			$this->assertNotEmpty( $wards, $province['name'] . ' has wards' );
			$total += count( $wards );

			$names = array();
			foreach ( $wards as $ward ) {
				$this->assertMatchesRegularExpression( '/^[0-9]{5}$/D', $ward['code'] );
				$this->assertStringStartsWith( $ward['type'] . ' ', $ward['name'] );
				$this->assertSame( trim( $ward['name'] ), $ward['name'] );
				$names[] = $ward['name'];

				$types[ $ward['type'] ] = ( $types[ $ward['type'] ] ?? 0 ) + 1;
			}
			$this->assertSame( $names, array_unique( $names ), $province['name'] . ' has no duplicate ward names' );
		}

		$this->assertSame( 3321, $total, 'every ward belongs to one of the 34 provinces' );
		$this->assertCount( 3, $types, 'only wards, communes and special zones' );
		$this->assertSame( 709, $types['Phường'] ?? 0 );
		$this->assertSame( 2599, $types['Xã'] ?? 0 );
		$this->assertSame( 13, $types['Đặc khu'] ?? 0 );
	}

	/**
	 * Every name is in Unicode NFC, so exact comparisons work.
	 */
	public function test_names_are_nfc(): void {
		$raw   = Data::raw();
		$names = array_merge(
			array_column( $raw['provinces'], 1 ),
			array_column( $raw['provinces'], 2 ),
			array_column( $raw['provinces'], 3 ),
			array_column( $raw['wards'], 2 ),
			array_column( $raw['wards'], 3 ),
			array_column( $raw['legacy_provinces'], 1 )
		);

		foreach ( $names as $name ) {
			$this->assertSame( \Normalizer::normalize( $name, \Normalizer::FORM_C ), $name );
		}
	}

	/**
	 * Wards are sorted by province, then name.
	 */
	public function test_wards_are_sorted(): void {
		$rows = Data::raw()['wards'];
		for ( $i = 1, $n = count( $rows ); $i < $n; $i++ ) {
			$prev = array( $rows[ $i - 1 ][1], Names::sort_key( $rows[ $i - 1 ][2] ) );
			$curr = array( $rows[ $i ][1], Names::sort_key( $rows[ $i ][2] ) );
			$this->assertLessThan( 0, $prev <=> $curr, $rows[ $i ][2] );
		}
	}

	/**
	 * A few well-known units are where they should be.
	 *
	 * @dataProvider known_ward_provider
	 *
	 * @param string $state State code.
	 * @param string $name  Official name.
	 */
	public function test_known_wards( string $state, string $name ): void {
		$ward = Data::find_ward( $state, $name );

		$this->assertNotNull( $ward );
		$this->assertSame( $name, $ward['name'] );
	}

	/**
	 * Known units.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function known_ward_provider(): array {
		return array(
			'ha noi'      => array( 'VN01', 'Phường Hoàn Kiếm' ),
			'ho chi minh' => array( 'VN79', 'Phường Sài Gòn' ),
			'con dao'     => array( 'VN79', 'Đặc khu Côn Đảo' ),
			'phu quoc'    => array( 'VN91', 'Đặc khu Phú Quốc' ),
			'ly son'      => array( 'VN51', 'Đặc khu Lý Sơn' ),
			'van don'     => array( 'VN22', 'Đặc khu Vân Đồn' ),
			'hoang sa'    => array( 'VN48', 'Đặc khu Hoàng Sa' ),
			'truong sa'   => array( 'VN56', 'Đặc khu Trường Sa' ),
		);
	}

	/**
	 * Lookups accept codes and loose spellings, but only within the province.
	 */
	public function test_find_ward(): void {
		$ward = Data::find_ward( 'VN01', 'Phường Hoàn Kiếm' );
		$this->assertNotNull( $ward );

		$this->assertSame( $ward, Data::find_ward( 'VN01', $ward['code'] ) );
		$this->assertSame( $ward, Data::find_ward( 'VN01', 'phuong hoan kiem' ) );
		$this->assertSame( $ward, Data::find_ward( 'VN01', '  PHƯỜNG HOÀN KIẾM ' ) );
		$this->assertSame( $ward, Data::find_ward( 'VN01', 'Hoàn Kiếm' ) );
		$this->assertSame( $ward, Data::find_ward( 'VN01', 'P. Hoàn Kiếm' ) );

		$this->assertNull( Data::find_ward( 'VN79', 'Phường Hoàn Kiếm' ) );
		$this->assertNull( Data::find_ward( 'VN79', $ward['code'] ) );
		$this->assertNull( Data::find_ward( 'VN01', '' ) );
		$this->assertNull( Data::find_ward( 'VN01', 'Atlantis' ) );
		$this->assertNull( Data::find_ward( 'VN02', 'Phường Hoàn Kiếm' ) );
	}

	/**
	 * Every unit is found by its exact name; spellings without diacritics or
	 * without the unit type find it only when no other unit of the province
	 * reads the same ("Xã Văn Lăng" and "Xã Văn Lang" are both "xa van lang").
	 */
	public function test_find_ward_never_guesses_between_similar_names(): void {
		foreach ( Data::provinces() as $state => $province ) {
			$wards  = Data::wards( $state );
			$by_key = array();
			foreach ( $wards as $ward ) {
				$by_key[ Names::key( $ward['name'] ) ][] = $ward;
			}

			foreach ( $wards as $ward ) {
				$this->assertSame( $ward, Data::find_ward( $state, $ward['name'] ) );
				$this->assertSame( $ward, Data::find_ward( $state, $ward['code'] ) );

				$ascii = Names::ascii( $ward['name'] );
				$this->assertSame( 1 === count( $by_key[ Names::key( $ward['name'] ) ] ) ? $ward : null, Data::find_ward( $state, $ascii ), $ascii );

				// Without the unit type: this ward, or nothing if two units share the name.
				$short = Names::without_ward_type( $ward['name'] );
				$found = Data::find_ward( $state, $short );
				if ( null !== $found ) {
					$this->assertSame( $ward, $found, $short );
				}
			}
		}

		$this->assertNull( Data::find_ward( 'VN19', 'Xa Van Lang' ), 'Xã Văn Lăng or Xã Văn Lang' );
		$this->assertSame( 'Xã Văn Lăng', Data::find_ward( 'VN19', 'Văn Lăng' )['name'] ?? null );
		$this->assertSame( 'Xã Văn Lang', Data::find_ward( 'VN19', 'xã văn lang' )['name'] ?? null );
		$this->assertSame( 'Xã Xa Dung', Data::find_ward( 'VN11', 'Xa Dung' )['name'] ?? null );
	}

	/**
	 * The 63 provinces before 2025-07-01.
	 */
	public function test_legacy_provinces(): void {
		$legacy = Data::legacy_provinces();

		$this->assertCount( 63, $legacy );
		$codes = array_column( $legacy, 'code' );
		$this->assertCount( 63, array_unique( $codes ) );
		foreach ( $legacy as $province ) {
			$this->assertMatchesRegularExpression( '/^[0-9]{2}$/D', $province['code'] );
			$this->assertMatchesRegularExpression( '/^(Tỉnh|Thành phố) \S/u', $province['name'] );
		}
		$this->assertContains( 'Tỉnh Hà Giang', array_column( $legacy, 'name' ) );
		$this->assertContains( 'Tỉnh Bình Dương', array_column( $legacy, 'name' ) );
	}

	/**
	 * The dropdown data contains the same wards as the PHP data.
	 */
	public function test_wards_json_matches_php_data(): void {
		$json = json_decode( (string) file_get_contents( self::root() . '/assets/data/wards.json' ), true, 512, JSON_THROW_ON_ERROR );
		$this->assertIsArray( $json );
		$this->assertSame( array_keys( Data::provinces() ), array_keys( $json ) );

		foreach ( Data::provinces() as $state => $province ) {
			$expected = array_map(
				static fn ( array $ward ): array => array( $ward['code'], $ward['name'] ),
				Data::wards( $state )
			);
			$this->assertSame( $expected, $json[ $state ], $province['name'] );
		}
	}
}
