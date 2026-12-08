<?php
/** Trash REST controller — list and restore soft-deleted records. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Database\Schema;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use AbcSuite\Services\TrashService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class TrashController extends BaseController {
	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/trash', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_trash' ), 'permission_callback' => array( $this, 'perm_view' ) ),
		) );
		register_rest_route( $ns, '/trash/restore', array(
			array( 'methods' => 'POST', 'callback' => array( $this, 'restore' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
		register_rest_route( $ns, '/trash/purge', array(
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'purge' ), 'permission_callback' => array( $this, 'perm_import' ) ),
		) );
	}

	public function list_trash( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$orders_table = Schema::table( 'orders' );
		$orders = $wpdb->get_results( "SELECT * FROM {$orders_table} WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT 100", ARRAY_A );
		$items = array_map( function( $r ) {
			return array( 'id' => (int) $r['id'], 'orderNo' => $r['order_no'], 'orderDate' => $r['order_date'],
				'customerName' => $r['customer_name'], 'status' => $r['status'], 'deletedAt' => $r['deleted_at'] );
		}, $orders ?: array() );
		return $this->ok( $items );
	}

	public function restore( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$entity = Sanitizer::text( $body['entity'] ?? 'order' );
		$id = Sanitizer::int( $body['id'] ?? 0 );
		if ( ! $id ) return $this->err( __( 'ID is required.', 'abc-suite' ) );
		global $wpdb;
		$table = Schema::table( $entity === 'order' ? 'orders' : $entity . 's' );
		$result = $wpdb->update( $table, array( 'deleted_at' => null ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
		if ( $result === false ) return $this->err( __( 'Restore failed.', 'abc-suite' ), 500 );
		AuditService::log( AuditService::ACTION_RESTORED, $entity, $id, sprintf( '%s %d restored from trash.', ucfirst( $entity ), $id ) );
		return $this->ok( array( 'restored' => true ) );
	}

	public function purge( WP_REST_Request $req ): \WP_REST_Response {
		$count = TrashService::purge_expired();
		return $this->ok( array( 'purged' => $count ) );
	}
}
