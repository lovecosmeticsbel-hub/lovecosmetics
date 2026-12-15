<?php
/**
 * Prints the token variables (inline on the core stylesheet) and registers the font stylesheet.
 */

namespace LoveCosmetics\Widgets\Design_System;

use LoveCosmetics\Widgets\Assets;

defined( 'ABSPATH' ) || exit;

final class Token_Output {

	public const FONTS_HANDLE = 'lcw-fonts';

	public static function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'attach' ), 20 );
		add_action( 'elementor/editor/after_enqueue_styles', array( self::class, 'attach' ) );
		add_action( 'elementor/preview/enqueue_styles', array( self::class, 'attach' ) );
	}

	public static function attach(): void {
		$values = Token_Schema::values();
		wp_add_inline_style( Assets::CORE_HANDLE, Token_Css::build( Token_Schema::fields(), $values ) );

		if ( 'yes' === ( $values['load_fonts'] ?? 'yes' ) ) {
			wp_register_style( self::FONTS_HANDLE, self::fonts_url( $values ), array(), null );
		} else {
			wp_register_style( self::FONTS_HANDLE, false, array(), null );
		}
	}

	/** Google Fonts stylesheet of the token fonts (also linked from the store emails). */
	public static function fonts_url( array $values ): string {
		$families = array();
		foreach ( array( 'font_heading', 'font_body', 'font_button', 'font_accent' ) as $key ) {
			$families[ $values[ $key ] ] = true;
		}
		$query = array();
		foreach ( array_keys( $families ) as $family ) {
			$query[] = 'family=' . rawurlencode( $family ) . ':wght@400;500;600;700';
		}
		return 'https://fonts.googleapis.com/css2?' . implode( '&', $query ) . '&display=swap';
	}
}
