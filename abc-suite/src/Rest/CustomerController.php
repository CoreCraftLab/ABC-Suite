<?php
/** Customers REST controller — full CRUD. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Repositories\CustomerRepository;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class CustomerController extends BaseController {
	private CustomerRepository $repo;
	public function __construct() { $this->repo = new CustomerRepository(); }

	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/customers', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_customers' ), 'permission_callback' => array( $this, 'perm_view' ),
				'args' => array( 'search' => array( 'type' => 'string' ), 'perPage' => array( 'type' => 'integer', 'default' => 50 ), 'page' => array( 'type' => 'integer', 'default' => 1 ) ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_customer' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
		register_rest_route( $ns, '/customers/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_customer' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'PUT', 'callback' => array( $this, 'update_customer' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_customer' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
	}

	public function list_customers( WP_REST_Request $req ): \WP_REST_Response {
		$result = $this->repo->find_many( array_merge( $this->pagination( $req ), array( 'search' => (string) $req->get_param( 'search' ) ) ) );
		$result['items'] = array_map( array( $this, 'format' ), $result['items'] );
		return $this->paginated( $result );
	}

	public function get_customer( WP_REST_Request $req ): \WP_REST_Response {
		$c = $this->repo->find( (int) $req['id'] );
		return $c ? $this->ok( $this->format( $c ) ) : $this->err( __( 'Customer not found.', 'abc-suite' ), 404 );
	}

	public function create_customer( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$data = array(
			'name' => Sanitizer::text( $body['name'] ?? '' ),
			'email' => Sanitizer::email( $body['email'] ?? '' ),
			'phone' => Sanitizer::text( $body['phone'] ?? '' ),
			'country' => Sanitizer::text( $body['country'] ?? '' ),
			'notes' => Sanitizer::textarea( $body['notes'] ?? '' ),
		);
		if ( empty( $data['name'] ) ) return $this->err( __( 'Customer name is required.', 'abc-suite' ) );
		$id = $this->repo->insert( $data, array( '%s', '%s', '%s', '%s', '%s' ) );
		if ( ! $id ) return $this->err( __( 'Failed to create customer.', 'abc-suite' ), 500 );
		AuditService::log( AuditService::ACTION_CREATED, 'customer', $id, sprintf( 'Customer %s created.', $data['name'] ), null, $data );
		return $this->ok( $this->format( $this->repo->find( $id ) ), 201 );
	}

	public function update_customer( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) return $this->err( __( 'Customer not found.', 'abc-suite' ), 404 );
		$body = json_decode( $req->get_body(), true ) ?: array();
		$data = array(
			'name' => Sanitizer::text( $body['name'] ?? $before['name'] ),
			'email' => Sanitizer::email( $body['email'] ?? $before['email'] ),
			'phone' => Sanitizer::text( $body['phone'] ?? $before['phone'] ),
			'country' => Sanitizer::text( $body['country'] ?? $before['country'] ),
			'notes' => Sanitizer::textarea( $body['notes'] ?? $before['notes'] ),
		);
		$this->repo->update( $id, $data, array( '%s', '%s', '%s', '%s', '%s' ) );
		AuditService::log( AuditService::ACTION_UPDATED, 'customer', $id, sprintf( 'Customer %s updated.', $data['name'] ), $before, $data );
		return $this->ok( $this->format( $this->repo->find( $id ) ) );
	}

	public function delete_customer( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) return $this->err( __( 'Customer not found.', 'abc-suite' ), 404 );
		$this->repo->soft_delete( $id );
		AuditService::log( AuditService::ACTION_DELETED, 'customer', $id, sprintf( 'Customer %s moved to trash.', $before['name'] ), $before );
		return $this->ok( array( 'deleted' => true ) );
	}

	private function format( array $r ): array {
		return array( 'id' => (int) $r['id'], 'name' => $r['name'], 'email' => $r['email'] ?? '', 'phone' => $r['phone'] ?? '', 'country' => $r['country'] ?? '', 'notes' => $r['notes'] ?? '', 'createdAt' => $r['created_at'] ?? '' );
	}
}
