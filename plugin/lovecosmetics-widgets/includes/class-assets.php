<?php
/**
 * Registers shared assets. Nothing is enqueued globally: widgets declare what they need
 * through get_style_depends()/get_script_depends(), so assets load only where used.
 */

namespace LoveCosmetics\Widgets;

use LoveCosmetics\Widgets\Design_System\Token_Output;

defined( 'ABSPATH' ) || exit;

final class Assets {

	public const CORE_HANDLE     = 'lcw-core';
	public const CAROUSEL_HANDLE = 'lcw-carousel';
	public const CART_HANDLE     = 'lcw-cart';
	public const CARD_HANDLE     = 'lcw-card';
	public const COPY_HANDLE     = 'lcw-copy';
	public const TIMER_HANDLE    = 'lcw-countdown';
	public const MEGA_HANDLE     = 'lcw-mega-menu';
	public const SWATCH_HANDLE   = 'lcw-swatches';
	public const GIFT_HANDLE     = 'lcw-gift-card';

	public static function register_hooks(): void {
		add_action( 'init', array( self::class, 'register' ) );
	}

	public static function register(): void {
		wp_register_style( self::CORE_HANDLE, LCW_URL . 'assets/css/core.css', array( Token_Output::FONTS_HANDLE ), self::ver( 'assets/css/core.css' ) );
		wp_register_style( self::SWATCH_HANDLE, LCW_URL . 'assets/css/swatches.css', array( self::CORE_HANDLE ), self::ver( 'assets/css/swatches.css' ) );
		wp_register_style( self::CARD_HANDLE, LCW_URL . 'assets/css/card.css', array( self::CORE_HANDLE, self::SWATCH_HANDLE ), self::ver( 'assets/css/card.css' ) );
		wp_register_style( self::GIFT_HANDLE, LCW_URL . 'assets/css/gift-card.css', array( self::CORE_HANDLE ), self::ver( 'assets/css/gift-card.css' ) );
		wp_register_script( self::CAROUSEL_HANDLE, LCW_URL . 'assets/js/carousel.js', array(), self::ver( 'assets/js/carousel.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_register_script( self::COPY_HANDLE, LCW_URL . 'assets/js/copy-code.js', array(), self::ver( 'assets/js/copy-code.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_register_script( self::TIMER_HANDLE, LCW_URL . 'assets/js/countdown.js', array(), self::ver( 'assets/js/countdown.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_register_script( self::MEGA_HANDLE, LCW_URL . 'assets/js/mega-menu.js', array(), self::ver( 'assets/js/mega-menu.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_register_script( self::SWATCH_HANDLE, LCW_URL . 'assets/js/swatches.js', array(), self::ver( 'assets/js/swatches.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_register_script( self::CART_HANDLE, LCW_URL . 'assets/js/card.js', array( 'jquery', 'wc-add-to-cart', self::SWATCH_HANDLE ), self::ver( 'assets/js/card.js' ), array( 'in_footer' => true ) );

		foreach ( glob( LCW_DIR . 'widgets/*', GLOB_ONLYDIR ) as $dir ) {
			$slug = basename( $dir );
			if ( is_readable( "$dir/style.css" ) ) {
				wp_register_style( self::widget_handle( $slug ), LCW_URL . "widgets/$slug/style.css", array( self::CORE_HANDLE ), self::ver( "widgets/$slug/style.css" ) );
			}
			if ( is_readable( "$dir/script.js" ) ) {
				wp_register_script( self::widget_handle( $slug ), LCW_URL . "widgets/$slug/script.js", array(), self::ver( "widgets/$slug/script.js" ), array( 'strategy' => 'defer', 'in_footer' => true ) );
			}
		}
	}

	public static function widget_handle( string $slug ): string {
		return 'lcw-w-' . $slug;
	}

	/** ?ver= of a plugin file: its mtime, so every deploy busts browser caches; plugin version if unreadable. */
	public static function ver( string $relative ): string {
		$file = LCW_DIR . $relative;
		return is_readable( $file ) ? (string) filemtime( $file ) : LCW_VERSION;
	}
}
