<?php
/**
 * View data for the product buy box: variation attributes with their options, every visible
 * variation (price, discount, stock, image) for the script, and the variation chosen at load.
 * Everything comes from WooCommerce product objects; prices are formatted by WooCommerce.
 */

namespace LoveCosmetics\Widgets\Product;

use LoveCosmetics\Widgets\Components\Card_Data;

defined( 'ABSPATH' ) || exit;

final class Buy_Data {

	/**
	 * @param array $texts in_stock, low_stock ({qty}), out_of_stock, backorder.
	 */
	public static function from( \WC_Product $product, array $texts ): array {
		$variations = $product instanceof \WC_Product_Variable ? self::variations( $product, $texts ) : array();
		$selected   = self::selected( $product, $variations );
		$target     = $selected ? wc_get_product( $selected['id'] ) : $product;

		return array(
			'attributes' => $product instanceof \WC_Product_Variable ? self::attributes( $product, $variations ) : array(),
			'variations' => $variations,
			'selected'   => $selected,
			'view'       => $selected ?? self::view( $target instanceof \WC_Product ? $target : $product, $texts, $product instanceof \WC_Product_Variable && ! $selected ),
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

	/** Variation attributes: name, label and the options that exist among visible variations. */
	private static function attributes( \WC_Product_Variable $product, array $variations ): array {
		$out = array();
		foreach ( $product->get_variation_attributes() as $name => $values ) {
			$key     = 'attribute_' . sanitize_title( $name );
			$used    = array_unique( array_column( array_column( $variations, 'attrs' ), $key ) );
			$options = array();
			foreach ( self::ordered_values( $product, $name, $values ) as $value => $label ) {
				// '' in a variation means "any value": then every option is valid.
				if ( in_array( '', $used, true ) || in_array( (string) $value, array_map( 'strval', $used ), true ) ) {
					$options[] = array( 'value' => (string) $value, 'label' => $label );
				}
			}
			$out[] = array( 'key' => $key, 'label' => wc_attribute_label( $name, $product ), 'options' => $options );
		}
		return $out;
	}

	/** Attribute values in the store's term order, with display names. */
	private static function ordered_values( \WC_Product $product, string $name, array $values ): array {
		if ( taxonomy_exists( $name ) ) {
			$terms = wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'all' ) );
			$out   = array();
			foreach ( $terms as $term ) {
				if ( in_array( $term->slug, $values, true ) ) {
					$out[ $term->slug ] = $term->name;
				}
			}
			return $out;
		}
		return array_combine( $values, $values );
	}

	private static function variations( \WC_Product_Variable $product, array $texts ): array {
		$out = array();
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation instanceof \WC_Product_Variation || ! $variation->variation_is_visible() ) {
				continue;
			}
			$out[] = array_merge( self::view( $variation, $texts ), array( 'attrs' => $variation->get_variation_attributes() ) );
		}
		return $out;
	}

	/** Default attributes of the product, else the first variation in stock, else none. */
	private static function selected( \WC_Product $product, array $variations ): ?array {
		if ( ! $variations ) {
			return null;
		}
		$defaults = array();
		foreach ( $product->get_default_attributes() as $name => $value ) {
			$defaults[ 'attribute_' . sanitize_title( $name ) ] = (string) $value;
		}
		foreach ( $variations as $variation ) {
			if ( $defaults && ! array_diff_assoc( $defaults, array_filter( $variation['attrs'] ) + $defaults ) ) {
				return $variation;
			}
		}
		foreach ( $variations as $variation ) {
			if ( $variation['buyable'] ) {
				return $variation;
			}
		}
		return null;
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
