<?php
/**
 * PSR-4 style autoloader for the AbcSuite namespace.
 *
 * This file is loaded via require_once before any AbcSuite\* class is used.
 * It registers a spl_autoload loader that maps AbcSuite\ClassName to
 * src/ClassName.php.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite;

if ( ! class_exists( 'AbcSuite\Autoloader' ) ) {

	final class Autoloader {

		/**
		 * Register a namespace prefix to a base directory.
		 *
		 * @param string $prefix   Namespace prefix (with trailing backslash).
		 * @param string $base_dir Base directory (with trailing slash).
		 */
		public static function register( string $prefix, string $base_dir ): void {
			spl_autoload_register(
				static function ( string $class ) use ( $prefix, $base_dir ): void {
					// Does the class use our namespace prefix?
					$len = strlen( $prefix );
					if ( strncmp( $prefix, $class, $len ) !== 0 ) {
						return;
					}

					// Get the relative class name.
					$relative = substr( $class, $len );

					// Replace namespace separators with directory separators.
					$file = $base_dir . str_replace( '\\', '/', $relative ) . '.php';

					if ( is_file( $file ) ) {
						require $file;
					}
				}
			);
		}
	}
}
