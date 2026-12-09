<?php
/**
 * Prints the site parts: the header right after <body> (wp_body_open), the footer before the
 * footer scripts (wp_footer), and hides the theme's own header and footer by CSS selector.
 * A theme without wp_body_open gets the header from wp_footer, moved to the top of the page
 * by a one-line script.
 */

namespace LoveCosmetics\Widgets\Site_Parts;

use LoveCosmetics\Widgets\Assets;

defined( 'ABSPATH' ) || exit;

final class Output {

	private const HIDE_HANDLE = 'lcw-hide-theme-parts';

	/** @var array<string,bool> Parts already printed on this request. */
	private static array $printed = array();

	public static function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 20 );
		add_action( 'wp_body_open', array( self::class, 'print_top' ), 1 );
		add_action( 'wp_footer', array( self::class, 'print_bottom' ), 1 );
	}

	public static function html( Part $part ): string {
		if ( ! Visibility::enabled( $part ) ) {
			return '';
		}
		$content = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( Settings::get( $part )['template'] );
		return '' !== trim( (string) $content ) ? '<div class="' . esc_attr( $part->wrapper() ) . '">' . $content . '</div>' : '';
	}

	public static function hide_css( Part $part ): string {
		$selector = Settings::get( $part )['selector'];
		return '' !== $selector ? $selector . '{display:none!important}' : '';
	}

	/**
	 * Styles in <head>, so the parts are styled from the first paint. The theme elements are
	 * hidden on every page while a part is on, also where the part is a widget of the page.
	 */
	public static function enqueue(): void {
		if ( ! Visibility::front() ) {
			return;
		}
		$css     = '';
		$current = array();
		foreach ( Parts::all() as $part ) {
			if ( Visibility::enabled( $part ) ) {
				$css .= self::hide_css( $part );
			}
			if ( Visibility::current( $part ) ) {
				$current[] = $part;
			}
		}
		if ( '' !== $css ) {
			wp_register_style( self::HIDE_HANDLE, false, array(), LCW_VERSION );
			wp_enqueue_style( self::HIDE_HANDLE );
			wp_add_inline_style( self::HIDE_HANDLE, $css );
		}
		if ( $current ) {
			\Elementor\Plugin::$instance->frontend->enqueue_styles();
		}
		foreach ( $current as $part ) {
			( new \Elementor\Core\Files\CSS\Post( Settings::get( $part )['template'] ) )->enqueue();
			wp_enqueue_style( Assets::widget_handle( $part->style ) );
			if ( wp_script_is( Assets::widget_handle( $part->style ), 'registered' ) ) {
				wp_enqueue_script( Assets::widget_handle( $part->style ) );
			}
		}
	}

	public static function print_top(): void {
		foreach ( self::parts_at( Part::TOP ) as $part ) {
			self::print_part( $part );
		}
	}

	/** Footer parts, then top parts the theme did not print (no wp_body_open), moved up by script. */
	public static function print_bottom(): void {
		foreach ( self::parts_at( Part::BOTTOM ) as $part ) {
			self::print_part( $part );
		}
		foreach ( self::parts_at( Part::TOP ) as $part ) {
			if ( empty( self::$printed[ $part->key ] ) && Visibility::current( $part ) ) {
				$id = $part->wrapper() . '-fallback';
				echo '<div id="' . esc_attr( $id ) . '">';
				self::print_part( $part );
				echo '</div><script>(function(w){var h=w&&w.firstElementChild;if(h){document.body.prepend(h);w.remove();}})(document.getElementById(' . wp_json_encode( $id ) . '));</script>';
			}
		}
	}

	private static function print_part( Part $part ): void {
		if ( ! empty( self::$printed[ $part->key ] ) || ! Visibility::current( $part ) ) {
			return;
		}
		self::$printed[ $part->key ] = true;
		echo self::html( $part ); // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor output.
	}

	/** @return Part[] */
	private static function parts_at( string $position ): array {
		return array_filter( Parts::all(), static fn( Part $part ) => $position === $part->position );
	}
}
