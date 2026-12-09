<?php
/**
 * Specification rows of a product: brand, then its visible attributes (variation attributes
 * list every option), in the order set in the product. Values are plain text.
 */

namespace LoveCosmetics\Widgets\Product;

defined( 'ABSPATH' ) || exit;

final class Product_Specs {

	/** @return array<int, array{0:string,1:string}> [label, value] pairs. */
	public static function rows( \WC_Product $product, string $brand_label = '' ): array {
		$rows = array();
		if ( '' !== $brand_label ) {
			$brands = get_the_terms( $product->get_id(), 'product_brand' );
			if ( $brands && ! is_wp_error( $brands ) ) {
				$rows[] = array( $brand_label, implode( ', ', wp_list_pluck( $brands, 'name' ) ) );
			}
		}
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute instanceof \WC_Product_Attribute || ! $attribute->get_visible() ) {
				continue;
			}
			$values = $attribute->is_taxonomy()
				? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) )
				: $attribute->get_options();
			$values = array_filter( array_map( 'trim', array_map( 'strval', $values ) ), 'strlen' );
			if ( $values ) {
				$rows[] = array( wc_attribute_label( $attribute->get_name(), $product ), implode( ', ', $values ) );
			}
		}
		return $rows;
	}
}
