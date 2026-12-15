<?php
/**
 * Variation data of a variable product, shared by the product card and the product page:
 * visible variations, the variation attributes with only the values those variations use
 * (in the store's term order), and the variation chosen at load. Everything is read from
 * WooCommerce; nothing is stored here.
 */

namespace LoveCosmetics\Widgets\Variations;

defined( 'ABSPATH' ) || exit;

final class Variation_Options {

	/**
	 * Visible variations with their attributes ('' = "any value").
	 *
	 * @return array<int, array{product:\WC_Product_Variation, attrs:array<string,string>}>
	 */
	public static function variations( \WC_Product_Variable $product ): array {
		$out = array();
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( $variation instanceof \WC_Product_Variation && $variation->variation_is_visible() ) {
				$out[] = array( 'product' => $variation, 'attrs' => array_map( 'strval', $variation->get_variation_attributes() ) );
			}
		}
		return $out;
	}

	/**
	 * Variation attributes: form key (attribute_pa_x), taxonomy ('' for a local attribute),
	 * label and the values that exist among the given variations.
	 */
	public static function attributes( \WC_Product_Variable $product, array $variations ): array {
		$out = array();
		foreach ( $product->get_variation_attributes() as $name => $values ) {
			$key      = 'attribute_' . sanitize_title( $name );
			$used     = array_unique( array_column( array_column( $variations, 'attrs' ), $key ) );
			$any      = in_array( '', $used, true );
			$taxonomy = taxonomy_exists( $name ) ? (string) $name : '';
			$options  = array();
			foreach ( self::ordered_values( $product, $name, $values ) as $value => $term ) {
				// '' in a variation means "any value": then every value is valid.
				if ( $any || in_array( (string) $value, $used, true ) ) {
					$options[] = array( 'value' => (string) $value, 'label' => $term['label'], 'term_id' => $term['id'] );
				}
			}
			$out[] = array(
				'key'      => $key,
				'taxonomy' => $taxonomy,
				'label'    => wc_attribute_label( $name, $product ),
				'options'  => $options,
			);
		}
		return $out;
	}

	/** Some visible variation accepts any value of an attribute. */
	public static function has_any_value( array $variations ): bool {
		foreach ( $variations as $variation ) {
			if ( in_array( '', $variation['attrs'], true ) ) {
				return true;
			}
		}
		return false;
	}

	public static function is_buyable( \WC_Product $product ): bool {
		return $product->is_purchasable() && $product->is_in_stock();
	}

	/**
	 * Variation shown at load: the product's default attributes when that one can be bought,
	 * else the first one in stock, else the default even if sold out, else none.
	 */
	public static function selected( \WC_Product_Variable $product, array $variations ): ?\WC_Product_Variation {
		$defaults = array();
		foreach ( $product->get_default_attributes() as $name => $value ) {
			$defaults[ 'attribute_' . sanitize_title( $name ) ] = (string) $value;
		}
		$default = null;
		if ( $defaults ) {
			foreach ( $variations as $variation ) {
				if ( ! array_diff_assoc( $defaults, array_filter( $variation['attrs'] ) + $defaults ) ) {
					$default = $variation['product'];
					break;
				}
			}
		}
		if ( $default && self::is_buyable( $default ) ) {
			return $default;
		}
		foreach ( $variations as $variation ) {
			if ( self::is_buyable( $variation['product'] ) ) {
				return $variation['product'];
			}
		}
		return $default;
	}

	/**
	 * Attribute values in the store's term order: value => [label, term id (0 for local attributes)].
	 */
	private static function ordered_values( \WC_Product $product, string $name, array $values ): array {
		$out = array();
		if ( taxonomy_exists( $name ) ) {
			foreach ( wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'all' ) ) as $term ) {
				if ( in_array( $term->slug, $values, true ) ) {
					$out[ $term->slug ] = array( 'label' => $term->name, 'id' => (int) $term->term_id );
				}
			}
			return $out;
		}
		foreach ( $values as $value ) {
			$out[ $value ] = array( 'label' => (string) $value, 'id' => 0 );
		}
		return $out;
	}
}
