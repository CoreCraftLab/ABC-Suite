<?php
/** Integrations REST controller — manage WooCommerce and Shopify connections. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Database\Schema;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class IntegrationController extends BaseController {
	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/integrations', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_integrations' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'save_integration' ), 'permission_callback' => array( $this, 'perm_integrations' ) ),
		) );
		register_rest_route( $ns, '/integrations/(?P<id>\d+)', array(
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_integration' ), 'permission_callback' => array( $this, 'perm_integrations' ) ),
		) );
		register_rest_route( $ns, '/sync-logs', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_sync_logs' ), 'permission_callback' => array( $this, 'perm_audit' ) ),
		) );
	}

	public function list_integrations(): \WP_REST_Response {
		global $wpdb;
		$table = Schema::table( 'integrations' );
		$rows = $wpdb->get_results( "SELECT id, platform, store_name, enabled, config, last_sync, created_at FROM {$table}", ARRAY_A );
		$items = array_map( function( $r ) {
			return array( 'id' => (int) $r['id'], 'platform' => $r['platform'], 'storeName' => $r['store_name'], 'enabled' => (bool) $r['enabled'], 'config' => $r['config'] ? json_decode( $r['config'], true ) : array(), 'lastSync' => $r['last_sync'], 'createdAt' => $r['created_at'] );
		}, $rows ?: array() );
		return $this->ok( $items );
	}

	public function save_integration( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$platform = Sanitizer::enum( $body['platform'] ?? '', array( 'woocommerce', 'shopify' ), 'woocommerce' );
		$store_name = Sanitizer::text( $body['storeName'] ?? '' );
		$enabled = Sanitizer::bool( $body['enabled'] ?? false );
		$creds = $body['credentials'] ?? array();
		$encrypted = \AbcSuite\Security\Crypto::encrypt( wp_json_encode( $creds ) );
		global $wpdb;
		$table = Schema::table( 'integrations' );
		$wpdb->insert( $table, array( 'platform' => $platform, 'store_name' => $store_name, 'enabled' => $enabled ? 1 : 0, 'credentials_enc' => $encrypted, 'config' => wp_json_encode( $body['config'] ?? array() ) ), array( '%s', '%s', '%d', '%s', '%s' ) );
		$id = (int) $wpdb->insert_id;
		AuditService::log( AuditService::ACTION_INTEGRATION, 'integration', $id, sprintf( '%s integration configured.', $platform ) );
		return $this->ok( array( 'id' => $id ), 201 );
	}

	public function delete_integration( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$id = (int) $req['id'];
		$wpdb->delete( Schema::table( 'integrations' ), array( 'id' => $id ), array( '%d' ) );
		AuditService::log( AuditService::ACTION_DELETED, 'integration', $id, 'Integration removed.' );
		return $this->ok( array( 'deleted' => true ) );
	}

	public function list_sync_logs( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$table = Schema::table( 'sync_logs' );
		$limit = max( 1, min( 100, (int) $req->get_param( 'perPage' ) ?: 50 ) );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d", $limit ), ARRAY_A );
		$items = array_map( function( $r ) {
			return array( 'id' => (int) $r['id'], 'platform' => $r['platform'], 'action' => $r['action'], 'externalId' => $r['external_id'], 'orderId' => (int) $r['order_id'], 'status' => $r['status'], 'message' => $r['message'], 'createdAt' => $r['created_at'] );
		}, $rows ?: array() );
		return $this->ok( $items );
	}
}
