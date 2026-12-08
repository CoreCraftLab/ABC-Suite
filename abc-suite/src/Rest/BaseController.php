<?php
/**
 * Base REST controller — common permission, response, and validation helpers.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Rest;

use AbcSuite\Security\Capabilities;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

abstract class BaseController {

	abstract public function register_routes(): void;

	protected function namespace(): string {
		return ABC_SUITE_REST_NS;
	}

	public function perm_view(): bool {
		return current_user_can( Capabilities::VIEW );
	}

	public function perm_edit_orders(): bool {
		return current_user_can( Capabilities::EDIT_ORDERS );
	}

	public function perm_edit_finance(): bool {
		return current_user_can( Capabilities::EDIT_FINANCE );
	}

	public function perm_close_month(): bool {
		return current_user_can( Capabilities::CLOSE_MONTH );
	}

	public function perm_settings(): bool {
		return current_user_can( Capabilities::MANAGE_SETTINGS );
	}

	public function perm_audit(): bool {
		return current_user_can( Capabilities::VIEW_AUDIT );
	}

	public function perm_import(): bool {
		return current_user_can( Capabilities::IMPORT_RESTORE );
	}

	public function perm_integrations(): bool {
		return current_user_can( Capabilities::MANAGE_INTEGRATIONS );
	}

	protected function ok( $data = null, int $status = 200 ): WP_REST_Response {
		return new WP_REST_Response( array( 'success' => true, 'data' => $data ), $status );
	}

	protected function paginated( array $result ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $result['items'],
				'total'   => $result['total'],
				'count'   => count( $result['items'] ),
			)
		);
	}

	/**
	 * Build an error response.
	 * Returns WP_REST_Response (not WP_Error) so controller methods with
	 * : WP_REST_Response return type don't trigger TypeError under strict_types.
	 *
	 * @param string $message
	 * @param int    $status
	 */
	protected function err( string $message, int $status = 400 ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => $message,
				'code'    => 'abc_suite_error',
			),
			$status
		);
	}

	protected function pagination( WP_REST_Request $req ): array {
		$per_page = (int) ( $req->get_param( 'perPage' ) ?: 25 );
		return array(
			'limit'     => max( 1, min( 100, $per_page ) ),
			'offset'    => max( 0, (int) ( $req->get_param( 'offset' ) ?: ( max( 0, (int) $req->get_param( 'page' ) - 1 ) * $per_page ) ) ),
			'order_by'  => (string) ( $req->get_param( 'orderBy' ) ?: 'id' ),
			'order_dir' => (string) ( $req->get_param( 'orderDir' ) ?: 'DESC' ),
		);
	}
}
