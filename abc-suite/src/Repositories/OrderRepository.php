<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
use AbcSuite\Database\Schema;
defined( 'ABSPATH' ) || exit;

final class OrderRepository extends BaseRepository {
	protected function table_key(): string { return 'orders'; }
	protected function has_deleted_at(): bool { return true; }
	protected function searchable_columns(): array { return array( 'order_no', 'customer_name', 'destination', 'tracking_number' ); }
	protected function sortable_columns(): array { return array( 'id', 'order_date', 'order_no', 'status', 'payment_status', 'created_at' ); }

	public function find_by_month( string $month ): array {
		global $wpdb;
		$table = $this->table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE DATE_FORMAT(order_date, '%%Y-%%m') = %s AND deleted_at IS NULL ORDER BY order_date ASC", $month ), ARRAY_A ) ?: array();
	}

	public function find_by_order_no( string $order_no ): ?array {
		global $wpdb;
		$table = $this->table();
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE order_no = %s", $order_no ), ARRAY_A );
		return $row ?: null;
	}

	public function get_items( int $order_id ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . Schema::table( 'order_items' ) . " WHERE order_id = %d ORDER BY id", $order_id ), ARRAY_A ) ?: array();
	}

	public function replace_items( int $order_id, array $items ): void {
		global $wpdb;
		$items_table = Schema::table( 'order_items' );
		$wpdb->delete( $items_table, array( 'order_id' => $order_id ), array( '%d' ) );
		foreach ( $items as $item ) {
			$wpdb->insert( $items_table, array(
				'order_id' => $order_id,
				'product_id' => (int) ( $item['productId'] ?? $item['product_id'] ?? 0 ),
				'product_name' => (string) ( $item['name'] ?? $item['productName'] ?? '' ),
				'qty' => (float) ( $item['qty'] ?? 1 ),
				'unit' => (string) ( $item['unit'] ?? 'Piece' ),
				'unit_price' => (float) ( $item['unitPrice'] ?? $item['unit_price'] ?? 0 ),
				'cost_pkr' => (float) ( $item['productCostPKR'] ?? $item['cost_pkr'] ?? 0 ),
			), array( '%d', '%d', '%s', '%f', '%s', '%f', '%f' ) );
		}
	}
}
