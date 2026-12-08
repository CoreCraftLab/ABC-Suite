<?php
/**
 * Custom capabilities and roles.
 */
declare( strict_types=1 );
namespace AbcSuite\Security;
defined( 'ABSPATH' ) || exit;

final class Capabilities {
	public const VIEW = 'abc_view';
	public const EDIT_ORDERS = 'abc_edit_orders';
	public const EDIT_FINANCE = 'abc_edit_finance';
	public const CLOSE_MONTH = 'abc_close_month';
	public const MANAGE_PARTNERS = 'abc_manage_partners';
	public const IMPORT_RESTORE = 'abc_import_restore';
	public const VIEW_AUDIT = 'abc_view_audit';
	public const MANAGE_INTEGRATIONS = 'abc_manage_integrations';
	public const MANAGE_SETTINGS = 'abc_manage_settings';

	public static function role_map(): array {
		return array(
			'administrator' => self::all(),
			'abc_finance_manager' => array( self::VIEW, self::EDIT_ORDERS, self::EDIT_FINANCE, self::CLOSE_MONTH, self::VIEW_AUDIT ),
			'abc_staff' => array( self::VIEW ),
			'abc_viewer' => array( self::VIEW ),
		);
	}

	public static function all(): array {
		return array( self::VIEW, self::EDIT_ORDERS, self::EDIT_FINANCE, self::CLOSE_MONTH,
			self::MANAGE_PARTNERS, self::IMPORT_RESTORE, self::VIEW_AUDIT,
			self::MANAGE_INTEGRATIONS, self::MANAGE_SETTINGS );
	}

	public static function install(): void {
		$labels = array(
			'abc_finance_manager' => __( 'ABC Finance Manager', 'abc-suite' ),
			'abc_staff' => __( 'ABC Staff', 'abc-suite' ),
			'abc_viewer' => __( 'ABC Viewer', 'abc-suite' ),
		);
		foreach ( self::role_map() as $slug => $caps ) {
			if ( 'administrator' === $slug ) {
				$role = get_role( 'administrator' );
				if ( $role ) { foreach ( $caps as $cap ) { $role->add_cap( $cap ); } }
				continue;
			}
			$role = get_role( $slug );
			if ( null === $role ) { $role = add_role( $slug, $labels[ $slug ] ?? $slug, array( 'read' => true ) ); }
			if ( null === $role ) { continue; }
			foreach ( $caps as $cap ) { $role->add_cap( $cap ); }
		}
		self::migrate_old_roles();
	}

	private static function migrate_old_roles(): void {
		$migration = array(
			'abc_manager' => 'abc_finance_manager',
			'abc_accountant' => 'abc_finance_manager',
			'abc_readonly' => 'abc_viewer',
		);
		foreach ( $migration as $old => $new ) {
			$users = get_users( array( 'role' => $old ) );
			foreach ( $users as $user ) { $user->remove_role( $old ); $user->add_role( $new ); }
			if ( empty( get_users( array( 'role' => $old ) ) ) ) { remove_role( $old ); }
		}
	}

	public static function remove(): void {
		$admin = get_role( 'administrator' );
		if ( $admin ) { foreach ( self::all() as $cap ) { $admin->remove_cap( $cap ); } }
		foreach ( array_keys( self::role_map() ) as $slug ) {
			if ( 'administrator' === $slug ) { continue; }
			remove_role( $slug );
		}
	}

	public static function can_access_module( string $module_id ): bool {
		if ( ! current_user_can( self::VIEW ) ) { return false; }
		if ( current_user_can( 'administrator' ) || current_user_can( self::MANAGE_SETTINGS ) ) { return true; }
		$user = wp_get_current_user();
		if ( in_array( 'abc_staff', (array) $user->roles, true ) ) {
			$assigned = self::get_staff_modules( $user->ID );
			return in_array( $module_id, $assigned, true );
		}
		return true;
	}

	public static function get_staff_modules( int $user_id ): array {
		$mods = get_user_meta( $user_id, 'abc_suite_staff_modules', true );
		return is_array( $mods ) ? array_values( $mods ) : array();
	}

	public static function set_staff_modules( int $user_id, array $modules ): void {
		update_user_meta( $user_id, 'abc_suite_staff_modules', array_values( $modules ) );
	}
}
