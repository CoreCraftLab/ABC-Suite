<?php
/** GET /modules — sidebar groups filtered to the current user. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Modules\Registry;
defined( 'ABSPATH' ) || exit;

final class ModulesController extends BaseController {
	public function register_routes(): void {
		register_rest_route( $this->namespace(), '/modules', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_modules' ), 'permission_callback' => array( $this, 'perm_view' ) ),
		) );
	}

	public function get_modules(): \WP_REST_Response {
		return $this->ok( array( 'groups' => Registry::visible_groups() ) );
	}
}
