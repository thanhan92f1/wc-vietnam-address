<?php
/**
 * Ward dropdown script.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress\Tests\Integration;

use WcVnAddress\Plugin;
use WP_UnitTestCase;

/**
 * @covers \WcVnAddress\Plugin
 */
final class ScriptTest extends WP_UnitTestCase {

	/**
	 * Resets the script registry.
	 */
	public function tear_down(): void {
		wp_dequeue_script( Plugin::SCRIPT_HANDLE );
		wp_deregister_script( Plugin::SCRIPT_HANDLE );
		parent::tear_down();
	}

	/**
	 * Not loaded outside checkout and address pages.
	 */
	public function test_not_loaded_elsewhere(): void {
		do_action( 'wp_enqueue_scripts' );

		$this->assertFalse( wp_script_is( Plugin::SCRIPT_HANDLE, 'enqueued' ) );
	}

	/**
	 * Loaded on the checkout with the URL of the ward list.
	 */
	public function test_loaded_on_checkout(): void {
		add_filter( 'woocommerce_is_checkout', '__return_true' );
		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( wp_script_is( Plugin::SCRIPT_HANDLE, 'enqueued' ) );

		$data = (string) wp_scripts()->get_data( Plugin::SCRIPT_HANDLE, 'data' );
		$this->assertStringContainsString( 'wc_vn_address_params', $data );
		$this->assertMatchesRegularExpression( '#assets(\\\\)?/data(\\\\)?/wards\.json\?v=2026-12-27#', $data, 'slashes may be JSON-escaped' );

		$this->assertFileExists( dirname( __DIR__, 2 ) . '/assets/data/wards.json' );
		$this->assertFileExists( dirname( __DIR__, 2 ) . '/assets/js/ward-select.js' );
	}
}
