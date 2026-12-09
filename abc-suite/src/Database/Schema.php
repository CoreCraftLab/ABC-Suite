<?php
/**
 * Database schema definition — all ABC Suite tables.
 *
 * Every table uses $wpdb->prefix . 'abc_' prefix, InnoDB, utf8mb4.
 * Money columns are DECIMAL(18,4); rates are DECIMAL(18,8).
 *
 * @package AbcSuite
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
		return array(
			'products', 'product_skus', 'sku_costs', 'customers',
			'orders', 'order_items', 'payments', 'refunds', 'cash_records',
			'partners', 'partner_rules', 'employees', 'employee_salaries',
			'salary_payments', 'expenses', 'payout_ledger', 'adjustments',
			'monthly_closings', 'closing_snapshots', 'retained_profit',
			'change_requests', 'audit_log', 'trash_tombstones',
			'migration_log', 'settings', 'fx_rates', 'integrations',
			'external_order_map', 'webhook_events', 'sync_logs',
			'product_categories', 'product_units',
		);
	}

	public static function create_statements(): array {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();
		$s = array();
		$p = $wpdb->prefix . 'abc_';

		$s['products'] = "CREATE TABLE {$p}products (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tname VARCHAR(255) NOT NULL,\n\t\tsku_default VARCHAR(100) DEFAULT '',\n\t\tcategory VARCHAR(100) DEFAULT '',\n\t\tunit VARCHAR(50) DEFAULT 'Piece',\n\t\tdefault_unit_price DECIMAL(18,4) DEFAULT 0,\n\t\tdefault_cost_pkr DECIMAL(18,4) DEFAULT 0,\n\t\tdescription TEXT,\n\t\tstatus VARCHAR(20) DEFAULT 'Active',\n\t\tdeleted_at DATETIME DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY name (name(190))\n\t) {$charset};";

		$s['product_skus'] = "CREATE TABLE {$p}product_skus (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tproduct_id BIGINT UNSIGNED NOT NULL,\n\t\tsku VARCHAR(100) NOT NULL,\n\t\tvariant_name VARCHAR(200) DEFAULT '',\n\t\tunit VARCHAR(50) DEFAULT 'Piece',\n\t\tPRIMARY KEY  (id),\n\t\tKEY product_id (product_id),\n\t\tUNIQUE KEY product_sku (product_id, sku(80))\n\t) {$charset};";

		$s['sku_costs'] = "CREATE TABLE {$p}sku_costs (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tsku_id BIGINT UNSIGNED NOT NULL,\n\t\tcost_pkr DECIMAL(18,4) NOT NULL DEFAULT 0,\n\t\teffective_from DATE NOT NULL,\n\t\teffective_to DATE DEFAULT NULL,\n\t\tnotes VARCHAR(255) DEFAULT '',\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tKEY sku_id (sku_id),\n\t\tKEY effective (effective_from, effective_to)\n\t) {$charset};";

		$s['customers'] = "CREATE TABLE {$p}customers (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tname VARCHAR(255) NOT NULL,\n\t\temail VARCHAR(255) DEFAULT '',\n\t\tphone VARCHAR(100) DEFAULT '',\n\t\tcountry VARCHAR(100) DEFAULT '',\n\t\tnotes TEXT,\n\t\tdeleted_at DATETIME DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY name (name(190)),\n\t\tKEY country (country(50))\n\t) {$charset};";

		$s['orders'] = "CREATE TABLE {$p}orders (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\torder_no VARCHAR(100) NOT NULL,\n\t\tcustomer_id BIGINT UNSIGNED DEFAULT 0,\n\t\tcustomer_name VARCHAR(255) DEFAULT '',\n\t\torder_date DATE NOT NULL,\n\t\tdestination VARCHAR(100) DEFAULT '',\n\t\tstatus VARCHAR(30) NOT NULL DEFAULT 'Pending',\n\t\tpayment_status VARCHAR(30) DEFAULT 'Unpaid',\n\t\tcurrency VARCHAR(10) NOT NULL DEFAULT 'USD',\n\t\trate DECIMAL(18,8) NOT NULL DEFAULT 1,\n\t\tshipping_cost DECIMAL(18,4) DEFAULT 0,\n\t\trefund DECIMAL(18,4) DEFAULT 0,\n\t\trefund_reason VARCHAR(255) DEFAULT '',\n\t\tcost_mode VARCHAR(20) DEFAULT 'per-product',\n\t\ttotal_product_cost DECIMAL(18,4) DEFAULT 0,\n\t\tfreight DECIMAL(18,4) DEFAULT 0,\n\t\tother_expenses DECIMAL(18,4) DEFAULT 0,\n\t\tcommission DECIMAL(18,4) DEFAULT 0,\n\t\tbank_charges DECIMAL(18,4) DEFAULT 0,\n\t\tcancel_loss DECIMAL(18,4) DEFAULT 0,\n\t\tamount_received_pkr DECIMAL(18,4) DEFAULT 0,\n\t\tcourier_name VARCHAR(100) DEFAULT '',\n\t\ttracking_number VARCHAR(200) DEFAULT '',\n\t\ttotal_weight DECIMAL(12,2) DEFAULT 0,\n\t\tnum_cartons INT DEFAULT 0,\n\t\tnotes TEXT,\n\t\tcost_complete TINYINT(1) DEFAULT 1,\n\t\tengine_version VARCHAR(20) DEFAULT '1.0',\n\t\texternal_source VARCHAR(30) DEFAULT NULL,\n\t\texternal_id VARCHAR(200) DEFAULT NULL,\n\t\tdeleted_at DATETIME DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY order_no (order_no(80)),\n\t\tKEY order_date (order_date),\n\t\tKEY status (status(20)),\n\t\tKEY customer_id (customer_id),\n\t\tKEY external (external_source(20), external_id(100))\n\t) {$charset};";

		$s['order_items'] = "CREATE TABLE {$p}order_items (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\torder_id BIGINT UNSIGNED NOT NULL,\n\t\tproduct_id BIGINT UNSIGNED DEFAULT 0,\n\t\tproduct_name VARCHAR(255) DEFAULT '',\n\t\tqty DECIMAL(12,2) NOT NULL DEFAULT 1,\n\t\tunit VARCHAR(50) DEFAULT 'Piece',\n\t\tunit_price DECIMAL(18,4) NOT NULL DEFAULT 0,\n\t\tcost_pkr DECIMAL(18,4) DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tKEY order_id (order_id),\n\t\tKEY product_id (product_id)\n\t) {$charset};";

		$s['payments'] = "CREATE TABLE {$p}payments (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\torder_id BIGINT UNSIGNED NOT NULL,\n\t\tamount DECIMAL(18,4) NOT NULL,\n\t\tamount_pkr DECIMAL(18,4) NOT NULL,\n\t\tcurrency VARCHAR(10) DEFAULT 'USD',\n\t\trate DECIMAL(18,8) DEFAULT 1,\n\t\tmethod VARCHAR(50) DEFAULT '',\n\t\tpaid_on DATE NOT NULL,\n\t\treference VARCHAR(200) DEFAULT '',\n\t\treversal_of BIGINT UNSIGNED DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tKEY order_id (order_id),\n\t\tKEY paid_on (paid_on)\n\t) {$charset};";

		$s['refunds'] = "CREATE TABLE {$p}refunds (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\torder_id BIGINT UNSIGNED NOT NULL,\n\t\tamount DECIMAL(18,4) NOT NULL,\n\t\tamount_pkr DECIMAL(18,4) NOT NULL,\n\t\tcurrency VARCHAR(10) DEFAULT 'USD',\n\t\trate DECIMAL(18,8) DEFAULT 1,\n\t\treason VARCHAR(255) DEFAULT '',\n\t\trefunded_on DATE NOT NULL,\n\t\treversal_of BIGINT UNSIGNED DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tKEY order_id (order_id)\n\t) {$charset};";

		$s['cash_records'] = "CREATE TABLE {$p}cash_records (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\torder_id BIGINT UNSIGNED DEFAULT NULL,\n\t\tpartner_id BIGINT UNSIGNED DEFAULT NULL,\n\t\ttype VARCHAR(30) NOT NULL,\n\t\tamount DECIMAL(18,4) NOT NULL,\n\t\tcurrency VARCHAR(10) DEFAULT 'PKR',\n\t\tposted_on DATE NOT NULL,\n\t\tposted_month VARCHAR(7) NOT NULL,\n\t\treference VARCHAR(200) DEFAULT '',\n\t\tadjustment_of BIGINT UNSIGNED DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tKEY order_id (order_id),\n\t\tKEY posted_month (posted_month)\n\t) {$charset};";

		$s['partners'] = "CREATE TABLE {$p}partners (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tname VARCHAR(255) NOT NULL,\n\t\ttype VARCHAR(30) NOT NULL DEFAULT 'Investor',\n\t\tphone VARCHAR(100) DEFAULT '',\n\t\temail VARCHAR(255) DEFAULT '',\n\t\tjoin_date DATE DEFAULT NULL,\n\t\tcapital DECIMAL(18,4) DEFAULT 0,\n\t\tstatus VARCHAR(20) DEFAULT 'Active',\n\t\tlocked TINYINT(1) DEFAULT 0,\n\t\tnotes TEXT,\n\t\tdeleted_at DATETIME DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY name (name(190)),\n\t\tKEY type (type(20))\n\t) {$charset};";

		$s['partner_rules'] = "CREATE TABLE {$p}partner_rules (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tpartner_id BIGINT UNSIGNED NOT NULL,\n\t\tversion INT NOT NULL DEFAULT 1,\n\t\tprofit_share DECIMAL(6,2) NOT NULL DEFAULT 0,\n\t\tcost_share DECIMAL(6,2) NOT NULL DEFAULT 0,\n\t\tearns_on VARCHAR(10) NOT NULL DEFAULT 'Net',\n\t\tbears_order_losses TINYINT(1) DEFAULT 0,\n\t\tbears_monthly_costs TINYINT(1) DEFAULT 0,\n\t\tmonthly_salary DECIMAL(18,4) DEFAULT 0,\n\t\teffective_from DATE NOT NULL DEFAULT '1900-01-01',\n\t\teffective_to DATE DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY partner_effective (partner_id, effective_from),\n\t\tKEY partner_id (partner_id)\n\t) {$charset};";

		$s['employees'] = "CREATE TABLE {$p}employees (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tname VARCHAR(255) NOT NULL,\n\t\trole VARCHAR(150) DEFAULT '',\n\t\tdepartment VARCHAR(100) DEFAULT '',\n\t\tpayment_type VARCHAR(30) DEFAULT 'Fixed',\n\t\tjoin_date DATE DEFAULT NULL,\n\t\tstatus VARCHAR(20) DEFAULT 'Active',\n\t\tnotes TEXT,\n\t\tdeleted_at DATETIME DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tKEY status (status(20))\n\t) {$charset};";

		$s['employee_salaries'] = "CREATE TABLE {$p}employee_salaries (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\temployee_id BIGINT UNSIGNED NOT NULL,\n\t\tsalary DECIMAL(18,4) NOT NULL DEFAULT 0,\n\t\teffective_from DATE NOT NULL,\n\t\teffective_to DATE DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY employee_effective (employee_id, effective_from),\n\t\tKEY employee_id (employee_id)\n\t) {$charset};";

		$s['salary_payments'] = "CREATE TABLE {$p}salary_payments (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\temployee_id BIGINT UNSIGNED NOT NULL,\n\t\tmonth VARCHAR(7) NOT NULL,\n\t\tamount DECIMAL(18,4) NOT NULL,\n\t\tmethod VARCHAR(50) DEFAULT '',\n\t\tpaid_on DATE NOT NULL,\n\t\treference VARCHAR(200) DEFAULT '',\n\t\treversal_of BIGINT UNSIGNED DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY employee_month (employee_id, month),\n\t\tKEY month (month)\n\t) {$charset};";

		$s['expenses'] = "CREATE TABLE {$p}expenses (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tdate DATE NOT NULL,\n\t\tmonth VARCHAR(7) NOT NULL,\n\t\tcategory VARCHAR(100) NOT NULL DEFAULT 'Other',\n\t\ttype VARCHAR(30) DEFAULT 'Recurring',\n\t\tamount DECIMAL(18,4) NOT NULL DEFAULT 0,\n\t\tnotes VARCHAR(500) DEFAULT '',\n\t\tdeleted_at DATETIME DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tKEY month (month),\n\t\tKEY category (category(50))\n\t) {$charset};";

		$s['payout_ledger'] = "CREATE TABLE {$p}payout_ledger (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tpartner_id BIGINT UNSIGNED NOT NULL,\n\t\torder_id BIGINT UNSIGNED DEFAULT NULL,\n\t\tamount DECIMAL(18,4) NOT NULL,\n\t\tmethod VARCHAR(50) DEFAULT '',\n\t\tpaid_on DATE NOT NULL,\n\t\treference VARCHAR(200) DEFAULT '',\n\t\treversal_of BIGINT UNSIGNED DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tKEY partner_id (partner_id),\n\t\tKEY paid_on (paid_on)\n\t) {$charset};";

		$s['adjustments'] = "CREATE TABLE {$p}adjustments (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tentity VARCHAR(50) NOT NULL,\n\t\tentity_id BIGINT UNSIGNED NOT NULL,\n\t\tdescription VARCHAR(500) DEFAULT '',\n\t\tamount DECIMAL(18,4) DEFAULT 0,\n\t\tposted_month VARCHAR(7) NOT NULL,\n\t\tchange_request_id BIGINT UNSIGNED DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tKEY entity (entity(30), entity_id)\n\t) {$charset};";

		$s['monthly_closings'] = "CREATE TABLE {$p}monthly_closings (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tmonth VARCHAR(7) NOT NULL,\n\t\tstatus VARCHAR(20) NOT NULL DEFAULT 'closed',\n\t\ttotal_revenue DECIMAL(18,4) DEFAULT 0,\n\t\ttotal_cost DECIMAL(18,4) DEFAULT 0,\n\t\ttotal_profit DECIMAL(18,4) DEFAULT 0,\n\t\toverhead_total DECIMAL(18,4) DEFAULT 0,\n\t\tdistributable_profit DECIMAL(18,4) DEFAULT 0,\n\t\tretained_profit DECIMAL(18,4) DEFAULT 0,\n\t\tclosed_by BIGINT UNSIGNED DEFAULT 0,\n\t\tclosed_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tengine_version VARCHAR(20) DEFAULT '1.0',\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY month (month)\n\t) {$charset};";

		$s['closing_snapshots'] = "CREATE TABLE {$p}closing_snapshots (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tclosing_id BIGINT UNSIGNED NOT NULL,\n\t\torder_id BIGINT UNSIGNED NOT NULL,\n\t\tpartner_id BIGINT UNSIGNED NOT NULL,\n\t\tshare DECIMAL(18,4) DEFAULT 0,\n\t\tnet_revenue DECIMAL(18,4) DEFAULT 0,\n\t\tcost DECIMAL(18,4) DEFAULT 0,\n\t\tprofit DECIMAL(18,4) DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY closing_order_partner (closing_id, order_id, partner_id),\n\t\tKEY closing_id (closing_id)\n\t) {$charset};";

		$s['retained_profit'] = "CREATE TABLE {$p}retained_profit (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tmonth VARCHAR(7) NOT NULL,\n\t\tamount DECIMAL(18,4) NOT NULL,\n\t\tdescription VARCHAR(255) DEFAULT '',\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY month (month)\n\t) {$charset};";

		$s['change_requests'] = "CREATE TABLE {$p}change_requests (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tentity VARCHAR(50) NOT NULL,\n\t\tentity_id BIGINT UNSIGNED NOT NULL,\n\t\trequested_month VARCHAR(7) NOT NULL,\n\t\tchange_type VARCHAR(50) NOT NULL,\n\t\tproposed_data TEXT,\n\t\tstatus VARCHAR(20) NOT NULL DEFAULT 'pending',\n\t\tdecided_by BIGINT UNSIGNED DEFAULT 0,\n\t\tdecided_at DATETIME DEFAULT NULL,\n\t\tdecision_note VARCHAR(500) DEFAULT '',\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tcreated_by BIGINT UNSIGNED DEFAULT 0,\n\t\tPRIMARY KEY  (id),\n\t\tKEY status (status(20)),\n\t\tKEY entity (entity(30), entity_id)\n\t) {$charset};";

		$s['audit_log'] = "CREATE TABLE {$p}audit_log (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tactor BIGINT UNSIGNED DEFAULT 0,\n\t\tactor_name VARCHAR(100) DEFAULT '',\n\t\taction VARCHAR(50) NOT NULL,\n\t\tentity VARCHAR(50) NOT NULL DEFAULT '',\n\t\tentity_id BIGINT UNSIGNED DEFAULT 0,\n\t\tdescription TEXT,\n\t\tbefore_data LONGTEXT,\n\t\tafter_data LONGTEXT,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tKEY entity (entity(30), entity_id),\n\t\tKEY action (action(30)),\n\t\tKEY created_at (created_at)\n\t) {$charset};";

		$s['trash_tombstones'] = "CREATE TABLE {$p}trash_tombstones (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tentity VARCHAR(50) NOT NULL,\n\t\tentity_id BIGINT UNSIGNED NOT NULL,\n\t\torder_no VARCHAR(100) DEFAULT '',\n\t\texternal_source VARCHAR(30) DEFAULT NULL,\n\t\texternal_id VARCHAR(200) DEFAULT NULL,\n\t\tpurged_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tKEY entity (entity(30), entity_id),\n\t\tUNIQUE KEY external (external_source(20), external_id(100))\n\t) {$charset};";

		$s['migration_log'] = "CREATE TABLE {$p}migration_log (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tsource VARCHAR(100) DEFAULT '',\n\t\tschema_version VARCHAR(20) DEFAULT '',\n\t\treport TEXT,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id)\n\t) {$charset};";

		$s['settings'] = "CREATE TABLE {$p}settings (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tsetting_key VARCHAR(100) NOT NULL,\n\t\tsetting_value LONGTEXT,\n\t\tautoload TINYINT(1) DEFAULT 1,\n\t\tupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY setting_key (setting_key(80))\n\t) {$charset};";

		$s['fx_rates'] = "CREATE TABLE {$p}fx_rates (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tcurrency VARCHAR(10) NOT NULL,\n\t\trate DECIMAL(18,8) NOT NULL,\n\t\teffective_from DATE NOT NULL,\n\t\teffective_to DATE DEFAULT NULL,\n\t\tsource VARCHAR(50) DEFAULT 'manual',\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY currency_effective (currency, effective_from),\n\t\tKEY currency (currency(5))\n\t) {$charset};";

		$s['integrations'] = "CREATE TABLE {$p}integrations (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tplatform VARCHAR(30) NOT NULL,\n\t\tstore_name VARCHAR(200) DEFAULT '',\n\t\tenabled TINYINT(1) DEFAULT 0,\n\t\tcredentials_enc LONGTEXT,\n\t\tconfig LONGTEXT,\n\t\tlast_sync DATETIME DEFAULT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tupdated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tKEY platform (platform(20))\n\t) {$charset};";

		$s['external_order_map'] = "CREATE TABLE {$p}external_order_map (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tplatform VARCHAR(30) NOT NULL,\n\t\tstore_name VARCHAR(200) DEFAULT '',\n\t\texternal_id VARCHAR(200) NOT NULL,\n\t\torder_id BIGINT UNSIGNED NOT NULL,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY platform_external (platform(20), store_name(50), external_id(100)),\n\t\tKEY order_id (order_id)\n\t) {$charset};";

		$s['webhook_events'] = "CREATE TABLE {$p}webhook_events (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tplatform VARCHAR(30) NOT NULL,\n\t\tevent_type VARCHAR(100) NOT NULL,\n\t\texternal_id VARCHAR(200) DEFAULT '',\n\t\tpayload LONGTEXT,\n\t\tstatus VARCHAR(20) DEFAULT 'pending',\n\t\tprocessed_at DATETIME DEFAULT NULL,\n\t\terror_message TEXT,\n\t\tretries INT DEFAULT 0,\n\t\tidempotency_key VARCHAR(200) DEFAULT '',\n\t\treceived_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tKEY platform (platform(20)),\n\t\tKEY status (status(20)),\n\t\tKEY idempotency (idempotency_key(100))\n\t) {$charset};";

		$s['sync_logs'] = "CREATE TABLE {$p}sync_logs (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tplatform VARCHAR(30) NOT NULL,\n\t\taction VARCHAR(100) NOT NULL,\n\t\texternal_id VARCHAR(200) DEFAULT '',\n\t\torder_id BIGINT UNSIGNED DEFAULT 0,\n\t\tstatus VARCHAR(20) NOT NULL DEFAULT 'ok',\n\t\tmessage TEXT,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tKEY platform (platform(20)),\n\t\tKEY status (status(20)),\n\t\tKEY created_at (created_at)\n\t) {$charset};";

		$s['product_categories'] = "CREATE TABLE {$p}product_categories (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tname VARCHAR(100) NOT NULL,\n\t\tsort_order INT DEFAULT 0,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY name (name(80))\n\t) {$charset};";

		$s['product_units'] = "CREATE TABLE {$p}product_units (\n\t\tid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n\t\tname VARCHAR(50) NOT NULL,\n\t\tsort_order INT DEFAULT 0,\n\t\tcreated_at DATETIME DEFAULT CURRENT_TIMESTAMP,\n\t\tPRIMARY KEY  (id),\n\t\tUNIQUE KEY name (name(40))\n\t) {$charset};";

		return $s;
	}

	/**
	 * Run dbDelta on all CREATE TABLE statements (idempotent, only adds columns/tables).
	 *
	 * @param array<string,string> $statements
	 */
	public static function run_delta( array $statements ): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		foreach ( $statements as $key => $sql ) {
			dbDelta( $sql );
		}
	}
}
