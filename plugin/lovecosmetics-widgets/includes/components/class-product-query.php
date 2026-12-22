<?php
/**
 * Turns collection settings (source, filters, sorting) into a WooCommerce product query.
 * Uses only native WooCommerce data: visibility, featured and stock live in the
 * product_visibility taxonomy, sales and ratings in WooCommerce meta.
 */

namespace LoveCosmetics\Widgets\Components;

use LoveCosmetics\Widgets\Gift_Cards\Catalog as Gift_Catalog;

defined( 'ABSPATH' ) || exit;

final class Product_Query {

	/** Sources where products are picked on purpose; every other shelf leaves gift certificates out. */
	private const PICKED = array( 'manual', 'category' );

	public const SOURCES = array( 'all', 'manual', 'category', 'brand', 'tag', 'attribute', 'sale', 'new', 'bestsellers', 'featured', 'top_rated', 'related', 'upsells', 'cross_sells' );

	/** @var int[] Products already shown on this page (for "avoid duplicates"). */
	private static array $seen = array();

	/**
	 * @return \WC_Product[]
	 */
	public static function products( array $s ): array {
		$args = self::args( $s );
		if ( null === $args ) {
			return array();
		}
		$ids      = ( new \WP_Query( $args ) )->posts;
		$products = array_values( array_filter( array_map( 'wc_get_product', $ids ) ) );
		self::$seen = array_merge( self::$seen, $ids );
		return $products;
	}

	/** WP_Query args, or null when the source has nothing to show (e.g. related outside a product page). */
	public static function args( array $s ): ?array {
		$source   = in_array( $s['source'] ?? 'all', self::SOURCES, true ) ? $s['source'] : 'all';
		$limit    = max( 1, min( 48, (int) ( $s['limit'] ?? 8 ) ) );
		$tax      = array( 'relation' => 'AND', self::visibility_clause() );
		$post__in = null;

		if ( ! empty( $s['hide_out_of_stock'] ) ) {
			$tax[] = self::visibility_term_clause( 'outofstock', 'NOT IN' );
		}

		switch ( $source ) {
			case 'manual':
				$post__in = self::ids( $s['manual_ids'] ?? array() );
				break;
			case 'category':
				$tax[] = self::term_clause( 'product_cat', $s['category_ids'] ?? array(), ! empty( $s['include_children'] ) );
				break;
			case 'brand':
				$tax[] = self::term_clause( 'product_brand', $s['brand_ids'] ?? array(), true );
				break;
			case 'tag':
				$tax[] = self::term_clause( 'product_tag', $s['tag_ids'] ?? array(), false );
				break;
			case 'attribute':
				foreach ( self::attribute_clauses( $s['attribute_term_ids'] ?? array() ) as $clause ) {
					$tax[] = $clause;
				}
				break;
			case 'sale':
				$post__in = wc_get_product_ids_on_sale();
				break;
			case 'featured':
				$tax[] = self::visibility_term_clause( 'featured', 'IN' );
				break;
			case 'related':
			case 'upsells':
			case 'cross_sells':
				$post__in = self::context_ids( $source, $limit, $s['context_product'] ?? null );
				break;
		}

		if ( is_array( $post__in ) && ! $post__in ) {
			return null;
		}

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'fields'              => 'ids',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'tax_query'           => self::with_exclusions( $tax, $s, $source ), // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( $post__in ) {
			$args['post__in'] = array_map( 'intval', $post__in );
		}

