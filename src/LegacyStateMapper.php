<?php
/**
 * Maps province values saved before 2025-07-01 to the 34 current provinces.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress;

use InvalidArgumentException;

/**
 * Resolution 202/2025/QH15 of the National Assembly merged the 63 provinces
 * into 34 from 2025-07-01. Every former province went, as a whole, into
 * exactly one new province, so the province part of an old address can be
 * converted without ambiguity. (Wards cannot: former districts were split
 * between several new wards.)
 *
 * Accepted inputs, in this order:
 *
 * 1. an explicit mapping supplied by the merchant (for codes invented by
 *    another plugin);
 * 2. a current state code ("VN79"), returned unchanged;
 * 3. a former official two-digit province code ("02", "2", "74");
 * 4. a former or current province name in any spelling: with or without
 *    diacritics, unit type, spaces or case ("Tỉnh Hà Giang", "HA GIANG",
 *    "hagiang", "TP. Hồ Chí Minh"), plus a few common abbreviations.
 */
final class LegacyStateMapper {

	/**
	 * Former province code => code of the province it belongs to now
	 * (Resolution 202/2025/QH15, Article 1). Kept as pairs because PHP would
	 * turn most of these keys into integers.
	 *
	 * @var list<array{0: string, 1: string}>
	 */
	private const MERGES = array(
		array( '01', '01' ), // Hà Nội.
		array( '02', '08' ), // Hà Giang -> Tuyên Quang.
		array( '04', '04' ), // Cao Bằng.
		array( '06', '19' ), // Bắc Kạn -> Thái Nguyên.
		array( '08', '08' ), // Tuyên Quang.
		array( '10', '15' ), // Lào Cai -> Lào Cai (code of former Yên Bái).
		array( '11', '11' ), // Điện Biên.
		array( '12', '12' ), // Lai Châu.
		array( '14', '14' ), // Sơn La.
		array( '15', '15' ), // Yên Bái -> Lào Cai.
		array( '17', '25' ), // Hòa Bình -> Phú Thọ.
		array( '19', '19' ), // Thái Nguyên.
		array( '20', '20' ), // Lạng Sơn.
		array( '22', '22' ), // Quảng Ninh.
		array( '24', '24' ), // Bắc Giang -> Bắc Ninh.
		array( '25', '25' ), // Phú Thọ.
		array( '26', '25' ), // Vĩnh Phúc -> Phú Thọ.
		array( '27', '24' ), // Bắc Ninh -> Bắc Ninh (code of former Bắc Giang).
		array( '30', '31' ), // Hải Dương -> Hải Phòng.
		array( '31', '31' ), // Hải Phòng.
		array( '33', '33' ), // Hưng Yên.
		array( '34', '33' ), // Thái Bình -> Hưng Yên.
		array( '35', '37' ), // Hà Nam -> Ninh Bình.
		array( '36', '37' ), // Nam Định -> Ninh Bình.
		array( '37', '37' ), // Ninh Bình.
		array( '38', '38' ), // Thanh Hóa.
		array( '40', '40' ), // Nghệ An.
		array( '42', '42' ), // Hà Tĩnh.
		array( '44', '44' ), // Quảng Bình -> Quảng Trị.
		array( '45', '44' ), // Quảng Trị -> Quảng Trị (code of former Quảng Bình).
		array( '46', '46' ), // Huế.
		array( '48', '48' ), // Đà Nẵng.
		array( '49', '48' ), // Quảng Nam -> Đà Nẵng.
		array( '51', '51' ), // Quảng Ngãi.
		array( '52', '52' ), // Bình Định -> Gia Lai.
		array( '54', '66' ), // Phú Yên -> Đắk Lắk.
		array( '56', '56' ), // Khánh Hòa.
		array( '58', '56' ), // Ninh Thuận -> Khánh Hòa.
		array( '60', '68' ), // Bình Thuận -> Lâm Đồng.
		array( '62', '51' ), // Kon Tum -> Quảng Ngãi.
		array( '64', '52' ), // Gia Lai -> Gia Lai (code of former Bình Định).
		array( '66', '66' ), // Đắk Lắk.
		array( '67', '68' ), // Đắk Nông -> Lâm Đồng.
		array( '68', '68' ), // Lâm Đồng.
		array( '70', '75' ), // Bình Phước -> Đồng Nai.
		array( '72', '80' ), // Tây Ninh -> Tây Ninh (code of former Long An).
		array( '74', '79' ), // Bình Dương -> Hồ Chí Minh.
		array( '75', '75' ), // Đồng Nai.
		array( '77', '79' ), // Bà Rịa - Vũng Tàu -> Hồ Chí Minh.
		array( '79', '79' ), // Hồ Chí Minh.
		array( '80', '80' ), // Long An -> Tây Ninh.
		array( '82', '82' ), // Tiền Giang -> Đồng Tháp.
		array( '83', '86' ), // Bến Tre -> Vĩnh Long.
		array( '84', '86' ), // Trà Vinh -> Vĩnh Long.
		array( '86', '86' ), // Vĩnh Long.
		array( '87', '82' ), // Đồng Tháp -> Đồng Tháp (code of former Tiền Giang).
		array( '89', '91' ), // An Giang -> An Giang (code of former Kiên Giang).
		array( '91', '91' ), // Kiên Giang -> An Giang.
		array( '92', '92' ), // Cần Thơ.
		array( '93', '92' ), // Hậu Giang -> Cần Thơ.
		array( '94', '92' ), // Sóc Trăng -> Cần Thơ.
		array( '95', '96' ), // Bạc Liêu -> Cà Mau.
		array( '96', '96' ), // Cà Mau.
	);

