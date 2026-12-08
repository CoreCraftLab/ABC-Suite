<?php
/** Products REST controller — full CRUD. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Repositories\ProductRepository;
use AbcSuite\Security\Sanitizer;
use AbcSuite\Services\AuditService;
use WP_REST_Request;
defined( 'ABSPATH' ) || exit;

final class ProductController extends BaseController {
	private ProductRepository $repo;
	public function __construct() { $this->repo = new ProductRepository(); }

	public function register_routes(): void {
		$ns = $this->namespace();
		register_rest_route( $ns, '/products', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_products' ), 'permission_callback' => array( $this, 'perm_view' ),
				'args' => array( 'search' => array( 'type' => 'string' ), 'perPage' => array( 'type' => 'integer', 'default' => 50 ), 'page' => array( 'type' => 'integer', 'default' => 1 ) ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_product' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
		register_rest_route( $ns, '/products/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_product' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'PUT', 'callback' => array( $this, 'update_product' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_product' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
	}

	public function list_products( WP_REST_Request $req ): \WP_REST_Response {
		$result = $this->repo->find_many( array_merge( $this->pagination( $req ), array( 'search' => (string) $req->get_param( 'search' ) ) ) );
		$result['items'] = array_map( array( $this, 'format' ), $result['items'] );
		return $this->paginated( $result );
	}

	public function get_product( WP_REST_Request $req ): \WP_REST_Response {
		$p = $this->repo->find( (int) $req['id'] );
		return $p ? $this->ok( $this->format( $p ) ) : $this->err( __( 'Product not found.', 'abc-suite' ), 404 );
	}

	public function create_product( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$data = array(
			'name' => Sanitizer::text( $body['name'] ?? '' ),
			'sku_default' => Sanitizer::text( $body['sku'] ?? $body['sku_default'] ?? '' ),
			'category' => Sanitizer::text( $body['category'] ?? '' ),
			'unit' => Sanitizer::text( $body['unit'] ?? 'Piece' ),
			'default_unit_price' => Sanitizer::decimal( $body['unitPrice'] ?? 0 ),
			'default_cost_pkr' => Sanitizer::decimal( $body['costPkr'] ?? 0 ),
			'description' => Sanitizer::textarea( $body['description'] ?? '' ),
			'status' => Sanitizer::enum( $body['status'] ?? 'Active', array( 'Active', 'Inactive' ), 'Active' ),
		);
		if ( empty( $data['name'] ) ) return $this->err( __( 'Product name is required.', 'abc-suite' ) );
		$id = $this->repo->insert( $data, array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );
		if ( ! $id ) return $this->err( __( 'Failed to create product.', 'abc-suite' ), 500 );
		AuditService::log( AuditService::ACTION_CREATED, 'product', $id, sprintf( 'Product %s created.', $data['name'] ), null, $data );
		return $this->ok( $this->format( $this->repo->find( $id ) ), 201 );
	}

	public function update_product( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) return $this->err( __( 'Product not found.', 'abc-suite' ), 404 );
		$body = json_decode( $req->get_body(), true ) ?: array();
		$data = array(
			'name' => Sanitizer::text( $body['name'] ?? $before['name'] ),
			'sku_default' => Sanitizer::text( $body['sku'] ?? $body['sku_default'] ?? $before['sku_default'] ),
			'category' => Sanitizer::text( $body['category'] ?? $before['category'] ),
			'unit' => Sanitizer::text( $body['unit'] ?? $before['unit'] ),
			'default_unit_price' => Sanitizer::decimal( $body['unitPrice'] ?? $before['default_unit_price'] ),
			'default_cost_pkr' => Sanitizer::decimal( $body['costPkr'] ?? $before['default_cost_pkr'] ),
			'description' => Sanitizer::textarea( $body['description'] ?? $before['description'] ),
			'status' => Sanitizer::enum( $body['status'] ?? $before['status'], array( 'Active', 'Inactive' ), 'Active' ),
		);
		$this->repo->update( $id, $data, array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );
		AuditService::log( AuditService::ACTION_UPDATED, 'product', $id, sprintf( 'Product %s updated.', $data['name'] ), $before, $data );
		return $this->ok( $this->format( $this->repo->find( $id ) ) );
	}

	public function delete_product( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) return $this->err( __( 'Product not found.', 'abc-suite' ), 404 );
		$this->repo->soft_delete( $id );
		AuditService::log( AuditService::ACTION_DELETED, 'product', $id, sprintf( 'Product %s moved to trash.', $before['name'] ), $before );
		return $this->ok( array( 'deleted' => true ) );
	}

	private function format( array $r ): array {
		return array( 'id' => (int) $r['id'], 'name' => $r['name'], 'sku' => $r['sku_default'] ?? '', 'category' => $r['category'] ?? '', 'unit' => $r['unit'] ?? 'Piece', 'unitPrice' => (float) ( $r['default_unit_price'] ?? 0 ), 'costPkr' => (float) ( $r['default_cost_pkr'] ?? 0 ), 'description' => $r['description'] ?? '', 'status' => $r['status'] ?? 'Active', 'createdAt' => $r['created_at'] ?? '' );
	}
}
