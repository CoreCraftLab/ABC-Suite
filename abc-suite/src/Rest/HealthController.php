<?php
/** GET /health — verifies REST, nonce and capability plumbing. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
defined( 'ABSPATH' ) || exit;

final class HealthController extends BaseController {
	public function register_routes(): void {
		register_rest_route( $this->namespace(), '/health', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_health' ), 'permission_callback' => array( $this, 'perm_view' ) ),
		) );
	}

	public function get_health(): \WP_REST_Response {
		global $wpdb;
		$tables_ok = true;
		$check_table = $wpdb->prefix . ABC_SUITE_TABLE_PREFIX . 'orders';
		$exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $check_table ) );
		$tables_ok = ( $exists === $check_table );

		return $this->ok( array(
			'status' => 'ok', 'version' => ABC_SUITE_VERSION,
			'db_version' => get_option( 'abc_suite_db_version', 0 ),
			'php' => PHP_VERSION, 'wp' => get_bloginfo( 'version' ),
			'bcmath' => extension_loaded( 'bcmath' ),
			'tables_ok' => $tables_ok,
			'user' => wp_get_current_user()->display_name,
		) );
	}
}