	/**
	 * Common abbreviations and former names that the official lists do not contain.
	 *
	 * @var array<string, string>
	 */
	private const ALIASES = array(
		'hcm'          => '79',
		'tphcm'        => '79',
		'hcmc'         => '79',
		'saigon'       => '79',
		'hn'           => '01',
		'thuathienhue' => '46',
		'brvt'         => '77',
		'bariavungtau' => '77',
		'vungtau'      => '77',
	);

	/**
	 * Merchant-supplied mapping: normalised raw value => state code.
	 *
	 * @var array<string, string>
	 */
	private array $custom = array();

	/**
	 * Lookup of normalised province names => former or current official code,
	 * and whether that code is a former one.
	 *
	 * @var array<string, array{0: string, 1: bool}>|null
	 */
	private ?array $names = null;

	/**
	 * Creates a mapper.
	 *
	 * @param array<string, string> $custom Raw saved value => current state code ("VN79").
	 *
	 * @throws InvalidArgumentException When a custom target is not a current state code.
	 */
	public function __construct( array $custom = array() ) {
		foreach ( $custom as $from => $to ) {
			if ( null === Data::province( $to ) ) {
				throw new InvalidArgumentException( sprintf( 'Mapping for "%s" points to "%s", which is not one of the 34 state codes.', $from, $to ) );
			}
			$this->custom[ strtoupper( trim( (string) $from ) ) ] = $to;
		}
	}

	/**
	 * Current state code for a saved value, or null if it cannot be mapped.
	 *
	 * @param string $value Saved billing_state / shipping_state.
	 */
	public function map( string $value ): ?string {
		$value = trim( $value );
		if ( '' === $value ) {
			return null;
		}

		$custom = $this->custom[ strtoupper( $value ) ] ?? null;
		if ( null !== $custom ) {
			return $custom;
		}

		if ( null !== Data::province( $value ) ) {
			return $value;
		}

		if ( 1 === preg_match( '/^[0-9]{1,2}$/D', $value ) ) {
			$new = self::new_code( str_pad( $value, 2, '0', STR_PAD_LEFT ) );
			return null !== $new ? Data::state_code( $new ) : null;
		}

		$match = $this->names()[ Normalizer::province_key( $value ) ] ?? null;
		if ( null === $match ) {
			return null;
		}

		$code = $match[1] ? self::new_code( $match[0] ) : $match[0];

		return null !== $code ? Data::state_code( $code ) : null;
	}

	/**
	 * Current province code for a former one.
	 *
	 * @param string $old Former two-digit code.
	 */
	public static function new_code( string $old ): ?string {
		foreach ( self::MERGES as list( $from, $to ) ) {
			if ( $from === $old ) {
				return $to;
			}
		}

		return null;
	}

	/**
	 * All former => current code pairs.
	 *
	 * @return list<array{0: string, 1: string}>
	 */
	public static function merges(): array {
		return self::MERGES;
	}

	/**
	 * Builds the name lookup from the bundled data.
	 *
	 * Former names are added first and current names after them; a current
	 * name that equals a former one ("Lào Cai") points to the same province
	 * either way.
	 *
	 * @return array<string, array{0: string, 1: bool}>
	 */
	private function names(): array {
		if ( null === $this->names ) {
			$names = array();
			foreach ( Data::legacy_provinces() as $province ) {
				$names[ Normalizer::province_key( $province['name'] ) ] = array( $province['code'], true );
			}
			foreach ( Data::provinces() as $province ) {
				$names[ Normalizer::province_key( $province['name'] ) ] = array( $province['code'], false );
			}
			foreach ( self::ALIASES as $alias => $old ) {
				$names[ $alias ] = array( $old, true );
			}
			$this->names = $names;
		}

		return $this->names;
	}
}
