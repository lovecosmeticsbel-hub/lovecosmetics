<?php
/**
 * Inline SVG icon set from the design (24×24, stroke icons).
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Icons {

	private const PATHS = array(
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'heart'    => '<path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/>',
		'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'bag'      => '<path d="M5 8h14l-1 13H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'arrow-l'  => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		'arrow-ur' => '<path d="M7 17 17 7M8 7h9v9"/>',
		'truck'    => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
		'gift'     => '<rect x="3" y="8" width="18" height="13" rx="2"/><path d="M12 8v13M3 12h18M12 8S10 3 7.5 4 9 8 12 8zm0 0s2-5 4.5-4S15 8 12 8z"/>',
		'shield'   => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
		'leaf'     => '<path d="M5 19C5 9 11 4 20 4c0 9-5 15-15 15z"/><path d="M5 19 14 10"/>',
		'chat'     => '<path d="M4 5h16v11H8l-4 4z"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'drop'     => '<path d="M12 3s6 7 6 11a6 6 0 0 1-12 0c0-4 6-11 6-11z"/>',
		'bell'     => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
		'check'    => '<path d="m5 12 5 5 9-10"/>',
		'eye'      => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'star'     => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h10"/>',
		'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'lock'     => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
		'card'     => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/>',
		'trash'    => '<path d="M5 7h14M10 7V5h4v2M7 7l1 13h8l1-13"/>',
		'box'      => '<path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
		'home'     => '<path d="M4 11 12 4l8 7v9H4z"/><path d="M10 20v-5h4v5"/>',
		'orders'   => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
		'logout'   => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
		'pin'      => '<path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'instagram'=> '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r=".6" fill="currentColor"/>',
		'telegram' => '<path d="M21 4 3 11.2l6.2 2.3L18 7.5l-6.8 7.3 6.3 5.2z"/><path d="m9.2 13.5.6 5.5 2.4-3.3"/>',
		'tiktok'   => '<path d="M14 3.5v11.2a3.8 3.8 0 1 1-3.8-3.8"/><path d="M14 3.5c.4 2.6 2.3 4.6 5 4.9"/>',
		'vk'       => '<path d="M3.5 7.5c.4 5.6 3.4 9 8.3 9h.7v-3.1c1.9.2 3.2 1.6 3.8 3.1h2.9c-.8-2.6-2.7-4.2-4-4.8 1.3-.8 2.9-2.5 3.3-4.2h-2.7c-.6 1.8-2 3.4-3.3 3.6V7.5H9.8v6.3C8.2 13.4 6.3 11.3 6.2 7.5z"/>',
		'viber'    => '<path d="M12 3.5c-5 0-8 2.3-8 7.3 0 3 1 4.8 3 5.9V20l3-2.4c.6.1 1.3.1 2 .1 5 0 8-2.3 8-7.2s-3-7-8-7z"/><path d="M9.5 8.3c.3 2.6 2.4 4.9 5.2 5.4l1-1.1-1.5-1-.8.6c-1-.5-1.7-1.3-2.1-2.3l.7-.7-.9-1.6z"/>',
	);

	/** Line illustrations from the design (200×200), e.g. ingredient cards. */
	private const ILLUSTRATIONS = array(
		'peach' => '<path d="M100 50c40-8 70 25 66 68-4 42-38 64-66 64s-62-22-66-64c-4-43 26-76 66-68z"/><path d="M100 50c-4 30-2 90 0 132"/><path d="M100 50c4-18 18-30 40-30-6 18-20 28-40 30z"/><path d="M60 90c-4 14-2 30 6 42"/>',
		'rice'  => '<path d="M100 180V60"/><path d="M100 70c-20-10-26-30-20-48 18 6 26 26 20 48z"/><path d="M100 100c-22-6-32-24-28-44 18 4 30 22 28 44z"/><path d="M100 130c-22-4-34-20-32-40 18 2 32 18 32 40z"/><path d="M100 85c20-8 26-28 22-46-18 6-26 24-22 46z"/><path d="M100 115c22-6 32-24 28-44-18 4-30 22-28 44z"/><path d="M100 145c22-4 34-20 32-40-18 2-32 18-32 40z"/>',
	);

	public static function svg( string $name, string $class = 'lc-ico' ): string {
		$sources = array(
			'24'  => self::PATHS[ $name ] ?? '',
			'200' => self::ILLUSTRATIONS[ $name ] ?? '',
		);
		foreach ( $sources as $size => $path ) {
			if ( '' !== $path ) {
				return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 ' . $size . ' ' . $size . '" aria-hidden="true" focusable="false">' . $path . '</svg>';
			}
		}
		return '';
	}

	/** Options for an Elementor SELECT control (icons, then illustrations). */
	public static function options( bool $with_illustrations = false ): array {
		$keys = array_keys( $with_illustrations ? self::PATHS + self::ILLUSTRATIONS : self::PATHS );
		return array_combine( $keys, $keys );
	}
}
