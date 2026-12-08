<?php
/**
 * Main plugin bootstrap.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite;

use AbcSuite\Admin\AdminPage;
use AbcSuite\Database\Installer;
use AbcSuite\Database\MigrationRunner;
use AbcSuite\Integrations\WooCommerce;
use AbcSuite\Integrations\Shopify;
use AbcSuite\Rest\AuditController;
use AbcSuite\Rest\BackupController;
use AbcSuite\Rest\CustomerController;
use AbcSuite\Rest\DashboardController;
use AbcSuite\Rest\EmployeeController;
use AbcSuite\Rest\ExpenseController;
use AbcSuite\Rest\HealthController;
use AbcSuite\Rest\ImportController;
use AbcSuite\Rest\IntegrationController;
use AbcSuite\Rest\MonthlyController;
use AbcSuite\Rest\ModulesController;
use AbcSuite\Rest\OrderController;
use AbcSuite\Rest\PartnerController;
use AbcSuite\Rest\PayoutController;
use AbcSuite\Rest\PayrollController;
use AbcSuite\Rest\ProductController;
use AbcSuite\Rest\ReportController;
use AbcSuite\Rest\SettingsController;
use AbcSuite\Rest\TrashController;
use AbcSuite\Services\TrashService;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?Plugin $instance = null;
	private bool $booted = false;

	private const REST_CONTROLLERS = array(
		HealthController::class, ModulesController::class, DashboardController::class,
		OrderController::class, ProductController::class, CustomerController::class,
		PartnerController::class, EmployeeController::class, ExpenseController::class,
		PayrollController::class, PayoutController::class, MonthlyController::class,
		ReportController::class, AuditController::class, TrashController::class,
		BackupController::class, ImportController::class, SettingsController::class,
		IntegrationController::class,
	);

	public static function instance(): Plugin {
		return self::$instance ??= new self();
	}

	public function boot(): void {
		if ( $this->booted ) { return; }
		$this->booted = true;
		load_plugin_textdomain( 'abc-suite', false, dirname( plugin_basename( ABC_SUITE_FILE ) ) . '/languages' );
		( new AdminPage() )->register();
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_action( 'init', array( MigrationRunner::class, 'maybe_run' ) );
		add_action( 'init', array( TrashService::class, 'schedule_purge' ) );
		add_action( 'abc_suite_daily_trash_purge', array( TrashService::class, 'purge_expired' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		if ( class_exists( 'WooCommerce' ) ) { WooCommerce::instance()->register(); }
		Shopify::instance()->register();
	}

	public function register_rest_routes(): void {
		foreach ( self::REST_CONTROLLERS as $controller_class ) {
			( new $controller_class() )->register_routes();
		}
	}

	public function admin_notices(): void {
		if ( get_option( 'abc_suite_bcmath_missing' ) ) {
			echo '<div class="notice notice-error"><p><strong>ABC Suite:</strong> ';
			echo esc_html__( 'The PHP bcmath extension is required for financial calculations. Please ask your hosting provider to enable it.', 'abc-suite' );
			echo '</p></div>';
		}
		$php_low = get_option( 'abc_suite_php_version_low' );
		if ( $php_low ) {
			echo '<div class="notice notice-error"><p><strong>ABC Suite:</strong> ';
			echo esc_html( sprintf( __( 'ABC Suite requires PHP 8.2 or higher. Your server is running PHP %s. Please upgrade.', 'abc-suite' ), $php_low ) );
			echo '</p></div>';
		}
	}
}
