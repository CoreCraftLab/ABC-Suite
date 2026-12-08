<?php
/** Expenses REST controller — full CRUD. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Repositories\ExpenseRepository;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class ExpenseController extends BaseController {
	private ExpenseRepository $repo;
	public function __construct() { $this->repo = new ExpenseRepository(); }

	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/expenses', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_expenses' ), 'permission_callback' => array( $this, 'perm_view' ),
				'args' => array( 'search' => array( 'type' => 'string' ), 'month' => array( 'type' => 'string' ), 'perPage' => array( 'type' => 'integer', 'default' => 50 ), 'page' => array( 'type' => 'integer', 'default' => 1 ) ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_expense' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
		) );
		register_rest_route( $ns, '/expenses/(?P<id>\d+)', array(
			array( 'methods' => 'PUT', 'callback' => array( $this, 'update_expense' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_expense' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
		) );
	}

	public function list_expenses( WP_REST_Request $req ): \WP_REST_Response {
		$result = $this->repo->find_many( array_merge( $this->pagination( $req ), array( 'search' => (string) $req->get_param( 'search' ), 'month' => (string) $req->get_param( 'month' ) ) ) );
		$result['items'] = array_map( array( $this, 'format' ), $result['items'] );
		return $this->paginated( $result );
	}

	public function create_expense( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$date = Sanitizer::date( $body['date'] ?? gmdate( 'Y-m-d' ) );
		$data = array( 'date' => $date, 'month' => substr( $date, 0, 7 ),
			'category' => Sanitizer::enum( $body['category'] ?? 'Other', array( 'Rent', 'Utilities', 'Internet', 'Maintenance', 'Office', 'Travel', 'Other' ), 'Other' ),
			'type' => Sanitizer::enum( $body['type'] ?? 'Recurring', array( 'Recurring', 'One-time' ), 'Recurring' ),
			'amount' => Sanitizer::decimal( $body['amount'] ?? 0 ), 'notes' => Sanitizer::text( $body['notes'] ?? '' ) );
		if ( (float) $data['amount'] <= 0 ) return $this->err( __( 'Amount must be greater than zero.', 'abc-suite' ) );
		$id = $this->repo->insert( $data, array( '%s', '%s', '%s', '%s', '%s', '%s' ) );
		if ( ! $id ) return $this->err( __( 'Failed to create expense.', 'abc-suite' ), 500 );
		AuditService::log( AuditService::ACTION_CREATED, 'expense', $id, sprintf( '%s expense of %s recorded.', $data['category'], $data['amount'] ), null, $data );
		return $this->ok( $this->format( $this->repo->find( $id ) ), 201 );
	}

	public function update_expense( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) return $this->err( __( 'Expense not found.', 'abc-suite' ), 404 );
		$body = json_decode( $req->get_body(), true ) ?: array();
		$date = Sanitizer::date( $body['date'] ?? $before['date'] );
		$data = array( 'date' => $date, 'month' => substr( $date, 0, 7 ),
			'category' => Sanitizer::enum( $body['category'] ?? $before['category'], array( 'Rent', 'Utilities', 'Internet', 'Maintenance', 'Office', 'Travel', 'Other' ), 'Other' ),
			'type' => Sanitizer::enum( $body['type'] ?? $before['type'], array( 'Recurring', 'One-time' ), 'Recurring' ),
			'amount' => Sanitizer::decimal( $body['amount'] ?? $before['amount'] ), 'notes' => Sanitizer::text( $body['notes'] ?? $before['notes'] ) );
		$this->repo->update( $id, $data, array( '%s', '%s', '%s', '%s', '%s', '%s' ) );
		AuditService::log( AuditService::ACTION_UPDATED, 'expense', $id, sprintf( '%s expense updated.', $data['category'] ), $before, $data );
		return $this->ok( $this->format( $this->repo->find( $id ) ) );
	}

	public function delete_expense( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) return $this->err( __( 'Expense not found.', 'abc-suite' ), 404 );
		$this->repo->soft_delete( $id );
		AuditService::log( AuditService::ACTION_DELETED, 'expense', $id, sprintf( '%s expense removed.', $before['category'] ), $before );
		return $this->ok( array( 'deleted' => true ) );
	}

	private function format( array $r ): array {
		return array( 'id' => (int) $r['id'], 'date' => $r['date'], 'month' => $r['month'], 'category' => $r['category'], 'type' => $r['type'], 'amount' => (float) $r['amount'], 'notes' => $r['notes'] ?? '' );
	}
}
