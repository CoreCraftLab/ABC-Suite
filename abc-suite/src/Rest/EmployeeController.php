<?php
/** Employees REST controller — full CRUD with salary history. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Database\Schema;
use AbcSuite\Repositories\EmployeeRepository;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class EmployeeController extends BaseController {
	private EmployeeRepository $repo;
	public function __construct() { $this->repo = new EmployeeRepository(); }

	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/employees', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_employees' ), 'permission_callback' => array( $this, 'perm_view' ),
				'args' => array( 'search' => array( 'type' => 'string' ), 'perPage' => array( 'type' => 'integer', 'default' => 100 ), 'page' => array( 'type' => 'integer', 'default' => 1 ) ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_employee' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
		) );
		register_rest_route( $ns, '/employees/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_employee' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'PUT', 'callback' => array( $this, 'update_employee' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_employee' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
		) );
	}

	public function list_employees( WP_REST_Request $req ): \WP_REST_Response {
		$result = $this->repo->find_many( array_merge( $this->pagination( $req ), array( 'search' => (string) $req->get_param( 'search' ) ) ) );
		$result['items'] = array_map( array( $this, 'format' ), $result['items'] );
		return $this->paginated( $result );
	}

	public function get_employee( WP_REST_Request $req ): \WP_REST_Response {
		$e = $this->repo->find( (int) $req['id'] );
		return $e ? $this->ok( $this->format( $e ) ) : $this->err( __( 'Employee not found.', 'abc-suite' ), 404 );
	}

	public function create_employee( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$data = array(
			'name' => Sanitizer::text( $body['name'] ?? '' ),
			'role' => Sanitizer::text( $body['role'] ?? '' ),
			'department' => Sanitizer::text( $body['department'] ?? '' ),
			'payment_type' => Sanitizer::enum( $body['paymentType'] ?? 'Fixed', array( 'Fixed', 'Commission' ), 'Fixed' ),
			'join_date' => Sanitizer::date( $body['joinDate'] ?? gmdate( 'Y-m-d' ) ),
			'status' => Sanitizer::enum( $body['status'] ?? 'Active', array( 'Active', 'Inactive' ), 'Active' ),
			'notes' => Sanitizer::textarea( $body['notes'] ?? '' ),
		);
		if ( empty( $data['name'] ) ) return $this->err( __( 'Employee name is required.', 'abc-suite' ) );
		$id = $this->repo->insert( $data, array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );
		if ( ! $id ) return $this->err( __( 'Failed to create employee.', 'abc-suite' ), 500 );
		$salary = Sanitizer::decimal( $body['salary'] ?? 0 );
		global $wpdb;
		$wpdb->insert( Schema::table( 'employee_salaries' ), array(
			'employee_id' => $id, 'salary' => $salary, 'effective_from' => Sanitizer::date( $body['joinDate'] ?? gmdate( 'Y-m-d' ) ),
		), array( '%d', '%s', '%s' ) );
		AuditService::log( AuditService::ACTION_CREATED, 'employee', $id, sprintf( 'Employee %s created.', $data['name'] ), null, $data );
		return $this->ok( $this->format( $this->repo->find( $id ) ), 201 );
	}

	public function update_employee( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) return $this->err( __( 'Employee not found.', 'abc-suite' ), 404 );
		$body = json_decode( $req->get_body(), true ) ?: array();
		$data = array(
			'name' => Sanitizer::text( $body['name'] ?? $before['name'] ),
			'role' => Sanitizer::text( $body['role'] ?? $before['role'] ),
			'department' => Sanitizer::text( $body['department'] ?? $before['department'] ),
			'payment_type' => Sanitizer::enum( $body['paymentType'] ?? $before['payment_type'], array( 'Fixed', 'Commission' ), 'Fixed' ),
			'join_date' => Sanitizer::date( $body['joinDate'] ?? $before['join_date'] ),
			'status' => Sanitizer::enum( $body['status'] ?? $before['status'], array( 'Active', 'Inactive' ), 'Active' ),
			'notes' => Sanitizer::textarea( $body['notes'] ?? $before['notes'] ),
		);
		$this->repo->update( $id, $data, array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );
		if ( isset( $body['salary'] ) ) {
			$salary = Sanitizer::decimal( $body['salary'] );
			global $wpdb;
			$wpdb->update( Schema::table( 'employee_salaries' ), array( 'effective_to' => gmdate( 'Y-m-d' ) ), array( 'employee_id' => $id, 'effective_to' => null ), array( '%s' ), array( '%d', '%s' ) );
			$wpdb->insert( Schema::table( 'employee_salaries' ), array( 'employee_id' => $id, 'salary' => $salary, 'effective_from' => gmdate( 'Y-m-d' ) ), array( '%d', '%s', '%s' ) );
		}
		AuditService::log( AuditService::ACTION_UPDATED, 'employee', $id, sprintf( 'Employee %s updated.', $data['name'] ), $before, $data );
		return $this->ok( $this->format( $this->repo->find( $id ) ) );
	}

	public function delete_employee( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) return $this->err( __( 'Employee not found.', 'abc-suite' ), 404 );
		$this->repo->soft_delete( $id );
		AuditService::log( AuditService::ACTION_DELETED, 'employee', $id, sprintf( 'Employee %s moved to trash.', $before['name'] ), $before );
		return $this->ok( array( 'deleted' => true ) );
	}

	private function format( array $r ): array {
		global $wpdb;
		$sal = $wpdb->get_var( $wpdb->prepare( "SELECT salary FROM " . Schema::table( 'employee_salaries' ) . " WHERE employee_id = %d AND effective_to IS NULL ORDER BY effective_from DESC LIMIT 1", (int) $r['id'] ) );
		return array( 'id' => (int) $r['id'], 'name' => $r['name'], 'role' => $r['role'] ?? '', 'department' => $r['department'] ?? '', 'paymentType' => $r['payment_type'] ?? 'Fixed', 'joinDate' => $r['join_date'] ?? '', 'status' => $r['status'] ?? 'Active', 'notes' => $r['notes'] ?? '', 'salary' => (float) ( $sal ?? 0 ), 'createdAt' => $r['created_at'] ?? '' );
	}
}
