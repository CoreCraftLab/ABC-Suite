<?php
/** Reports REST controller — filtered P&L reports. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Core\FinancialEngine;
use AbcSuite\Core\Money;
use AbcSuite\Database\Schema;
use AbcSuite\Repositories\PartnerRepository;
use AbcSuite\Security\Sanitizer;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class ReportController extends BaseController {
	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/reports/profit-loss', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'profit_loss' ), 'permission_callback' => array( $this, 'perm_view' ),
				'args' => array( 'from' => array( 'type' => 'string' ), 'to' => array( 'type' => 'string' ) ) ),
		) );
		register_rest_route( $ns, '/reports/orders', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'orders_report' ), 'permission_callback' => array( $this, 'perm_view' ) ),
		) );
	}

	public function profit_loss( WP_REST_Request $req ): \WP_REST_Response {
		$from = Sanitizer::date( $req->get_param( 'from' ) ?: gmdate( 'Y-01-01' ) );
		$to = Sanitizer::date( $req->get_param( 'to' ) ?: gmdate( 'Y-m-d' ) );
		global $wpdb;
		$orders_table = Schema::table( 'orders' );
		$orders = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$orders_table} WHERE order_date BETWEEN %s AND %s AND deleted_at IS NULL ORDER BY order_date", $from, $to ), ARRAY_A );
		$items_table = Schema::table( 'order_items' );
		$calc_orders = array();
		foreach ( $orders ?: array() as $o ) {
			$items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$items_table} WHERE order_id = %d", (int) $o['id'] ), ARRAY_A );
			$calc_orders[] = array(
				'id' => (int) $o['id'], 'order_no' => $o['order_no'], 'status' => $o['status'],
				'customer_name' => $o['customer_name'], 'order_date' => $o['order_date'],
				'rate' => (float) $o['rate'], 'shippingCost' => (float) $o['shipping_cost'],
				'refund' => (float) $o['refund'], 'costMode' => $o['cost_mode'],
				'totalProductCost' => (float) $o['total_product_cost'],
				'freight' => (float) $o['freight'], 'otherExpenses' => (float) $o['other_expenses'],
				'commission' => (float) $o['commission'], 'bankCharges' => (float) $o['bank_charges'],
				'amountReceived' => (float) $o['amount_received_pkr'], 'date' => $o['order_date'],
				'products' => array_map( function( $it ) {
					return array( 'qty' => (float) $it['qty'], 'unitPrice' => (float) $it['unit_price'], 'productCostPKR' => (float) $it['cost_pkr'] );
				}, $items ?: array() ),
			);
		}
		$partners = ( new PartnerRepository() )->find_all_with_rules();
		$summary = FinancialEngine::summarize( $calc_orders, $partners );
		$details = array();
		foreach ( $calc_orders as $o ) {
			$c = FinancialEngine::order_calc( $o, $partners );
			$details[] = array( 'orderNo' => $o['order_no'], 'orderDate' => $o['order_date'], 'customerName' => $o['customer_name'], 'status' => $o['status'], 'netRevenue' => $c['netRevenue'], 'cost' => $c['cost'], 'profit' => $c['profit'], 'margin' => $c['margin'], 'netRevenueDisplay' => Money::display( $c['netRevenue'], 'PKR', 0 ), 'costDisplay' => Money::display( $c['cost'], 'PKR', 0 ), 'profitDisplay' => Money::display( $c['profit'], 'PKR', 0 ) );
		}
		return $this->ok( array( 'from' => $from, 'to' => $to, 'summary' => array( 'revenue' => $summary['netRevenue'], 'cost' => $summary['cost'], 'profit' => $summary['profit'], 'received' => $summary['received'], 'receivable' => $summary['receivable'], 'margin' => $summary['margin'], 'count' => $summary['count'], 'revenueDisplay' => Money::display( $summary['netRevenue'], 'PKR', 0 ), 'costDisplay' => Money::display( $summary['cost'], 'PKR', 0 ), 'profitDisplay' => Money::display( $summary['profit'], 'PKR', 0 ), 'receivedDisplay' => Money::display( $summary['received'], 'PKR', 0 ), 'receivableDisplay' => Money::display( $summary['receivable'], 'PKR', 0 ) ), 'orders' => $details ) );
	}

	public function orders_report(): \WP_REST_Response {
		return $this->ok( array( 'message' => 'Use GET /reports/profit-loss with from/to date range.' ) );
	}
}
