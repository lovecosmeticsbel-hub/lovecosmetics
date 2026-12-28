<?php
/**
 * Maps a WC_Product to the product card view model. All prices, discounts and stock
 * come from WooCommerce — the card never stores its own copies.
 */

namespace LoveCosmetics\Widgets\Components;

use LoveCosmetics\Widgets\Variations\Swatch_Group;
use LoveCosmetics\Widgets\Variations\Variation_Options;

defined( 'ABSPATH' ) || exit;

final class Card_Data {

	/**
	 * @param array $opts new_days, subtitle (none|short|attribute), subtitle_attr, image_size
	 */
	public static function from_product( \WC_Product $product, array $opts ): array {
		$size     = $opts['image_size'] ?? 'woocommerce_thumbnail';
		$choice   = self::choice( $product );
		$selected = $choice['selected'] ?? null;
		$priced   = $selected ?? $product;

		return array(
			'id'           => $product->get_id(),
			'type'         => $product->get_type(),
			'name'         => $product->get_name(),
			'url'          => $product->get_permalink(),
			'image'        => self::image( $product, $size, true ),
			'image_hover'  => self::hover_image( $product, $size ),
			'brand'        => self::first_term( $product->get_id(), 'product_brand' ),
			'category'     => self::deepest_category( $product->get_id() ),
			'subtitle'     => self::subtitle( $product, $opts ),
			'price'        => self::price( $priced, null !== $selected ? false : $product->is_type( 'variable' ) ),
			'discount'     => self::discount( $priced ),
			'is_new'       => self::is_new( $product, (int) ( $opts['new_days'] ?? 30 ) ),
			'is_featured'  => $product->is_featured(),
			'rating'       => (float) $product->get_average_rating(),
			'review_count' => (int) $product->get_review_count(),
			'in_stock'     => $product->is_in_stock(),
			'stock_text'   => wp_strip_all_tags( wc_get_stock_html( $product ) ),
			'variants'     => $choice ? Swatch_Group::card( $product, $choice['attribute'], $choice['variations'], $selected, $size ) : null,
			'cart'         => self::cart( $product, $selected ),
		);
	}

	private static function image( \WC_Product $product, string $size, bool $primary ): string {
		$id = $product->get_image_id();
		if ( ! $id ) {
			return wc_placeholder_img( $size, array( 'class' => 'lc-card__img' ) );
		}
		return wp_get_attachment_image(
			$id,
			$size,
			false,
			array(
				'class'    => 'lc-card__img',
				'alt'      => $product->get_name(),
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
	}

	private static function hover_image( \WC_Product $product, string $size ): string {
		$gallery = $product->get_gallery_image_ids();
		if ( ! $gallery ) {
			return '';
		}
		return wp_get_attachment_image(
			(int) $gallery[0],
			$size,
			false,
			array(
				'class'       => 'lc-card__img lc-card__img--hover',
				'alt'         => '',
				'aria-hidden' => 'true',
				'loading'     => 'lazy',
				'decoding'    => 'async',
			)
		);
	}

	private static function first_term( int $product_id, string $taxonomy ): ?array {
		$terms = get_the_terms( $product_id, $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}
		return array( 'name' => $terms[0]->name, 'url' => get_term_link( $terms[0] ) );
	}

	/** The most specific category (deepest in the tree) reads best on a card. */
	private static function deepest_category( int $product_id ): ?array {
		$terms = get_the_terms( $product_id, 'product_cat' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}
		usort( $terms, static fn( $a, $b ) => count( get_ancestors( $b->term_id, 'product_cat' ) ) <=> count( get_ancestors( $a->term_id, 'product_cat' ) ) );
		return array( 'name' => $terms[0]->name, 'url' => get_term_link( $terms[0] ) );
	}

	private static function subtitle( \WC_Product $product, array $opts ): string {
		$source = $opts['subtitle'] ?? 'none';
		if ( 'short' === $source ) {
			return wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), 12 );
		}
		if ( 'attribute' === $source && ! empty( $opts['subtitle_attr'] ) ) {
			return wp_strip_all_tags( $product->get_attribute( $opts['subtitle_attr'] ) ?: \LoveCosmetics\Widgets\Product\Product_Specs::value( $product, array( $opts['subtitle_attr'] ) ) );
		}
		return '';
	}

