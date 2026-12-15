<?php
/**
 * Term lists for category/brand widgets: one place that turns widget settings into get_terms() args
 * and reads term thumbnails / visible product counts the way WooCommerce stores them.
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Term_Query {

	public const ORDERBY = array( 'menu_order', 'name', 'count', 'include' );

	/**
	 * @param string $taxonomy product_cat | product_brand | product_tag.
	 * @param array  $q {source: all|top|children|manual, parent, nested, include[], exclude[], orderby, order, limit, hide_empty}
	 * @return \WP_Term[]
	 */
	public static function terms( string $taxonomy, array $q ): array {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}
		$args = self::args( $taxonomy, $q );
		if ( null === $args ) {
			return array();
		}
		if ( ! $args['hide_empty'] ) {
			$terms = get_terms( $args );
			return is_array( $terms ) ? array_values( $terms ) : array();
		}
		// WordPress's own hide_empty still counts hidden (out-of-stock) products, so filter by the visible count
		// and apply the limit afterwards: "0 товаров" cards must never show up.
		$limit          = $args['number'];
		$args['number'] = 0;
		$terms          = get_terms( $args );
		$terms          = is_array( $terms ) ? array_values( array_filter( $terms, static fn( \WP_Term $t ) => self::count( $t ) > 0 ) ) : array();
		return $limit ? array_slice( $terms, 0, $limit ) : $terms;
	}

	/** get_terms() args, or null when the selection is empty (manual source with nothing picked). */
	public static function args( string $taxonomy, array $q ): ?array {
		$source  = $q['source'] ?? 'all';
		$include = self::ids( $q['include'] ?? array() );
		$exclude = self::ids( $q['exclude'] ?? array() );
		$orderby = in_array( $q['orderby'] ?? '', self::ORDERBY, true ) ? $q['orderby'] : 'name';

		if ( 'product_cat' === $taxonomy ) {
			$exclude[] = self::placeholder_category(); // "Uncategorized" is never a showcase category.
		}

		$args = array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => (bool) ( $q['hide_empty'] ?? true ),
			'number'     => max( 0, (int) ( $q['limit'] ?? 0 ) ),
			'order'      => 'DESC' === strtoupper( (string) ( $q['order'] ?? 'ASC' ) ) ? 'DESC' : 'ASC',
			'orderby'    => $orderby,
		);

		$by_source = array(
			'top'      => static fn() => array( 'parent' => 0 ),
			'children' => static function () use ( $q ) {
				$parent = absint( $q['parent'] ?? 0 );
				return ! empty( $q['nested'] ) ? array( 'child_of' => $parent ) : array( 'parent' => $parent );
			},
			'manual'   => static fn() => $include ? array( 'include' => $include, 'orderby' => 'include' === $orderby ? 'include' : $orderby ) : null,
		);
		if ( isset( $by_source[ $source ] ) ) {
			$extra = $by_source[ $source ]();
			if ( null === $extra ) {
				return null;
			}
			$args = array_merge( $args, $extra );
		}
		if ( 'include' === $args['orderby'] && 'manual' !== $source ) {
			$args['orderby'] = 'name';
		}

		$exclude = array_values( array_filter( array_diff( $exclude, $include ) ) );
		if ( $exclude ) {
			$args['exclude'] = $exclude;
		}
		return $args;
	}

	/**
	 * WooCommerce's "Uncategorized" (the default category while it is still that one): hidden from
	 * menus, showcases and filters. 0 when a shop made a real category the default — that one stays.
	 */
	public static function placeholder_category(): int {
		$id   = (int) get_option( 'default_product_cat' );
		$term = $id ? get_term( $id, 'product_cat' ) : null;
		return $term instanceof \WP_Term && 'uncategorized' === $term->slug ? $id : 0;
	}

	/** Visible product count (WooCommerce keeps it in term meta, respecting catalog visibility). */
	public static function count( \WP_Term $term ): int {
		$meta = get_term_meta( $term->term_id, 'product_count_' . $term->taxonomy, true );
		return '' !== $meta ? (int) $meta : (int) $term->count;
	}

	public static function image_id( \WP_Term $term ): int {
		return (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	}

	/** Image of the best-selling visible product in the term (children included): fallback for terms without a thumbnail. */
	public static function product_image_id( \WP_Term $term ): int {
		$key = 'lcw_term_img_' . $term->term_id;
		$id  = wp_cache_get( $key, 'lcw' );
		if ( false === $id ) {
			$ids = wc_get_products(
				array(
					'status'     => 'publish',
					'visibility' => 'catalog',
					'limit'      => 1,
					'return'     => 'ids',
					'orderby'    => 'popularity',
					'tax_query'  => array( array( 'taxonomy' => $term->taxonomy, 'terms' => array( $term->term_id ), 'include_children' => true ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			$id = $ids ? (int) get_post_thumbnail_id( $ids[0] ) : 0;
			wp_cache_set( $key, $id, 'lcw', HOUR_IN_SECONDS );
		}
		return (int) $id;
	}

	/** "12 товаров": Russian plural forms (the store is Russian-only; gettext would need a .po for 3 forms). */
	public static function count_label( int $count, array $forms = array() ): string {
		$forms = $forms + array( 'товар', 'товара', 'товаров' );
		$n10   = $count % 10;
		$n100  = $count % 100;
		$form  = 2;
		if ( 1 === $n10 && 11 !== $n100 ) {
			$form = 0;
		} elseif ( $n10 >= 2 && $n10 <= 4 && ( $n100 < 12 || $n100 > 14 ) ) {
			$form = 1;
		}
		return number_format_i18n( $count ) . ' ' . $forms[ $form ];
	}

	/** Normalises a Select2 value (string id, array of ids) into positive ints, keeping order. */
	public static function ids( $value ): array {
		$value = is_array( $value ) ? $value : ( '' === (string) $value ? array() : array( $value ) );
		return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
	}
}
