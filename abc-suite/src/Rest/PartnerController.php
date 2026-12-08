<?php
/** Partners & rules REST controller — CRUD with effective-dated rule history. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Repositories\PartnerRepository;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class PartnerController extends BaseController {
	private PartnerRepository $repo;
	public function __construct() { $this->repo = new PartnerRepository(); }

	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/partners', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_partners' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_partner' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
		) );
		register_rest_route( $ns, '/partners/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_partner' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'PUT', 'callback' => array( $this, 'update_partner' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_partner' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
		) );
	}

	public function list_partners( WP_REST_Request $req ): \WP_REST_Response {
		$partners = $this->repo->find_all_with_rules();
		return $this->ok( array_map( array( $this, 'format' ), $partners ) );
	}

	public function get_partner( WP_REST_Request $req ): \WP_REST_Response {
		$partners = $this->repo->find_all_with_rules();
		foreach ( $partners as $p ) {
			if ( (int) $p['id'] === (int) $req['id'] ) return $this->ok( $this->format( $p ) );
		}
		return $this->err( __( 'Partner not found.', 'abc-suite' ), 404 );
	}

	public function create_partner( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$data = array(
			'name' => Sanitizer::text( $body['name'] ?? '' ),
			'type' => Sanitizer::partner_type( $body['type'] ?? 'Investor' ),
			'phone' => Sanitizer::text( $body['phone'] ?? '' ),
			'email' => Sanitizer::email( $body['email'] ?? '' ),
			'join_date' => Sanitizer::date( $body['joinDate'] ?? gmdate( 'Y-m-d' ) ),
			'capital' => Sanitizer::decimal( $body['capital'] ?? 0 ),
			'status' => Sanitizer::enum( $body['status'] ?? 'Active', array( 'Active', 'Inactive' ), 'Active' ),
			'notes' => Sanitizer::textarea( $body['notes'] ?? '' ),
		);
		if ( empty( $data['name'] ) ) return $this->err( __( 'Partner name is required.', 'abc-suite' ) );
		$id = $this->repo->insert( $data, array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );
		if ( ! $id ) return $this->err( __( 'Failed to create partner.', 'abc-suite' ), 500 );
		$rule = array(
			'profitShare' => (float) ( $body['profitShare'] ?? 100 ),
			'costShare' => (float) ( $body['costShare'] ?? 0 ),
			'earnsOn' => Sanitizer::enum( $body['earnsOn'] ?? 'Net', array( 'Net', 'Gross' ), 'Net' ),
			'bearsOrderLosses' => (bool) ( $body['bearsOrderLosses'] ?? false ),
			'bearsMonthlyCosts' => (bool) ( $body['bearsMonthlyCosts'] ?? false ),
			'monthlySalary' => (float) ( $body['monthlySalary'] ?? 0 ),
			'effective_from' => Sanitizer::date( $body['effectiveFrom'] ?? '1900-01-01' ),
		);
		$this->repo->save_rule( $id, $rule );
		AuditService::log( AuditService::ACTION_CREATED, 'partner', $id, sprintf( 'Partner %s created.', $data['name'] ), null, $data );
		return $this->ok( $this->format( $this->repo->find_all_with_rules() )[0] ?? null, 201 );
	}

	public function update_partner( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) return $this->err( __( 'Partner not found.', 'abc-suite' ), 404 );
		$body = json_decode( $req->get_body(), true ) ?: array();
		$data = array(
			'name' => Sanitizer::text( $body['name'] ?? $before['name'] ),
			'type' => Sanitizer::partner_type( $body['type'] ?? $before['type'] ),
			'phone' => Sanitizer::text( $body['phone'] ?? $before['phone'] ),
			'email' => Sanitizer::email( $body['email'] ?? $before['email'] ),
			'join_date' => Sanitizer::date( $body['joinDate'] ?? $before['join_date'] ),
			'capital' => Sanitizer::decimal( $body['capital'] ?? $before['capital'] ),
			'status' => Sanitizer::enum( $body['status'] ?? $before['status'], array( 'Active', 'Inactive' ), 'Active' ),
			'notes' => Sanitizer::textarea( $body['notes'] ?? $before['notes'] ),
		);
		$this->repo->update( $id, $data, array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );
		if ( isset( $body['profitShare'] ) || isset( $body['costShare'] ) || isset( $body['earnsOn'] ) ) {
			$rule = array(
				'profitShare' => (float) ( $body['profitShare'] ?? 0 ),
				'costShare' => (float) ( $body['costShare'] ?? 0 ),
				'earnsOn' => Sanitizer::enum( $body['earnsOn'] ?? 'Net', array( 'Net', 'Gross' ), 'Net' ),
				'bearsOrderLosses' => (bool) ( $body['bearsOrderLosses'] ?? false ),
				'bearsMonthlyCosts' => (bool) ( $body['bearsMonthlyCosts'] ?? false ),
				'monthlySalary' => (float) ( $body['monthlySalary'] ?? 0 ),
				'effective_from' => Sanitizer::date( $body['effectiveFrom'] ?? gmdate( 'Y-m-d' ) ),
			);
			$this->repo->save_rule( $id, $rule );
		}
		AuditService::log( AuditService::ACTION_UPDATED, 'partner', $id, sprintf( 'Partner %s updated.', $data['name'] ), $before, $data );
		return $this->ok( null );
	}

	public function delete_partner( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) return $this->err( __( 'Partner not found.', 'abc-suite' ), 404 );
		$this->repo->soft_delete( $id );
		AuditService::log( AuditService::ACTION_DELETED, 'partner', $id, sprintf( 'Partner %s moved to trash.', $before['name'] ), $before );
		return $this->ok( array( 'deleted' => true ) );
	}

	private function format( array $r ): array {
		return array( 'id' => (int) $r['id'], 'name' => $r['name'], 'type' => $r['type'], 'phone' => $r['phone'] ?? '', 'email' => $r['email'] ?? '', 'joinDate' => $r['join_date'] ?? '', 'capital' => (float) ( $r['capital'] ?? 0 ), 'status' => $r['status'] ?? 'Active', 'notes' => $r['notes'] ?? '', 'profitShare' => (float) ( $r['profitShare'] ?? 0 ), 'costShare' => (float) ( $r['costShare'] ?? 0 ), 'earnsOn' => $r['earnsOn'] ?? 'Net', 'bearsOrderLosses' => (bool) ( $r['bearsOrderLosses'] ?? false ), 'bearsMonthlyCosts' => (bool) ( $r['bearsMonthlyCosts'] ?? false ), 'monthlySalary' => (float) ( $r['monthlySalary'] ?? 0 ), 'ruleHistory' => $r['__rules'] ?? array() );
	}
}
