<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
defined( 'ABSPATH' ) || exit;

final class Shopify {
	private static ?Shopify $instance = null;
	public static function instance(): Shopify { return self::$instance ??= new self(); }
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_webhook_route' ) );
	}
	public function register_webhook_route(): void {
		register_rest_route( ABC_SUITE_REST_NS, '/webhooks/shopify', array(
			'methods' => 'POST', 'callback' => array( $this, 'handle_webhook' ), 'permission_callback' => array( $this, 'verify_webhook' ),
		) );
	}
	public function verify_webhook( \WP_REST_Request $request ): bool {
		global $wpdb;
		$integration = $wpdb->get_row( "SELECT credentials_enc FROM " . \AbcSuite\Database\Schema::table( 'integrations' ) . " WHERE platform = 'shopify' AND enabled = 1", ARRAY_A );
		if ( ! $integration ) { return false; }
		$creds = json_decode( \AbcSuite\Security\Crypto::decrypt( $integration['credentials_enc'] ), true );
		if ( ! $creds || empty( $creds['secret'] ) ) { return false; }
		$hmac_header = $request->get_header( 'x_shopify_hmac_sha256' );
		if ( ! $hmac_header ) { return false; }
		$raw_body = $request->get_body();
		$computed = base64_encode( hash_hmac( 'sha256', $raw_body, $creds['secret'], true ) );
		return hash_equals( $hmac_header, $computed );
	}
	public function handle_webhook( \WP_REST_Request $request ): \WP_REST_Response {
		return new \WP_REST_Response( array( 'status' => 'ok' ), 200 );
	}
}
