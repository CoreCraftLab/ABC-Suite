<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
defined( 'ABSPATH' ) || exit;

final class SalaryPaymentRepository extends BaseRepository {
	protected function table_key(): string { return 'salary_payments'; }
	protected function has_month(): bool { return true; }
	protected function searchable_columns(): array { return array( 'method', 'reference' ); }
	protected function sortable_columns(): array { return array( 'id', 'employee_id', 'month', 'paid_on', 'amount', 'created_at' ); }

	public function find_by_month( string $month ): array {
		global $wpdb;
		$table = $this->table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE month = %s ORDER BY paid_on DESC", $month ), ARRAY_A ) ?: array();
	}
}
