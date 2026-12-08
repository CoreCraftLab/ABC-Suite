<?php
/** Backup & Restore REST controller. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Database\Schema;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class BackupController extends BaseController {
	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/backup/export', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'export' ), 'permission_callback' => array( $this, 'perm_import' ) ),
		) );
		register_rest_route( $ns, '/backup/restore', array(
			array( 'methods' => 'POST', 'callback' => array( $this, 'restore' ), 'permission_callback' => array( $this, 'perm_import' ) ),
		) );
	}

	public function export( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$data = array( 'version' => ABC_SUITE_VERSION, 'exported_at' => current_time( 'mysql', true ), 'tables' => array() );
		foreach ( Schema::all_tables() as $key ) {
			$table = Schema::table( $key );
			$rows = $wpdb->get_results( "SELECT * FROM {$table}", ARRAY_A );
			$data['tables'][ $key ] = $rows ?: array();
		}
		AuditService::log( AuditService::ACTION_BACKUP, 'system', 0, 'Full database export.' );
		return $this->ok( $data );
	}

	public function restore( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		if ( empty( $body['tables'] ) ) return $this->err( __( 'Invalid backup data.', 'abc-suite' ) );
		global $wpdb;
		$imported = 0;
		foreach ( $body['tables'] as $key => $rows ) {
			$table = Schema::table( $key );
			$wpdb->query( "TRUNCATE TABLE {$table}" );
			foreach ( $rows as $row ) {
				unset( $row['id'] );
				$wpdb->insert( $table, $row );
				$imported++;
			}
		}
		AuditService::log( AuditService::ACTION_RESTORE, 'system', 0, sprintf( 'Restored %d rows from backup.', $imported ) );
		return $this->ok( array( 'imported' => $imported ) );
	}
}
