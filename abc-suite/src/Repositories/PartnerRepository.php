<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
use AbcSuite\Database\Schema;
defined( 'ABSPATH' ) || exit;

final class PartnerRepository extends BaseRepository {
	protected function table_key(): string { return 'partners'; }
	protected function has_deleted_at(): bool { return true; }
	protected function searchable_columns(): array { return array( 'name', 'type', 'email' ); }
	protected function sortable_columns(): array { return array( 'id', 'name', 'type', 'status', 'created_at' ); }

	public function find_all_with_rules(): array {
		global $wpdb;
		$partners = $this->find_many( array( 'limit' => 100 ) );
		$rules_table = Schema::table( 'partner_rules' );
		$rules = $wpdb->get_results( "SELECT * FROM {$rules_table} ORDER BY partner_id, effective_from", ARRAY_A );

		$by_partner = array();
		foreach ( $rules ?: array() as $r ) {
			$pid = (int) $r['partner_id'];
			$by_partner[ $pid ][] = array(
				'effectiveFrom' => $r['effective_from'],
				'rules' => array(
					'profitShare' => (float) $r['profit_share'],
					'costShare' => (float) $r['cost_share'],
					'earnsOn' => $r['earns_on'],
					'bearsOrderLosses' => (bool) $r['bears_order_losses'],
					'bearsMonthlyCosts' => (bool) $r['bears_monthly_costs'],
					'monthlySalary' => (float) $r['monthly_salary'],
				),
			);
		}

		foreach ( $partners['items'] as &$p ) {
			$pid = (int) $p['id'];
			$p['__rules'] = $by_partner[ $pid ] ?? array();
			$latest = end( $by_partner[ $pid ] ?? array() );
			if ( $latest ) {
				$p['profitShare'] = $latest['rules']['profitShare'];
				$p['costShare'] = $latest['rules']['costShare'];
				$p['earnsOn'] = $latest['rules']['earnsOn'];
				$p['bearsOrderLosses'] = $latest['rules']['bearsOrderLosses'];
				$p['bearsMonthlyCosts'] = $latest['rules']['bearsMonthlyCosts'];
				$p['monthlySalary'] = $latest['rules']['monthlySalary'];
			}
		}
		return $partners['items'];
	}

	public function save_rule( int $partner_id, array $rule ): void {
		global $wpdb;
		$table = Schema::table( 'partner_rules' );
		$wpdb->update( $table, array( 'effective_to' => $rule['effective_from'] ?? gmdate( 'Y-m-d' ) ), array( 'partner_id' => $partner_id, 'effective_to' => null ), array( '%s' ), array( '%d', '%s' ) );
		$version = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE partner_id = %d", $partner_id ) ) + 1;
		$wpdb->insert( $table, array(
			'partner_id' => $partner_id, 'version' => $version,
			'profit_share' => (float) ( $rule['profitShare'] ?? 0 ),
			'cost_share' => (float) ( $rule['costShare'] ?? 0 ),
			'earns_on' => (string) ( $rule['earnsOn'] ?? 'Net' ),
			'bears_order_losses' => (bool) ( $rule['bearsOrderLosses'] ?? false ),
			'bears_monthly_costs' => (bool) ( $rule['bearsMonthlyCosts'] ?? false ),
			'monthly_salary' => (float) ( $rule['monthlySalary'] ?? 0 ),
			'effective_from' => (string) ( $rule['effective_from'] ?? gmdate( 'Y-m-d' ) ),
			'created_by' => get_current_user_id(),
		), array( '%d', '%d', '%f', '%f', '%s', '%d', '%d', '%f', '%s', '%d' ) );
	}
}
