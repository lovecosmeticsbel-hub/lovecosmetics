<?php
/**
 * The store look in emails, taken from the design system tokens (LoveCosmetics → Дизайн-система):
 * colours, fonts with fallbacks mail clients have, radii, and the logo. Nothing is invented here:
 * a token changed in the settings changes the emails too.
 */

namespace LoveCosmetics\Widgets\Emails;

use LoveCosmetics\Widgets\Design_System\Token_Output;
use LoveCosmetics\Widgets\Design_System\Token_Schema;

defined( 'ABSPATH' ) || exit;

final class Brand {

	/** Email colour role => design token key. */
	private const COLORS = array(
		'primary'      => 'primary',
		'accent'       => 'accent',
		'page'         => 'background',
		'surface'      => 'surface',
		'soft'         => 'surface_soft',
		'heading'      => 'heading',
		'text'         => 'text',
		'muted'        => 'text_muted',
		'border'       => 'border',
		'border_dark'  => 'border_strong',
		'success'      => 'success',
		'error'        => 'error',
		'btn_bg'       => 'btn_bg',
		'btn_text'     => 'btn_text',
		'btn2_bg'      => 'btn2_bg',
		'btn2_text'    => 'btn2_text',
	);

	/** Fonts every mail client has, after the brand font (Gmail and Outlook do not load web fonts). */
	private const FALLBACK_BODY    = "'Helvetica Neue', Helvetica, Arial, sans-serif";
	private const FALLBACK_HEADING = "'Trebuchet MS', 'Helvetica Neue', Helvetica, Arial, sans-serif";

	private static ?array $tokens = null;

	private static function tokens(): array {
		if ( null === self::$tokens ) {
			self::$tokens = Token_Schema::values();
		}
		return self::$tokens;
	}

	/** @return array<string, string> role => #hex */
	public static function colors(): array {
		$defaults = Token_Schema::fields();
		$out      = array();
		foreach ( self::COLORS as $role => $key ) {
			$value        = sanitize_hex_color( (string) ( self::tokens()[ $key ] ?? '' ) );
			$out[ $role ] = $value ? $value : (string) $defaults[ $key ]['default'];
		}
		return $out;
	}

	public static function font_body(): string {
		return self::stack( 'font_body', self::FALLBACK_BODY );
	}

	public static function font_heading(): string {
		return self::stack( 'font_heading', self::FALLBACK_HEADING );
	}

	/** Pixel radius of a design token (cards, buttons); Outlook ignores radii and shows square corners. */
	public static function radius( string $key ): int {
		return max( 0, min( 999, (int) ( self::tokens()[ $key ] ?? 0 ) ) );
	}

	/** Web font stylesheet for clients that load it (Apple Mail, iOS); '' when fonts are loaded elsewhere. */
	public static function fonts_url(): string {
		return 'yes' === ( self::tokens()['load_fonts'] ?? 'yes' ) ? Token_Output::fonts_url( self::tokens() ) : '';
	}

	/**
	 * Logo picture URL: the image set in WooCommerce → Настройки → Email, else the site logo;
	 * '' — the header shows the store name as a word mark (SVG is not shown by Gmail).
	 */
	public static function logo_url(): string {
		$url = (string) get_option( 'woocommerce_email_header_image', '' );
		if ( '' === $url && has_custom_logo() ) {
			$url = (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' );
		}
		return $url;
	}

	public static function name(): string {
		return wp_specialchars_decode( get_bloginfo( 'name', 'display' ), ENT_QUOTES );
	}

	private static function stack( string $key, string $fallback ): string {
		$font = preg_replace( '/[^\p{L}\p{N} \-]/u', '', (string) ( self::tokens()[ $key ] ?? '' ) );
		return '' !== trim( (string) $font ) ? "'" . trim( (string) $font ) . "', " . $fallback : $fallback;
	}
}
