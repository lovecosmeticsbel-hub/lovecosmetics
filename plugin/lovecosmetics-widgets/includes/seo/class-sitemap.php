<?php
/**
 * The WordPress XML sitemap (/wp-sitemap.xml, linked from robots.txt) tuned for the store:
 * only pages meant for search. Out: author pages (the store has no author archives worth indexing),
 * service pages (Indexing::closed_page_ids), products hidden from the catalog, unused taxonomies.
 * WordPress builds the sitemap only while the site is open for search engines (Settings → Reading).
 */

namespace LoveCosmetics\Widgets\Seo;

use LoveCosmetics\Widgets\Components\Term_Query;

defined( 'ABSPATH' ) || exit;

final class Sitemap {

	/** Taxonomies that have their own pages on the site. */
	public const TAXONOMIES = array( 'product_cat', 'product_brand', 'category' );

	public static function register_hooks(): void {
		if ( Yoast::active() ) {
			return; // Yoast replaces the core sitemap; see Yoast_Sitemap.
		}
		add_filter( 'wp_sitemaps_add_provider', array( self::class, 'provider' ), 10, 2 );
		add_filter( 'wp_sitemaps_taxonomies', array( self::class, 'taxonomies' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( self::class, 'posts_query' ), 10, 2 );
		add_filter( 'wp_sitemaps_taxonomies_query_args', array( self::class, 'terms_query' ), 10, 2 );
	}

	/** @param \WP_Sitemaps_Provider|false $provider */
	public static function provider( $provider, string $name ) {
		return 'users' === $name ? false : $provider;
	}

	/** @param \WP_Taxonomy[] $taxonomies */
	public static function taxonomies( array $taxonomies ): array {
		return array_intersect_key( $taxonomies, array_flip( self::TAXONOMIES ) );
	}

	public static function posts_query( array $args, string $post_type ): array {
		if ( 'page' === $post_type ) {
			$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), Indexing::closed_page_ids() );
		}
		if ( 'product' === $post_type ) {
			$hidden = self::hidden_product_terms();
			if ( $hidden ) {
				$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery -- sitemap pages are cached by crawlers, not per visitor.
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'term_taxonomy_id',
						'terms'    => $hidden,
						'operator' => 'NOT IN',
					),
				);
			}
		}
		return $args;
	}

	/** The uncategorized product category is hidden from the store (see the catalog menu), so it stays out here too. */
	public static function terms_query( array $args, string $taxonomy ): array {
		$placeholder = 'product_cat' === $taxonomy ? Term_Query::placeholder_category() : 0;
		if ( $placeholder ) {
			$args['exclude'] = array_merge( (array) ( $args['exclude'] ?? array() ), array( $placeholder ) );
		}
		return $args;
	}

	/** term_taxonomy_id of "hidden from the catalog": WooCommerce marks fully hidden products with it. */
	private static function hidden_product_terms(): array {
		$ids = wc_get_product_visibility_term_ids();
		return array_values( array_filter( array( (int) ( $ids['exclude-from-catalog'] ?? 0 ) ) ) );
	}
}
