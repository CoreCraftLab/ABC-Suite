<?php
/** Partner Payouts REST controller — entitlement summary + record payouts. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Core\FinancialEngine;
use AbcSuite\Core\Money;
use AbcSuite\Database\Schema;
use AbcSuite\Repositories\OrderRepository;
use AbcSuite\Repositories\PartnerRepository;
use AbcSuite\Repositories\PayoutRepository;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class PayoutController extends BaseController {
	private PayoutRepository $payouts;
	private PartnerRepository $partners;
	private OrderRepository $orders;
	public function __construct() {
		$this->payouts = new PayoutRepository();
		$this->partners = new PartnerRepository();
		$this->orders = new OrderRepository();
	}

	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/payouts', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_payouts' ), 'permission_callback' => array( $this, 'perm_view' ) ),
		) );
		register_rest_route( $ns, '/payouts/record', array(
			array( 'methods' => 'POST', 'callback' => array( $this, 'record_payout' ), 'permission_callback' => array( $this, 'perm_edit_finance' ) ),
		) );
		register_rest_route( $ns, '/payouts/partner/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_partner_payouts' ), 'permission_callback' => array( $this, 'perm_view' ) ),
		) );
	}

	public function get_payouts( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$orders_table = Schema::table( 'orders' );
		$orders = $wpdb->get_results( "SELECT * FROM {$orders_table} WHERE deleted_at IS NULL", ARRAY_A );
		$items_table = Schema::table( 'order_items' );

		$calc_orders = array();
		foreach ( $orders ?: array() as $o ) {
			$items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$items_table} WHERE order_id = %d", (int) $o['id'] ), ARRAY_A );
			$calc_orders[] = array(
				'id' => (int) $o['id'], 'status' => $o['status'],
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

		$partners = $this->partners->find_all_with_rules();

		$payouts_table = Schema::table( 'payout_ledger' );
		$payouts = $wpdb->get_results( "SELECT * FROM {$payouts_table} WHERE reversal_of IS NULL", ARRAY_A );
		$payouts_fmt = array_map( function( $p ) {
			return array( 'partnerId' => (int) $p['partner_id'], 'amount' => (float) $p['amount'] );
		}, $payouts ?: array() );

		$summary = FinancialEngine::payout_summary( $calc_orders, $partners, $payouts_fmt );

		$rows = array_map( function( $s ) {
			return array(
				'partnerId' => $s['partnerId'], 'partnerName' => $s['partnerName'],
				'partnerType' => $s['partnerType'],
				'entitled' => $s['entitled'], 'entitledDisplay' => Money::display( $s['entitled'], 'PKR', 0 ),
				'paid' => $s['paid'], 'paidDisplay' => Money::display( $s['paid'], 'PKR', 0 ),
				'balance' => $s['balance'], 'balanceDisplay' => Money::display( $s['balance'], 'PKR', 0 ),
				'status' => $s['status'],
			);
		}, $summary );

		return $this->ok( $rows );
	}

	public function record_payout( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$partner_id = Sanitizer::int( $body['partnerId'] ?? 0 );
		$amount = Sanitizer::decimal( $body['amount'] ?? 0 );
		if ( ! $partner_id ) return $this->err( __( 'Partner is required.', 'abc-suite' ) );
		if ( (float) $amount <= 0 ) return $this->err( __( 'Amount must be positive.', 'abc-suite' ) );

		$id = $this->payouts->insert( array(
			'partner_id' => $partner_id,
			'order_id' => Sanitizer::int( $body['orderId'] ?? 0 ) ?: null,
			'amount' => $amount,
			'method' => Sanitizer::text( $body['method'] ?? 'Bank Transfer' ),
			'paid_on' => Sanitizer::date( $body['paidOn'] ?? gmdate( 'Y-m-d' ) ),
			'reference' => Sanitizer::text( $body['reference'] ?? '' ),
		), array( '%d', '%d', '%s', '%s', '%s', '%s' ) );

		AuditService::log( AuditService::ACTION_PAYOUT, 'partner', $partner_id, sprintf( 'Payout of %s recorded.', $amount ) );
		return $this->ok( array( 'id' => $id ), 201 );
	}

	public function get_partner_payouts( WP_REST_Request $req ): \WP_REST_Response {
		$pid = (int) $req['id'];
		$payouts = $this->payouts->find_by_partner( $pid );
		return $this->ok( array_map( function( $p ) {
			return array(
				'id' => (int) $p['id'], 'partnerId' => (int) $p['partner_id'],
				'orderId' => $p['order_id'] ? (int) $p['order_id'] : null,
				'amount' => (float) $p['amount'], 'method' => $p['method'],
				'paidOn' => $p['paid_on'], 'reference' => $p['reference'],
				'createdAt' => $p['created_at'],
			);
		}, $payouts ) );
	}
}
