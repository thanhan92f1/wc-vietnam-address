<?php
/**
 * Regenerates the bundled administrative unit data from the official source.
 *
 * Source: the administrative unit web service of the National Statistics
 * Office of Viet Nam (Cục Thống kê, formerly the General Statistics Office),
 * https://danhmuchanhchinh.nso.gov.vn/DMDVHC.asmx, operations DanhMucTinh and
 * DanhMucPhuongXa. It publishes the unit codes of Decision 19/2025/QĐ-TTg.
 *
 * Writes data/vn-address.php, assets/data/wards.json and their checksums in
 * data/SHA256SUMS. The output depends
 * only on the source data for the fixed snapshot dates below, so running it
 * twice gives byte-identical files; CI does exactly that and fails when the
 * committed files differ.
 *
 * Usage:
 *   php bin/generate-data.php [--output-dir=<dir>] [--save-responses=<dir>] [--from-responses=<dir>]
 *
 * --save-responses keeps the raw SOAP responses (for auditing); --from-responses
 * rebuilds from saved responses without network access.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

use WcVnAddress\Names;

require dirname( __DIR__ ) . '/src/Names.php';

const ENDPOINT = 'https://danhmuchanhchinh.nso.gov.vn/DMDVHC.asmx';

// Snapshot of the current two-level structure.
const AS_OF = '2026-12-27';

// Last day of the 63-province structure (Resolution 202/2025/QH15 took effect on 2025-07-01).
const LEGACY_AS_OF = '2025-06-30';

// Expected sizes: a change upstream must be reviewed, not silently shipped.
const EXPECTED_PROVINCES = 34;
const EXPECTED_WARDS     = 3321;
const EXPECTED_LEGACY    = 63;

/**
 * Prints an error and exits.
 *
 * @param string $message Message.
 */
function fail( string $message ): never {
	fwrite( STDERR, "error: {$message}\n" );
	exit( 1 );
}

/**
 * Calls a SOAP operation, or reads its saved response.
 *
 * @param string                $operation Operation name.
 * @param array<string, string> $params    Parameters.
 * @param string                $name      File name for saved responses.
 * @param array<string, string> $options   Command-line options.
 */
function soap( string $operation, array $params, string $name, array $options ): string {
	if ( isset( $options['from-responses'] ) ) {
		$xml = file_get_contents( $options['from-responses'] . '/' . $name );
		if ( false === $xml ) {
			fail( "cannot read saved response {$name}" );
		}
		return $xml;
	}

	$body = '';
	foreach ( $params as $key => $value ) {
		$body .= sprintf( '<%1$s>%2$s</%1$s>', $key, htmlspecialchars( $value, ENT_XML1 ) );
	}
	$envelope = '<?xml version="1.0" encoding="utf-8"?>'
		. '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body>'
		. sprintf( '<%1$s xmlns="http://tempuri.org/">%2$s</%1$s>', $operation, $body )
		. '</soap:Body></soap:Envelope>';

	for ( $attempt = 1; $attempt <= 4; $attempt++ ) {
		$curl = curl_init( ENDPOINT );
		if ( false === $curl ) {
			fail( 'cannot initialise cURL' );
		}
		curl_setopt_array(
			$curl,
			array(
				CURLOPT_POST           => true,
				CURLOPT_POSTFIELDS     => $envelope,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_CONNECTTIMEOUT => 30,
				CURLOPT_TIMEOUT        => 300,
				CURLOPT_HTTPHEADER     => array(
					'Content-Type: text/xml; charset=utf-8',
					'SOAPAction: "http://tempuri.org/' . $operation . '"',
				),
			)
		);
		$response = curl_exec( $curl );
		$status   = curl_getinfo( $curl, CURLINFO_HTTP_CODE );
		$error    = curl_error( $curl );

		if ( is_string( $response ) && 200 === $status ) {
			if ( isset( $options['save-responses'] ) ) {
				if ( ! is_dir( $options['save-responses'] ) ) {
					mkdir( $options['save-responses'], 0777, true );
				}
				file_put_contents( $options['save-responses'] . '/' . $name, $response );
			}
			return $response;
		}

		fwrite( STDERR, "{$operation} attempt {$attempt} failed: HTTP {$status} {$error}\n" );
		sleep( 10 * $attempt );
	}

	fail( "{$operation} failed" );
}

/**
 * Rows of the ADO.NET DataSet in a SOAP response.
 *
 * @param string $xml SOAP response.
 *
 * @return list<array<string, string>>
 */
