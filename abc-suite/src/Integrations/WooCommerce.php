<?php
/**
 * WooCommerce integration — HPOS-compatible order synchronization.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Integrations;

use AbcSuite\Database\Schema;
use AbcSuite\Services\AuditService;

defined( 'ABSPATH' ) || exit;

final class WooCommerce {

	private static ?WooCommerce $instance = null;

	public static function instance(): WooCommerce {
		return self::$instance ??= new self();
	}

	public function register(): void {
		$settings = new \AbcSuite\Repositories\SettingsRepository();
		$enabled = $settings->get( 'woocommerce_enabled', '0' );
		if ( $enabled !== '1' ) { return; }
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_status_changed' ), 10, 4 );
		add_action( 'woocommerce_order_refunded', array( $this, 'on_order_refunded' ), 10, 2 );
		add_action( 'woocommerce_new_order', array( $this, 'on_new_order' ), 10, 2 );
	}

	public function on_new_order( int $order_id, \WC_Order $wc_order ): void { $this->sync_order( $wc_order ); }
	public function on_status_changed( int $order_id, string $from, string $to, \WC_Order $wc_order ): void { $this->sync_order( $wc_order, true ); }

	public function on_order_refunded( int $order_id, int $refund_id ): void {
		$wc_order = wc_get_order( $order_id );
		if ( ! $wc_order ) { return; }
		$refund = wc_get_order( $refund_id );
		if ( ! $refund ) { return; }
		$this->sync_order( $wc_order, true );
		global $wpdb;
		$map = $wpdb->get_row( $wpdb->prepare( "SELECT order_id FROM " . Schema::table( 'external_order_map' ) . " WHERE platform = 'woocommerce' AND external_id = %s", (string) $order_id ), ARRAY_A );
		if ( $map ) {
			$amount = (float) $refund->get_amount();
			$wpdb->insert( Schema::table( 'refunds' ), array(
				'order_id' => (int) $map['order_id'], 'amount' => $amount, 'amount_pkr' => $amount,
				'currency' => $wc_order->get_currency(), 'rate' => 1,
				'reason' => $refund->get_reason() ?: 'WooCommerce refund', 'refunded_on' => gmdate( 'Y-m-d' ),
			), array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' ) );
			self::log_sync( 'woocommerce', 'refund', (string) $refund_id, (int) $map['order_id'], 'ok', 'Refund synced' );
		}
	}

	private function sync_order( \WC_Order $wc_order, bool $update = false ): void {
		global $wpdb;
		$external_id = (string) $wc_order->get_id();
		$status = $wc_order->get_status();
		$mapped_status = $this->map_status( $status );
		$map_table = Schema::table( 'external_order_map' );
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT order_id FROM {$map_table} WHERE platform = 'woocommerce' AND external_id = %s", $external_id ), ARRAY_A );
		if ( ! $existing && in_array( $mapped_status, array( 'Cancelled', 'Returned' ), true ) ) {
			self::log_sync( 'woocommerce', 'create', $external_id, 0, 'skipped', 'Order in excluded status, not imported' );
			return;
		}
		$tombstone = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM " . Schema::table( 'trash_tombstones' ) . " WHERE external_source = 'woocommerce' AND external_id = %s", $external_id ) );
		if ( $tombstone ) {
			self::log_sync( 'woocommerce', 'create', $external_id, 0, 'skipped', 'Tombstone exists' );
			return;
		}
		$order_no = 'WOO-' . $external_id;
		if ( $existing ) {
			$order_id = (int) $existing['order_id'];
			$wpdb->update( Schema::table( 'orders' ), array(
				'status' => $mapped_status, 'payment_status' => $this->map_payment_status( $wc_order ),
				'amount_received_pkr' => (float) $wc_order->get_total(),
			), array( 'id' => $order_id ), array( '%s', '%s', '%s' ), array( '%d' ) );
			self::log_sync( 'woocommerce', 'update', $external_id, $order_id, 'ok', 'Order updated' );
		} else {
			$wpdb->insert( Schema::table( 'orders' ), array(
				'order_no' => $order_no, 'customer_name' => $wc_order->get_billing_first_name() . ' ' . $wc_order->get_billing_last_name(),
				'order_date' => $wc_order->get_date_created() ? $wc_order->get_date_created()->date( 'Y-m-d' ) : gmdate( 'Y-m-d' ),
				'destination' => $wc_order->get_shipping_country(), 'status' => $mapped_status,
				'payment_status' => $this->map_payment_status( $wc_order ), 'currency' => $wc_order->get_currency(),
				'rate' => 1, 'shipping_cost' => (float) $wc_order->get_shipping_total(),
				'amount_received_pkr' => (float) $wc_order->get_total(), 'external_source' => 'woocommerce',
				'external_id' => $external_id, 'cost_complete' => 0, 'engine_version' => \AbcSuite\Core\FinancialEngine::ENGINE_VERSION,
			), array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ) );
			$order_id = (int) $wpdb->insert_id;
			$wpdb->insert( $map_table, array( 'platform' => 'woocommerce', 'external_id' => $external_id, 'order_id' => $order_id ), array( '%s', '%s', '%d' ) );
			$items_table = Schema::table( 'order_items' );
			foreach ( $wc_order->get_items() as $item ) {
				$wpdb->insert( $items_table, array(
					'order_id' => $order_id, 'product_name' => $item->get_name(),
					'qty' => (float) $item->get_quantity(), 'unit_price' => (float) ( $item->get_total() / max( 1, $item->get_quantity() ) ),
					'cost_pkr' => 0,
				), array( '%d', '%s', '%f', '%s', '%s' ) );
			}
			AuditService::log( AuditService::ACTION_CREATED, 'order', $order_id, sprintf( 'Order %s imported from WooCommerce.', $order_no ), null, array( 'source' => 'woocommerce', 'external_id' => $external_id ) );
			self::log_sync( 'woocommerce', 'create', $external_id, $order_id, 'ok', 'Order imported' );
		}
	}

	private function map_status( string $woo_status ): string {
		$map = array( 'pending' => 'Pending', 'processing' => 'Pending', 'on-hold' => 'Pending', 'completed' => 'Delivered', 'cancelled' => 'Cancelled', 'refunded' => 'Returned', 'failed' => 'Cancelled' );
		return $map[ $woo_status ] ?? 'Pending';
	}

	private function map_payment_status( \WC_Order $wc_order ): string {
		if ( $wc_order->is_paid() ) { return 'Paid'; }
		$total = (float) $wc_order->get_total(); $paid = (float) $wc_order->get_total_refunded();
		if ( $paid > 0 && $paid < $total ) { return 'Partial'; }
		return 'Unpaid';
	}

	private static function log_sync( string $platform, string $action, string $external_id, int $order_id, string $status, string $message ): void {
		global $wpdb;
		$wpdb->insert( Schema::table( 'sync_logs' ), array(
			'platform' => $platform, 'action' => $action, 'external_id' => $external_id,
			'order_id' => $order_id, 'status' => $status, 'message' => $message,
		), array( '%s', '%s', '%s', '%d', '%s', '%s' ) );
	}
}
