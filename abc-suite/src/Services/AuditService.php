<?php
/**
 * Audit service — append-only audit log writer.
 */
declare( strict_types=1 );
namespace AbcSuite\Services;
use AbcSuite\Database\Schema;
defined( 'ABSPATH' ) || exit;

final class AuditService {
	public const ACTION_CREATED = 'created';
	public const ACTION_UPDATED = 'updated';
	public const ACTION_DELETED = 'deleted';
	public const ACTION_RESTORED = 'restored';
	public const ACTION_PURGED = 'purged';
	public const ACTION_CLOSED = 'month_closed';
	public const ACTION_REOPENED = 'month_reopened';
	public const ACTION_PAYMENT = 'payment_recorded';
	public const ACTION_PAYOUT = 'payout_recorded';
	public const ACTION_SALARY = 'salary_paid';
	public const ACTION_IMPORT = 'import';
	public const ACTION_EXPORT = 'export';
	public const ACTION_BACKUP = 'backup';
	public const ACTION_RESTORE = 'restore';
	public const ACTION_SETTINGS = 'settings_updated';
	public const ACTION_INTEGRATION = 'integration_sync';

	public static function log( string $action, string $entity, int $entity_id, string $description, ?array $before = null, ?array $after = null ): void {
		global $wpdb;
		$user = wp_get_current_user();
		$wpdb->insert( Schema::table( 'audit_log' ), array(
			'actor' => $user->ID, 'actor_name' => $user->display_name,
			'action' => $action, 'entity' => $entity, 'entity_id' => $entity_id,
			'description' => $description,
			'before_data' => $before ? wp_json_encode( $before ) : null,
			'after_data' => $after ? wp_json_encode( $after ) : null,
			'created_at' => current_time( 'mysql', true ),
		), array( '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' ) );
	}
}
