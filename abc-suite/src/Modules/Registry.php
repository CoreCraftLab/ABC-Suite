<?php
/**
 * Module registry — single source of truth for the 20 sidebar modules.
 */
declare( strict_types=1 );
namespace AbcSuite\Modules;
use AbcSuite\Security\Capabilities;
defined( 'ABSPATH' ) || exit;

final class Registry {
	public static function groups(): array {
		return array(
			array( 'id' => 'main', 'label' => __( 'Main', 'abc-suite' ), 'modules' => array(
				self::mod( 'dashboard', __( 'Dashboard', 'abc-suite' ), Capabilities::VIEW, 'chart-area' ),
				self::mod( 'orders', __( 'Orders', 'abc-suite' ), Capabilities::VIEW, 'cart' ),
				self::mod( 'products', __( 'Products', 'abc-suite' ), Capabilities::VIEW, 'products' ),
				self::mod( 'customers', __( 'Customers', 'abc-suite' ), Capabilities::VIEW, 'groups' ),
			) ),
			array( 'id' => 'financial', 'label' => __( 'Financial Management', 'abc-suite' ), 'modules' => array(
				self::mod( 'partners', __( 'Partners & Rules', 'abc-suite' ), Capabilities::VIEW, 'businessman' ),
				self::mod( 'employees', __( 'Employees', 'abc-suite' ), Capabilities::VIEW, 'id' ),
				self::mod( 'payroll', __( 'Payroll', 'abc-suite' ), Capabilities::VIEW, 'money' ),
				self::mod( 'expenses', __( 'Expenses', 'abc-suite' ), Capabilities::VIEW, 'tickets-alt' ),
				self::mod( 'payouts', __( 'Partner Payouts', 'abc-suite' ), Capabilities::VIEW, 'bank' ),
				self::mod( 'monthly', __( 'Monthly P&L', 'abc-suite' ), Capabilities::VIEW, 'calendar-alt' ),
			) ),
			array( 'id' => 'integrations', 'label' => __( 'Integrations', 'abc-suite' ), 'modules' => array(
				self::mod( 'integrations', __( 'Website Integrations', 'abc-suite' ), Capabilities::MANAGE_INTEGRATIONS, 'share' ),
				self::mod( 'sync-logs', __( 'Sync Logs', 'abc-suite' ), Capabilities::VIEW_AUDIT, 'list-view' ),
			) ),
			array( 'id' => 'system', 'label' => __( 'System & Administration', 'abc-suite' ), 'modules' => array(
				self::mod( 'reports', __( 'Reports', 'abc-suite' ), Capabilities::VIEW, 'chart-bar' ),
				self::mod( 'audit', __( 'Audit Log', 'abc-suite' ), Capabilities::VIEW_AUDIT, 'clipboard' ),
				self::mod( 'trash', __( 'Trash', 'abc-suite' ), Capabilities::VIEW, 'trash' ),
				self::mod( 'backup', __( 'Backup & Restore', 'abc-suite' ), Capabilities::IMPORT_RESTORE, 'database' ),
				self::mod( 'settings', __( 'Settings', 'abc-suite' ), Capabilities::MANAGE_SETTINGS, 'admin-generic' ),
			) ),
		);
	}

	public static function visible_groups(): array {
		$out = array();
		foreach ( self::groups() as $group ) {
			$visible = array();
			foreach ( $group['modules'] as $m ) {
				if ( current_user_can( $m['cap'] ) && Capabilities::can_access_module( $m['id'] ) ) { $visible[] = $m; }
			}
			if ( ! empty( $visible ) ) { $group['modules'] = $visible; $out[] = $group; }
		}
		return $out;
	}

	public static function all_ids(): array {
		$ids = array();
		foreach ( self::groups() as $group ) { foreach ( $group['modules'] as $m ) { $ids[] = $m['id']; } }
		return $ids;
	}

	private static function mod( string $id, string $label, string $cap, string $icon ): array {
		return array( 'id' => $id, 'label' => $label, 'cap' => $cap, 'icon' => $icon );
	}
}
