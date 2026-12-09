<?php
/**
 * WooCommerce's own elements (notices, field states, select2, focus) in the store palette on
 * every front-end page, so no default green/blue/purple shows up outside our widgets either.
 */

namespace LoveCosmetics\Widgets\Design_System;

use LoveCosmetics\Widgets\Assets;

defined( 'ABSPATH' ) || exit;

final class Woo_Skin {

	public const HANDLE = 'lcw-woo-skin';

	public static function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 30 );
	}

	public static function enqueue(): void {
		$file = 'assets/css/woo-skin.css';
		$ver  = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? (string) filemtime( LCW_DIR . $file ) : LCW_VERSION;
		wp_enqueue_style( self::HANDLE, LCW_URL . $file, array( Assets::CORE_HANDLE ), $ver );
	}
}
