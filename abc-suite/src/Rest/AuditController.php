<?php
/** Audit Log REST controller — read-only list. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Repositories\AuditRepository;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class AuditController extends BaseController {
	private AuditRepository $repo;
	public function __construct() { $this->repo = new AuditRepository(); }

	public function register_routes(): void {
		register_rest_route( $this->namespace(), '/audit', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_audit' ), 'permission_callback' => array( $this, 'perm_audit' ),
				'args' => array( 'search' => array( 'type' => 'string' ), 'perPage' => array( 'type' => 'integer', 'default' => 50 ), 'page' => array( 'type' => 'integer', 'default' => 1 ) ) ),
		) );
	}

	public function list_audit( WP_REST_Request $req ): \WP_REST_Response {
		$result = $this->repo->find_many( array_merge( $this->pagination( $req ), array( 'search' => (string) $req->get_param( 'search' ) ) ) );
		$result['items'] = array_map( function( $r ) {
			return array( 'id' => (int) $r['id'], 'actor' => (int) $r['actor'], 'actorName' => $r['actor_name'],
				'action' => $r['action'], 'entity' => $r['entity'], 'entityId' => (int) $r['entity_id'],
				'description' => $r['description'], 'createdAt' => $r['created_at'] );
		}, $result['items'] );
		return $this->paginated( $result );
	}
}
