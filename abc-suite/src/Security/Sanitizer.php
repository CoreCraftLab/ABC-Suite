<?php
/**
 * Input sanitization helpers.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Security;

defined( 'ABSPATH' ) || exit;

final class Sanitizer {

	public static function text( mixed $v ): string {
		return sanitize_text_field( (string) $v );
	}

	public static function textarea( mixed $v ): string {
		return sanitize_textarea_field( (string) $v );
	}

	public static function email( mixed $v ): string {
		return sanitize_email( (string) $v );
	}

	public static function url( mixed $v ): string {
		return esc_url_raw( (string) $v );
	}

	public static function date( mixed $v ): string {
		$v = (string) $v;
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ) { return $v; }
		$ts = strtotime( $v );
		return $ts ? gmdate( 'Y-m-d', $ts ) : gmdate( 'Y-m-d' );
	}

	public static function month( mixed $v ): string {
		$v = (string) $v;
		if ( preg_match( '/^\d{4}-\d{2}$/', $v ) ) { return $v; }
		return gmdate( 'Y-m' );
	}

	public static function decimal( mixed $v ): string {
		$v = (string) $v;
		$v = preg_replace( '/[^0-9.\-]/', '', $v );
		if ( $v === '' || $v === '-' || $v === '.' ) { return '0'; }
		$parts = explode( '.', $v );
		if ( count( $parts ) > 2 ) { $v = $parts[0] . '.' . implode( '', array_slice( $parts, 1 ) ); }
		return $v;
	}

	public static function int( mixed $v ): int {
		return (int) preg_replace( '/[^0-9\-]/', '', (string) $v );
	}

	public static function bool( mixed $v ): bool {
		if ( is_bool( $v ) ) { return $v; }
		$v = (string) $v;
		return in_array( strtolower( $v ), array( '1', 'true', 'yes', 'on' ), true );
	}

	public static function enum( mixed $v, array $allowed, string $default ): string {
		$v = (string) $v;
		return in_array( $v, $allowed, true ) ? $v : $default;
	}

	public static function order_status( mixed $v ): string {
		return self::enum( $v, array( 'Pending', 'Shipped', 'Delivered', 'Cancelled', 'Returned' ), 'Pending' );
	}

	public static function payment_status( mixed $v ): string {
		return self::enum( $v, array( 'Unpaid', 'Partial', 'Paid' ), 'Unpaid' );
	}

	public static function partner_type( mixed $v ): string {
		return self::enum( $v, array( 'Investor', 'Operational', 'Per-Order' ), 'Investor' );
	}

	public static function cost_mode( mixed $v ): string {
		return self::enum( $v, array( 'per-product', 'total' ), 'per-product' );
	}
}
