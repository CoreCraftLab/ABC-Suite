<?php
/**
 * Versioned, repeatable migration runner.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Database;

use AbcSuite\Database\Migrations\Migration0001_Initial;

defined( 'ABSPATH' ) || exit;

final class MigrationRunner {

	public const OPTION_DB_VERSION = 'abc_suite_db_version';

	private const MIGRATIONS = array(
		'1' => Migration0001_Initial::class,
	);

	public static function maybe_run(): void {
		$stored = (int) get_option( self::OPTION_DB_VERSION, 0 );

		if ( 0 === $stored ) {
			global $wpdb;
			$check = $wpdb->prefix . ABC_SUITE_TABLE_PREFIX . 'orders';
			$exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $check ) );
			if ( $exists ) {
				update_option( self::OPTION_DB_VERSION, ABC_SUITE_DB_VERSION, false );
				$stored = (int) ABC_SUITE_DB_VERSION;
			}
		}

		if ( $stored >= ABC_SUITE_DB_VERSION ) { return; }

		self::pre_migration_snapshot();

		for ( $v = $stored + 1; $v <= ABC_SUITE_DB_VERSION; $v++ ) {
			if ( ! isset( self::MIGRATIONS[ (string) $v ] ) ) { continue; }
			$class = self::MIGRATIONS[ (string) $v ];
			$migration = new $class();
			self::log( sprintf( 'Running migration %d: %s', $v, $class ) );
			try {
				$migration->up();
			} catch ( \Throwable $e ) {
				self::log( sprintf( 'Migration %d FAILED: %s', $v, $e->getMessage() ) );
				return;
			}
			update_option( self::OPTION_DB_VERSION, $v, false );
			self::log( sprintf( 'Migration %d completed.', $v ) );
		}
	}

	private static function pre_migration_snapshot(): void {
		global $wpdb;
		$snapshot = array( 'timestamp' => current_time( 'mysql', true ), 'table_counts' => array() );
		foreach ( Schema::all_tables() as $key ) {
			$table = Schema::table( $key );
			$count = $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
			if ( null !== $count ) { $snapshot['table_counts'][ $key ] = (int) $count; }
		}
		$existing = get_option( 'abc_suite_migration_snapshots', array() );
		if ( ! is_array( $existing ) ) { $existing = array(); }
		$existing[] = $snapshot;
		$existing = array_slice( $existing, -10 );
		update_option( 'abc_suite_migration_snapshots', $existing, false );
	}

	public static function log( string $message ): void {
		global $wpdb;
		$table = Schema::table( 'migration_log' );
		$wpdb->insert( $table, array(
			'source' => 'migrator', 'schema_version' => ABC_SUITE_DB_VERSION, 'report' => $message,
		), array( '%s', '%s', '%s' ) );
	}
}
