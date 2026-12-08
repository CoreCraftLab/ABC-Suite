<?php
/**
 * Plugin Name:       ABC Suite
 * Plugin URI:        https://github.com/CoreCraftLab/ABC-Suite
 * Description:       Export Profit & Loss and business management suite — orders, partners, payroll, payouts, monthly P&L, WooCommerce and Shopify integrations.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            CoreCraft Lab
 * License:           GPL-2.0-or-later
 * Text Domain:       abc-suite
 * Domain Path:       /languages
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

define( 'ABC_SUITE_VERSION', '1.0.0' );
define( 'ABC_SUITE_DB_VERSION', '1' );
define( 'ABC_SUITE_FILE', __FILE__ );
define( 'ABC_SUITE_DIR', plugin_dir_path( __FILE__ ) );
define( 'ABC_SUITE_URL', plugin_dir_url( __FILE__ ) );
define( 'ABC_SUITE_REST_NS', 'abc-suite/v1' );
define( 'ABC_SUITE_TABLE_PREFIX', 'abc_' );

require_once ABC_SUITE_DIR . 'src/Autoloader.php';
\AbcSuite\Autoloader::register( 'AbcSuite\\', ABC_SUITE_DIR . 'src/' );

register_activation_hook( __FILE__, array( \AbcSuite\Database\Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \AbcSuite\Database\Installer::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		\AbcSuite\Plugin::instance()->boot();
	}
);
