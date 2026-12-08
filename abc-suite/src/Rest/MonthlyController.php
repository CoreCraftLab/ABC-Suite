<?php
/** Monthly P&L REST controller — monthly summary + close/reopen. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Core\FinancialEngine;
use AbcSuite\Core\Money;
use AbcSuite\Core\MonthlyClosing;
use AbcSuite\Database\Schema;
use AbcSuite\Repositories\ExpenseRepository;
use AbcSuite\Repositories\PartnerRepository;
use AbcSuite\Repositories\EmployeeRepository;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class MonthlyController extends BaseController {
	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/monthly', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_monthly' ), 'permission_callback' => array( $this, 'perm_view' ),
				'args' => array( 'month' => array( 'type' => 'string', 'required' => true ) ) ),
		) );
		register_rest_route( $ns, '/monthly/close', array(
			array( 'methods' => 'POST', 'callback' => array( $this, 'close_month' ), 'permission_callback' => array( $this, 'perm_close_month' ) ),
		) );
		register_rest_route( $ns, '/monthly/reopen', array(
			array( 'methods' => 'POST', 'callback' => array( $this, 'reopen_month' ), 'permission_callback' => array( $this, 'perm_close_month' ) ),
		) );
	}

	public function get_monthly( WP_REST_Request $req ): \WP_REST_Response {
		$month = Sanitizer::month( $req->get_param( 'month' ) );
		global $wpdb;
		$orders_table = Schema::table( 'orders' );
		$orders = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$orders_table} WHERE DATE_FORMAT(order_date, '%%Y-%%m') = %s AND deleted_at IS NULL ORDER BY order_date",
			$month
		), ARRAY_A );

		$items_table = Schema::table( 'order_items' );
		$calc_orders = array();
		foreach ( $orders ?: array() as $o ) {
			$items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$items_table} WHERE order_id = %d", (int) $o['id'] ), ARRAY_A );
			$calc_orders[] = array(
				'id' => (int) $o['id'], 'order_no' => $o['order_no'], 'status' => $o['status'],
				'order_date' => $o['order_date'], 'customer_name' => $o['customer_name'],
				'amountReceived' => (float) $o['amount_received_pkr'],
				'rate' => (float) $o['rate'], 'shippingCost' => (float) $o['shipping_cost'],
				'refund' => (float) $o['refund'], 'costMode' => $o['cost_mode'],
				'totalProductCost' => (float) $o['total_product_cost'],
				'freight' => (float) $o['freight'], 'otherExpenses' => (float) $o['other_expenses'],
				'commission' => (float) $o['commission'], 'bankCharges' => (float) $o['bank_charges'],
				'date' => $o['order_date'],
				'products' => array_map( function( $it ) {
					return array( 'qty' => (float) $it['qty'], 'unitPrice' => (float) $it['unit_price'], 'productCostPKR' => (float) $it['cost_pkr'] );
				}, $items ?: array() ),
			);
		}

		$partners = ( new PartnerRepository() )->find_all_with_rules();
		$summary = FinancialEngine::summarize( $calc_orders, $partners );

		$expenses = ( new ExpenseRepository() )->find_by_month( $month );
		$employees = ( new EmployeeRepository() )->find_many( array( 'limit' => 100 ) )['items'];

		$exp_fmt = array_map( function( $e ) { return array( 'month' => $e['month'], 'amount' => (float) $e['amount'] ); }, $expenses );
		$emp_fmt = array();
		foreach ( $employees as $e ) {
			$sal = $wpdb->get_var( $wpdb->prepare(
				"SELECT salary FROM " . Schema::table( 'employee_salaries' ) . " WHERE employee_id = %d AND effective_from <= %s AND effective_to IS NULL OR (effective_from <= %s AND effective_to >= %s) ORDER BY effective_from DESC LIMIT 1",
				(int) $e['id'], $month . '-01', $month . '-01', $month . '-01'
			) );
			$emp_fmt[] = array( 'status' => $e['status'], 'salary' => (float) ( $sal ?? 0 ) );
		}

		$overhead = FinancialEngine::overhead( $emp_fmt, $exp_fmt, $partners, $month );
		$distributable = Money::sub( $summary['profit'], $overhead['total'] );

		$closings_table = Schema::table( 'monthly_closings' );
		$closed = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$closings_table} WHERE month = %s", $month ), ARRAY_A );

		$order_details = array();
		foreach ( $calc_orders as $o ) {
			$c = FinancialEngine::order_calc( $o, $partners );
			$order_details[] = array(
				'id' => $o['id'], 'orderNo' => $o['order_no'], 'orderDate' => $o['order_date'],
				'customerName' => $o['customer_name'], 'status' => $o['status'],
				'netRevenue' => $c['netRevenue'], 'netRevenueDisplay' => Money::display( $c['netRevenue'], 'PKR', 0 ),
				'cost' => $c['cost'], 'costDisplay' => Money::display( $c['cost'], 'PKR', 0 ),
				'profit' => $c['profit'], 'profitDisplay' => Money::display( $c['profit'], 'PKR', 0 ),
				'costComplete' => FinancialEngine::is_cost_complete( $o ),
			);
		}

		return $this->ok( array(
			'month' => $month,
			'closed' => (bool) $closed,
			'closing' => $closed ? array(
				'closedAt' => $closed['closed_at'],
				'retainedProfit' => (float) $closed['retained_profit'],
				'distributableProfit' => (float) $closed['distributable_profit'],
			) : null,
			'summary' => array(
				'revenue' => $summary['netRevenue'],
				'cost' => $summary['cost'],
				'profit' => $summary['profit'],
				'distributable' => $distributable,
				'count' => $summary['count'],
				'revenueDisplay' => Money::display( $summary['netRevenue'], 'PKR', 0 ),
				'costDisplay' => Money::display( $summary['cost'], 'PKR', 0 ),
				'profitDisplay' => Money::display( $summary['profit'], 'PKR', 0 ),
				'distributableDisplay' => Money::display( $distributable, 'PKR', 0 ),
			),
			'overhead' => array(
				'salary' => $overhead['salary'], 'expenses' => $overhead['expenses'],
				'partnerSalaries' => $overhead['partnerSalaries'], 'total' => $overhead['total'],
				'totalDisplay' => Money::display( $overhead['total'], 'PKR', 0 ),
			),
			'orders' => $order_details,
		) );
	}

	public function close_month( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$month = Sanitizer::month( $body['month'] ?? '' );
		if ( ! $month ) return $this->err( __( 'Month is required.', 'abc-suite' ) );
		$result = MonthlyClosing::close( $month );
		if ( $result['success'] ) {
			AuditService::log( AuditService::ACTION_CLOSED, 'month', 0, sprintf( 'Month %s closed.', $month ) );
		}
		return $result['success'] ? $this->ok( $result ) : $this->err( $result['message'], 400 );
	}

	public function reopen_month( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$month = Sanitizer::month( $body['month'] ?? '' );
		if ( ! $month ) return $this->err( __( 'Month is required.', 'abc-suite' ) );
		$result = MonthlyClosing::reopen( $month );
		if ( $result['success'] ) {
			AuditService::log( AuditService::ACTION_REOPENED, 'month', 0, sprintf( 'Month %s reopened.', $month ) );
		}
		return $result['success'] ? $this->ok( $result ) : $this->err( $result['message'], 400 );
	}
}
