<?php
/**
 * Import service — import data from the original HTML app JSON export.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Services;

use AbcSuite\Database\Schema;
use AbcSuite\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

final class ImportService {

	public static function preview( array $data ): array {
		$detected = array();
		$duplicates = 0;
		$warnings = array();
		$mappings = array(
			'orders'    => array( 'table' => 'orders', 'key' => 'orderId', 'field' => 'order_no' ),
			'customers' => array( 'table' => 'customers', 'key' => 'id', 'field' => 'name' ),
			'partners'  => array( 'table' => 'partners', 'key' => 'name', 'field' => 'name' ),
			'employees' => array( 'table' => 'employees', 'key' => 'id', 'field' => 'name' ),
			'expenses'  => array( 'table' => 'expenses', 'key' => 'id', 'field' => 'id' ),
			'products'  => array( 'table' => 'products', 'key' => 'name', 'field' => 'name' ),
		);
		global $wpdb;
		foreach ( $mappings as $src_key => $map ) {
			if ( isset( $data[ $src_key ] ) && is_array( $data[ $src_key ] ) ) {
				$detected[ $src_key ] = count( $data[ $src_key ] );
				$table = Schema::table( $map['table'] );
				foreach ( $data[ $src_key ] as $row ) {
					$biz_key = $row[ $map['key'] ] ?? '';
					if ( empty( $biz_key ) ) continue;
					$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE {$map['field']} = %s", (string) $biz_key ) );
					if ( $exists ) { $duplicates++; }
				}
			}
		}
		if ( empty( $detected ) ) {
			return array( 'success' => false, 'detected' => array(), 'duplicates' => 0, 'warnings' => array( __( 'No recognizable data found in the import file.', 'abc-suite' ) ) );
		}
		return array( 'success' => true, 'detected' => $detected, 'duplicates' => $duplicates, 'warnings' => $warnings );
	}

	public static function commit( array $data, string $mode = 'merge' ): array {
		global $wpdb;
		if ( $mode === 'replace' ) { self::auto_backup(); }
		$imported = 0;
		if ( isset( $data['customers'] ) && is_array( $data['customers'] ) ) { foreach ( $data['customers'] as $c ) { $imported += self::import_customer( $c, $mode ); } }
		if ( isset( $data['products'] ) && is_array( $data['products'] ) ) { foreach ( $data['products'] as $p ) { $imported += self::import_product( $p, $mode ); } }
		if ( isset( $data['partners'] ) && is_array( $data['partners'] ) ) { foreach ( $data['partners'] as $p ) { $imported += self::import_partner( $p, $mode ); } }
		if ( isset( $data['employees'] ) && is_array( $data['employees'] ) ) { foreach ( $data['employees'] as $e ) { $imported += self::import_employee( $e, $mode ); } }
		if ( isset( $data['expenses'] ) && is_array( $data['expenses'] ) ) { foreach ( $data['expenses'] as $e ) { $imported += self::import_expense( $e, $mode ); } }
		if ( isset( $data['orders'] ) && is_array( $data['orders'] ) ) { foreach ( $data['orders'] as $o ) { $imported += self::import_order( $o, $mode ); } }
		if ( isset( $data['salaryPayments'] ) && is_array( $data['salaryPayments'] ) ) { foreach ( $data['salaryPayments'] as $sp ) { $imported += self::import_salary_payment( $sp, $mode ); } }
		if ( isset( $data['payoutLedger'] ) && is_array( $data['payoutLedger'] ) ) { foreach ( $data['payoutLedger'] as $pl ) { $imported += self::import_payout( $pl, $mode ); } }
		AuditService::log( AuditService::ACTION_IMPORT, 'system', 0, sprintf( 'Imported %d records (mode: %s).', $imported, $mode ) );
		return array( 'success' => true, 'imported' => $imported );
	}

	private static function auto_backup(): void {
		global $wpdb;
		$backup = array( 'timestamp' => current_time( 'mysql', true ), 'tables' => array() );
		foreach ( Schema::all_tables() as $key ) {
			$table = Schema::table( $key );
			$backup['tables'][ $key ] = $wpdb->get_results( "SELECT * FROM {$table}", ARRAY_A );
		}
		set_transient( 'abc_suite_pre_import_backup', $backup, DAY_IN_SECONDS );
	}

	private static function import_customer( array $c, string $mode ): int {
		global $wpdb;
		$table = Schema::table( 'customers' );
		$name = Sanitizer::text( $c['name'] ?? '' );
		if ( empty( $name ) ) return 0;
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s", $name ) );
		if ( $existing && $mode === 'merge' ) return 0;
		if ( $mode === 'replace' ) { $wpdb->delete( $table, array( 'name' => $name ), array( '%s' ) ); }
		$wpdb->insert( $table, array( 'name' => $name, 'email' => Sanitizer::email( $c['email'] ?? '' ), 'phone' => Sanitizer::text( $c['phone'] ?? '' ), 'country' => Sanitizer::text( $c['country'] ?? '' ), 'notes' => Sanitizer::textarea( $c['notes'] ?? '' ) ), array( '%s', '%s', '%s', '%s', '%s' ) );
		return 1;
	}

	private static function import_product( array $p, string $mode ): int {
		global $wpdb;
		$table = Schema::table( 'products' );
		$name = Sanitizer::text( $p['name'] ?? '' );
		if ( empty( $name ) ) return 0;
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s", $name ) );
		if ( $existing && $mode === 'merge' ) return 0;
		if ( $mode === 'replace' ) { $wpdb->delete( $table, array( 'name' => $name ), array( '%s' ) ); }
		$wpdb->insert( $table, array( 'name' => $name, 'category' => Sanitizer::text( $p['category'] ?? '' ), 'unit' => Sanitizer::text( $p['unit'] ?? 'Piece' ), 'status' => 'Active' ), array( '%s', '%s', '%s', '%s' ) );
		return 1;
	}

	private static function import_partner( array $p, string $mode ): int {
		global $wpdb;
		$table = Schema::table( 'partners' );
		$name = Sanitizer::text( $p['name'] ?? '' );
		if ( empty( $name ) ) return 0;
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s", $name ) );
		if ( $existing && $mode === 'merge' ) return 0;
		if ( $mode === 'replace' ) { $wpdb->delete( $table, array( 'name' => $name ), array( '%s' ) ); }
		$wpdb->insert( $table, array( 'name' => $name, 'type' => Sanitizer::partner_type( $p['type'] ?? 'Investor' ), 'phone' => Sanitizer::text( $p['phone'] ?? '' ), 'email' => Sanitizer::email( $p['email'] ?? '' ), 'join_date' => Sanitizer::date( $p['joinDate'] ?? gmdate( 'Y-m-d' ) ), 'capital' => Sanitizer::decimal( $p['capital'] ?? 0 ), 'status' => Sanitizer::enum( $p['status'] ?? 'Active', array( 'Active', 'Inactive' ), 'Active' ) ), array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );
		$partner_id = (int) $wpdb->insert_id;
		$rules_table = Schema::table( 'partner_rules' );
		$wpdb->insert( $rules_table, array( 'partner_id' => $partner_id, 'version' => 1, 'profit_share' => (float) ( $p['profitShare'] ?? $p['share'] ?? 0 ), 'cost_share' => (float) ( $p['costShare'] ?? 0 ), 'earns_on' => Sanitizer::enum( $p['earnsOn'] ?? 'Net', array( 'Net', 'Gross' ), 'Net' ), 'bears_order_losses' => (int) ( $p['bearsOrderLosses'] ?? false ), 'bears_monthly_costs' => (int) ( $p['bearsMonthlyCosts'] ?? false ), 'monthly_salary' => (float) ( $p['monthlySalary'] ?? 0 ), 'effective_from' => '1900-01-01' ), array( '%d', '%d', '%f', '%f', '%s', '%d', '%d', '%f', '%s' ) );
		if ( isset( $p['ruleHistory'] ) && is_array( $p['ruleHistory'] ) ) {
			foreach ( $p['ruleHistory'] as $h ) {
				if ( ( $h['effectiveFrom'] ?? '' ) === '1900-01-01' ) continue;
				$wpdb->insert( $rules_table, array( 'partner_id' => $partner_id, 'version' => (int) ( $h['version'] ?? 2 ), 'profit_share' => (float) ( $h['rules']['profitShare'] ?? 0 ), 'cost_share' => (float) ( $h['rules']['costShare'] ?? 0 ), 'earns_on' => Sanitizer::enum( $h['rules']['earnsOn'] ?? 'Net', array( 'Net', 'Gross' ), 'Net' ), 'bears_order_losses' => (int) ( $h['rules']['bearsOrderLosses'] ?? false ), 'bears_monthly_costs' => (int) ( $h['rules']['bearsMonthlyCosts'] ?? false ), 'monthly_salary' => (float) ( $h['rules']['monthlySalary'] ?? 0 ), 'effective_from' => Sanitizer::date( $h['effectiveFrom'] ?? gmdate( 'Y-m-d' ) ) ), array( '%d', '%d', '%f', '%f', '%s', '%d', '%d', '%f', '%s' ) );
			}
		}
		return 1;
	}

	private static function import_employee( array $e, string $mode ): int {
		global $wpdb;
		$table = Schema::table( 'employees' );
		$name = Sanitizer::text( $e['name'] ?? '' );
		if ( empty( $name ) ) return 0;
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s", $name ) );
		if ( $existing && $mode === 'merge' ) return 0;
		if ( $mode === 'replace' ) { $wpdb->delete( $table, array( 'name' => $name ), array( '%s' ) ); }
		$wpdb->insert( $table, array( 'name' => $name, 'role' => Sanitizer::text( $e['role'] ?? '' ), 'department' => Sanitizer::text( $e['dept'] ?? $e['department'] ?? '' ), 'payment_type' => Sanitizer::enum( $e['paymentType'] ?? 'Fixed', array( 'Fixed', 'Commission' ), 'Fixed' ), 'join_date' => Sanitizer::date( $e['joinDate'] ?? gmdate( 'Y-m-d' ) ), 'status' => Sanitizer::enum( $e['status'] ?? 'Active', array( 'Active', 'Inactive' ), 'Active' ), 'notes' => Sanitizer::textarea( $e['notes'] ?? '' ) ), array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );
		$emp_id = (int) $wpdb->insert_id;
		$wpdb->insert( Schema::table( 'employee_salaries' ), array( 'employee_id' => $emp_id, 'salary' => Sanitizer::decimal( $e['salary'] ?? 0 ), 'effective_from' => Sanitizer::date( $e['joinDate'] ?? gmdate( 'Y-m-d' ) ) ), array( '%d', '%s', '%s' ) );
		return 1;
	}

	private static function import_expense( array $e, string $mode ): int {
		global $wpdb;
		$table = Schema::table( 'expenses' );
		$date = Sanitizer::date( $e['date'] ?? gmdate( 'Y-m-d' ) );
		$wpdb->insert( $table, array( 'date' => $date, 'month' => substr( $date, 0, 7 ), 'category' => Sanitizer::enum( $e['category'] ?? 'Other', array( 'Rent', 'Utilities', 'Internet', 'Maintenance', 'Office', 'Travel', 'Other' ), 'Other' ), 'type' => Sanitizer::enum( $e['type'] ?? 'Recurring', array( 'Recurring', 'One-time' ), 'Recurring' ), 'amount' => Sanitizer::decimal( $e['amount'] ?? 0 ), 'notes' => Sanitizer::text( $e['notes'] ?? '' ) ), array( '%s', '%s', '%s', '%s', '%s', '%s' ) );
		return 1;
	}

	private static function import_order( array $o, string $mode ): int {
		global $wpdb;
		$table = Schema::table( 'orders' );
		$order_no = Sanitizer::text( $o['orderId'] ?? $o['order_no'] ?? '' );
		if ( empty( $order_no ) ) return 0;
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE order_no = %s", $order_no ) );
		if ( $existing && $mode === 'merge' ) return 0;
		if ( $mode === 'replace' ) { $wpdb->delete( $table, array( 'order_no' => $order_no ), array( '%s' ) ); }
		$date = Sanitizer::date( $o['date'] ?? $o['orderDate'] ?? gmdate( 'Y-m-d' ) );
		$status = Sanitizer::order_status( $o['status'] ?? 'Pending' );
		$cost_mode = Sanitizer::cost_mode( $o['costMode'] ?? 'per-product' );
		$wpdb->insert( $table, array( 'order_no' => $order_no, 'customer_name' => Sanitizer::text( $o['buyer'] ?? $o['customerName'] ?? '' ), 'order_date' => $date, 'destination' => Sanitizer::text( $o['destination'] ?? '' ), 'status' => $status, 'payment_status' => Sanitizer::payment_status( $o['paymentStatus'] ?? 'Unpaid' ), 'currency' => Sanitizer::enum( $o['currency'] ?? 'USD', array( 'USD', 'EUR', 'GBP', 'PKR', 'AED', 'JPY' ), 'USD' ), 'rate' => Sanitizer::decimal( $o['rate'] ?? 1 ), 'shipping_cost' => Sanitizer::decimal( $o['shippingCost'] ?? 0 ), 'refund' => Sanitizer::decimal( $o['refund'] ?? 0 ), 'refund_reason' => Sanitizer::text( $o['refundReason'] ?? '' ), 'cost_mode' => $cost_mode, 'total_product_cost' => Sanitizer::decimal( $o['totalProductCost'] ?? 0 ), 'freight' => Sanitizer::decimal( $o['freight'] ?? 0 ), 'other_expenses' => Sanitizer::decimal( $o['otherExpenses'] ?? 0 ), 'commission' => Sanitizer::decimal( $o['commission'] ?? 0 ), 'bank_charges' => Sanitizer::decimal( $o['bankCharges'] ?? 0 ), 'amount_received_pkr' => Sanitizer::decimal( $o['amountReceived'] ?? 0 ), 'courier_name' => Sanitizer::text( $o['courierName'] ?? '' ), 'tracking_number' => Sanitizer::text( $o['trackingNumber'] ?? '' ), 'total_weight' => Sanitizer::decimal( $o['totalWeight'] ?? 0 ), 'num_cartons' => Sanitizer::int( $o['numCartons'] ?? 0 ), 'notes' => Sanitizer::textarea( $o['notes'] ?? '' ), 'cost_complete' => 1, 'engine_version' => \AbcSuite\Core\FinancialEngine::ENGINE_VERSION ), array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s' ) );
		$order_id = (int) $wpdb->insert_id;
		$items_table = Schema::table( 'order_items' );
		$products = $o['products'] ?? array();
		foreach ( $products as $p ) {
			$wpdb->insert( $items_table, array( 'order_id' => $order_id, 'product_name' => Sanitizer::text( $p['name'] ?? '' ), 'qty' => (float) ( $p['qty'] ?? 1 ), 'unit' => Sanitizer::text( $p['unit'] ?? 'Piece' ), 'unit_price' => Sanitizer::decimal( $p['unitPrice'] ?? 0 ), 'cost_pkr' => Sanitizer::decimal( $p['productCostPKR'] ?? 0 ) ), array( '%d', '%s', '%f', '%s', '%s', '%s' ) );
		}
		return 1;
	}

	private static function import_salary_payment( array $sp, string $mode ): int {
		global $wpdb;
		$name = Sanitizer::text( $sp['employeeName'] ?? $sp['name'] ?? '' );
		if ( empty( $name ) ) return 0;
		$emp = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM " . Schema::table( 'employees' ) . " WHERE name = %s", $name ), ARRAY_A );
		if ( ! $emp ) return 0;
		$month = Sanitizer::month( $sp['month'] ?? gmdate( 'Y-m' ) );
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM " . Schema::table( 'salary_payments' ) . " WHERE employee_id = %d AND month = %s", (int) $emp['id'], $month ) );
		if ( $existing ) return 0;
		$wpdb->insert( Schema::table( 'salary_payments' ), array( 'employee_id' => (int) $emp['id'], 'month' => $month, 'amount' => Sanitizer::decimal( $sp['amount'] ?? 0 ), 'method' => Sanitizer::text( $sp['method'] ?? 'Bank Transfer' ), 'paid_on' => Sanitizer::date( $sp['paidOn'] ?? $sp['date'] ?? gmdate( 'Y-m-d' ) ), 'reference' => Sanitizer::text( $sp['reference'] ?? '' ) ), array( '%d', '%s', '%s', '%s', '%s', '%s' ) );
		return 1;
	}

	private static function import_payout( array $pl, string $mode ): int {
		global $wpdb;
		$name = Sanitizer::text( $pl['partnerName'] ?? $pl['name'] ?? '' );
		if ( empty( $name ) ) return 0;
		$partner = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM " . Schema::table( 'partners' ) . " WHERE name = %s", $name ), ARRAY_A );
		if ( ! $partner ) return 0;
		$wpdb->insert( Schema::table( 'payout_ledger' ), array( 'partner_id' => (int) $partner['id'], 'amount' => Sanitizer::decimal( $pl['amount'] ?? 0 ), 'method' => Sanitizer::text( $pl['method'] ?? 'Bank Transfer' ), 'paid_on' => Sanitizer::date( $pl['paidOn'] ?? $pl['date'] ?? gmdate( 'Y-m-d' ) ), 'reference' => Sanitizer::text( $pl['reference'] ?? '' ) ), array( '%d', '%s', '%s', '%s', '%s' ) );
		return 1;
	}
}
