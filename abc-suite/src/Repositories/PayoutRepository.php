<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
defined( 'ABSPATH' ) || exit;

final class PayoutRepository extends BaseRepository {
	protected function table_key(): string { return 'payout_ledger'; }
	protected function searchable_columns(): array { return array( 'reference', 'method' ); }
	protected function sortable_columns(): array { return array( 'id', 'partner_id', 'paid_on', 'amount', 'created_at' ); }

	public function total_paid_to_partner( int $partner_id ): string {
		global $wpdb;
		$table = $this->table();
		$total = $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount), 0) FROM {$table} WHERE partner_id = %d AND reversal_of IS NULL", $partner_id ) );
		return (string) ( $total ?: '0' );
	}

	public function find_by_partner( int $partner_id ): array {
		global $wpdb;
		$table = $this->table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE partner_id = %d ORDER BY paid_on DESC", $partner_id ), ARRAY_A ) ?: array();
	}
}
