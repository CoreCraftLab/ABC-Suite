<?php
/** Trash REST controller — centralized soft-delete management. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Database\Schema;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class TrashController extends BaseController {

	private const ENTITY_MAP = array(
		'order'    => 'orders',
		'product'  => 'products',
		'customer' => 'customers',
		'partner'  => 'partners',
		'employee' => 'employees',
		'expense'  => 'expenses',
	);

	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/trash', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_trash' ), 'permission_callback' => array( $this, 'perm_view' ),
				'args' => array( 'entity' => array( 'type' => 'string' ) ) ),
		) );
		register_rest_route( $ns, '/trash/restore', array(
			array( 'methods' => 'POST', 'callback' => array( $this, 'restore' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
		register_rest_route( $ns, '/trash/purge/(?P<id>\d+)', array(
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'purge_single' ), 'permission_callback' => array( $this, 'perm_import' ) ),
		) );
		register_rest_route( $ns, '/trash/empty', array(
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'empty_trash' ), 'permission_callback' => array( $this, 'perm_import' ) ),
		) );
	}

	public function list_trash( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$filter = Sanitizer::text( $req->get_param( 'entity' ) ?? '' );
		$all_items = array();

		foreach ( self::ENTITY_MAP as $entity => $table_key ) {
			if ( $filter && $filter !== $entity ) { continue; }
			$table = Schema::table( $table_key );
			$rows = $wpdb->get_results( "SELECT id, deleted_at FROM {$table} WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT 200", ARRAY_A );
			if ( ! $rows ) { continue; }
			foreach ( $rows as $row ) {
				$all_items[] = $this->format_trash_item( $entity, (int) $row['id'], $row['deleted_at'] );
			}
		}

		usort( $all_items, function( $a, $b ) { return strcmp( $b['deletedAt'] ?? '', $a['deletedAt'] ?? '' ); } );
		return $this->ok( $all_items );
	}

	public function restore( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$body = json_decode( $req->get_body(), true ) ?: array();
		$entity = Sanitizer::text( $body['entity'] ?? 'order' );
		$id = Sanitizer::int( $body['id'] ?? 0 );
		if ( ! $id ) { return $this->err( __( 'ID is required.', 'abc-suite' ) ); }
		if ( ! isset( self::ENTITY_MAP[ $entity ] ) ) { return $this->err( __( 'Unsupported entity type.', 'abc-suite' ) ); }

		$table_key = self::ENTITY_MAP[ $entity ];
		$table = Schema::table( $table_key );

		if ( 'orders' === $table_key ) {
			$order = $wpdb->get_row( $wpdb->prepare( "SELECT order_date FROM {$table} WHERE id = %d", $id ), ARRAY_A );
			if ( $order ) {
				$month = substr( $order['order_date'] ?? '', 0, 7 );
				if ( \AbcSuite\Core\MonthlyClosing::is_closed( $month ) ) {
					return $this->err( __( 'Cannot restore: this order belongs to a closed month.', 'abc-suite' ), 423 );
				}
			}
		}

		$result = $wpdb->update( $table, array( 'deleted_at' => null ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
		if ( false === $result ) { return $this->err( __( 'Restore failed.', 'abc-suite' ), 500 ); }
		AuditService::log( AuditService::ACTION_RESTORED, $entity, $id, sprintf( '%s #%d restored from trash.', ucfirst( $entity ), $id ) );
		return $this->ok( array( 'restored' => true ) );
	}

	public function purge_single( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$id = (int) $req['id'];
		$entity = Sanitizer::text( $req->get_param( 'entity' ) ?? 'order' );
		if ( ! isset( self::ENTITY_MAP[ $entity ] ) ) { return $this->err( __( 'Unsupported entity type.', 'abc-suite' ) ); }

		$table_key = self::ENTITY_MAP[ $entity ];
		$table = Schema::table( $table_key );

		if ( 'orders' === $table_key ) {
			$safeguard = self::check_order_safeguard( $id );
			if ( $safeguard ) { return $this->err( $safeguard, 423 ); }
		}

		$result = $wpdb->delete( $table, array( 'id' => $id, 'deleted_at' => null ), array( '%d', '%s' ) );
		if ( ! $result ) { $result = $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) ); }
		if ( false === $result ) { return $this->err( __( 'Permanent deletion failed.', 'abc-suite' ), 500 ); }
		AuditService::log( AuditService::ACTION_PURGED, $entity, $id, sprintf( '%s #%d permanently deleted.', ucfirst( $entity ), $id ) );
		return $this->ok( array( 'purged' => true ) );
	}

	public function empty_trash( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$purged = 0;
		$skipped = 0;

		foreach ( self::ENTITY_MAP as $entity => $table_key ) {
			$table = Schema::table( $table_key );
			$rows = $wpdb->get_results( "SELECT id FROM {$table} WHERE deleted_at IS NOT NULL", ARRAY_A );
			if ( ! $rows ) { continue; }
			foreach ( $rows as $row ) {
				$record_id = (int) $row['id'];
				if ( 'orders' === $table_key ) {
					$safeguard = self::check_order_safeguard( $record_id );
					if ( $safeguard ) { $skipped++; continue; }
				}
				$wpdb->delete( $table, array( 'id' => $record_id ), array( '%d' ) );
				$purged++;
			}
		}

		AuditService::log( AuditService::ACTION_PURGED, 'system', 0, sprintf( 'Empty trash: %d records purged, %d protected records skipped.', $purged, $skipped ) );
		return $this->ok( array( 'purged' => $purged, 'skipped' => $skipped ) );
	}

	private function format_trash_item( string $entity, int $id, string $deleted_at ): array {
		global $wpdb;
		$table_key = self::ENTITY_MAP[ $entity ];
		$table = Schema::table( $table_key );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
		$name = '';
		$details = '';

		if ( $row ) {
			switch ( $entity ) {
				case 'order':
					$name = $row['order_no'] ?? '';
					$details = ( $row['customer_name'] ?? '' ) . ' — ' . ( $row['status'] ?? '' );
					break;
				case 'product':
					$name = $row['name'] ?? '';
					$details = ( $row['sku_default'] ?? '' ) . ' — ' . ( $row['category'] ?? '' );
					break;
				case 'customer':
					$name = $row['name'] ?? '';
					$details = ( $row['country'] ?? '' );
					break;
				case 'partner':
					$name = $row['name'] ?? '';
					$details = ( $row['type'] ?? '' );
					break;
				case 'employee':
					$name = $row['name'] ?? '';
					$details = ( $row['role'] ?? '' ) . ' — ' . ( $row['department'] ?? '' );
					break;
				case 'expense':
					$name = ( $row['category'] ?? '' ) . ' ' . ( $row['amount'] ?? '' );
					$details = ( $row['date'] ?? '' );
					break;
			}
		}

		return array( 'id' => $id, 'entity' => $entity, 'entityType' => ucfirst( $entity ), 'name' => $name, 'details' => $details, 'deletedAt' => $deleted_at );
	}

	private static function check_order_safeguard( int $order_id ): ?string {
		global $wpdb;
		$orders_table = Schema::table( 'orders' );
		$order = $wpdb->get_row( $wpdb->prepare( "SELECT order_date FROM {$orders_table} WHERE id = %d", $order_id ), ARRAY_A );
		if ( $order ) {
			$month = substr( $order['order_date'] ?? '', 0, 7 );
			if ( \AbcSuite\Core\MonthlyClosing::is_closed( $month ) ) {
				return __( 'Cannot delete: order belongs to a closed month.', 'abc-suite' );
			}
		}
		$payments_table = Schema::table( 'payments' );
		$pay_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$payments_table} WHERE order_id = %d AND reversal_of IS NULL", $order_id ) );
		if ( $pay_count > 0 ) { return __( 'Cannot delete: order has linked payment records.', 'abc-suite' ); }
		$payouts_table = Schema::table( 'payout_ledger' );
		$payout_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$payouts_table} WHERE order_id = %d AND reversal_of IS NULL", $order_id ) );
		if ( $payout_count > 0 ) { return __( 'Cannot delete: order has linked payout records.', 'abc-suite' ); }
		return null;
	}
}