	/** Formatted price HTML → plain text (for client-side swaps via textContent). */
	public static function plain( $value ) {
		return is_string( $value ) ? trim( html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES, 'UTF-8' ) ) : $value;
	}

	/** Price view: current/regular formatted by WooCommerce; "from" for unresolved variable products. */
	public static function price( \WC_Product $product, bool $from ): array {
		$current = (float) wc_get_price_to_display( $product );
		$regular = (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) );
		if ( $from && $product instanceof \WC_Product_Variable ) {
			$current = (float) $product->get_variation_price( 'min', true );
			$regular = (float) $product->get_variation_regular_price( 'min', true );
		}
		$on_sale = $regular > $current && $current > 0;
		return array(
			'from'    => $from,
			'current' => $current > 0 ? wc_price( $current ) : '',
			'regular' => $on_sale ? wc_price( $regular ) : '',
			'save'    => $on_sale ? wc_price( $regular - $current ) : '',
		);
	}

	/**
	 * Discount in percent. A variation: its own. A variable product: the largest across its
	 * variations (used only when the card does not pick a variation itself).
	 */
	public static function discount( \WC_Product $product ): int {
		if ( ! $product->is_on_sale() ) {
			return 0;
		}
		$pairs = array();
		if ( $product instanceof \WC_Product_Variable ) {
			$prices = $product->get_variation_prices( true );
			foreach ( $prices['regular_price'] as $vid => $regular ) {
				$pairs[] = array( (float) $regular, (float) $prices['price'][ $vid ] );
			}
		} else {
			$pairs[] = array( (float) $product->get_regular_price(), (float) $product->get_price() );
		}
		$max = 0;
		foreach ( $pairs as [ $regular, $price ] ) {
			$max = max( $max, Sale::percent( $regular, $price ) );
		}
		return $max;
	}

	private static function is_new( \WC_Product $product, int $days ): bool {
		$created = $product->get_date_created();
		return $days > 0 && $created && $created->getTimestamp() > time() - $days * DAY_IN_SECONDS;
	}

	/**
	 * Variation choice on the card: only for products that vary by exactly one attribute and
	 * have no "any value" variation (those go to the product page). The chosen variation is
	 * the default one when it can be bought, else the first in stock.
	 *
	 * @return array{attribute:array,variations:array,selected:?\WC_Product_Variation}|null
	 */
	private static function choice( \WC_Product $product ): ?array {
		if ( ! $product instanceof \WC_Product_Variable || 1 !== count( $product->get_variation_attributes() ) ) {
			return null;
		}
		$variations = Variation_Options::variations( $product );
		if ( ! $variations || Variation_Options::has_any_value( $variations ) ) {
			return null;
		}
		return array(
			'attribute'  => Variation_Options::attributes( $product, $variations )[0],
			'variations' => $variations,
			'selected'   => Variation_Options::selected( $product, $variations ),
		);
	}

	/** Add-to-cart view: native WooCommerce AJAX when possible, otherwise a link to the product. */
	private static function cart( \WC_Product $product, ?\WC_Product_Variation $selected ): array {
		$target = $selected ?? $product;
		// Variation ids are accepted by WC_AJAX::add_to_cart, which resolves parent and attributes itself.
		$ajax = $target->is_purchasable() && $target->is_in_stock()
			&& ( null !== $selected || ( $product->is_type( 'simple' ) && $product->supports( 'ajax_add_to_cart' ) ) );

		return array(
			'ajax'       => $ajax,
			'product_id' => $target->get_id(),
			'url'        => $ajax ? $target->add_to_cart_url() : $product->get_permalink(),
			'mode'       => $product->is_in_stock() ? ( $ajax ? 'add' : 'choose' ) : 'notify',
		);
	}
}
