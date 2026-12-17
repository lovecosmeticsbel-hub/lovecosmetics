<?php
/**
 * The front of a gift card drawn in HTML/CSS (assets/css/gift-card.css): crisp at any size and easy to
 * animate. Electronic certificate — wine card with soft circles; plastic card — dark wine with gold foil.
 * The kind and sum can be switched in the browser: data-kind on the root, [data-lc-gcard-sum] for the number.
 */

namespace LoveCosmetics\Widgets\Gift_Cards;

defined( 'ABSPATH' ) || exit;

final class Card_Face {

	/** Kind => caption on the card. */
	private const CAPTIONS = array(
		Catalog::ECERT => 'Подарочный сертификат',
		Catalog::CARD  => 'Подарочная карта',
	);

	private const MARK = '<svg class="lc-gcard__mark" viewBox="0 0 50 50" aria-hidden="true" focusable="false"><circle cx="25" cy="25" r="23.5" fill="none" stroke="currentColor" stroke-width="2"/><text x="25" y="31.5" text-anchor="middle" fill="currentColor" font-weight="600" font-style="italic" font-size="17" transform="skewX(-10) translate(5 0)">Lc</text></svg>';

	public static function html( string $kind, int $sum, string $extra_class = '' ): string {
		$kind     = isset( self::CAPTIONS[ $kind ] ) ? $kind : Catalog::ECERT;
		$captions = '';
		foreach ( self::CAPTIONS as $for => $caption ) {
			$captions .= sprintf( '<span class="lc-gcard__label" data-for="%1$s">%2$s</span>', esc_attr( $for ), esc_html( $caption ) );
		}
		return sprintf(
			'<div class="lc-gcard %1$s" data-kind="%2$s" aria-hidden="true"><span class="lc-gcard__glow"></span><span class="lc-gcard__c1"></span><span class="lc-gcard__c2"></span>'
			. '<span class="lc-gcard__logo">%3$s<span>lovecosmetics</span></span>%4$s'
			. '<span class="lc-gcard__sum"><b data-lc-gcard-sum>%5$d</b><i>Br</i></span></div>',
			esc_attr( trim( $extra_class ) ),
			esc_attr( $kind ),
			self::MARK,
			$captions,
			$sum
		);
	}
}
