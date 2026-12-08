<?php
/** Products REST controller — full CRUD with categories, units, and USD/PKR. */
declare( strict_types=1 );
namespace AbcSuite\Rest;
use AbcSuite\Database\Schema;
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
				'args' => array( 'search' => array( 'type' => 'string' ), 'category' => array( 'type' => 'string' ), 'unit' => array( 'type' => 'string' ), 'status' => array( 'type' => 'string' ), 'perPage' => array( 'type' => 'integer', 'default' => 100 ), 'page' => array( 'type' => 'integer', 'default' => 1 ) ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_product' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
		register_rest_route( $ns, '/products/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_product' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'PUT', 'callback' => array( $this, 'update_product' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_product' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
		register_rest_route( $ns, '/products/categories', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_categories' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_category' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
		register_rest_route( $ns, '/products/categories/(?P<id>\d+)', array(
			array( 'methods' => 'PUT', 'callback' => array( $this, 'update_category' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_category' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
		register_rest_route( $ns, '/products/units', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_units' ), 'permission_callback' => array( $this, 'perm_view' ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_unit' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
		register_rest_route( $ns, '/products/units/(?P<id>\d+)', array(
			array( 'methods' => 'PUT', 'callback' => array( $this, 'update_unit' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_unit' ), 'permission_callback' => array( $this, 'perm_edit_orders' ) ),
		) );
	}

	public function list_products( WP_REST_Request $req ): \WP_REST_Response {
		$result = $this->repo->find_many( array_merge( $this->pagination( $req ), array( 'search' => (string) $req->get_param( 'search' ) ) ) );
		$category = (string) $req->get_param( 'category' );
		$unit = (string) $req->get_param( 'unit' );
		$status = (string) $req->get_param( 'status' );
		$items = array_map( array( $this, 'format' ), $result['items'] );
		if ( $category ) { $items = array_values( array_filter( $items, fn( $p ) => $p['category'] === $category ) ); }
		if ( $unit ) { $items = array_values( array_filter( $items, fn( $p ) => $p['unit'] === $unit ) ); }
		if ( $status ) { $items = array_values( array_filter( $items, fn( $p ) => $p['status'] === $status ) ); }
		$result['items'] = $items;
		return $this->paginated( $result );
	}

	public function get_product( WP_REST_Request $req ): \WP_REST_Response {
		$p = $this->repo->find( (int) $req['id'] );
		return $p ? $this->ok( $this->format( $p ) ) : $this->err( __( 'Product not found.', 'abc-suite' ), 404 );
	}

	public function create_product( WP_REST_Request $req ): \WP_REST_Response {
		$body = json_decode( $req->get_body(), true ) ?: array();
		$data = $this->validate_product( $body );
		if ( isset( $data['__error'] ) ) { return $this->err( $data['__error'] ); }
		if ( ! empty( $data['sku_default'] ) ) {
			global $wpdb;
			$table = Schema::table( 'products' );
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE sku_default = %s AND deleted_at IS NULL", $data['sku_default'] ) );
			if ( $exists ) { return $this->err( __( 'A product with this SKU already exists.', 'abc-suite' ), 409 ); }
		}
		$id = $this->repo->insert( $data, $this->product_format() );
		if ( ! $id ) { return $this->err( __( 'Failed to create product.', 'abc-suite' ), 500 ); }
		AuditService::log( AuditService::ACTION_CREATED, 'product', $id, sprintf( 'Product %s created.', $data['name'] ), null, $data );
		return $this->ok( $this->format( $this->repo->find( $id ) ), 201 );
	}

	public function update_product( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) { return $this->err( __( 'Product not found.', 'abc-suite' ), 404 ); }
		$body = json_decode( $req->get_body(), true ) ?: array();
		$data = $this->validate_product( $body, $before );
		if ( isset( $data['__error'] ) ) { return $this->err( $data['__error'] ); }
		if ( ! empty( $data['sku_default'] ) ) {
			global $wpdb;
			$table = Schema::table( 'products' );
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE sku_default = %s AND id != %d AND deleted_at IS NULL", $data['sku_default'], $id ) );
			if ( $exists ) { return $this->err( __( 'A product with this SKU already exists.', 'abc-suite' ), 409 ); }
		}
		$this->repo->update( $id, $data, $this->product_format() );
		AuditService::log( AuditService::ACTION_UPDATED, 'product', $id, sprintf( 'Product %s updated.', $data['name'] ), $before, $data );
		return $this->ok( $this->format( $this->repo->find( $id ) ) );
	}

	public function delete_product( WP_REST_Request $req ): \WP_REST_Response {
		$id = (int) $req['id'];
		$before = $this->repo->find( $id );
		if ( ! $before ) { return $this->err( __( 'Product not found.', 'abc-suite' ), 404 ); }
		$this->repo->soft_delete( $id );
		AuditService::log( AuditService::ACTION_DELETED, 'product', $id, sprintf( 'Product %s moved to trash.', $before['name'] ), $before );
		return $this->ok( array( 'deleted' => true ) );
	}

	public function list_categories(): \WP_REST_Response {
		global $wpdb;
		$table = Schema::table( 'product_categories' );
		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY sort_order, name", ARRAY_A );
		$items = array_map( function( $r ) { return array( 'id' => (int) $r['id'], 'name' => $r['name'], 'sortOrder' => (int) $r['sort_order'] ); }, $rows ?: array() );
		return $this->ok( $items );
	}

	public function create_category( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$body = json_decode( $req->get_body(), true ) ?: array();
		$name = Sanitizer::text( $body['name'] ?? '' );
		if ( empty( $name ) ) { return $this->err( __( 'Category name is required.', 'abc-suite' ) ); }
		$table = Schema::table( 'product_categories' );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s", $name ) );
		if ( $exists ) { return $this->err( __( 'Category already exists.', 'abc-suite' ), 409 ); }
		$wpdb->insert( $table, array( 'name' => $name, 'sort_order' => (int) ( $body['sortOrder'] ?? 0 ) ), array( '%s', '%d' ) );
		$id = (int) $wpdb->insert_id;
		AuditService::log( AuditService::ACTION_CREATED, 'category', $id, sprintf( 'Category %s created.', $name ) );
		return $this->ok( array( 'id' => $id, 'name' => $name ), 201 );
	}

	public function update_category( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$id = (int) $req['id'];
		$body = json_decode( $req->get_body(), true ) ?: array();
		$name = Sanitizer::text( $body['name'] ?? '' );
		if ( empty( $name ) ) { return $this->err( __( 'Category name is required.', 'abc-suite' ) ); }
		$table = Schema::table( 'product_categories' );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s AND id != %d", $name, $id ) );
		if ( $exists ) { return $this->err( __( 'Category already exists.', 'abc-suite' ), 409 ); }
		$wpdb->update( $table, array( 'name' => $name ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
		AuditService::log( AuditService::ACTION_UPDATED, 'category', $id, sprintf( 'Category renamed to %s.', $name ) );
		return $this->ok( array( 'id' => $id, 'name' => $name ) );
	}

	public function delete_category( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$id = (int) $req['id'];
		$table = Schema::table( 'product_categories' );
		$cat = $wpdb->get_row( $wpdb->prepare( "SELECT name FROM {$table} WHERE id = %d", $id ), ARRAY_A );
		if ( ! $cat ) { return $this->err( __( 'Category not found.', 'abc-suite' ), 404 ); }
		$products_table = Schema::table( 'products' );
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$products_table} WHERE category = %s AND deleted_at IS NULL", $cat['name'] ) );
		if ( $count > 0 ) { return $this->err( sprintf( __( 'Cannot delete: %d products are assigned to this category. Reassign them first.', 'abc-suite' ), $count ), 423 ); }
		$wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
		AuditService::log( AuditService::ACTION_DELETED, 'category', $id, sprintf( 'Category %s deleted.', $cat['name'] ) );
		return $this->ok( array( 'deleted' => true ) );
	}

	public function list_units(): \WP_REST_Response {
		global $wpdb;
		$table = Schema::table( 'product_units' );
		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY sort_order, name", ARRAY_A );
		$items = array_map( function( $r ) { return array( 'id' => (int) $r['id'], 'name' => $r['name'], 'sortOrder' => (int) $r['sort_order'] ); }, $rows ?: array() );
		return $this->ok( $items );
	}

	public function create_unit( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$body = json_decode( $req->get_body(), true ) ?: array();
		$name = Sanitizer::text( $body['name'] ?? '' );
		if ( empty( $name ) ) { return $this->err( __( 'Unit name is required.', 'abc-suite' ) ); }
		$table = Schema::table( 'product_units' );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s", $name ) );
		if ( $exists ) { return $this->err( __( 'Unit already exists.', 'abc-suite' ), 409 ); }
		$wpdb->insert( $table, array( 'name' => $name, 'sort_order' => (int) ( $body['sortOrder'] ?? 0 ) ), array( '%s', '%d' ) );
		$id = (int) $wpdb->insert_id;
		AuditService::log( AuditService::ACTION_CREATED, 'unit', $id, sprintf( 'Unit %s created.', $name ) );
		return $this->ok( array( 'id' => $id, 'name' => $name ), 201 );
	}

	public function update_unit( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$id = (int) $req['id'];
		$body = json_decode( $req->get_body(), true ) ?: array();
		$name = Sanitizer::text( $body['name'] ?? '' );
		if ( empty( $name ) ) { return $this->err( __( 'Unit name is required.', 'abc-suite' ) ); }
		$table = Schema::table( 'product_units' );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s AND id != %d", $name, $id ) );
		if ( $exists ) { return $this->err( __( 'Unit already exists.', 'abc-suite' ), 409 ); }
		$wpdb->update( $table, array( 'name' => $name ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
		AuditService::log( AuditService::ACTION_UPDATED, 'unit', $id, sprintf( 'Unit renamed to %s.', $name ) );
		return $this->ok( array( 'id' => $id, 'name' => $name ) );
	}

	public function delete_unit( WP_REST_Request $req ): \WP_REST_Response {
		global $wpdb;
		$id = (int) $req['id'];
		$table = Schema::table( 'product_units' );
		$unit = $wpdb->get_row( $wpdb->prepare( "SELECT name FROM {$table} WHERE id = %d", $id ), ARRAY_A );
		if ( ! $unit ) { return $this->err( __( 'Unit not found.', 'abc-suite' ), 404 ); }
		$products_table = Schema::table( 'products' );
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$products_table} WHERE unit = %s AND deleted_at IS NULL", $unit['name'] ) );
		if ( $count > 0 ) { return $this->err( sprintf( __( 'Cannot delete: %d products use this unit. Reassign them first.', 'abc-suite' ), $count ), 423 ); }
		$wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
		AuditService::log( AuditService::ACTION_DELETED, 'unit', $id, sprintf( 'Unit %s deleted.', $unit['name'] ) );
		return $this->ok( array( 'deleted' => true ) );
	}

	private function validate_product( array $body, ?array $existing = null ): array {
		$name = Sanitizer::text( $body['name'] ?? '' );
		if ( empty( $name ) ) { return array( '__error' => __( 'Product name is required.', 'abc-suite' ) ); }
		return array(
			'name'               => $name,
			'sku_default'        => Sanitizer::text( $body['sku'] ?? $body['sku_default'] ?? ( $existing['sku_default'] ?? '' ) ),
			'category'           => Sanitizer::text( $body['category'] ?? ( $existing['category'] ?? '' ) ),
			'unit'               => Sanitizer::text( $body['unit'] ?? ( $existing['unit'] ?? 'Pieces' ) ),
			'default_unit_price' => Sanitizer::decimal( $body['unitPrice'] ?? ( $existing['default_unit_price'] ?? 0 ) ),
			'default_cost_pkr'   => Sanitizer::decimal( $body['costPkr'] ?? ( $existing['default_cost_pkr'] ?? 0 ) ),
			'description'        => Sanitizer::textarea( $body['description'] ?? ( $existing['description'] ?? '' ) ),
			'status'             => Sanitizer::enum( $body['status'] ?? ( $existing['status'] ?? 'Active' ), array( 'Active', 'Inactive' ), 'Active' ),
		);
	}

	private function product_format(): array { return array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ); }

	private function format( array $r ): array {
		return array( 'id' => (int) $r['id'], 'name' => $r['name'], 'sku' => $r['sku_default'] ?? '', 'category' => $r['category'] ?? '', 'unit' => $r['unit'] ?? 'Pieces', 'unitPrice' => (float) ( $r['default_unit_price'] ?? 0 ), 'costPkr' => (float) ( $r['default_cost_pkr'] ?? 0 ), 'description' => $r['description'] ?? '', 'status' => $r['status'] ?? 'Active', 'createdAt' => $r['created_at'] ?? '' );
	}
}