		$exclude = self::ids( $s['exclude_ids'] ?? array() );
		if ( ! empty( $s['avoid_duplicates'] ) ) {
			$exclude = array_merge( $exclude, self::$seen );
		}
		if ( $exclude ) {
			$args['post__not_in'] = array_values( array_unique( $exclude ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
		}

		if ( 'new' === $source && (int) ( $s['new_days'] ?? 0 ) > 0 ) {
			$args['date_query'] = array( array( 'after' => (int) $s['new_days'] . ' days ago' ) );
		}

		return array_merge( $args, self::ordering( $source, $s, (bool) $post__in ) );
	}

	private static function ordering( string $source, array $s, bool $has_ids ): array {
		$defaults = array(
			'manual'      => 'manual',
			'new'         => 'date',
			'bestsellers' => 'popularity',
			'top_rated'   => 'rating',
			'related'     => 'manual',
			'upsells'     => 'manual',
			'cross_sells' => 'manual',
		);
		$orderby = $s['orderby'] ?? 'default';
		if ( 'default' === $orderby || '' === $orderby ) {
			$orderby = $defaults[ $source ] ?? 'date';
		}
		$order = 'ASC' === strtoupper( $s['order'] ?? 'DESC' ) ? 'ASC' : 'DESC';

		return match ( $orderby ) {
			'manual'     => $has_ids ? array( 'orderby' => 'post__in' ) : array( 'orderby' => 'date', 'order' => 'DESC' ),
			'price'      => array( 'orderby' => 'meta_value_num', 'meta_key' => '_price', 'order' => $order ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'popularity' => array( 'orderby' => array( 'meta_value_num' => 'DESC', 'date' => 'DESC' ), 'meta_key' => 'total_sales' ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'rating'     => array( 'orderby' => array( 'meta_value_num' => 'DESC', 'date' => 'DESC' ), 'meta_key' => '_wc_average_rating' ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'title'      => array( 'orderby' => 'title', 'order' => $order ),
			'rand'       => array( 'orderby' => 'rand' ),
			'menu_order' => array( 'orderby' => array( 'menu_order' => $order, 'title' => 'ASC' ) ),
			default      => array( 'orderby' => 'date', 'order' => $order ),
		};
	}

	private static function with_exclusions( array $tax, array $s, string $source ): array {
		$cats = self::ids( $s['exclude_category_ids'] ?? array() );
		if ( ! in_array( $source, self::PICKED, true ) ) {
			$cats[] = Gift_Catalog::category_id();
			$cats   = array_values( array_filter( $cats ) );
		}
		if ( $cats ) {
			$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $cats, 'operator' => 'NOT IN', 'include_children' => true );
		}
		$brands = self::ids( $s['exclude_brand_ids'] ?? array() );
		if ( $brands ) {
			$tax[] = array( 'taxonomy' => 'product_brand', 'field' => 'term_id', 'terms' => $brands, 'operator' => 'NOT IN' );
		}
		return $tax;
	}

	/** Hide products whose catalog visibility excludes them from listings. */
	private static function visibility_clause(): array {
		return self::visibility_term_clause( 'exclude-from-catalog', 'NOT IN' );
	}

	private static function visibility_term_clause( string $term, string $operator ): array {
		return array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => array( $term ), 'operator' => $operator );
	}

	private static function term_clause( string $taxonomy, $ids, bool $children ): array {
		$ids = self::ids( $ids );
		// No terms chosen → match nothing rather than everything.
		return array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $ids ?: array( 0 ), 'include_children' => $children );
	}

	/** Terms of the same attribute are OR-ed, different attributes AND-ed. */
	private static function attribute_clauses( $term_ids ): array {
		$by_tax = array();
		foreach ( self::ids( $term_ids ) as $id ) {
			$term = get_term( $id );
			if ( $term && ! is_wp_error( $term ) && taxonomy_is_product_attribute( $term->taxonomy ) ) {
				$by_tax[ $term->taxonomy ][] = $id;
			}
		}
		if ( ! $by_tax ) {
			return array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => array( 0 ) ) );
		}
		$clauses = array();
		foreach ( $by_tax as $taxonomy => $ids ) {
			$clauses[] = array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $ids );
		}
		return $clauses;
	}

	/** Related / upsell / cross-sell ids for the given product, else the one being viewed. */
	private static function context_ids( string $source, int $limit, ?\WC_Product $product = null ): array {
		$product = $product ?? self::context_product();
		if ( ! $product ) {
			// No product on the page: cross-sells of what is in the cart (cart page).
			return 'cross_sells' === $source && function_exists( 'WC' ) && WC()->cart ? array_slice( WC()->cart->get_cross_sells(), 0, $limit ) : array();
		}
		return match ( $source ) {
			'related'     => wc_get_related_products( $product->get_id(), $limit ),
			'upsells'     => $product->get_upsell_ids(),
			'cross_sells' => $product->get_cross_sell_ids(),
			default       => array(),
		};
	}

	private static function context_product(): ?\WC_Product {
		global $product;
		if ( $product instanceof \WC_Product ) {
			return $product;
		}
		$id = get_queried_object_id();
		return $id && 'product' === get_post_type( $id ) ? wc_get_product( $id ) : null;
	}

	private static function ids( $value ): array {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}
		return array_values( array_filter( array_map( 'absint', (array) $value ) ) );
	}
}
