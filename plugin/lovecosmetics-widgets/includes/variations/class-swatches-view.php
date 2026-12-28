<?php
/**
 * Markup of one attribute's choice (model from Swatch_Group): a fieldset of native radios
 * drawn as color/image dots or text chips, or a dropdown.
 * Page: dots and chips wrap; a plain <select> only when set in the admin.
 * Card: dots or chips in one row plus a dropdown for cards too narrow for them (container
 * queries in swatches.css show one of the two), or the dropdown alone.
 * The card dropdown is a native <select> laid over the drawn field, so it works without scripts
 * and opens the system list on touch; with a mouse or keyboard swatches.js opens its own list.
 */

namespace LoveCosmetics\Widgets\Variations;

use LoveCosmetics\Widgets\Components\Term_Query;

defined( 'ABSPATH' ) || exit;

final class Swatches_View {

	private const CHEVRON = '<svg class="lc-sw__chev" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9L12 15L18 9"/></svg>';

	public static function render( array $group ): string {
		$card    = 'card' === $group['context'];
		$swatch  = Attribute_Display::SWATCH === $group['mode'];
		$classes = 'lc-sw lc-sw--' . $group['context'] . ' lc-sw--' . $group['mode'];
		if ( $card && $group['fit'] && count( $group['options'] ) > 1 ) {
			$classes .= ' lc-sw--fit-' . $group['fit'];
		}
		$attrs   = ' data-lc-sw data-lc-sw-key="' . esc_attr( $group['key'] ) . '"';
		if ( $card ) {
			$attrs .= ' data-lc-variants="' . esc_attr( (string) wp_json_encode( $group['variants'], JSON_UNESCAPED_UNICODE ) ) . '"';
		}

		$html = '<fieldset class="' . esc_attr( $classes ) . '"' . $attrs . '>' . self::legend( $group, $card, $swatch );
		if ( ! $card ) {
			$html .= Attribute_Display::SELECT === $group['mode'] ? self::select( $group ) : self::radios( $group, false, $swatch );
			return $html . '</fieldset>';
		}
		// The wrapper is the query container: its width decides between the row and the dropdown.
		$html .= '<div class="lc-sw__fit">';
		if ( Attribute_Display::SELECT !== $group['mode'] ) {
			$html .= '<div class="lc-sw__pick">' . self::radios( $group, true, $swatch );
			$html .= $swatch ? '<p class="lc-sw__current" data-lc-sw-current>' . esc_html( $group['current'] ) . '</p>' : '';
			$html .= '</div>';
		}
		// A single value has nothing to choose from: a row that fits needs no second control.
		if ( Attribute_Display::SELECT === $group['mode'] || count( $group['options'] ) > 1 ) {
			$html .= self::field( $group );
		}
		return $html . '</div></fieldset>';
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
		$html = '<div class="lc-sw__row"><div class="lc-sw__list">';
		foreach ( $group['options'] as $option ) {
			$html .= self::option( $group['name'], $option, $card, $swatch );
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
		return '<label class="' . esc_attr( $classes ) . '" data-lc-label="' . esc_attr( $label ) . '">' . $input . $face . '</label>';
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

	/** Card dropdown: the drawn field (name, number of values, chosen value, chevron) under a transparent <select>. */
	private static function field( array $group ): string {
		$chosen = null;
		foreach ( $group['options'] as $option ) {
			$chosen = $option['checked'] ? $option : $chosen;
		}
		$free  = count( array_filter( $group['options'], static fn( $o ) => $o['available'] ) );
		$total = count( $group['options'] );
		$value = $chosen ? $chosen['label'] : ( $free ? __( 'Выберите', 'lovecosmetics-widgets' ) : __( 'Нет в наличии', 'lovecosmetics-widgets' ) );
		$count = Term_Query::count_label( $free ? $free : $total, array( 'вариант', 'варианта', 'вариантов' ) );
		[ $number, $word ] = explode( ' ', $count, 2 );
		$dots  = self::has_dots( $group['options'] );
		$face  = ( $dots ? self::dot( $chosen ) : '' )
			. '<span class="lc-sw__face"><span class="lc-sw__cap"><span class="lc-sw__name">' . esc_html( $group['name_short'] ) . '</span>'
			. '<span class="lc-sw__count">' . esc_html( $number ) . '<span class="lc-sw__count-word"> ' . esc_html( $word ) . '</span><span class="lc-sw__count-short"> ' . esc_html__( 'вар.', 'lovecosmetics-widgets' ) . '</span></span></span>'
			. '<span class="lc-sw__val" data-lc-sw-val>' . esc_html( $value ) . '</span></span>';

		if ( $total < 2 ) {
			return '<div class="lc-sw__field lc-sw__field--single"><div class="lc-sw__btn">' . $face . '</div></div>';
		}
		$label = $group['label'] . ', ' . $count;
		// Out of the way of screen readers and Tab until swatches.js puts it in place of the select.
		return '<div class="lc-sw__field" data-lc-sw-field><button type="button" class="lc-sw__btn" tabindex="-1" aria-hidden="true" aria-label="' . esc_attr( $label ) . '">'
			. $face . self::CHEVRON . '</button>' . self::card_select( $group, $label, null === $chosen, $value ) . '</div>';
	}

	private static function card_select( array $group, string $label, bool $empty, string $placeholder ): string {
		$html = '<select class="lc-sw__native" name="' . esc_attr( $group['name'] ) . '-list" autocomplete="off" aria-label="' . esc_attr( $label ) . '">';
		if ( $empty ) {
			$html .= '<option value="" disabled selected hidden>' . esc_html( $placeholder ) . '</option>';
		}
		foreach ( $group['options'] as $option ) {
			$style = self::has_dots( array( $option ) ) ? self::dot_style( $option ) : '';
			$html .= sprintf(
				'<option value="%1$s" data-lc-label="%2$s"%3$s%4$s%5$s>%6$s</option>',
				esc_attr( $option['value'] ),
				esc_attr( $option['label'] ),
				'' !== $style ? ' data-lc-dot="' . esc_attr( $style ) . '"' : '',
				selected( $option['checked'], true, false ),
				$option['available'] ? '' : ' disabled',
				esc_html( $option['label'] . ( $option['available'] ? '' : ' — ' . __( 'нет в наличии', 'lovecosmetics-widgets' ) ) )
			);
		}
		return $html . '</select>';
	}

	private static function has_dots( array $options ): bool {
		return (bool) array_filter( $options, static fn( $o ) => '' !== $o['image'] || '' !== $o['color'] );
	}

	/** Dot of the chosen value inside the field; swatches.js restyles it from data-lc-dot. */
	private static function dot( ?array $option ): string {
		$own   = $option && self::has_dots( array( $option ) );
		$style = $own ? self::dot_style( $option ) : '';
		return '<span class="lc-sw__dot' . ( $own ? '' : ' lc-sw__dot--none' ) . ( str_contains( $style, '--lc-sw-color-2' ) ? ' lc-sw__dot--two' : '' ) . '"'
			. ( $own ? ' style="' . esc_attr( $style ) . '"' : '' ) . ' data-lc-sw-dot aria-hidden="true"></span>';
	}

	/** Product page dropdown, only when set in the admin. A sold-out value can be picked to see that it is sold out. */
	private static function select( array $group ): string {
		$html = '<select class="lc-sw__select" name="' . esc_attr( $group['name'] ) . '" aria-label="' . esc_attr( $group['label'] ) . '">';
		if ( '' === $group['current'] ) {
			$html .= '<option value="">' . esc_html__( 'Выберите', 'lovecosmetics-widgets' ) . '</option>';
		}
		foreach ( $group['options'] as $option ) {
			$text  = $option['label'] . ( $option['available'] ? '' : ' — ' . __( 'нет в наличии', 'lovecosmetics-widgets' ) );
			$html .= sprintf(
				'<option value="%1$s" data-lc-label="%2$s"%3$s>%4$s</option>',
				esc_attr( $option['value'] ),
				esc_attr( $option['label'] ),
				selected( $option['checked'], true, false ),
				esc_html( $text )
			);
		}
		return $html . '</select>';
	}
}
