<?php
/**
 * Uninstall handler.
 *
 * By default, ABC Suite NEVER deletes business data on uninstall.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }

$delete_data = get_option( 'abc_suite_delete_on_uninstall', 0 );

if ( ! $delete_data ) {
	wp_clear_scheduled_hook( 'abc_suite_daily_trash_purge' );
	delete_option( 'abc_suite_version' );
	delete_option( 'abc_suite_db_version' );
	delete_option( 'abc_suite_migration_snapshots' );
	delete_option( 'abc_suite_bcmath_missing' );
	delete_option( 'abc_suite_php_version_low' );
	return;
}

global $wpdb;
$tables = array(
	'products', 'product_skus', 'sku_costs', 'customers', 'orders', 'order_items',
	'payments', 'refunds', 'cash_records', 'partners', 'partner_rules',
	'employees', 'employee_salaries', 'salary_payments', 'expenses',
	'payout_ledger', 'adjustments', 'monthly_closings', 'closing_snapshots',
	'retained_profit', 'change_requests', 'audit_log', 'trash_tombstones',
	'migration_log', 'settings', 'fx_rates', 'integrations', 'external_order_map',
	'webhook_events', 'sync_logs',
);
$prefix = $wpdb->prefix . 'abc_';
foreach ( $tables as $key ) {
	$table = $prefix . $key;
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

require_once __DIR__ . '/src/Autoloader.php';
\AbcSuite\Autoloader::register( 'AbcSuite\\', __DIR__ . '/src/' );
\AbcSuite\Security\Capabilities::remove();

wp_clear_scheduled_hook( 'abc_suite_daily_trash_purge' );
delete_option( 'abc_suite_version' );
delete_option( 'abc_suite_db_version' );
delete_option( 'abc_suite_delete_on_uninstall' );
delete_option( 'abc_suite_migration_snapshots' );
delete_option( 'abc_suite_bcmath_missing' );
delete_option( 'abc_suite_php_version_low' );

$users = get_users( array( 'meta_key' => 'abc_suite_staff_modules' ) );
foreach ( $users as $user ) { delete_user_meta( $user->ID, 'abc_suite_staff_modules' ); }
