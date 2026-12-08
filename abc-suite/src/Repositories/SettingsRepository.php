<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
use AbcSuite\Database\Schema;
defined( 'ABSPATH' ) || exit;

final class SettingsRepository {
	public function get( string $key, string $default = '' ): string {
		global $wpdb;
		$table = Schema::table( 'settings' );
		$val = $wpdb->get_var( $wpdb->prepare( "SELECT setting_value FROM {$table} WHERE setting_key = %s", $key ) );
		return (string) ( $val ?? $default );
	}

	public function set( string $key, string $value ): void {
		global $wpdb;
		$table = Schema::table( 'settings' );
		$wpdb->replace( $table, array( 'setting_key' => $key, 'setting_value' => $value, 'autoload' => 1 ), array( '%s', '%s', '%d' ) );
	}

	public function all(): array {
		global $wpdb;
		$table = Schema::table( 'settings' );
		$rows = $wpdb->get_results( "SELECT setting_key, setting_value FROM {$table}", ARRAY_A );
		$out = array();
		foreach ( $rows ?: array() as $r ) { $out[ $r['setting_key'] ] = $r['setting_value']; }
		return $out;
	}
}
