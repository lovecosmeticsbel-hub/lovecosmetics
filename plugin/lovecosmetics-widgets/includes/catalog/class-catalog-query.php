<?php
/**
 * Runs the catalog product query: the widget's base scope (category, brand, sale) narrowed
 * by the visitor's selection, sorted and paginated.
 *
 * Price filtering and price / popularity / rating sorting read WooCommerce's own
 * wc_product_meta_lookup table, the same data WooCommerce uses for its shop page.
 * The SQL is attached only to queries flagged with lc_catalog, so no other query is touched.
 */

namespace LoveCosmetics\Widgets\Catalog;

defined( 'ABSPATH' ) || exit;

final class Catalog_Query {

	private const FLAG = 'lc_catalog';

	/** orderby key => ORDER BY clause ({p} = posts table, {l} = lookup alias). */
	private const ORDERS = array(
		'menu_order' => '{p}.menu_order ASC, {p}.post_title ASC',
		'popularity' => '{l}.total_sales DESC, {p}.ID DESC',
		'rating'     => '{l}.average_rating DESC, {l}.rating_count DESC, {p}.ID DESC',
		'date'       => '{p}.post_date DESC, {p}.ID DESC',
		'price'      => '{l}.min_price ASC, {p}.ID ASC',
		'price-desc' => '{l}.max_price DESC, {p}.ID DESC',
	);

	private static bool $hooked = false;

	/** @return string[] Supported orderby keys. */
	public static function orders(): array {
		return array_keys( self::ORDERS );
	}

	/**
	 * @param array $base { category: int[], brand: int[], sale: bool, hide_oos: bool, search: string }
	 */
	public static function run( array $base, Catalog_Request $request, int $per_page ): \WP_Query {
		self::hook();
		$args = self::base_args( $base );
		if ( null === $args ) {
			return new \WP_Query();
		}

		foreach ( $request->terms as $taxonomy => $slugs ) {
			$args['tax_query'][] = array(
				'taxonomy'         => $taxonomy,
				'field'            => 'slug',
				'terms'            => $slugs,
				'include_children' => 'product_cat' === $taxonomy,
			);
		}
		if ( $request->in_stock ) {
			$args['tax_query'][] = self::visibility( 'outofstock', 'NOT IN' );
		}
		if ( $request->on_sale ) {
			$args['post__in'] = self::intersect( $args['post__in'] ?? null, wc_get_product_ids_on_sale() );
		}

		$args = array_merge(
			$args,
			array(
				'posts_per_page' => max( 1, min( 96, $per_page ) ),
				'paged'          => $request->page,
				'no_found_rows'  => false,
				self::FLAG       => array(
					'order' => $request->orderby,
					'min'   => $request->min_price,
					'max'   => $request->max_price,
				),
			)
		);
		return new \WP_Query( $args );
	}

	/**
	 * Args selecting every product of the base scope (no visitor filters), or null when the
	 * scope is empty (e.g. a sale scope with nothing on sale).
	 */
	public static function base_args( array $base ): ?array {
		$tax = array( 'relation' => 'AND', self::visibility( 'exclude-from-catalog', 'NOT IN' ) );
		if ( ! empty( $base['hide_oos'] ) ) {
			$tax[] = self::visibility( 'outofstock', 'NOT IN' );
		}
		foreach ( array( 'category' => 'product_cat', 'brand' => 'product_brand' ) as $key => $taxonomy ) {
			$ids = array_filter( array_map( 'absint', (array) ( $base[ $key ] ?? array() ) ) );
			if ( $ids ) {
				$tax[] = array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $ids, 'include_children' => true );
			}
		}

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'tax_query'           => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( '' !== (string) ( $base['search'] ?? '' ) ) {
			$args['s'] = (string) $base['search'];
		}
		if ( ! empty( $base['sale'] ) ) {
			$ids = wc_get_product_ids_on_sale();
			if ( ! $ids ) {
				return null;
			}
			$args['post__in'] = array_map( 'intval', $ids );
		}
		return $args;
	}

	private static function visibility( string $term, string $operator ): array {
		return array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => array( $term ), 'operator' => $operator );
	}

	/** post__in that matches nothing must stay non-empty, or WP_Query would ignore it. */
	private static function intersect( ?array $current, array $ids ): array {
		$ids = array_map( 'intval', $ids );
		$out = null === $current ? $ids : array_values( array_intersect( $current, $ids ) );
		return $out ?: array( 0 );
	}

	private static function hook(): void {
		if ( ! self::$hooked ) {
			add_filter( 'posts_clauses', array( self::class, 'clauses' ), 10, 2 );
			self::$hooked = true;
		}
	}

	/** @internal posts_clauses callback. */
	public static function clauses( array $clauses, \WP_Query $query ): array {
		$flag = $query->get( self::FLAG );
		if ( ! is_array( $flag ) ) {
			return $clauses;
		}
		global $wpdb;
		$lookup = $wpdb->wc_product_meta_lookup;
		$alias  = 'lc_lookup';

		$clauses['join'] .= " LEFT JOIN {$lookup} {$alias} ON {$wpdb->posts}.ID = {$alias}.product_id";
		if ( null !== $flag['min'] ) {
			$clauses['where'] .= $wpdb->prepare( " AND {$alias}.max_price >= %f", $flag['min'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		if ( null !== $flag['max'] ) {
			$clauses['where'] .= $wpdb->prepare( " AND {$alias}.min_price <= %f", $flag['max'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$order              = self::ORDERS[ $flag['order'] ] ?? self::ORDERS['menu_order'];
		$clauses['orderby'] = strtr( $order, array( '{p}' => $wpdb->posts, '{l}' => $alias ) );
		return $clauses;
	}
}
