<?php
/**
 * Brand cards picked in a repeater: keeps the items whose WooCommerce brand (product_brand) exists.
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Brand_Cards {

	public const TAXONOMY = 'product_brand';

	/** @return array<int,array{item:array,term:\WP_Term,url:string,name:string}> In the order of the repeater. */
	public static function resolve( array $items ): array {
		$cards = array();
		foreach ( $items as $item ) {
			$id   = Term_Query::ids( $item['brand'] ?? '' )[0] ?? 0;
			$term = $id ? get_term( $id, self::TAXONOMY ) : null;
			$url  = $term instanceof \WP_Term ? get_term_link( $term ) : '';
			if ( is_string( $url ) && '' !== $url ) {
				$name    = trim( (string) ( $item['title'] ?? '' ) );
				$cards[] = array( 'item' => $item, 'term' => $term, 'url' => $url, 'name' => '' !== $name ? $name : $term->name );
			}
		}
		return $cards;
	}
}
