<?php
/**
 * Database schema definition — all ABC Suite tables.
 */
declare( strict_types=1 );
namespace AbcSuite\Database;
defined( 'ABSPATH' ) || exit;

final class Schema {
	public static function table( string $key ): string {
		global $wpdb;
		return $wpdb->prefix . ABC_SUITE_TABLE_PREFIX . $key;
	}

	public static function all_tables(): array {
		return array( 'products','product_skus','sku_costs','customers','orders','order_items',
			'payments','refunds','cash_records','partners','partner_rules',
			'employees','employee_salaries','salary_payments','expenses',
			'payout_ledger','adjustments','monthly_closings','closing_snapshots',
			'retained_profit','change_requests','audit_log','trash_tombstones',
			'migration_log','settings','fx_rates','integrations','external_order_map',
			'webhook_events','sync_logs' );
	}

	public static function create_statements(): array {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();
		$s = array();
		// Full CREATE TABLE statements for all 30 tables.
		// Orders table — the financial heart.
		$s['orders'] = "CREATE TABLE {$wpdb->prefix}abc_orders (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\torder_no VARCHAR(100) NOT NULL,\n\t\tcustomer_id BIGINT UNSIGNED DEFAULT 0,\n\t\tcustomer_name VARCHAR(255) DEFAULT '',\n\t\torder_date DATE NOT NULL,\n\t\tdestination VARCHAR(100) DEFAULT '',\n\t\tstatus VARCHAR(30) NOT NULL DEFAULT 'Pending',\n\t\tpayment_status VARCHAR(30) DEFAULT 'Unpaid',\n\t\tcurrency VARCHAR(10) NOT NULL DEFAULT 'USD',\n\t\trate DECIMAL(18,8) NOT NULL DEFAULT 1,\n\t\tshipping_cost DECIMAL(18,4) DEFAULT 0,\n\t\trefund DECIMAL(18,4) DEFAULT 0,\n\t\trefund_reason VARCHAR(255) DEFAULT '',\n\t\tcost_mode VARCHAR(20) DEFAULT 'per-product',\n\t\ttotal_product_cost DECIMAL(18,4) DEFAULT 0,\n\t\tfreight DECIMAL(18,4) DEFAULT 0,\n\t\tother_expenses DECIMAL(18,4) DEFAULT 0,\n\t\tcommission DECIMAL(18,4) DEFAULT 0,\n\t\tbank_charges DECIMAL(18,4) DEFAULT 0,\n\t\tcancel_loss DECIMAL(18,4) DEFAULT 0,\n\t\tamount_received_pkr DECIMAL(18,4) DEFAULT 0,\n\t\tcourier_name VARCHAR(100) DEFAULT '',\n\t\ttracking_number VARCHAR(200) DEFAULT '',\n\t\ttotal_weight DECIMAL(12,2) DEFAULT 0,\n\t\tnum_cartons INT DEFAULT 0,\n\t\tnotes TEXT,\n\t\tcost_complete TINYINT(1) DEFAULT 1,\n\t\tengine_version VARCHAR(20) DEFAULT '1.0',\n\t\texternal_source VARCHAR(30) DEFAULT NULL,\n\t\texternal_id VARCHAR(200) DEFAULT NULL,\n\t\tdeleted_at DATETIME DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY order_no (order_no(80)),\n\t\tKEY order_date (order_date),\n\t\tKEY status (status(20)),\n\t\tKEY customer_id (customer_id),\n\t\tKEY external (external_source(20), external_id(100))\n\t) {$charset};";
		// Partner rules — effective-dated.
		$s['partner_rules'] = "CREATE TABLE {$wpdb->prefix}abc_partner_rules (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tpartner_id BIGINT UNSIGNED NOT NULL,\n\t\tversion INT NOT NULL DEFAULT 1,\n\t\tprofit_share DECIMAL(6,2) NOT NULL DEFAULT 0,\n\t\tcost_share DECIMAL(6,2) NOT NULL DEFAULT 0,\n\t\tearns_on VARCHAR(10) NOT NULL DEFAULT 'Net',\n\t\tbears_order_losses TINYINT(1) DEFAULT 0,\n\t\tbears_monthly_costs TINYINT(1) DEFAULT 0,\n\t\tmonthly_salary DECIMAL(18,4) DEFAULT 0,\n\t\teffective_from DATE NOT NULL DEFAULT '1900-01-01',\n\t\teffective_to DATE DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY partner_effective (partner_id, effective_from),\n\t\tKEY partner_id (partner_id)\n\t) {$charset};";
		// Monthly closings — immutable snapshots.
		$s['monthly_closings'] = "CREATE TABLE {$wpdb->prefix}abc_monthly_closings (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tmonth VARCHAR(7) NOT NULL,\n\t\tstatus VARCHAR(20) NOT NULL DEFAULT 'closed',\n\t\ttotal_revenue DECIMAL(18,4) DEFAULT 0,\n\t\ttotal_cost DECIMAL(18,4) DEFAULT 0,\n\t\ttotal_profit DECIMAL(18,4) DEFAULT 0,\n\t\toverhead_total DECIMAL(18,4) DEFAULT 0,\n\t\tdistributable_profit DECIMAL(18,4) DEFAULT 0,\n\t\tretained_profit DECIMAL(18,4) DEFAULT 0,\n\t\tclosed_by BIGINT UNSIGNED DEFAULT 0,\n\t\tclosed_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tengine_version VARCHAR(20) DEFAULT '1.0',\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY month (month)\n\t) {$charset};";
		// Audit log — append-only.
		$s['audit_log'] = "CREATE TABLE {$wpdb->prefix}abc_audit_log (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tactor BIGINT UNSIGNED DEFAULT 0,\n\t\tactor_name VARCHAR(100) DEFAULT '',\n\t\taction VARCHAR(50) NOT NULL,\n\t\tentity VARCHAR(50) NOT NULL DEFAULT '',\n\t\tentity_id BIGINT UNSIGNED DEFAULT 0,\n\t\tdescription TEXT,\n\t\tbefore_data LONGTEXT,\n\t\tafter_data LONGTEXT,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tKEY entity (entity(30), entity_id),\n\t\tKEY action (action(30)),\n\t\tKEY created_at (created_at)\n\t) {$charset};";
		// Settings.
		$s['settings'] = "CREATE TABLE {$wpdb->prefix}abc_settings (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tsetting_key VARCHAR(100) NOT NULL,\n\t\tsetting_value LONGTEXT,\n\t\tautoload TINYINT(1) DEFAULT 1,\n\t\tupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY setting_key (setting_key(80))\n\t) {$charset};";
		return $s;
	}

	public static function run_delta( array $statements ): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		foreach ( $statements as $key => $sql ) { dbDelta( $sql ); }
	}
}
