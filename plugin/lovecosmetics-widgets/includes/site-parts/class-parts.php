<?php
/**
 * The site-wide parts the plugin can print on every page: one line per part.
 */

namespace LoveCosmetics\Widgets\Site_Parts;

defined( 'ABSPATH' ) || exit;

final class Parts {

	/** @var array<string,Part>|null */
	private static ?array $parts = null;

	/** @return array<string,Part> */
	public static function all(): array {
		if ( null === self::$parts ) {
			self::$parts = array(
				'header' => new Part( 'header', 'lcw_site_header', 'lc-header', 'header', Part::TOP, '#qodef-top-area, #qodef-page-header, #qodef-page-mobile-header, #site-header, #masthead', __( 'Шапка', 'lovecosmetics-widgets' ) ),
				'footer' => new Part( 'footer', 'lcw_site_footer', 'lc-footer', 'footer', Part::BOTTOM, '#qodef-page-footer, #site-footer, #colophon', __( 'Подвал', 'lovecosmetics-widgets' ) ),
			);
		}
		return self::$parts;
	}

	public static function get( string $key ): ?Part {
		return self::all()[ $key ] ?? null;
	}
}
