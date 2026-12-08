<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
defined( 'ABSPATH' ) || exit;

final class ExpenseRepository extends BaseRepository {
	protected function table_key(): string { return 'expenses'; }
	protected function has_deleted_at(): bool { return true; }
	protected function has_month(): bool { return true; }
	protected function searchable_columns(): array { return array( 'category', 'notes' ); }
	protected function sortable_columns(): array { return array( 'id', 'date', 'month', 'category', 'amount', 'created_at' ); }

	public function find_by_month( string $month ): array {
		global $wpdb;
		$table = $this->table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE month = %s AND deleted_at IS NULL ORDER BY date ASC", $month ), ARRAY_A ) ?: array();
	}
}
