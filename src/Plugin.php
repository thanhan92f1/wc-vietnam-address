<?php
/**
 * Hooks the plugin into WordPress and WooCommerce.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

/**
 * Bootstrap: every hook the plugin uses is registered here.
 */
final class Plugin {

	public const SCRIPT_HANDLE = 'wc-vn-address';

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static bool $booted = false;

	/**
	 * Registers the hooks. Safe to call more than once.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'before_woocommerce_init', array( self::class, 'declare_compatibility' ) );

		add_filter( 'woocommerce_states', array( Address::class, 'states' ) );
		add_filter( 'woocommerce_get_country_locale', array( Address::class, 'locale' ) );
		add_filter( 'woocommerce_localisation_address_formats', array( Address::class, 'formats' ) );

		add_action( 'woocommerce_after_checkout_validation', array( Wards::class, 'validate_checkout' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( Wards::class, 'store_codes' ) );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( Wards::class, 'store_codes' ) );

		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );

		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( \WP_CLI::class ) ) {
			\WP_CLI::add_command( 'vn-address', Cli\Command::class );
		}
	}

	/**
	 * Declares support for HPOS and the checkout blocks.
	 */
	public static function declare_compatibility(): void {
		if ( class_exists( FeaturesUtil::class ) ) {
			FeaturesUtil::declare_compatibility( 'custom_order_tables', PLUGIN_FILE, true );
			FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', PLUGIN_FILE, true );
		}
	}

	/**
	 * Loads the ward dropdown on the classic checkout and the address forms
	 * of "My account".
	 */
	public static function enqueue(): void {
		if ( ! function_exists( 'is_checkout' ) || ! ( is_checkout() || is_wc_endpoint_url( 'edit-address' ) ) ) {
			return;
		}

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			plugins_url( 'assets/js/ward-select.js', PLUGIN_FILE ),
			array( 'jquery' ),
			VERSION,
			true
		);
		wp_localize_script(
			self::SCRIPT_HANDLE,
			'wc_vn_address_params',
			array(
				'country'   => Address::COUNTRY,
				'wards_url' => add_query_arg( 'v', Data::as_of(), plugins_url( 'assets/data/wards.json', PLUGIN_FILE ) ),
				'i18n'      => array(
					'choose_ward'     => __( 'Choose a ward / commune…', 'wc-vietnam-address' ),
					'choose_province' => __( 'Choose a province first', 'wc-vietnam-address' ),
				),
			)
		);
	}
}
