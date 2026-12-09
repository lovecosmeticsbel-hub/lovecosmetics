<?php
/**
 * PSR-4-like autoloader mapping LoveCosmetics\Widgets\Foo_Bar\Baz_Qux
 * to includes/foo-bar/class-baz-qux.php, and \Widgets_Lib\ classes to widgets/<slug>/class-widget.php.
 */

namespace LoveCosmetics\Widgets;

defined( 'ABSPATH' ) || exit;

final class Autoloader {

	private const PREFIX = __NAMESPACE__ . '\\';

	public static function register(): void {
		spl_autoload_register( array( self::class, 'load' ) );
	}

	public static function load( string $class ): void {
		if ( ! str_starts_with( $class, self::PREFIX ) ) {
			return;
		}
		$parts = explode( '\\', substr( $class, strlen( self::PREFIX ) ) );
		$name  = array_pop( $parts );
		$slug  = static fn( string $s ): string => strtolower( str_replace( '_', '-', $s ) );

		if ( isset( $parts[0] ) && 'Widgets_Lib' === $parts[0] ) {
			// LoveCosmetics\Widgets\Widgets_Lib\Product_Collection → widgets/product-collection/class-widget.php
			$file = LCW_DIR . 'widgets/' . $slug( $name ) . '/class-widget.php';
		} else {
			$dir  = $parts ? implode( '/', array_map( $slug, $parts ) ) . '/' : '';
			$file = LCW_DIR . 'includes/' . $dir . 'class-' . $slug( $name ) . '.php';
		}
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