function rows( string $xml ): array {
	$document = new DOMDocument();
	if ( ! $document->loadXML( $xml, LIBXML_NONET ) ) {
		fail( 'the response is not XML' );
	}

	$rows = array();
	foreach ( $document->getElementsByTagName( 'TABLE' ) as $table ) {
		$row = array();
		foreach ( $table->childNodes as $child ) {
			if ( $child instanceof DOMElement ) {
				$row[ $child->localName ] = trim( (string) preg_replace( '/\s+/u', ' ', $child->textContent ) );
			}
		}
		if ( array() !== $row ) {
			$rows[] = $row;
		}
	}

	return $rows;
}

/**
 * Formats a date for the DenNgay parameter (dd/mm/yyyy).
 *
 * @param string $iso Date as YYYY-MM-DD.
 */
function den_ngay( string $iso ): string {
	return implode( '/', array_reverse( explode( '-', $iso ) ) );
}

/**
 * Reads a column, failing if it is missing or does not match a pattern.
 *
 * @param array<string, string> $row     Row.
 * @param string                $column  Column.
 * @param string                $pattern Regular expression the value must match.
 */
function column( array $row, string $column, string $pattern = '/./u' ): string {
	// The source mixes composed and decomposed characters (one "Đặc khu" has a
	// combining dot below): store everything in NFC.
	$value = \Normalizer::normalize( $row[ $column ] ?? '', \Normalizer::FORM_C );
	if ( false === $value ) {
		fail( sprintf( 'invalid UTF-8 in %s', $column ) );
	}
	if ( 1 !== preg_match( $pattern, $value ) ) {
		fail( sprintf( 'unexpected %s "%s" in row %s', $column, $value, json_encode( $row, JSON_UNESCAPED_UNICODE ) ) );
	}
	return $value;
}

/**
 * PHP literal of a list of string tuples, one per line.
 *
 * @param list<list<string>> $rows   Rows.
 * @param string             $indent Indentation of the rows.
 */
function php_rows( array $rows, string $indent ): string {
	$out = '';
	foreach ( $rows as $row ) {
		$out .= $indent . 'array( ' . implode( ', ', array_map( static fn ( string $v ): string => var_export( $v, true ), $row ) ) . " ),\n";
	}
	return $out;
}

$options = array();
foreach ( array_slice( $argv, 1 ) as $argument ) {
	if ( 1 !== preg_match( '/^--(output-dir|save-responses|from-responses)=(.+)$/', $argument, $match ) ) {
		fail( "unknown argument {$argument}" );
	}
	$options[ $match[1] ] = rtrim( $match[2], '/' );
}
$output = $options['output-dir'] ?? dirname( __DIR__ );

// Provinces of the current structure.
$provinces = array();
foreach ( rows( soap( 'DanhMucTinh', array( 'DenNgay' => den_ngay( AS_OF ) ), 'provinces.xml', $options ) ) as $row ) {
	$code = column( $row, 'MaTinh', '/^[0-9]{2}$/D' );
	$name = column( $row, 'TenTinh' );
	if ( isset( $provinces[ "p{$code}" ] ) ) {
		fail( "duplicate province code {$code}" );
	}
	$short                    = (string) preg_replace( '/^(?:Tỉnh|Thành phố)\s+/u', '', $name );
	$provinces[ "p{$code}" ] = array( $code, $name, $short, column( $row, 'LoaiHinh' ) );
}
ksort( $provinces, SORT_STRING );
if ( EXPECTED_PROVINCES !== count( $provinces ) ) {
	fail( sprintf( 'expected %d provinces, got %d', EXPECTED_PROVINCES, count( $provinces ) ) );
}

