<?php
/**
 * View data for the product buy box: variation attributes with their options, every visible
 * variation (price, discount, stock, image) for the script, and the variation chosen at load.
 * Everything comes from WooCommerce product objects; prices are formatted by WooCommerce.
 */

namespace LoveCosmetics\Widgets\Product;

use LoveCosmetics\Widgets\Components\Card_Data;
use LoveCosmetics\Widgets\Variations\Variation_Options;

defined( 'ABSPATH' ) || exit;

final class Buy_Data {

	/**
	 * @param array $texts in_stock, low_stock ({qty}), out_of_stock, backorder.
	 */
	public static function from( \WC_Product $product, array $texts ): array {
		$variable = $product instanceof \WC_Product_Variable;
		$raw      = $variable ? Variation_Options::variations( $product ) : array();
		$chosen   = $variable && $raw ? Variation_Options::selected( $product, $raw ) : null;
		$views    = array();
		$selected = null;
		foreach ( $raw as $variation ) {
			$view    = array_merge( self::view( $variation['product'], $texts ), array( 'attrs' => $variation['attrs'] ) );
			$views[] = $view;
			if ( $chosen && $chosen->get_id() === $view['id'] ) {
				$selected = $view;
			}
		}

		return array(
			'attributes' => $variable ? Variation_Options::attributes( $product, $raw ) : array(),
			'variations' => $views,
			'selected'   => $selected,
			'view'       => $selected ?? self::view( $product, $texts, $variable ),
		);
	}

	/** Price, discount, stock and cart state of a product or variation. */
	public static function view( \WC_Product $product, array $texts, bool $from = false ): array {
		$price = array_map( array( Card_Data::class, 'plain' ), Card_Data::price( $product, $from ) );
		$buy   = $product->is_purchasable() && $product->is_in_stock() && ! $product instanceof \WC_Product_Variable;
		$max   = $product->get_max_purchase_quantity();
		return array(
			'id'       => $product->get_id(),
			'price'    => $price,
			'discount' => Card_Data::discount( $product ),
			'stock'    => self::stock( $product, $texts ),
			'buyable'  => $buy,
			'max'      => $max > 0 ? $max : '',
			'image'    => self::image( $product ),
		);
	}

	/** @return array{text:string,state:string} */
	public static function stock( \WC_Product $product, array $texts ): array {
		if ( ! $product->is_in_stock() ) {
			return array( 'text' => $texts['out_of_stock'], 'state' => 'out' );
		}
		if ( $product->is_on_backorder() ) {
			return array( 'text' => $texts['backorder'], 'state' => 'low' );
		}
		$qty = $product->managing_stock() ? (int) $product->get_stock_quantity() : null;
		if ( null !== $qty && $qty <= (int) wc_get_low_stock_amount( $product ) && '' !== $texts['low_stock'] ) {
			return array( 'text' => str_replace( '{qty}', (string) $qty, $texts['low_stock'] ), 'state' => 'low' );
		}
		return array( 'text' => $texts['in_stock'], 'state' => 'in' );
	}

	/** Own image of a variation (null when it uses the parent's). */
	private static function image( \WC_Product $product ): ?array {
		$id = $product instanceof \WC_Product_Variation ? (int) $product->get_image_id( 'edit' ) : 0;
		if ( ! $id ) {
			return null;
		}
		$src = wp_get_attachment_image_src( $id, 'woocommerce_single' );
		return $src ? array( 'id' => $id, 'src' => $src[0], 'srcset' => (string) wp_get_attachment_image_srcset( $id, 'woocommerce_single' ) ) : null;
	}
}
