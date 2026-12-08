<?php
/**
 * Monthly closing service: immutable snapshots of financial state.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Core;

use AbcSuite\Database\Schema;

defined( 'ABSPATH' ) || exit;

final class MonthlyClosing {

	public static function close( string $month ): array {
		global $wpdb;
		$closings_table = Schema::table( 'monthly_closings' );
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$closings_table} WHERE month = %s", $month ) );
		if ( $existing ) { return array( 'success' => false, 'message' => __( 'This month is already closed.', 'abc-suite' ) ); }

		$orders_table = Schema::table( 'orders' );
		$orders = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$orders_table} WHERE DATE_FORMAT(order_date, '%%Y-%%m') = %s AND deleted_at IS NULL", $month ), ARRAY_A );

		foreach ( $orders as $o ) {
			if ( ! self::is_order_cost_complete_db( $o ) ) {
				return array( 'success' => false, 'message' => sprintf( __( 'Cannot close: order %s has incomplete cost data.', 'abc-suite' ), $o['order_no'] ) );
			}
		}

		$partners = self::load_partners_with_rules();
		$expenses = self::load_expenses( $month );
		$employees = self::load_employees();

		$order_results = array();
		$totals = array( 'netRevenue' => '0', 'cost' => '0', 'profit' => '0' );

		foreach ( $orders as $o ) {
			$calc_order = self::db_order_to_calc( $o );
			$c = FinancialEngine::order_calc( $calc_order, $partners );
			$order_results[] = array( 'order' => $o, 'calc' => $c );
			$totals['netRevenue'] = Money::add( $totals['netRevenue'], $c['netRevenue'] );
			$totals['cost'] = Money::add( $totals['cost'], $c['cost'] );
			$totals['profit'] = Money::add( $totals['profit'], $c['profit'] );
		}

		$overhead = FinancialEngine::overhead( $employees, $expenses, $partners, $month );
		$distributable = Money::sub( $totals['profit'], $overhead['total'] );

		$total_distributed = '0';
		foreach ( $partners as $idx => $p ) {
			foreach ( $order_results as $or ) {
				$share = $or['calc']['shares'][ $idx ] ?? '0';
				if ( ! Money::is_negative( $share ) ) { $total_distributed = Money::add( $total_distributed, $share ); }
			}
		}
		$retained = Money::sub( $distributable, $total_distributed );
		$user = wp_get_current_user();

		$wpdb->insert( $closings_table, array(
			'month' => $month, 'status' => 'closed', 'total_revenue' => $totals['netRevenue'],
			'total_cost' => $totals['cost'], 'total_profit' => $totals['profit'],
			'overhead_total' => $overhead['total'], 'distributable_profit' => $distributable,
			'retained_profit' => $retained, 'closed_by' => $user->ID,
			'closed_at' => current_time( 'mysql', true ), 'engine_version' => FinancialEngine::ENGINE_VERSION,
		), array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' ) );
		$closing_id = (int) $wpdb->insert_id;

		$snapshots_table = Schema::table( 'closing_snapshots' );
		foreach ( $order_results as $or ) {
			$order_id = (int) $or['order']['id'];
			foreach ( $partners as $idx => $p ) {
				$partner_id = (int) ( $p['id'] ?? 0 );
				$share = $or['calc']['shares'][ $idx ] ?? '0';
				$wpdb->insert( $snapshots_table, array(
					'closing_id' => $closing_id, 'order_id' => $order_id, 'partner_id' => $partner_id,
					'share' => $share, 'net_revenue' => $or['calc']['netRevenue'],
					'cost' => $or['calc']['cost'], 'profit' => $or['calc']['profit'],
				), array( '%d', '%d', '%d', '%s', '%s', '%s', '%s' ) );
			}
		}

		$wpdb->replace( Schema::table( 'retained_profit' ), array(
			'month' => $month, 'amount' => $retained,
			'description' => sprintf( __( 'Retained profit for %s', 'abc-suite' ), $month ),
		), array( '%s', '%s', '%s' ) );

		return array( 'success' => true, 'message' => __( 'Month closed successfully.', 'abc-suite' ), 'closing_id' => $closing_id );
	}

	public static function reopen( string $month ): array {
		global $wpdb;
		$closings_table = Schema::table( 'monthly_closings' );
		$result = $wpdb->delete( $closings_table, array( 'month' => $month ), array( '%s' ) );
		$snapshots_table = Schema::table( 'closing_snapshots' );
		$closing_ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$closings_table} WHERE month = %s", $month ) );
		if ( $closing_ids ) { foreach ( $closing_ids as $cid ) { $wpdb->delete( $snapshots_table, array( 'closing_id' => $cid ), array( '%d' ) ); } }
		return $result !== false ? array( 'success' => true, 'message' => __( 'Month reopened.', 'abc-suite' ) ) : array( 'success' => false, 'message' => __( 'Reopen failed.', 'abc-suite' ) );
	}

	public static function is_closed( string $month ): bool {
		global $wpdb;
		$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM " . Schema::table( 'monthly_closings' ) . " WHERE month = %s", $month ) );
		return null !== $id;
	}

	private static function load_partners_with_rules(): array {
		global $wpdb;
		$partners_table = Schema::table( 'partners' );
		$rules_table = Schema::table( 'partner_rules' );
		$partners = $wpdb->get_results( "SELECT * FROM {$partners_table} WHERE deleted_at IS NULL ORDER BY id", ARRAY_A );
		if ( empty( $partners ) ) { return array(); }
		$rules = $wpdb->get_results( "SELECT * FROM {$rules_table} ORDER BY partner_id, effective_from", ARRAY_A );
		$rules_by_partner = array();
		foreach ( $rules as $r ) {
			$pid = (int) $r['partner_id'];
			if ( ! isset( $rules_by_partner[ $pid ] ) ) { $rules_by_partner[ $pid ] = array(); }
			$rules_by_partner[ $pid ][] = array(
				'effectiveFrom' => $r['effective_from'],
				'rules' => array(
					'profitShare' => (float) $r['profit_share'], 'costShare' => (float) $r['cost_share'],
					'monthlySalary' => (float) $r['monthly_salary'], 'earnsOn' => $r['earns_on'],
					'bearsOrderLosses' => (bool) $r['bears_order_losses'], 'bearsMonthlyCosts' => (bool) $r['bears_monthly_costs'],
				),
			);
		}
		$out = array();
		foreach ( $partners as $p ) {
			$pid = (int) $p['id'];
			$latest = end( $rules_by_partner[ $pid ] ?? array() );
			$out[] = array(
				'id' => $pid, 'name' => $p['name'], 'type' => $p['type'],
				'profitShare' => (float) ( $latest['rules']['profitShare'] ?? 0 ),
				'costShare' => (float) ( $latest['rules']['costShare'] ?? 0 ),
				'monthlySalary' => (float) ( $latest['rules']['monthlySalary'] ?? 0 ),
				'earnsOn' => $latest['rules']['earnsOn'] ?? 'Net',
				'bearsOrderLosses' => $latest['rules']['bearsOrderLosses'] ?? false,
				'bearsMonthlyCosts' => $latest['rules']['bearsMonthlyCosts'] ?? false,
				'__rules' => $rules_by_partner[ $pid ] ?? array(),
			);
		}
		return $out;
	}

	private static function load_expenses( string $month ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . Schema::table( 'expenses' ) . " WHERE month = %s AND deleted_at IS NULL", $month ), ARRAY_A ) ?: array();
	}

	private static function load_employees(): array {
		global $wpdb;
		return $wpdb->get_results( "SELECT * FROM " . Schema::table( 'employees' ) . " WHERE status != 'Inactive' AND deleted_at IS NULL", ARRAY_A ) ?: array();
	}

	private static function is_order_cost_complete_db( array $o ): bool { return (bool) ( $o['cost_complete'] ?? 1 ); }

	private static function db_order_to_calc( array $o ): array {
		global $wpdb;
		$items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . Schema::table( 'order_items' ) . " WHERE order_id = %d", (int) $o['id'] ), ARRAY_A );
		$products = array();
		if ( $items ) {
			foreach ( $items as $it ) {
				$products[] = array( 'name' => $it['product_name'], 'qty' => (float) $it['qty'], 'unitPrice' => (float) $it['unit_price'], 'productCostPKR' => (float) $it['cost_pkr'] );
			}
		}
		return array(
			'date' => $o['order_date'], 'status' => $o['status'], 'currency' => $o['currency'],
			'rate' => (float) $o['rate'], 'shippingCost' => (float) $o['shipping_cost'], 'refund' => (float) $o['refund'],
			'costMode' => $o['cost_mode'], 'totalProductCost' => (float) $o['total_product_cost'],
			'freight' => (float) $o['freight'], 'otherExpenses' => (float) $o['other_expenses'],
			'commission' => (float) $o['commission'], 'bankCharges' => (float) $o['bank_charges'],
			'amountReceived' => (float) $o['amount_received_pkr'], 'products' => $products,
		);
	}
}
