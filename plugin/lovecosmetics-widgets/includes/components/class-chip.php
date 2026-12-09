<?php
/**
 * Small label chip ("Акция дня", "Korean skincare") with an optional brand icon from
 * assets/img/chips/ — the store's own drawn marks instead of emoji.
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Chip {

	/** Icon key => editor label. The file is assets/img/chips/<key>.webp. */
	private const ICONS = array(
		'deal'  => 'Песочные часы (акция, время)',
		'korea' => 'Цветок мугунхва (Корея)',
		'glow'  => 'Капля с блеском (уход, новинка)',
	);

	/** Options for an Elementor SELECT control. */
	public static function options(): array {
		return array( '' => esc_html__( 'Без значка', 'lovecosmetics-widgets' ) ) + array_map( 'esc_html', self::ICONS );
	}

	public static function render( string $text, string $icon, string $class = '' ): string {
		if ( '' === trim( $text ) ) {
			return '';
		}
		$img = isset( self::ICONS[ $icon ] )
			? sprintf( '<img class="lc-chip__ico" src="%s" alt="" width="22" height="22" loading="eager" decoding="async">', esc_url( LCW_URL . 'assets/img/chips/' . $icon . '.webp' ) )
			: '';
		return sprintf( '<span class="%1$s">%2$s%3$s</span>', esc_attr( trim( 'lc-chip ' . $class ) ), $img, esc_html( $text ) );
	}
}
