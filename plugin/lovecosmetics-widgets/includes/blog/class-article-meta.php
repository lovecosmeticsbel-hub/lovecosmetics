<?php
/**
 * Extra data of a blog post: the byline («Автор: …») and the products the article mentions
 * («Средства из статьи»). Stored as post meta.
 */

namespace LoveCosmetics\Widgets\Blog;

defined( 'ABSPATH' ) || exit;

final class Article_Meta {

	public const BYLINE       = 'lcw_byline';
	public const PRODUCTS     = 'lcw_article_products';
	public const MAX_PRODUCTS = 6;
	public const MAX_BYLINE   = 80;

	public static function byline( int $post_id ): string {
		return (string) get_post_meta( $post_id, self::BYLINE, true );
	}

	/** @return int[] Published products, in the chosen order. */
	public static function products( int $post_id ): array {
		$ids = array_map( 'absint', (array) get_post_meta( $post_id, self::PRODUCTS, true ) );
		return array_values( array_filter( $ids, static fn( int $id ) => $id && 'publish' === get_post_status( $id ) && in_array( get_post_type( $id ), array( 'product', 'product_variation' ), true ) ) );
	}

	public static function sanitize_byline( string $raw ): string {
		return mb_substr( trim( sanitize_text_field( $raw ) ), 0, self::MAX_BYLINE );
	}

	/** @return int[] Unique positive ids, at most MAX_PRODUCTS. */
	public static function sanitize_products( array $raw ): array {
		return array_slice( array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) ), 0, self::MAX_PRODUCTS );
	}

	public static function save( int $post_id, string $byline, array $products ): void {
		$byline   = self::sanitize_byline( $byline );
		$products = self::sanitize_products( $products );
		'' === $byline ? delete_post_meta( $post_id, self::BYLINE ) : update_post_meta( $post_id, self::BYLINE, $byline );
		$products ? update_post_meta( $post_id, self::PRODUCTS, $products ) : delete_post_meta( $post_id, self::PRODUCTS );
	}
}
