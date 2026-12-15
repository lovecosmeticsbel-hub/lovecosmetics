<?php
/**
 * What search engines should not index: service pages (wishlist, 404 page, catalog search page,
 * cart / checkout / account — WooCommerce's and pages with LC widgets for them, the shop page when it redirects) and listing views narrowed by the visitor (filters,
 * sorting, search query). One source for the robots meta tag and the XML sitemap.
 */

namespace LoveCosmetics\Widgets\Seo;

use LoveCosmetics\Widgets\Catalog\Catalog_Request;
use LoveCosmetics\Widgets\Catalog\Shop_Redirect;
use LoveCosmetics\Widgets\Archive_Pages\Settings as Archive_Settings;

defined( 'ABSPATH' ) || exit;

final class Indexing {

	/** Pages built with these widgets are service pages. */
	private const SERVICE_WIDGETS = array( 'lc-wishlist', 'lc-not-found', 'lc-cart', 'lc-checkout', 'lc-account' );

	/** A page whose LC Каталог has search on is the search results page. */
	private const SEARCH_MARK = '"use_search":"yes"';

	/** Query-string names that narrow a listing; the page with them is a copy of the plain listing. */
	private const NARROWING_VARS = array( 'orderby', 'min_price', 'max_price', Catalog_Request::SEARCH_VAR, Catalog_Request::STOCK_VAR, Catalog_Request::SALE_VAR );

	private static ?array $closed = null;

	/** Ids of published pages that must stay out of the index and the sitemap. */
	public static function closed_page_ids(): array {
		if ( null !== self::$closed ) {
			return self::$closed;
		}
		$ids = array();
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $wc_page ) {
			$ids[] = (int) wc_get_page_id( $wc_page );
		}
		if ( '' !== Shop_Redirect::target() ) {
			$ids[] = (int) wc_get_page_id( 'shop' ); // Redirects to the LC catalog: not a page of its own.
		}
		$marks = array_merge(
			array_map( static fn( string $w ): string => '"widgetType":"' . $w . '"', self::SERVICE_WIDGETS ),
			array( self::SEARCH_MARK )
		);
		// Pages chosen as templates of archives (Шаблоны страниц): the archives are the real pages.
		$ids          = array_merge( $ids, self::pages_with_marks( $marks ), array_values( Archive_Settings::get() ) );
		self::$closed = array_values( array_unique( array_filter( $ids, static fn( int $id ): bool => $id > 0 ) ) );
		return self::$closed;
	}

	/** The current request shows a listing narrowed by filters, sorting or a search query. */
	public static function is_narrowed_request(): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only check of public parameters.
		foreach ( array_keys( $_GET ) as $name ) {
			$name = (string) $name;
			$narrows = in_array( $name, self::NARROWING_VARS, true ) || str_starts_with( $name, 'filter_' );
			if ( $narrows && '' !== self::flat( wp_unslash( $_GET[ $name ] ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only checked for emptiness.
				return true;
			}
		}
		// phpcs:enable
		return false;
	}

	public static function is_closed_page(): bool {
		return is_page() && in_array( (int) get_queried_object_id(), self::closed_page_ids(), true );
	}

	/** @param string[] $marks Fragments of _elementor_data; a page matching any of them is returned. */
	private static function pages_with_marks( array $marks ): array {
		global $wpdb;
		$like  = implode( ' OR ', array_fill( 0, count( $marks ), 'pm.meta_value LIKE %s' ) );
		$args  = array_map( static fn( string $m ): string => '%' . $wpdb->esc_like( $m ) . '%', $marks );
		$sql   = "SELECT DISTINCT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_elementor_data' WHERE p.post_type = 'page' AND p.post_status = 'publish' AND ( {$like} )";
		$cache = 'lcw_seo_closed_' . md5( $sql . implode( '|', $args ) . wp_cache_get_last_changed( 'posts' ) );
		$ids   = wp_cache_get( $cache, 'lcw' );
		if ( false === $ids ) {
			$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( $sql, $args ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- placeholders built above; cached.
			wp_cache_set( $cache, $ids, 'lcw', HOUR_IN_SECONDS );
		}
		return $ids;
	}

	/** @param mixed $value */
	private static function flat( $value ): string {
		return is_array( $value ) ? implode( '', array_map( array( self::class, 'flat' ), $value ) ) : trim( (string) $value );
	}
}
