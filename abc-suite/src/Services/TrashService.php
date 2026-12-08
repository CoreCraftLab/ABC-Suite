<?php
/**
 * Trash service — daily purge with safeguards.
 *
 * Orders tied to a closed month, payment, or payout are NEVER purged.
 * Purged orders keep a permanent tombstone.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Services;

use AbcSuite\Database\Schema;
use AbcSuite\Repositories\SettingsRepository;

defined( 'ABSPATH' ) || exit;

final class TrashService {

	public static function schedule_purge(): void {
		if ( ! wp_next_scheduled( 'abc_suite_daily_trash_purge' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'abc_suite_daily_trash_purge' );
		}
	}

	public static function purge_expired(): int {
		global $wpdb;
		$settings = new SettingsRepository();
		$days = (int) $settings->get( 'trash_purge_days', '30' );
		if ( $days < 1 ) { $days = 30; }
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
		$orders_table = Schema::table( 'orders' );
		$tombstones_table = Schema::table( 'trash_tombstones' );

		$purgeable = $wpdb->get_results( $wpdb->prepare(
			"SELECT id, order_no, external_source, external_id FROM {$orders_table} WHERE deleted_at IS NOT NULL AND deleted_at < %s",
			$cutoff
		), ARRAY_A );

		$purged = 0;
		foreach ( $purgeable ?: array() as $order ) {
			$order_id = (int) $order['id'];

			// Safeguard 1: never purge if tied to a closed month snapshot.
			$snap_count = $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM " . Schema::table( 'closing_snapshots' ) . " WHERE order_id = %d",
				$order_id
			) );
			if ( (int) $snap_count > 0 ) { continue; }

			// Safeguard 2: never purge if has payments.
			$pay_count = $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM " . Schema::table( 'payments' ) . " WHERE order_id = %d AND reversal_of IS NULL",
				$order_id
			) );
			if ( (int) $pay_count > 0 ) { continue; }

			// Safeguard 3: never purge if has payouts.
			$payout_count = $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM " . Schema::table( 'payout_ledger' ) . " WHERE order_id = %d AND reversal_of IS NULL",
				$order_id
			) );
			if ( (int) $payout_count > 0 ) { continue; }

			// Create tombstone if external source exists.
			if ( ! empty( $order['external_source'] ) && ! empty( $order['external_id'] ) ) {
				$wpdb->insert( $tombstones_table, array(
					'entity' => 'order', 'entity_id' => $order_id,
					'order_no' => $order['order_no'],
					'external_source' => $order['external_source'],
					'external_id' => $order['external_id'],
				), array( '%s', '%d', '%s', '%s', '%s' ) );
			}

			// Hard delete order items.
			$wpdb->delete( Schema::table( 'order_items' ), array( 'order_id' => $order_id ), array( '%d' ) );
			// Hard delete the order.
			$wpdb->delete( $orders_table, array( 'id' => $order_id ), array( '%d' ) );

			AuditService::log( AuditService::ACTION_PURGED, 'order', $order_id, sprintf( 'Order %s permanently purged from trash.', $order['order_no'] ) );
			$purged++;
		}

		return $purged;
	}
}
