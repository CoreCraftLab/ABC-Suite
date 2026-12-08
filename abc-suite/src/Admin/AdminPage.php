<?php
/**
 * Admin menu and app shell.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Admin;

use AbcSuite\Security\Capabilities;

defined( 'ABSPATH' ) || exit;

final class AdminPage {

	private const SLUG = 'abc-suite';

	private string $hook = '';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function add_menu(): void {
		$this->hook = (string) add_menu_page(
			__( 'ABC Suite', 'abc-suite' ),
			__( 'ABC Suite', 'abc-suite' ),
			Capabilities::VIEW,
			self::SLUG,
			array( $this, 'render' ),
			'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><rect x="2" y="2" width="16" height="16" rx="3" fill="#6366f1"/><text x="10" y="14" font-size="10" fill="white" text-anchor="middle" font-family="sans-serif" font-weight="bold">A</text></svg>' ),
			58
		);
	}

	public function enqueue( string $hook ): void {
		if ( $hook !== $this->hook && strpos( $hook, 'abc-suite' ) === false ) {
			return;
		}
		$base = ABC_SUITE_URL . 'assets/';

		// Enqueue CSS.
		wp_enqueue_style( 'abc-suite', $base . 'css/abc-suite.css', array(), ABC_SUITE_VERSION );

		// Register scripts in dependency order.
		wp_register_script( 'abc-suite-core', $base . 'js/abc-core.js', array(), ABC_SUITE_VERSION, true );
		wp_register_script( 'abc-suite-ui', $base . 'js/abc-ui.js', array( 'abc-suite-core' ), ABC_SUITE_VERSION, true );

		// Localize FIRST — before enqueuing, so ABC_SUITE is available to all scripts.
		wp_localize_script(
			'abc-suite-core',
			'ABC_SUITE',
			array(
				'restUrl'           => esc_url_raw( rest_url( ABC_SUITE_REST_NS . '/' ) ),
				'nonce'             => wp_create_nonce( 'wp_rest' ),
				'version'           => ABC_SUITE_VERSION,
				'user'              => wp_get_current_user()->display_name,
				'userId'            => get_current_user_id(),
				'isAdmin'           => current_user_can( 'administrator' ),
				'canEdit'           => current_user_can( Capabilities::EDIT_ORDERS ),
				'canFinance'        => current_user_can( Capabilities::EDIT_FINANCE ),
				'canClose'          => current_user_can( Capabilities::CLOSE_MONTH ),
				'canSettings'       => current_user_can( Capabilities::MANAGE_SETTINGS ),
				'canAudit'          => current_user_can( Capabilities::VIEW_AUDIT ),
				'canImport'         => current_user_can( Capabilities::IMPORT_RESTORE ),
				'canIntegrations'   => current_user_can( Capabilities::MANAGE_INTEGRATIONS ),
				'i18n'              => array(
					'confirmDelete' => __( 'Delete this record?', 'abc-suite' ),
					'saved'         => __( 'Saved successfully.', 'abc-suite' ),
					'deleted'       => __( 'Record deleted.', 'abc-suite' ),
					'error'         => __( 'An error occurred.', 'abc-suite' ),
					'loading'       => __( 'Loading\u2026', 'abc-suite' ),
					'noData'        => __( 'No records found.', 'abc-suite' ),
					'search'        => __( 'Search\u2026', 'abc-suite' ),
				),
			)
		);

		// Register and enqueue view scripts.
		$views = array( 'dashboard', 'orders', 'products', 'customers', 'partners', 'employees', 'payroll', 'expenses', 'payouts', 'monthly', 'reports', 'audit', 'trash', 'backup', 'settings', 'integrations', 'sync-logs' );
		$deps = array( 'abc-suite-ui' );
		foreach ( $views as $v ) {
			$path = "js/views/{$v}.js";
			if ( file_exists( ABC_SUITE_DIR . 'assets/' . $path ) ) {
				wp_register_script( "abc-suite-view-{$v}", $base . $path, array( 'abc-suite-ui' ), ABC_SUITE_VERSION, true );
				$deps[] = "abc-suite-view-{$v}";
			}
		}

		wp_register_script( 'abc-suite-app', $base . 'js/abc-app.js', $deps, ABC_SUITE_VERSION, true );

		// Enqueue all scripts.
		wp_enqueue_script( 'abc-suite-core' );
		wp_enqueue_script( 'abc-suite-ui' );
		foreach ( $views as $v ) {
			wp_enqueue_script( "abc-suite-view-{$v}" );
		}
		wp_enqueue_script( 'abc-suite-app' );
	}

	public function render(): void {
		if ( ! current_user_can( Capabilities::VIEW ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'abc-suite' ) );
		}
		?>
		<div id="abc-suite-root" class="abc-suite" data-theme="dark">
			<noscript><p class="abc-noscript"><?php echo esc_html__( 'ABC Suite requires JavaScript.', 'abc-suite' ); ?></p></noscript>
		</div>
		<?php
	}
}
