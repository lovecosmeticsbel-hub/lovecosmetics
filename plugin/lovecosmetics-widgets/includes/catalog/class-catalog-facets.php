<?php
/**
 * Filter options for the catalog: the terms present in the widget's base scope with their
 * product counts, the price range and the availability counts.
 *
 * Counts describe the base scope (e.g. "Уход за лицом"), not the visitor's current
 * selection, so options never disappear while the visitor is choosing.
 */

namespace LoveCosmetics\Widgets\Catalog;

use LoveCosmetics\Widgets\Characteristics\Registry;

defined( 'ABSPATH' ) || exit;

final class Catalog_Facets {

	/** @var int[] */
	private array $ids;
	private array $base;

	/** @var array<string,int[]> Products per term id, per taxonomy (lazy). */
	private array $objects = array();

	public function __construct( array $base ) {
		$this->base = $base;
		$this->ids  = self::base_ids( $base );
	}

	public function total(): int {
		return count( $this->ids );
	}

	/**
	 * Terms that have products in the scope. Categories come as a tree in menu order (parents
	 * before their children, depth 0 for the top shown level), so every subcategory is offered.
	 *
	 * @return array<int,array{slug:string,name:string,count:int,depth:int}>
	 */
	public function terms( string $taxonomy ): array {
		if ( ! $this->ids || ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}
		$terms = get_terms( $this->term_args( $taxonomy ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		if ( in_array( $taxonomy, array_map( array( Registry::class, 'taxonomy' ), Registry::SIZE ), true ) ) {
			$terms = self::by_number( $terms );
		}
		$out = array();
		foreach ( $this->in_tree_order( $terms, $this->root( $taxonomy ) ) as $item ) {
			$count = $this->count_for( $item['term'] );
			if ( $count > 0 ) {
				$out[] = array( 'slug' => $item['term']->slug, 'name' => $item['term']->name, 'count' => $count, 'depth' => $item['depth'] );
			}
		}
		return $out;
	}

	/**
	 * Volume, weight and quantity go from small to large («1,2», «30», «100»); values without a number go last.
	 *
	 * @param \WP_Term[] $terms
	 * @return \WP_Term[]
	 */
	public static function by_number( array $terms ): array {
		$number = static fn( \WP_Term $term ): float => preg_match( '/^\s*(\d+(?:[.,]\d+)?)/u', $term->name, $m ) ? (float) str_replace( ',', '.', $m[1] ) : INF;
		usort( $terms, static fn( \WP_Term $a, \WP_Term $b ): int => $number( $a ) <=> $number( $b ) ?: strnatcasecmp( $a->name, $b->name ) );
		return $terms;
	}

	/**
	 * Terms depth-first from $root, keeping their order among siblings; flat taxonomies stay flat.
	 *
	 * @param \WP_Term[] $terms
	 * @return array<int,array{term:\WP_Term,depth:int}>
	 */
	private function in_tree_order( array $terms, int $root ): array {
		$children = array();
		foreach ( $terms as $term ) {
			$parent                = is_taxonomy_hierarchical( $term->taxonomy ) ? (int) $term->parent : $root;
			$children[ $parent ][] = $term;
		}
		$out  = array();
		$walk = static function ( int $parent, int $depth ) use ( &$walk, &$out, $children ): void {
			foreach ( $children[ $parent ] ?? array() as $term ) {
				$out[] = array( 'term' => $term, 'depth' => $depth );
				$walk( (int) $term->term_id, $depth + 1 );
			}
		};
		$walk( $root, 0 );
		return $out;
	}

	/** Inside one category the tree starts at it (its subcategories), otherwise at the top. */
	private function root( string $taxonomy ): int {
		if ( 'product_cat' !== $taxonomy ) {
			return 0;
		}
		$cats = array_values( array_filter( array_map( 'absint', (array) ( $this->base['category'] ?? array() ) ) ) );
		return 1 === count( $cats ) ? $cats[0] : 0;
	}

	/** @return array{0:float,1:float}|null Lowest and highest price in the scope. */
	public function price_range(): ?array {
		if ( ! $this->ids ) {
			return null;
		}
		global $wpdb;
		$in  = implode( ',', $this->ids );
		$row = $wpdb->get_row( "SELECT MIN(min_price) AS lo, MAX(max_price) AS hi FROM {$wpdb->wc_product_meta_lookup} WHERE product_id IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		return $row && null !== $row->lo ? array( (float) $row->lo, (float) $row->hi ) : null;
	}

	public function in_stock_count(): int {
		if ( ! $this->ids ) {
			return 0;
		}
		global $wpdb;
		$in = implode( ',', $this->ids );
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->wc_product_meta_lookup} WHERE product_id IN ({$in}) AND stock_status <> 'outofstock'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
	}

	public function on_sale_count(): int {
		return count( array_intersect( $this->ids, array_map( 'intval', wc_get_product_ids_on_sale() ) ) );
	}

	private function term_args( string $taxonomy ): array {
		$args = array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'orderby'    => 'product_brand' === $taxonomy ? 'name' : 'menu_order',
		);
		if ( 'product_cat' === $taxonomy ) {
			$root = $this->root( $taxonomy );
			if ( $root ) {
				$args['child_of'] = $root;
			}
			$args['exclude'] = array_filter( array( \LoveCosmetics\Widgets\Components\Term_Query::placeholder_category() ) );
		}
		return $args;
	}

	/** Products of the scope in this term; categories include their subcategories. */
	private function count_for( \WP_Term $term ): int {
		$map = $this->objects_by_term( $term->taxonomy );
		if ( ! is_taxonomy_hierarchical( $term->taxonomy ) ) {
			return count( $map[ $term->term_id ] ?? array() );
		}
		$ids = $map[ $term->term_id ] ?? array();
		foreach ( (array) get_term_children( $term->term_id, $term->taxonomy ) as $child ) {
			$ids = array_merge( $ids, $map[ $child ] ?? array() );
		}
		return count( array_unique( $ids ) );
	}

	/** @return array<int,int[]> term_id => product ids of the scope. */
	private function objects_by_term( string $taxonomy ): array {
		if ( ! isset( $this->objects[ $taxonomy ] ) ) {
			global $wpdb;
			$in   = implode( ',', $this->ids );
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT tt.term_id, tr.object_id FROM {$wpdb->term_relationships} tr
					INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
					WHERE tt.taxonomy = %s AND tr.object_id IN ({$in})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$taxonomy
				)
			);
			$map = array();
			foreach ( $rows as $row ) {
				$map[ (int) $row->term_id ][] = (int) $row->object_id;
			}
			$this->objects[ $taxonomy ] = $map;
		}
		return $this->objects[ $taxonomy ];
	}

	/** @return int[] All product ids of the base scope (cached per request). */
	private static function base_ids( array $base ): array {
		$args = Catalog_Query::base_args( $base );
		if ( null === $args ) {
			return array();
		}
		$key   = 'lc_facets_' . md5( wp_json_encode( $args ) );
		$found = wp_cache_get( $key, 'lcw' );
		if ( false === $found ) {
			$found = array_map(
				'intval',
				get_posts(
					array_merge(
						$args,
						array( 'fields' => 'ids', 'posts_per_page' => -1, 'no_found_rows' => true, 'suppress_filters' => false )
					)
				)
			);
			wp_cache_set( $key, $found, 'lcw', MINUTE_IN_SECONDS );
		}
		return $found;
	}
}
