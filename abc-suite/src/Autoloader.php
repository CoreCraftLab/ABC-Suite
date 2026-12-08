<?php
/**
 * PSR-4 style autoloader for the AbcSuite namespace.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

if ( ! class_exists( 'AbcSuite\Autoloader' ) ) {

	final class Autoloader {

		/**
		 * Register a namespace prefix to a base directory.
		 *
		 * @param string $prefix  Namespace prefix (trailing backslash required).
		 * @param string $base_dir Base directory (trailing slash required).
		 */
		public static function register( string $prefix, string $base_dir ): void {
			spl_autoload_register(
				static function ( string $class ) use ( $prefix, $base_dir ): void {
					$len = strlen( $prefix );
					if ( strncmp( $prefix, $class, $len ) !== 0 ) {
						return;
					}
					$relative = substr( $class, $len );
					$file = $base_dir . str_replace( '\\', '/', $relative ) . '.php';
					if ( is_file( $file ) ) {
						require $file;
					}
				}
			);
		}
	}
}
