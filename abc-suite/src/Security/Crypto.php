<?php
/**
 * Encryption helper for credentials using libsodium.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Security;

defined( 'ABSPATH' ) || exit;

final class Crypto {

	public static function key(): ?string {
		if ( ! defined( 'ABC_SUITE_ENC_KEY' ) ) { return null; }
		$key = base64_decode( ABC_SUITE_ENC_KEY, true );
		if ( $key === false || strlen( $key ) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES ) { return null; }
		return $key;
	}

	public static function available(): bool {
		return function_exists( 'sodium_crypto_secretbox' ) && null !== self::key();
	}

	public static function encrypt( string $plaintext ): string {
		$key = self::key();
		if ( null === $key ) { return 'NO_KEY:' . base64_encode( $plaintext ); }
		if ( ! function_exists( 'sodium_crypto_secretbox' ) ) { return 'NO_SODIUM:' . base64_encode( $plaintext ); }
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = sodium_crypto_secretbox( $plaintext, $nonce, $key );
		return base64_encode( $nonce . $cipher );
	}

	public static function decrypt( string $encoded ): string {
		if ( str_starts_with( $encoded, 'NO_KEY:' ) ) { return base64_decode( substr( $encoded, 7 ), true ) ?: ''; }
		if ( str_starts_with( $encoded, 'NO_SODIUM:' ) ) { return base64_decode( substr( $encoded, 10 ), true ) ?: ''; }
		$key = self::key();
		if ( null === $key || ! function_exists( 'sodium_crypto_secretbox' ) ) { return ''; }
		$decoded = base64_decode( $encoded, true );
		if ( $decoded === false || strlen( $decoded ) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) { return ''; }
		$nonce = substr( $decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = substr( $decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$plain = sodium_crypto_secretbox_open( $cipher, $nonce, $key );
		return $plain !== false ? $plain : '';
	}
}
