<?php
/**
 * Bootstraps the WordPress test suite with WooCommerce and this plugin.
 *
 * Run through bin/run-integration-tests.sh, which provides WP_TESTS_DIR
 * (wordpress-develop/tests/phpunit) and WC_DIR (an unpacked WooCommerce).
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

$wc_vn_address_tests_dir = getenv( 'WP_TESTS_DIR' );
$wc_vn_address_wc_dir    = getenv( 'WC_DIR' );
if ( ! $wc_vn_address_tests_dir || ! $wc_vn_address_wc_dir ) {
	fwrite( STDERR, "Set WP_TESTS_DIR and WC_DIR, or use bin/run-integration-tests.sh.\n" );
	exit( 1 );
}

require_once $wc_vn_address_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $wc_vn_address_wc_dir ): void {
		require $wc_vn_address_wc_dir . '/woocommerce.php';
		require dirname( __DIR__, 2 ) . '/wc-vietnam-address.php';
	}
);

tests_add_filter(
	'setup_theme',
	static function (): void {
		WC_Install::install();
	}
);

require $wc_vn_address_tests_dir . '/includes/bootstrap.php';
