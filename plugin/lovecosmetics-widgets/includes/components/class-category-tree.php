<?php
/**
 * The product category hierarchy as plain nodes, in the shop's own order (WooCommerce drag-and-drop
 * order): what the mobile catalog menu walks through. "Uncategorized" is never part of it.
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Category_Tree {

	/**
	 * @return array<int, array{id:int, name:string, url:string, children:array}>
	 */
	public static function nodes( bool $hide_empty = false ): array {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'menu_order',
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			)
		);
		if ( ! is_array( $terms ) ) {
			return array();
		}
		if ( $hide_empty ) {
			$terms = array_filter( $terms, static fn( \WP_Term $t ) => Term_Query::count( $t ) > 0 );
		}
		$by_parent = array();
		foreach ( $terms as $term ) {
			$by_parent[ (int) $term->parent ][] = $term;
		}
		return self::branch( $by_parent, 0 );
	}

	private static function branch( array $by_parent, int $parent ): array {
		$out = array();
		foreach ( $by_parent[ $parent ] ?? array() as $term ) {
			$url   = get_term_link( $term );
			$out[] = array(
				'id'       => (int) $term->term_id,
				'name'     => $term->name,
				'url'      => is_wp_error( $url ) ? '' : $url,
				'children' => self::branch( $by_parent, (int) $term->term_id ),
			);
		}
		return $out;
	}
}
