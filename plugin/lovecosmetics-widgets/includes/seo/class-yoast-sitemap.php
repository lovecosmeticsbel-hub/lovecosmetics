<?php
/**
 * Yoast's XML sitemap gets the same content as the LC core sitemap (Seo\Sitemap): products,
 * pages and articles without the closed pages (Indexing) and products hidden from the catalog;
 * categories, brands and blog categories without the placeholder category.
 */

namespace LoveCosmetics\Widgets\Seo;

use LoveCosmetics\Widgets\Components\Term_Query;

defined( 'ABSPATH' ) || exit;

final class Yoast_Sitemap {

	private const POST_TYPES = array( 'product', 'page', 'post' );

	public static function register_hooks(): void {
		add_filter( 'wpseo_sitemap_exclude_post_type', array( self::class, 'exclude_post_type' ), 10, 2 );
		add_filter( 'wpseo_sitemap_exclude_taxonomy', array( self::class, 'exclude_taxonomy' ), 10, 2 );
		add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( self::class, 'exclude_posts' ) );
		add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', array( self::class, 'exclude_terms' ) );
		add_filter( 'wpseo_sitemap_exclude_author', '__return_empty_array' );
	}

	public static function exclude_post_type( $exclude, string $post_type ): bool {
		return (bool) $exclude || ! in_array( $post_type, self::POST_TYPES, true );
	}

	public static function exclude_taxonomy( $exclude, string $taxonomy ): bool {
		return (bool) $exclude || ! in_array( $taxonomy, Sitemap::TAXONOMIES, true );
	}

	public static function exclude_posts( $ids ): array {
		return array_values( array_unique( array_merge( array_map( 'intval', (array) $ids ), Indexing::closed_page_ids(), self::hidden_products() ) ) );
	}

	public static function exclude_terms( $ids ): array {
		$placeholder = Term_Query::placeholder_category();
		return array_values( array_filter( array_merge( array_map( 'intval', (array) $ids ), array( (int) $placeholder ) ) ) );
	}

	/** Products set to "hidden from the catalog" (product_visibility exclude-from-catalog). */
	private static function hidden_products(): array {
		$term = (int) ( wc_get_product_visibility_term_ids()['exclude-from-catalog'] ?? 0 );
		if ( ! $term ) {
			return array();
		}
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'fields'         => 'ids',
					'posts_per_page' => -1,
					'no_found_rows'  => true,
					'tax_query'      => array( array( 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => array( $term ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery -- sitemap only.
				)
			)
		);
	}
}
