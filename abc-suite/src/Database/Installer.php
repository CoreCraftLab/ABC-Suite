<?php
/**
 * Activation and deactivation handler.
 *
 * On activate: creates tables, installs capabilities, seeds default settings.
 * On deactivate: data and roles are preserved.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Database;

use AbcSuite\Security\Capabilities;

defined( 'ABSPATH' ) || exit;

final class Installer {

	public const OPTION_VERSION   = 'abc_suite_version';
	public const OPTION_DB_VERSION = 'abc_suite_db_version';
	public const OPTION_DELETE_ON_UNINSTALL = 'abc_suite_delete_on_uninstall';

	public static function activate(): void {
		if ( ! self::check_requirements() ) { return; }
		Schema::run_delta( Schema::create_statements() );
		Capabilities::install();
		self::seed_defaults();
		self::audit_activation();
		update_option( self::OPTION_VERSION, ABC_SUITE_VERSION, false );
		update_option( self::OPTION_DB_VERSION, ABC_SUITE_DB_VERSION, false );
		if ( false === get_option( self::OPTION_DELETE_ON_UNINSTALL, false ) ) {
			update_option( self::OPTION_DELETE_ON_UNINSTALL, 0, false );
		}
	}

	public static function deactivate(): void {
		$ts = wp_next_scheduled( 'abc_suite_daily_trash_purge' );
		if ( $ts ) { wp_unschedule_event( $ts, 'abc_suite_daily_trash_purge' ); }
	}

	private static function seed_defaults(): void {
		$defaults = array(
			'base_currency' => 'PKR', 'display_currency' => 'PKR',
			'decimal_precision' => '4', 'rounding_mode' => 'round_half_up',
			'company_name' => get_bloginfo( 'name' ), 'company_tagline' => '',
			'company_logo' => '', 'company_address1' => '', 'company_city' => '',
			'company_country' => '', 'company_phone' => '', 'company_email' => '',
			'company_website' => '', 'trash_purge_days' => '30', 'test_mode' => '0',
			'engine_version' => '1.0', 'woocommerce_enabled' => '0', 'shopify_enabled' => '0',
		);
		global $wpdb;
		$table = Schema::table( 'settings' );
		foreach ( $defaults as $key => $value ) {
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT setting_key FROM {$table} WHERE setting_key = %s", $key ) );
			if ( null === $exists ) {
				$wpdb->insert( $table, array( 'setting_key' => $key, 'setting_value' => $value, 'autoload' => 1 ), array( '%s', '%s', '%d' ) );
			}
		}
	}

	private static function check_requirements(): bool {
		if ( ! extension_loaded( 'bcmath' ) ) {
			update_option( 'abc_suite_bcmath_missing', 1, false );
		} else {
			delete_option( 'abc_suite_bcmath_missing' );
		}
		if ( version_compare( PHP_VERSION, '8.2.0', '<' ) ) {
			update_option( 'abc_suite_php_version_low', PHP_VERSION, false );
		} else {
			delete_option( 'abc_suite_php_version_low' );
		}
		return true;
	}

	private static function audit_activation(): void {
		global $wpdb;
		$table  = Schema::table( 'audit_log' );
		$user   = wp_get_current_user();
		$wpdb->insert( $table, array(
			'actor' => $user->ID, 'actor_name' => $user->display_name,
			'action' => 'plugin_activated', 'entity' => 'system',
			'description' => sprintf( __( 'ABC Suite plugin activated (version %1$s, DB schema %2$s).', 'abc-suite' ), ABC_SUITE_VERSION, ABC_SUITE_DB_VERSION ),
			'created_at' => current_time( 'mysql', true ),
		), array( '%d', '%s', '%s', '%s', '%s', '%s' ) );
	}
}
