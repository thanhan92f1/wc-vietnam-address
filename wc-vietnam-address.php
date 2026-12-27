<?php
/**
 * Plugin Name:          Vietnam Address for WooCommerce
 * Plugin URI:           https://github.com/thanhan92f1/wc-vietnam-address
 * Description:          Vietnamese addresses for WooCommerce after the 2025 reform: the 34 provinces as states, a ward/commune dropdown, no postcode, Vietnamese address format, and a WP-CLI command to migrate old 63-province values.
 * Version:              0.1.0
 * Requires at least:    6.6
 * Requires PHP:         8.2
 * Requires Plugins:     woocommerce
 * Author:               Nguyen Thanh An
 * Author URI:           https://github.com/thanhan92f1
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          wc-vietnam-address
 * WC requires at least: 9.0
 * WC tested up to:      11.4
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';

const PLUGIN_FILE = __FILE__;

spl_autoload_register(
	static function ( string $class_name ): void {
		if ( str_starts_with( $class_name, __NAMESPACE__ . '\\' ) ) {
			$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( __NAMESPACE__ ) + 1 ) ) . '.php';
			if ( is_readable( $file ) ) {
				require $file;
			}
		}
	}
);

Plugin::boot();
