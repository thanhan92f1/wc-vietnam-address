<?php
/**
 * WP-CLI commands.
 *
 * @package WcVnAddress
 */

declare(strict_types=1);

namespace WcVnAddress\Cli;

use InvalidArgumentException;
use WP_CLI;
use WcVnAddress\Data;
use WcVnAddress\LegacyStateMapper;
use WcVnAddress\Migrator;

/**
 * Vietnamese address data and migration from the 63-province structure.
 */
final class Command {

	/**
	 * Converts province values saved before 2025-07-01 to the 34 current provinces.
	 *
	 * Old official codes ("02"), names in any spelling ("Hà Giang", "HA GIANG",
	 * "Tỉnh Hà Giang") and common abbreviations ("HCM") are recognised. Codes
	 * invented by another plugin can be mapped with --map. Wards are not
	 * changed: former districts were split, customers choose their new ward
	 * on their next order.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Only report what would change.
	 *
	 * [--map=<file>]
	 * : JSON object of extra mappings, saved value => state code, e.g. {"HANOI": "VN01"}.
	 *
	 * [--only=<what>]
	 * : Limit the migration.
	 * ---
	 * options:
	 *   - orders
	 *   - customers
	 * ---
	 *
	 * [--batch-size=<n>]
	 * : Records per query.
	 * ---
	 * default: 200
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp vn-address migrate --dry-run
	 *     wp vn-address migrate --map=old-codes.json
	 *
	 * @param list<string>          $args       Positional arguments.
	 * @param array<string, string> $assoc_args Options.
	 */
	public function migrate( array $args, array $assoc_args ): void {
		$dry_run = isset( $assoc_args['dry-run'] );
		$only    = $assoc_args['only'] ?? '';
		$batch   = (int) ( $assoc_args['batch-size'] ?? 200 );

		try {
			$mapper = new LegacyStateMapper( isset( $assoc_args['map'] ) ? self::read_map( $assoc_args['map'] ) : array() );
		} catch ( InvalidArgumentException $e ) {
			WP_CLI::error( $e->getMessage() );
			return;
		}

		$migrator = new Migrator( $mapper, $dry_run );
		$unmapped = array();

		foreach ( array( 'orders', 'customers' ) as $what ) {
			if ( '' !== $only && $only !== $what ) {
				continue;
			}

			$report = 'orders' === $what ? $migrator->orders( $batch ) : $migrator->customers( $batch );
			WP_CLI::log(
				sprintf(
					'%s: %d scanned, %d %s.',
					ucfirst( $what ),
					$report['scanned'],
					$report['changed'],
					$dry_run ? 'would change' : 'changed'
				)
			);
			foreach ( $report['unmapped'] as $value => $count ) {
				$unmapped[ $value ] = ( $unmapped[ $value ] ?? 0 ) + $count;
			}
		}

		if ( array() !== $unmapped ) {
			$rows = array();
			foreach ( $unmapped as $value => $count ) {
				$rows[] = array(
					'value' => $value,
					'count' => $count,
				);
			}
			WP_CLI::warning( 'Some saved provinces could not be mapped; add them with --map:' );
			WP_CLI\Utils\format_items( 'table', $rows, array( 'value', 'count' ) );
		}

		WP_CLI::success( $dry_run ? 'Dry run finished, nothing was saved.' : 'Migration finished.' );
	}

	/**
	 * Lists the 34 provinces with their state codes.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 * ---
	 *
	 * @param list<string>          $args       Positional arguments.
	 * @param array<string, string> $assoc_args Options.
	 */
	public function provinces( array $args, array $assoc_args ): void {
		$rows = array();
		foreach ( Data::provinces() as $state => $province ) {
			$rows[] = array(
				'state' => $state,
				'name'  => $province['name'],
				'wards' => count( Data::wards( $state ) ),
			);
		}

		WP_CLI\Utils\format_items( $assoc_args['format'] ?? 'table', $rows, array( 'state', 'name', 'wards' ) );
	}

	/**
	 * Reads a --map file.
	 *
	 * @param string $file Path.
	 *
	 * @return array<string, string>
	 */
	private static function read_map( string $file ): array {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file given on the command line.
		$json = is_readable( $file ) ? file_get_contents( $file ) : false;
		$map  = false !== $json ? json_decode( $json, true ) : null;
		if ( ! is_array( $map ) ) {
			WP_CLI::error( "Cannot read a JSON object from {$file}." );
		}

		$clean = array();
		foreach ( $map as $from => $to ) {
			if ( ! is_string( $to ) ) {
				WP_CLI::error( "The mapping for {$from} must be a string." );
			}
			$clean[ (string) $from ] = $to;
		}

		return $clean;
	}
}
