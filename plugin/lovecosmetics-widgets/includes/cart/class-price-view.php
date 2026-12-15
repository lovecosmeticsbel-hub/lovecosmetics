<?php
/**
 * Markup of a cart line's price in the look of the product cards (card.css): the sale badge, the
 * sale amount in the brand colour next to the struck regular amount, and «Выгода …» under it.
 * Shared by the cart page, the mini cart in the header and the checkout summary.
 */

namespace LoveCosmetics\Widgets\Cart;

defined( 'ABSPATH' ) || exit;

final class Price_View {

	/** Default wording; widgets pass their own from settings. */
	public const TEXTS = array(
		'save_text'  => 'Выгода',
		'sale_label' => 'Цена по акции:',
		'old_label'  => 'Старая цена:',
	);

	/** @param array $price Line_Price::for_item() */
	public static function badge( array $price, string $class = '' ): string {
		return $price['on_sale'] ? '<span class="lc-tag lc-tag--sale' . ( '' !== $class ? ' ' . esc_attr( $class ) : '' ) . '">−' . (int) $price['percent'] . '%</span>' : '';
	}

	/** Amounts of the whole line (or of one piece with $unit): sale + struck regular + saving; a plain amount without a sale. */
	public static function amount( array $price, array $texts = array(), bool $unit = false, bool $with_save = true ): string {
		$t       = $texts + self::TEXTS;
		$current = $unit ? $price['unit'] : $price['line'];
		if ( ! $price['on_sale'] ) {
			return '<p class="lc-card__price">' . wc_price( $current ) . '</p>';
		}
		$html = sprintf(
			'<p class="lc-card__price lc-card__price--sale"><span class="lc-visually-hidden">%1$s</span><span>%2$s</span><s><span class="lc-visually-hidden">%3$s</span>%4$s</s></p>',
			esc_html( $t['sale_label'] ),
			wc_price( $current ),
			esc_html( $t['old_label'] ),
			wc_price( $unit ? $price['unit_regular'] : $price['line_regular'] )
		);
		if ( $with_save ) {
			$html .= sprintf( '<p class="lc-card__save">%1$s <span>%2$s</span></p>', esc_html( $t['save_text'] ), wc_price( $unit ? $price['unit_regular'] - $price['unit'] : $price['save'] ) );
		}
		return $html;
	}
}
