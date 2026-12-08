<?php
/**
 * PHPUnit bootstrap — loads the autoloader so tests can run without WordPress.
 */

declare( strict_types=1 );

// Define a minimal ABSPATH constant so our files that check defined('ABSPATH') work.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}

// Define constants the plugin uses.
if ( ! defined( 'ABC_SUITE_VERSION' ) ) {
	define( 'ABC_SUITE_VERSION', '1.0.0' );
}
if ( ! defined( 'ABC_SUITE_DB_VERSION' ) ) {
	define( 'ABC_SUITE_DB_VERSION', '1' );
}
if ( ! defined( 'ABC_SUITE_FILE' ) ) {
	define( 'ABC_SUITE_FILE', __DIR__ . '/../abc-suite.php' );
}
if ( ! defined( 'ABC_SUITE_DIR' ) ) {
	define( 'ABC_SUITE_DIR', __DIR__ . '/../' );
}
if ( ! defined( 'ABC_SUITE_REST_NS' ) ) {
	define( 'ABC_SUITE_REST_NS', 'abc-suite/v1' );
}
if ( ! defined( 'ABC_SUITE_TABLE_PREFIX' ) ) {
	define( 'ABC_SUITE_TABLE_PREFIX', 'abc_' );
}

// Load the autoloader.
require_once __DIR__ . '/../src/Autoloader.php';
\AbcSuite\Autoloader::register( 'AbcSuite\\', __DIR__ . '/../src/' );

// Stub WordPress functions used by the engine (only those that might be called).
if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) { return $text; }
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) { return json_encode( $data ); }
}
if ( ! function_exists( 'current_time' ) ) {
	function current_time( $type, $gmt = false ) { return gmdate( 'Y-m-d H:i:s' ); }
}
if ( ! function_exists( 'get_current_user_id' ) ) {
	function get_current_user_id() { return 1; }
}
