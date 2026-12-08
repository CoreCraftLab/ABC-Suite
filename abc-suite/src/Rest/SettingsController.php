<?php
/** Settings REST controller — get/update plugin settings. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Repositories\SettingsRepository;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class SettingsController extends BaseController {
	private SettingsRepository $repo;
	public function __construct() { $this->repo = new SettingsRepository(); }

	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/settings', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_settings' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'PUT', 'callback' => array( $this, 'update_settings' ), 'permission_callback' => array( $this, 'perm_settings' ) ),
		) );
	}

	public function get_settings(): \WP_REST_Response {
		return $this->ok( $this->repo->all() );
	}

	public function update_settings( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$before = $this->repo->all();
		foreach ( $body as $key => $value ) {
			$allowed = array( 'base_currency', 'display_currency', 'decimal_precision', 'rounding_mode',
				'company_name', 'company_tagline', 'company_logo', 'company_address1', 'company_city',
				'company_country', 'company_phone', 'company_email', 'company_website',
				'trash_purge_days', 'test_mode', 'woocommerce_enabled', 'shopify_enabled',
				'delete_on_uninstall', 'usd_pkr_rate', 'engine_version' );
			if ( in_array( $key, $allowed, true ) ) {
				$this->repo->set( $key, Sanitizer::text( $value ) );
			}
		}
		$after = $this->repo->all();
		AuditService::log( AuditService::ACTION_SETTINGS, 'settings', 0, 'Settings updated.', $before, $after );
		return $this->ok( $after );
	}
}
