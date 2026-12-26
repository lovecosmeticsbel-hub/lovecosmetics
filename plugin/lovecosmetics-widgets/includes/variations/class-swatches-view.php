<?php
/**
 * Markup of one attribute's choice (model from Swatch_Group): a fieldset of native radios
 * drawn as color/image dots or text chips, or a native <select> (only when set in the admin).
 * Card chips sit in one row that scrolls sideways; page chips wrap. Native controls give the
 * radiogroup semantics, arrow keys and form submission without scripts; swatches.js only
 * updates the caption and announces the change.
 */

namespace LoveCosmetics\Widgets\Variations;

defined( 'ABSPATH' ) || exit;

final class Swatches_View {

	public static function render( array $group ): string {
		$card    = 'card' === $group['context'];
		$swatch  = Attribute_Display::SWATCH === $group['mode'];
		$classes = 'lc-sw lc-sw--' . $group['context'] . ' lc-sw--' . $group['mode'];
		$attrs   = ' data-lc-sw data-lc-sw-key="' . esc_attr( $group['key'] ) . '"';
		if ( $card ) {
			$attrs .= ' data-lc-variants="' . esc_attr( (string) wp_json_encode( $group['variants'], JSON_UNESCAPED_UNICODE ) ) . '"';
		}

		$html = '<fieldset class="' . esc_attr( $classes ) . '"' . $attrs . '>' . self::legend( $group, $card, $swatch );
		$html .= Attribute_Display::SELECT === $group['mode'] ? self::select( $group, $card ) : self::radios( $group, $card, $swatch );
		if ( $card && $swatch ) {
			$html .= '<p class="lc-sw__current" data-lc-sw-current>' . esc_html( $group['current'] ) . '</p>';
		}
		return $html . '</fieldset>';
	}

	private static function legend( array $group, bool $card, bool $swatch ): string {
		if ( $card ) {
			return '<legend class="lc-visually-hidden">' . esc_html( $group['label'] ) . '</legend>';
		}
		// Dots and chips name the chosen value next to the attribute: «Аромат: Crystal».
		$named = Attribute_Display::SELECT !== $group['mode'];
		$value = $named ? '<span class="lc-sw__value" data-lc-sw-current aria-live="polite">' . esc_html( $group['current'] ) . '</span>' : '';
		return '<legend class="lc-sw__legend">' . esc_html( $group['label'] ) . ( $named ? '<span class="lc-sw__sep">: </span>' : '' ) . $value . '</legend>';
	}

	private static function radios( array $group, bool $card, bool $swatch ): string {
		$options = $group['options'];
		$total   = count( $options );
		if ( $card && $swatch ) {
			$options = array_slice( $options, 0, Swatch_Group::CARD_DOTS );
		}
		// Card chips: one row scrolled sideways (swatches.js fades the edges that hide more chips).
		$scroll = $card && ! $swatch ? ' data-lc-sw-scroll' : '';
		$html   = '<div class="lc-sw__row"' . $scroll . '><div class="lc-sw__list">';
		foreach ( $options as $option ) {
			$html .= self::option( $group['name'], $option, $card, $swatch );
		}
		if ( $card && $swatch ) {
			$html .= self::more( $group, $total );
		}
		return $html . '</div></div>';
	}

