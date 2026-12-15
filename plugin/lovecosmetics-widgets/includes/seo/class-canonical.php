<?php
/**
 * Canonical URLs where WordPress prints none or the wrong one:
 * - category, brand, tag and blog category archives (WordPress prints canonical only for posts and pages),
 *   page 2+ points to itself (/page/2/), not to page 1;
 * - pages with an LC listing paged by its own parameter (catalog ?product-page=, journal ?lc_pg=):
 *   page 2+ keeps that parameter. Filters, sorting and search are dropped, so they point to the plain listing.
 */

namespace LoveCosmetics\Widgets\Seo;

use LoveCosmetics\Widgets\Catalog\Catalog_Request;
use LoveCosmetics\Widgets\Widgets_Lib\Posts;

defined( 'ABSPATH' ) || exit;

final class Canonical {

	private const TAXONOMIES = array( 'product_cat', 'product_brand', 'product_tag', 'category', 'post_tag' );

	public static function register_hooks(): void {
		if ( Yoast::active() ) {
			return; // Yoast prints the canonical; see Yoast_Canonical.
		}
		add_action( 'wp_head', array( self::class, 'print_archive' ), 1 );
		add_filter( 'get_canonical_url', array( self::class, 'paged_listing' ), 10, 2 );
	}

	public static function print_archive(): void {
		$url = self::archive_url();
		if ( '' !== $url ) {
			printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $url ) );
		}
	}

	/** Canonical of the current term archive with its page number, or ''. */
	public static function archive_url(): string {
		$term = get_queried_object();
		if ( ! $term instanceof \WP_Term || ! in_array( $term->taxonomy, self::TAXONOMIES, true ) || ! ( is_tax() || is_category() || is_tag() ) || is_404() ) {
			return '';
		}
		$url = get_term_link( $term );
		if ( is_wp_error( $url ) ) {
			return '';
		}
		$listing_page = self::listing_page( Catalog_Request::PAGE_VAR );
		if ( $listing_page > 1 ) {
			// The archive shows the LC catalog, which pages by its own parameter.
			return add_query_arg( Catalog_Request::PAGE_VAR, $listing_page, $url );
		}
		$paged = max( 1, (int) get_query_var( 'paged' ) );
		if ( $paged < 2 ) {
			return $url;
		}
		global $wp_rewrite;
		return $wp_rewrite->using_permalinks()
			? user_trailingslashit( trailingslashit( $url ) . $wp_rewrite->pagination_base . '/' . $paged, 'paged' )
			: add_query_arg( 'paged', $paged, $url );
	}

	public static function paged_listing( string $url, \WP_Post $post ): string {
		if ( (int) get_queried_object_id() !== $post->ID ) {
			return $url;
		}
		foreach ( array( Catalog_Request::PAGE_VAR, Posts::PAGE_ARG ) as $var ) {
			$page = self::listing_page( $var );
			if ( $page > 1 ) {
				return add_query_arg( $var, $page, $url );
			}
		}
		return $url;
	}

	private static function listing_page( string $var ): int {
		return absint( wp_unslash( $_GET[ $var ] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- read-only page number.
	}
}
