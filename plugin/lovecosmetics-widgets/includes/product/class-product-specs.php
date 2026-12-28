<?php
/**
 * Specification rows of a product: brand, then its visible attributes (variation attributes
 * list every option), in the order set in the product. Values are plain text.
 */

namespace LoveCosmetics\Widgets\Product;

defined( 'ABSPATH' ) || exit;

final class Product_Specs {

	/**
	 * Value of the attribute with one of these labels (any case). By label, because a text attribute
	 * and a global one («Тип кожи» / pa_tip-kozhi) have different keys.
	 */
	public static function value( \WC_Product $product, array $labels ): string {
		$labels = array_map( 'mb_strtolower', $labels );
		foreach ( $product->get_attributes() as $key => $attribute ) {
			if ( $attribute instanceof \WC_Product_Attribute && in_array( mb_strtolower( wc_attribute_label( $attribute->get_name(), $product ) ), $labels, true ) ) {
				return trim( html_entity_decode( (string) $product->get_attribute( $key ), ENT_QUOTES, 'UTF-8' ) );
			}
		}
		return '';
	}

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