	private static function option( string $name, array $option, bool $card, bool $swatch ): string {
		$own     = '' !== $option['image'] || '' !== $option['color'];
		// A value without a color: a text button on the page; a plain dot in a card's single row (its name is in the caption).
		$visual  = $swatch && ( $own || $card );
		$classes = 'lc-sw__opt' . ( $visual ? '' : ' lc-sw__opt--text' ) . ( $option['available'] ? '' : ' is-unavailable' );
		$label   = $option['label'] . ( $option['available'] ? '' : ' — ' . __( 'нет в наличии', 'lovecosmetics-widgets' ) );
		$input   = sprintf(
			'<input class="lc-sw__input" type="radio" name="%1$s" value="%2$s"%3$s%4$s>',
			esc_attr( $name ),
			esc_attr( $option['value'] ),
			checked( $option['checked'], true, false ),
			// In a card a sold-out variation cannot be added; on the page it can still be picked to see it is sold out.
			$card && ! $option['available'] ? ' disabled' : ''
		);
		$face = $visual
			? '<span class="lc-sw__dot' . ( $own ? '' : ' lc-sw__dot--none' ) . ( $own && '' === $option['image'] && '' !== ( $option['color_2'] ?? '' ) ? ' lc-sw__dot--two' : '' ) . '"' . ( $own ? ' style="' . esc_attr( self::dot_style( $option ) ) . '"' : '' ) . ' aria-hidden="true"></span><span class="lc-visually-hidden">' . esc_html( $label ) . '</span>'
			: '<span class="lc-sw__text"><span class="lc-sw__text-in">' . esc_html( $option['label'] ) . '</span></span>' . ( $option['available'] ? '' : '<span class="lc-visually-hidden"> — ' . esc_html__( 'нет в наличии', 'lovecosmetics-widgets' ) . '</span>' );
		// A card chip may be cut short; the full name shows on hover.
		$title = $card && ! $visual ? ' title="' . esc_attr( $option['label'] ) . '"' : '';
		return '<label class="' . esc_attr( $classes ) . '" data-lc-label="' . esc_attr( $label ) . '"' . $title . '>' . $input . $face . '</label>';
	}

	/** Color from sanitize_hex_color only; the image URL is escaped for CSS url(). */
	private static function dot_style( array $option ): string {
		if ( '' !== $option['image'] ) {
			// Characters that could end the CSS string are percent-encoded; the URL stays valid.
			$url = str_replace( array( "'", '"', '(', ')', '\\', ' ' ), array( '%27', '%22', '%28', '%29', '%5C', '%20' ), esc_url_raw( $option['image'] ) );
			return "background-image:url('" . $url . "')";
		}
		$hex   = sanitize_hex_color( $option['color'] );
		$hex_2 = sanitize_hex_color( $option['color_2'] ?? '' );
		return ( $hex ? '--lc-sw-color:' . $hex : '' ) . ( $hex && $hex_2 ? ';--lc-sw-color-2:' . $hex_2 : '' );
	}

	/**
	 * «+N» link to the product: one number per visible-dot count (5, 4, 3); CSS picks the one
	 * that matches the card's width, so nothing is measured in JS.
	 */
	private static function more( array $group, int $total ): string {
		if ( $total <= 3 ) {
			return '';
		}
		$data    = '';
		$classes = 'lc-sw__more';
		foreach ( array( 5, 4, 3 ) as $visible ) {
			if ( $total > $visible ) {
				$classes .= ' has-' . $visible;
				$data    .= ' data-n' . $visible . '="+' . ( $total - $visible ) . '"';
			}
		}
		$label = sprintf(
			/* translators: 1: number of values, 2: attribute name */
			__( 'Все варианты (%1$d, %2$s) — открыть товар', 'lovecosmetics-widgets' ),
			$total,
			mb_strtolower( $group['label'] )
		);
		return '<a class="' . esc_attr( $classes ) . '" href="' . esc_url( $group['more_url'] ) . '"' . $data . ' aria-label="' . esc_attr( $label ) . '"></a>';
	}

	private static function select( array $group, bool $card ): string {
		$html = '<select class="lc-sw__select" name="' . esc_attr( $group['name'] ) . '" aria-label="' . esc_attr( $group['label'] ) . '">';
		if ( '' === $group['current'] ) {
			$html .= '<option value="">' . esc_html__( 'Выберите', 'lovecosmetics-widgets' ) . '</option>';
		}
		foreach ( $group['options'] as $option ) {
			$text  = $option['label'] . ( $option['available'] ? '' : ' — ' . __( 'нет в наличии', 'lovecosmetics-widgets' ) );
			$html .= sprintf(
				'<option value="%1$s" data-lc-label="%2$s"%3$s%4$s>%5$s</option>',
				esc_attr( $option['value'] ),
				esc_attr( $option['label'] ),
				selected( $option['checked'], true, false ),
				$card && ! $option['available'] ? ' disabled' : '',
				esc_html( $text )
			);
		}
		return $html . '</select>';
	}
}
