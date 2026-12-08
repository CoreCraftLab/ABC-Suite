<?php
/** GET /dashboard — KPIs, revenue/cost/profit trends, recent orders. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Core\FinancialEngine;
use AbcSuite\Core\Money;
use AbcSuite\Database\Schema;
use AbcSuite\Repositories\OrderRepository;
use AbcSuite\Repositories\PartnerRepository;
use AbcSuite\Repositories\ExpenseRepository;
use AbcSuite\Repositories\EmployeeRepository;
defined( 'ABSPATH' ) || exit;

final class DashboardController extends BaseController {
	public function register_routes(): void {
		register_rest_route( $this->namespace(), '/dashboard', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_dashboard' ), 'permission_callback' => array( $this, 'perm_view' ) ),
		) );
	}

	public function get_dashboard(): \WP_REST_Response {
		global $wpdb;
		$orders_table = Schema::table( 'orders' );
		$orders = $wpdb->get_results( "SELECT * FROM {$orders_table} WHERE deleted_at IS NULL ORDER BY order_date DESC", ARRAY_A );
		$partners = ( new PartnerRepository() )->find_all_with_rules();
		$expenses_repo = new ExpenseRepository();
		$employees_repo = new EmployeeRepository();
		$calc_orders = array();
		$items_table = Schema::table( 'order_items' );
		foreach ( $orders ?: array() as $o ) {
			$items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$items_table} WHERE order_id = %d", (int) $o['id'] ), ARRAY_A );
			$calc_orders[] = array(
				'id' => (int) $o['id'], 'order_no' => $o['order_no'], 'customer_name' => $o['customer_name'],
				'order_date' => $o['order_date'], 'status' => $o['status'],
				'amountReceived' => (float) $o['amount_received_pkr'],
				'rate' => (float) $o['rate'], 'shippingCost' => (float) $o['shipping_cost'],
				'refund' => (float) $o['refund'], 'costMode' => $o['cost_mode'],
				'totalProductCost' => (float) $o['total_product_cost'],
				'freight' => (float) $o['freight'], 'otherExpenses' => (float) $o['other_expenses'],
				'commission' => (float) $o['commission'], 'bankCharges' => (float) $o['bank_charges'],
				'products' => array_map( function( $it ) {
					return array( 'qty' => (float) $it['qty'], 'unitPrice' => (float) $it['unit_price'], 'productCostPKR' => (float) $it['cost_pkr'] );
				}, $items ?: array() ),
			);
		}
		$summary = FinancialEngine::summarize( $calc_orders, $partners );
		$monthly = array();
		foreach ( $calc_orders as $o ) {
			$m = substr( $o['order_date'], 0, 7 );
			if ( ! isset( $monthly[ $m ] ) ) { $monthly[ $m ] = array( 'month' => $m, 'revenue' => '0', 'cost' => '0', 'profit' => '0', 'count' => 0 ); }
			$c = FinancialEngine::order_calc( $o, $partners );
			$monthly[ $m ]['revenue'] = Money::add( $monthly[ $m ]['revenue'], $c['netRevenue'] );
			$monthly[ $m ]['cost'] = Money::add( $monthly[ $m ]['cost'], $c['cost'] );
			$monthly[ $m ]['profit'] = Money::add( $monthly[ $m ]['profit'], $c['profit'] );
			$monthly[ $m ]['count']++;
		}
		ksort( $monthly );
		$monthly = array_slice( array_values( $monthly ), -6 );
		$status_counts = array( 'Pending' => 0, 'Shipped' => 0, 'Delivered' => 0, 'Cancelled' => 0, 'Returned' => 0 );
		foreach ( $calc_orders as $o ) { $s = $o['status']; if ( isset( $status_counts[ $s ] ) ) $status_counts[ $s ]++; }
		$current_month = gmdate( 'Y-m' );
		$expenses = $expenses_repo->find_by_month( $current_month );
		$employees = $employees_repo->find_many( array( 'limit' => 100 ) )['items'];
		$exp_fmt = array_map( function( $e ) { return array( 'month' => $e['month'], 'amount' => (float) $e['amount'] ); }, $expenses );
		$emp_fmt = array_map( function( $e ) { return array( 'status' => $e['status'], 'salary' => (float) ( $e['salary'] ?? 0 ) ); }, $employees );
		foreach ( $emp_fmt as &$e ) {
			if ( $e['status'] !== 'Inactive' ) {
				$sal = $wpdb->get_var( $wpdb->prepare( "SELECT salary FROM " . Schema::table( 'employee_salaries' ) . " WHERE employee_id = %d AND effective_to IS NULL ORDER BY effective_from DESC LIMIT 1", (int) $employees[ array_search( $e, $emp_fmt ) ]['id'] ) );
				$e['salary'] = (float) ( $sal ?? 0 );
			}
		}
		$overhead = FinancialEngine::overhead( $emp_fmt, $exp_fmt, $partners, $current_month );
		$partner_dist = array();
		foreach ( $partners as $idx => $p ) {
			$earned = '0';
			foreach ( $calc_orders as $o ) {
				if ( ! in_array( $o['status'], FinancialEngine::EXCLUDED_STATUSES, true ) ) {
					$c = FinancialEngine::order_calc( $o, $partners );
					$earned = Money::add( $earned, $c['shares'][ $idx ] ?? '0' );
				}
			}
			$partner_dist[] = array( 'id' => (int) $p['id'], 'name' => $p['name'], 'type' => $p['type'], 'profitShare' => (float) $p['profitShare'], 'earned' => $earned, 'earnedDisplay' => Money::display( $earned, 'PKR', 0 ) );
		}
		$recent = array_slice( array_reverse( $calc_orders ), 0, 5 );
		return $this->ok( array(
			'summary' => array( 'revenue' => $summary['netRevenue'], 'revenueDisplay' => Money::display( $summary['netRevenue'], 'PKR', 0 ), 'cost' => $summary['cost'], 'costDisplay' => Money::display( $summary['cost'], 'PKR', 0 ), 'profit' => $summary['profit'], 'profitDisplay' => Money::display( $summary['profit'], 'PKR', 0 ), 'received' => $summary['received'], 'receivable' => $summary['receivable'], 'margin' => $summary['margin'], 'count' => $summary['count'], 'delivered' => $summary['delivered'], 'pending' => $summary['pending'] ),
			'overhead' => array( 'salary' => $overhead['salary'], 'expenses' => $overhead['expenses'], 'partnerSalaries' => $overhead['partnerSalaries'], 'total' => $overhead['total'], 'totalDisplay' => Money::display( $overhead['total'], 'PKR', 0 ) ),
			'monthly' => $monthly, 'statusCounts' => $status_counts, 'partnerDistribution' => $partner_dist, 'recentOrders' => $recent,
		) );
	}
}