// Wards, communes and special zones.
$wards = array();
$names = array();
$query = array(
	'DenNgay'      => den_ngay( AS_OF ),
	'Tinh'         => '',
	'TenTinh'      => '',
	'QuanHuyen'    => '',
	'TenQuanHuyen' => '',
);
foreach ( rows( soap( 'DanhMucPhuongXa', $query, 'wards.xml', $options ) ) as $row ) {
	$code     = column( $row, 'MaPhuongXa', '/^[0-9]{5}$/D' );
	$province = column( $row, 'MaTinh', '/^[0-9]{2}$/D' );
	$type     = column( $row, 'LoaiHinh' );
	$name     = column( $row, 'TenPhuongXa' );
	// Every name starts with its unit type; the source writes a few of them in
	// lower case ("xã Bắc Sơn"), which is corrected here.
	$length = mb_strlen( $type . ' ', 'UTF-8' );
	if ( mb_strtolower( mb_substr( $name, 0, $length, 'UTF-8' ), 'UTF-8' ) !== mb_strtolower( $type . ' ', 'UTF-8' ) ) {
		fail( "ward {$code} \"{$name}\" does not start with its unit type {$type}" );
	}
	$name = $type . ' ' . mb_substr( $name, $length, null, 'UTF-8' );
	if ( ! isset( $provinces[ "p{$province}" ] ) ) {
		fail( "ward {$code} belongs to unknown province {$province}" );
	}
	if ( isset( $wards[ "w{$code}" ] ) ) {
		fail( "duplicate ward code {$code}" );
	}
	// Names may differ only by diacritics ("Văn Lăng", "Văn Lang"): compare them exactly.
	$key = $province . '|' . $name;
	if ( isset( $names[ $key ] ) ) {
		fail( "two wards of province {$province} are both called {$name}" );
	}
	$names[ $key ]        = true;
	$wards[ "w{$code}" ] = array( $code, $province, $name, $type );
}
uasort(
	$wards,
	static fn ( array $a, array $b ): int => array( $a[1], Names::sort_key( $a[2] ), $a[0] ) <=> array( $b[1], Names::sort_key( $b[2] ), $b[0] )
);
if ( EXPECTED_WARDS !== count( $wards ) ) {
	fail( sprintf( 'expected %d wards, got %d', EXPECTED_WARDS, count( $wards ) ) );
}
foreach ( $provinces as $province ) {
	if ( array() === array_filter( $wards, static fn ( array $ward ): bool => $ward[1] === $province[0] ) ) {
		fail( "province {$province[0]} has no wards" );
	}
}

// The 63 provinces before 2025-07-01, for migrating old addresses.
$legacy = array();
foreach ( rows( soap( 'DanhMucTinh', array( 'DenNgay' => den_ngay( LEGACY_AS_OF ) ), 'legacy-provinces.xml', $options ) ) as $row ) {
	$code                  = column( $row, 'MaTinh', '/^[0-9]{2}$/D' );
	$legacy[ "p{$code}" ] = array( $code, column( $row, 'TenTinh' ) );
}
ksort( $legacy, SORT_STRING );
if ( EXPECTED_LEGACY !== count( $legacy ) ) {
	fail( sprintf( 'expected %d legacy provinces, got %d', EXPECTED_LEGACY, count( $legacy ) ) );
}

$header = <<<PHP
<?php
/**
 * Vietnamese provinces and wards (two-level structure since 2025-07-01).
 *
 * GENERATED by bin/generate-data.php - do not edit by hand.
 * Source: National Statistics Office of Viet Nam, administrative unit web
 * service (DanhMucTinh, DanhMucPhuongXa), as of %s; legacy provinces as of %s.
 * See DATA-SOURCES.md for provenance and licence.
 *
 * @package WcVnAddress
 */

PHP;

$php  = sprintf( $header, AS_OF, LEGACY_AS_OF );
$php .= "return array(\n";
$php .= "\t'as_of'            => " . var_export( AS_OF, true ) . ",\n";
$php .= "\t'legacy_as_of'     => " . var_export( LEGACY_AS_OF, true ) . ",\n";
$php .= "\t'source'           => " . var_export( ENDPOINT, true ) . ",\n";
$php .= "\t// Code, official name, short name, unit type.\n";
$php .= "\t'provinces'        => array(\n" . php_rows( array_values( $provinces ), "\t\t" ) . "\t),\n";
$php .= "\t// Code, province code, official name, unit type.\n";
$php .= "\t'wards'            => array(\n" . php_rows( array_values( $wards ), "\t\t" ) . "\t),\n";
$php .= "\t// Code, official name (provinces before 2025-07-01).\n";
$php .= "\t'legacy_provinces' => array(\n" . php_rows( array_values( $legacy ), "\t\t" ) . "\t),\n";
$php .= ");\n";

$by_state = array();
foreach ( $provinces as $province ) {
	$by_state[ 'VN' . $province[0] ] = array();
}
foreach ( $wards as $ward ) {
	$by_state[ 'VN' . $ward[1] ][] = array( $ward[0], $ward[2] );
}
$json = json_encode( $by_state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR ) . "\n";

$sums = '';
foreach ( array( 'assets/data/wards.json' => $json, 'data/vn-address.php' => $php ) as $file => $content ) {
	$path = $output . '/' . $file;
	if ( ! is_dir( dirname( $path ) ) ) {
		mkdir( dirname( $path ), 0777, true );
	}
	file_put_contents( $path, $content );
	$sums .= sprintf( "%s  %s\n", hash( 'sha256', $content ), $file );
}
file_put_contents( $output . '/data/SHA256SUMS', $sums );
echo $sums;
printf( "%d provinces, %d wards, %d legacy provinces\n", count( $provinces ), count( $wards ), count( $legacy ) );
