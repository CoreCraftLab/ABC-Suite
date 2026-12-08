<?php
/**
 * Money helper: decimal-safe string arithmetic for financial calculations.
 *
 * Never uses PHP float. All operations use bcmath on string representations.
 * Requires the bcmath extension.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Core;

defined( 'ABSPATH' ) || exit;

final class Money {

	private const SCALE = 8;

	public static function val( mixed $v ): string {
		if ( $v === null || $v === '' ) { return '0'; }
		if ( is_string( $v ) ) {
			$v = trim( $v );
			if ( $v === '' ) { return '0'; }
			$v = preg_replace( '/[^0-9.\-]/', '', $v );
			return ( $v === '' || $v === '-' ) ? '0' : $v;
		}
		if ( is_int( $v ) ) { return (string) $v; }
		if ( is_float( $v ) ) { return number_format( $v, 8, '.', '' ); }
		return '0';
	}

	public static function add( mixed $a, mixed $b ): string { return bcadd( self::val( $a ), self::val( $b ), self::SCALE ); }
	public static function sub( mixed $a, mixed $b ): string { return bcsub( self::val( $a ), self::val( $b ), self::SCALE ); }
	public static function mul( mixed $a, mixed $b ): string { return bcmul( self::val( $a ), self::val( $b ), self::SCALE ); }
	public static function div( mixed $a, mixed $b ): string {
		$b = self::val( $b );
		return self::is_zero( $b ) ? '0' : bcdiv( self::val( $a ), $b, self::SCALE );
	}
	public static function percent( mixed $value, mixed $percent ): string { return self::mul( $value, self::div( $percent, 100 ) ); }
	public static function round( mixed $v, int $decimals = 4 ): string {
		$v = self::val( $v );
		$factor = bcpow( '10', (string) $decimals, 0 );
		$shifted = bcmul( $v, $factor, self::SCALE );
		$negative = (bccomp( $shifted, '0', self::SCALE ) < 0 );
		$shifted = $negative ? bcsub( $shifted, '0.5', self::SCALE ) : bcadd( $shifted, '0.5', self::SCALE );
		$truncated = self::truncate_decimals( $shifted );
		$result = bcdiv( $truncated, $factor, self::SCALE );
		return self::format( $result, $decimals );
	}
	public static function format( mixed $v, int $decimals = 4 ): string {
		$v = self::val( $v );
		if ( bccomp( $v, '0', self::SCALE ) === 0 ) { return '0.' . str_repeat( '0', $decimals ); }
		return bcadd( $v, '0', $decimals );
	}
	public static function display( mixed $v, string $currency = 'PKR', int $decimals = 0 ): string {
		$rounded = self::round( $v, $decimals );
		$parts = explode( '.', $rounded );
		$int_part = $parts[0] ?? '0';
		$dec_part = isset( $parts[1] ) ? str_pad( $parts[1], $decimals, '0' ) : '';
		$neg = ( strncmp( $int_part, '-', 1 ) === 0 );
		$int_abs = $neg ? substr( $int_part, 1 ) : $int_part;
		$formatted_int = ''; $len = strlen( $int_abs );
		for ( $i = 0; $i < $len; $i++ ) {
			if ( $i > 0 && ( $len - $i ) % 3 === 0 ) { $formatted_int .= ','; }
			$formatted_int .= $int_abs[ $i ];
		}
		$out = $neg ? '-' . $formatted_int : $formatted_int;
		if ( $decimals > 0 && $dec_part !== '' ) { $out .= '.' . $dec_part; }
		return $currency . ' ' . $out;
	}
	public static function cmp( mixed $a, mixed $b ): int { return bccomp( self::val( $a ), self::val( $b ), self::SCALE ); }
	public static function max( mixed $a, mixed $b ): string { return ( self::cmp( $a, $b ) >= 0 ) ? self::val( $a ) : self::val( $b ); }
	public static function min( mixed $a, mixed $b ): string { return ( self::cmp( $a, $b ) <= 0 ) ? self::val( $a ) : self::val( $b ); }
	public static function floor_zero( mixed $v ): string { $v = self::val( $v ); return ( bccomp( $v, '0', self::SCALE ) < 0 ) ? '0' : $v; }
	public static function is_zero( mixed $v ): bool { return bccomp( self::val( $v ), '0', self::SCALE ) === 0; }
	public static function is_negative( mixed $v ): bool { return bccomp( self::val( $v ), '0', self::SCALE ) < 0; }
	public static function sum( array $values ): string { $total = '0'; foreach ( $values as $v ) { $total = bcadd( $total, self::val( $v ), self::SCALE ); } return $total; }
	private static function truncate_decimals( string $v ): string { $pos = strpos( $v, '.' ); return $pos === false ? $v : substr( $v, 0, $pos ); }
	public static function scale(): int { return self::SCALE; }
}
