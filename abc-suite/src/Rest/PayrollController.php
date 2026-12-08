<?php
/** Payroll REST controller — salary payments + overdue view. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Database\Schema;
use AbcSuite\Repositories\EmployeeRepository;
use AbcSuite\Repositories\SalaryPaymentRepository;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class PayrollController extends BaseController {
	private EmployeeRepository $employees;
	private SalaryPaymentRepository $payments;
	public function __construct() {
		$this->employees = new EmployeeRepository();
		$this->payments = new SalaryPaymentRepository();
	}

	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/payroll', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_payroll' ), 'permission_callback' => array( $this, 'perm_view' ),
				'args' => array( 'month' => array( 'type' => 'string' ) ) ),
		) );
		register_rest_route( $ns, '/payroll/pay', array(
			array( 'methods' => 'POST', 'callback' => array( $this, 'pay_salary' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
		) );
	}

	public function get_payroll( WP_REST_Request $req ): \WP_REST_Response {
		$month = Sanitizer::month( $req->get_param( 'month' ) ?: gmdate( 'Y-m' ) );
		$emps = $this->employees->find_many( array( 'limit' => 100 ) )['items'];
		$paid = $this->payments->find_by_month( $month );
		$paid_by_emp = array();
		foreach ( $paid as $p ) { $paid_by_emp[ (int) $p['employee_id'] ] = $p; }

		global $wpdb;
		$salaries_table = Schema::table( 'employee_salaries' );

		$rows = array();
		foreach ( $emps as $e ) {
			$salary = $wpdb->get_var( $wpdb->prepare(
				"SELECT salary FROM {$salaries_table} WHERE employee_id = %d AND effective_from <= %s ORDER BY effective_from DESC LIMIT 1",
				(int) $e['id'], $month . '-01'
			) );
			$salary = (float) ( $salary ?? 0 );
			$payment = $paid_by_emp[ (int) $e['id'] ] ?? null;
			$rows[] = array(
				'employeeId' => (int) $e['id'],
				'employeeName' => $e['name'],
				'role' => $e['role'],
				'department' => $e['department'],
				'status' => $e['status'],
				'salary' => $salary,
				'paid' => $payment ? (float) $payment['amount'] : 0,
				'paymentStatus' => $payment ? 'Paid' : 'Unpaid',
				'paidOn' => $payment['paid_on'] ?? null,
				'method' => $payment['method'] ?? '',
			);
		}
		return $this->ok( array( 'month' => $month, 'rows' => $rows ) );
	}

	public function pay_salary( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$employee_id = Sanitizer::int( $body['employeeId'] ?? 0 );
		$month = Sanitizer::month( $body['month'] ?? gmdate( 'Y-m' ) );
		$amount = Sanitizer::decimal( $body['amount'] ?? 0 );
		if ( ! $employee_id ) return $this->err( __( 'Employee is required.', 'abc-suite' ) );
		if ( (float) $amount <= 0 ) return $this->err( __( 'Amount must be positive.', 'abc-suite' ) );

		global $wpdb;
		$existing = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM " . Schema::table( 'salary_payments' ) . " WHERE employee_id = %d AND month = %s AND reversal_of IS NULL",
			$employee_id, $month
		) );
		if ( $existing ) return $this->err( __( 'Salary already paid for this month.', 'abc-suite' ), 409 );

		$id = $this->payments->insert( array(
			'employee_id' => $employee_id, 'month' => $month, 'amount' => $amount,
			'method' => Sanitizer::text( $body['method'] ?? 'Bank Transfer' ),
			'paid_on' => Sanitizer::date( $body['paidOn'] ?? gmdate( 'Y-m-d' ) ),
			'reference' => Sanitizer::text( $body['reference'] ?? '' ),
		), array( '%d', '%s', '%s', '%s', '%s', '%s' ) );

		AuditService::log( AuditService::ACTION_SALARY, 'employee', $employee_id, sprintf( 'Salary %s paid for %s.', $amount, $month ) );
		return $this->ok( array( 'id' => $id ), 201 );
	}
}
