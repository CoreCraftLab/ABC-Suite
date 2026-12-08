<?php
/** Orders REST controller — full CRUD with financial calculation. */
declare( strict_types=1 );
namespace AbcSuite\Rest;

use AbcSuite\Core\FinancialEngine;
use AbcSuite\Database\Schema;
use AbcSuite\Repositories\OrderRepository;
use AbcSuite\Repositories\PartnerRepository;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

final class OrderController extends BaseController {

	private OrderRepository $repo;
	private PartnerRepository $partners;

	public function __construct() {
		$this->repo = new OrderRepository();
		$this->partners = new PartnerRepository();
	}

	public function register_routes(): void {
		$ns = $this->namespace();

		register_rest_route( $ns, '/orders', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_orders' ),
				'permission_callback' => array( $this, 'perm_view' ),
				'args'                => array(
					'search'   => array( 'type' => 'string' ),
					'status'   => array( 'type' => 'string' ),
					'month'    => array( 'type' => 'string' ),
					'perPage'  => array( 'type' => 'integer', 'default' => 25 ),
					'page'     => array( 'type' => 'integer', 'default' => 1 ),
					'orderBy'  => array( 'type' => 'string', 'default' => 'order_date' ),
					'orderDir' => array( 'type' => 'string', 'default' => 'DESC' ),
				),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'create_order' ),
				'permission_callback' => array( $this, 'perm_edit_orders' ),
			),
		) );

		register_rest_route( $ns, '/orders/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_order' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'PUT', 'callback' => array( $this, 'update_order' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_order' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );

		register_rest_route( $ns, '/orders/(?P<id>\d+)/calc', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'calc_order' ), 'permission_callback' => array( $this, 'perm_view' ) ),
		) );
	}

	public function list_orders( WP_REST_Request $req ): \WP_REST_Response {
		$args = array_merge( $this->pagination( $req ), array(
			'search' => (string) $req->get_param( 'search' ),
			'status' => (string) $req->get_param( 'status' ),
			'month'  => (string) $req->get_param( 'month' ),
		) );

		$result = $this->repo->find_many( $args );

		foreach ( $result['items'] as &$order ) {
			$items = $this->repo->get_items( (int) $order['id'] );
			$order['products'] = array_map( function( $it ) {
				return array( 'id' => (int) $it['id'], 'productId' => (int) $it['product_id'], 'name' => $it['product_name'], 'qty' => (float) $it['qty'], 'unit' => $it['unit'], 'unitPrice' => (float) $it['unit_price'], 'productCostPKR' => (float) $it['cost_pkr'] );
			}, $items );
			$order = $this->format_order_output( $order );
		}

		return $this->paginated( $result );
	}

	public function get_order( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$order = $this->repo->find( $id );
		if ( ! $order ) {
			return $this->err( __( 'Order not found.', 'abc-suite' ), 404 );
		}
		$items = $this->repo->get_items( $id );
		$order['products'] = array_map( function( $it ) {
			return array( 'id' => (int) $it['id'], 'productId' => (int) $it['product_id'], 'name' => $it['product_name'], 'qty' => (float) $it['qty'], 'unit' => $it['unit'], 'unitPrice' => (float) $it['unit_price'], 'productCostPKR' => (float) $it['cost_pkr'] );
		}, $items );
		return $this->ok( $this->format_order_output( $order ) );
	}

	public function create_order( WP_REST_Request $req ): \WP_REST_Response {
		$data = $this->validate_order( $req );

		if ( $this->repo->find_by_order_no( $data['order_no'] ) ) {
			return $this->err( __( 'An order with this order number already exists.', 'abc-suite' ), 409 );
		}

		$products = $data['products'];
		unset( $data['products'] );

		$id = $this->repo->insert( $data, $this->order_format() );
		if ( ! $id ) {
			return $this->err( __( 'Failed to create order.', 'abc-suite' ), 500 );
		}

		if ( ! empty( $products ) ) {
			$this->repo->replace_items( $id, $products );
		}

		$this->update_cost_complete( $id );

		AuditService::log( AuditService::ACTION_CREATED, 'order', $id, sprintf( 'Order %s created.', $data['order_no'] ), null, $data );

		$order = $this->repo->find( $id );
		$order['products'] = array_map( function( $it ) {
			return array( 'id' => (int) $it['id'], 'productId' => (int) $it['product_id'], 'name' => $it['product_name'], 'qty' => (float) $it['qty'], 'unit' => $it['unit'], 'unitPrice' => (float) $it['unit_price'], 'productCostPKR' => (float) $it['cost_pkr'] );
		}, $this->repo->get_items( $id ) );

		return $this->ok( $this->format_order_output( $order ), 201 );
	}

	public function update_order( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) {
			return $this->err( __( 'Order not found.', 'abc-suite' ), 404 );
		}

		$month = substr( $before['order_date'] ?? '', 0, 7 );
		if ( \AbcSuite\Core\MonthlyClosing::is_closed( $month ) ) {
			return $this->err( __( 'Cannot edit an order in a closed month. Submit a change request instead.', 'abc-suite' ), 423 );
		}

		$data = $this->validate_order( $req, true );
		$products = $data['products'];
		unset( $data['products'] );

		$this->repo->update( $id, $data, $this->order_format() );

		if ( $products !== null ) {
			$this->repo->replace_items( $id, $products );
		}

		$this->update_cost_complete( $id );

		AuditService::log( AuditService::ACTION_UPDATED, 'order', $id, sprintf( 'Order %s updated.', $data['order_no'] ?? $before['order_no'] ), $before, $data );

		$order = $this->repo->find( $id );
		$order['products'] = array_map( function( $it ) {
			return array( 'id' => (int) $it['id'], 'productId' => (int) $it['product_id'], 'name' => $it['product_name'], 'qty' => (float) $it['qty'], 'unit' => $it['unit'], 'unitPrice' => (float) $it['unit_price'], 'productCostPKR' => (float) $it['cost_pkr'] );
		}, $this->repo->get_items( $id ) );

		return $this->ok( $this->format_order_output( $order ) );
	}

	public function delete_order( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) {
			return $this->err( __( 'Order not found.', 'abc-suite' ), 404 );
		}

		$this->repo->soft_delete( $id );

		if ( ! empty( $before['external_source'] ) && ! empty( $before['external_id'] ) ) {
			global $wpdb;
			$wpdb->insert(
				Schema::table( 'trash_tombstones' ),
				array(
					'entity'          => 'order',
					'entity_id'       => $id,
					'order_no'        => $before['order_no'],
					'external_source' => $before['external_source'],
					'external_id'     => $before['external_id'],
				),
				array( '%s', '%d', '%s', '%s', '%s' )
			);
		}

		AuditService::log( AuditService::ACTION_DELETED, 'order', $id, sprintf( 'Order %s moved to trash.', $before['order_no'] ), $before );

		return $this->ok( array( 'deleted' => true ) );
	}

	public function calc_order( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$order = $this->repo->find( $id );
		if ( ! $order ) {
			return $this->err( __( 'Order not found.', 'abc-suite' ), 404 );
		}

		$items = $this->repo->get_items( $id );
		$calc_order = array(
			'date'             => $order['order_date'],
			'status'           => $order['status'],
			'currency'         => $order['currency'],
			'rate'             => (float) $order['rate'],
			'shippingCost'     => (float) $order['shipping_cost'],
			'refund'           => (float) $order['refund'],
			'costMode'         => $order['cost_mode'],
			'totalProductCost' => (float) $order['total_product_cost'],
			'freight'          => (float) $order['freight'],
			'otherExpenses'    => (float) $order['other_expenses'],
			'commission'       => (float) $order['commission'],
			'bankCharges'      => (float) $order['bank_charges'],
			'amountReceived'   => (float) $order['amount_received_pkr'],
			'products'         => array_map( function( $it ) {
				return array( 'name' => $it['product_name'], 'qty' => (float) $it['qty'], 'unitPrice' => (float) $it['unit_price'], 'productCostPKR' => (float) $it['cost_pkr'] );
			}, $items ),
		);

		$partners = $this->partners->find_all_with_rules();
		$calc = FinancialEngine::order_calc( $calc_order, $partners );

		$calc['shares'] = array_map( function( $s ) {
			return array( 'amount' => $s, 'display' => \AbcSuite\Core\Money::display( $s, 'PKR', 0 ) );
		}, $calc['shares'] );

		return $this->ok( $calc );
	}

	private function validate_order( WP_REST_Request $req, bool $is_update = false ): array {
		$body = json_decode( $req->get_body(), true ) ?: array();

		$data = array(
			'order_no'           => Sanitizer::text( $body['orderNo'] ?? $body['order_no'] ?? '' ),
			'customer_id'        => Sanitizer::int( $body['customerId'] ?? 0 ),
			'customer_name'      => Sanitizer::text( $body['customerName'] ?? $body['buyer'] ?? $body['customer_name'] ?? '' ),
			'order_date'         => Sanitizer::date( $body['orderDate'] ?? $body['date'] ?? gmdate( 'Y-m-d' ) ),
			'destination'        => Sanitizer::text( $body['destination'] ?? '' ),
			'status'             => Sanitizer::order_status( $body['status'] ?? 'Pending' ),
			'payment_status'     => Sanitizer::payment_status( $body['paymentStatus'] ?? 'Unpaid' ),
			'currency'           => Sanitizer::enum( $body['currency'] ?? 'USD', array( 'USD', 'EUR', 'GBP', 'PKR', 'AED', 'JPY' ), 'USD' ),
			'rate'               => Sanitizer::decimal( $body['rate'] ?? 1 ),
			'shipping_cost'      => Sanitizer::decimal( $body['shippingCost'] ?? 0 ),
			'refund'             => Sanitizer::decimal( $body['refund'] ?? 0 ),
			'refund_reason'      => Sanitizer::text( $body['refundReason'] ?? '' ),
			'cost_mode'          => Sanitizer::cost_mode( $body['costMode'] ?? 'per-product' ),
			'total_product_cost' => Sanitizer::decimal( $body['totalProductCost'] ?? 0 ),
			'freight'            => Sanitizer::decimal( $body['freight'] ?? 0 ),
			'other_expenses'     => Sanitizer::decimal( $body['otherExpenses'] ?? 0 ),
			'commission'         => Sanitizer::decimal( $body['commission'] ?? 0 ),
			'bank_charges'       => Sanitizer::decimal( $body['bankCharges'] ?? 0 ),
			'cancel_loss'        => Sanitizer::decimal( $body['cancelLoss'] ?? 0 ),
			'amount_received_pkr'=> Sanitizer::decimal( $body['amountReceived'] ?? $body['amountReceivedPkr'] ?? 0 ),
			'courier_name'       => Sanitizer::text( $body['courierName'] ?? '' ),
			'tracking_number'    => Sanitizer::text( $body['trackingNumber'] ?? '' ),
			'total_weight'       => Sanitizer::decimal( $body['totalWeight'] ?? 0 ),
			'num_cartons'        => Sanitizer::int( $body['numCartons'] ?? 0 ),
			'notes'              => Sanitizer::textarea( $body['notes'] ?? '' ),
			'cost_complete'      => Sanitizer::bool( $body['costComplete'] ?? true ),
			'engine_version'     => FinancialEngine::ENGINE_VERSION,
		);

		if ( ! empty( $body['externalSource'] ) ) {
			$data['external_source'] = Sanitizer::text( $body['externalSource'] );
			$data['external_id'] = Sanitizer::text( $body['externalId'] );
		}

		$data['products'] = $body['products'] ?? array();

		return $data;
	}

	private function order_format(): array {
		return array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%d', '%s', '%d', '%s' );
	}

	private function update_cost_complete( int $id ): void {
		$order = $this->repo->find( $id );
		if ( ! $order ) {
			return;
		}
		$items = $this->repo->get_items( $id );

		$calc_order = array(
			'costMode' => $order['cost_mode'],
			'totalProductCost' => (float) $order['total_product_cost'],
			'products' => array_map( function( $it ) {
				return array( 'productCostPKR' => (float) $it['cost_pkr'] );
			}, $items ),
		);

		$complete = FinancialEngine::is_cost_complete( $calc_order );
		$this->repo->update( $id, array( 'cost_complete' => $complete ? 1 : 0 ), array( '%d' ) );
	}

	private function format_order_output( array $row ): array {
		return array(
			'id'                => (int) $row['id'],
			'orderNo'           => $row['order_no'],
			'customerId'        => (int) $row['customer_id'],
			'customerName'      => $row['customer_name'] ?: '',
			'orderDate'         => $row['order_date'],
			'destination'       => $row['destination'],
			'status'            => $row['status'],
			'paymentStatus'     => $row['payment_status'],
			'currency'          => $row['currency'],
			'rate'              => (float) $row['rate'],
			'shippingCost'      => (float) $row['shipping_cost'],
			'refund'            => (float) $row['refund'],
			'refundReason'      => $row['refund_reason'],
			'costMode'          => $row['cost_mode'],
			'totalProductCost'  => (float) $row['total_product_cost'],
			'freight'           => (float) $row['freight'],
			'otherExpenses'     => (float) $row['other_expenses'],
			'commission'        => (float) $row['commission'],
			'bankCharges'       => (float) $row['bank_charges'],
			'cancelLoss'        => (float) $row['cancel_loss'],
			'amountReceived'    => (float) $row['amount_received_pkr'],
			'courierName'       => $row['courier_name'],
			'trackingNumber'    => $row['tracking_number'],
			'totalWeight'       => (float) $row['total_weight'],
			'numCartons'        => (int) $row['num_cartons'],
			'notes'             => $row['notes'],
			'costComplete'      => (bool) $row['cost_complete'],
			'externalSource'    => $row['external_source'] ?? null,
			'externalId'        => $row['external_id'] ?? null,
			'products'          => $row['products'] ?? array(),
			'createdAt'         => $row['created_at'] ?? '',
			'updatedAt'         => $row['updated_at'] ?? '',
		);
	}
}
