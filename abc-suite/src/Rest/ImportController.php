<?php
/** Import REST controller — import from original HTML app JSON export. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\ImportService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class ImportController extends BaseController {
	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/import/preview', array(
			array( 'methods' => 'POST', 'callback' => array( $this, 'preview' ), 'permission_callback' => array( $this, 'perm_import' ) ),
		) );
		register_rest_route( $ns, '/import/commit', array(
			array( 'methods' => 'POST', 'callback' => array( $this, 'commit' ), 'permission_callback' => array( $this, 'perm_import' ) ),
		) );
	}

	public function preview( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		if ( empty( $body['data'] ) ) return $this->err( __( 'No data provided.', 'abc-suite' ) );
		$result = ImportService::preview( $body['data'] );
		return $this->ok( $result );
	}

	public function commit( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		if ( empty( $body['data'] ) ) return $this->err( __( 'No data provided.', 'abc-suite' ) );
		$mode = Sanitizer::enum( $body['mode'] ?? 'merge', array( 'merge', 'replace' ), 'merge' );
		$result = ImportService::commit( $body['data'], $mode );
		if ( ! $result['success'] ) return $this->err( $result['message'] ?? __( 'Import failed.', 'abc-suite' ) );
		return $this->ok( $result );
	}
}
