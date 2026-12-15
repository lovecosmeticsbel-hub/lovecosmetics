<?php
/**
 * Product category tree from tools/data/category-tree.json: names, parents and order of every category
 * in it, new categories created ("only_if_exists": put in place only where the shop has it), old ones folded in ("was": products, subcategories and the picture
 * move over, the old empty category is deleted), empty ones in "remove" deleted with their subcategories, then a few products put in the new subcategories.
 * Categories are found by slug, so the same run fits the local copy and the live shop. Idempotent.
 *   tools/wp.sh eval-file /tools/import/category-tree.php   (deploy.sh full runs it)
 */

defined( 'ABSPATH' ) || exit;

$lcct_data = json_decode( (string) file_get_contents( __DIR__ . '/../data/category-tree.json' ), true );
if ( ! is_array( $lcct_data ) || empty( $lcct_data['tree'] ) ) {
	WP_CLI::error( 'tools/data/category-tree.json is not valid JSON.' );
}

function lcct_term( string $slug ): ?WP_Term {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	return $term instanceof WP_Term ? $term : null;
}

/** Product ids of one category, its subcategories left out. */
function lcct_products( int $term_id ): array {
	return get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
			'tax_query'   => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $term_id, 'include_children' => false ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

/** Moves products, subcategories and the picture of $from into $into, then deletes $from. */
function lcct_fold( WP_Term $from, WP_Term $into ): void {
	foreach ( lcct_products( $from->term_id ) as $product_id ) {
		wp_set_object_terms( $product_id, $into->term_id, 'product_cat', true );
		wp_remove_object_terms( $product_id, $from->term_id, 'product_cat' );
	}
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $from->term_id, 'hide_empty' => false ) ) as $child ) {
		wp_update_term( $child->term_id, 'product_cat', array( 'parent' => $into->term_id ) );
	}
	$thumb = (int) get_term_meta( $from->term_id, 'thumbnail_id', true );
	if ( $thumb && ! (int) get_term_meta( $into->term_id, 'thumbnail_id', true ) ) {
		update_term_meta( $into->term_id, 'thumbnail_id', $thumb );
	}
	wp_delete_term( $from->term_id, 'product_cat' );
	WP_CLI::log( "  {$from->slug} → {$into->slug}" );
}

/** The category of a node: the existing one, else the first old one renamed, else a new one. */
function lcct_resolve( array $node, int $parent ): ?WP_Term {
	$term = lcct_term( $node['slug'] );
	$old  = array_values( array_filter( array_map( 'lcct_term', $node['was'] ?? array() ) ) );
	if ( ! $term && $old ) {
		$term = array_shift( $old );
		wp_update_term( $term->term_id, 'product_cat', array( 'slug' => $node['slug'] ) );
		WP_CLI::log( "  {$term->slug} → {$node['slug']}" );
	}
	if ( ! $term && ! empty( $node['only_if_exists'] ) ) {
		return null; // A category of the live shop only: put in place there, never created elsewhere.
	}
	if ( ! $term ) {
		$made = wp_insert_term( $node['name'], 'product_cat', array( 'slug' => $node['slug'], 'parent' => $parent ) );
		if ( is_wp_error( $made ) ) {
			WP_CLI::error( "{$node['slug']}: " . $made->get_error_message() );
		}
		WP_CLI::log( "  + {$node['name']}" );
	}
	$term = lcct_term( $node['slug'] );
	foreach ( $old as $from ) {
		lcct_fold( $from, $term );
	}
	return $term;
}

function lcct_apply( array $nodes, int $parent ): void {
	foreach ( array_values( $nodes ) as $order => $node ) {
		$term = lcct_resolve( $node, $parent );
		if ( ! $term ) {
			continue;
		}
		wp_update_term( $term->term_id, 'product_cat', array( 'name' => $node['name'], 'parent' => $parent ) );
		update_term_meta( $term->term_id, 'order', $order );
		lcct_apply( $node['children'] ?? array(), $term->term_id );
	}
}

/** Deletes a category with its subcategories, only when none of them holds a product. */
function lcct_remove( string $slug ): void {
	$term = lcct_term( $slug );
	if ( ! $term ) {
		return;
	}
	$ids = array_merge( array( $term->term_id ), get_term_children( $term->term_id, 'product_cat' ) );
	if ( array_filter( $ids, static fn( $id ) => lcct_products( (int) $id ) ) ) {
		WP_CLI::warning( "{$slug}: в категории есть товары, не удалена" );
		return;
	}
	foreach ( array_reverse( $ids ) as $id ) {
		wp_delete_term( (int) $id, 'product_cat' );
	}
	WP_CLI::log( "  − {$term->name} (" . count( $ids ) . ')' );
}

lcct_apply( $lcct_data['tree'], 0 );
array_map( 'lcct_remove', (array) ( $lcct_data['remove'] ?? array() ) );

foreach ( (array) ( $lcct_data['products'] ?? array() ) as $product_slug => $cat_slugs ) {
	$product = get_page_by_path( $product_slug, OBJECT, 'product' );
	$ids     = array_filter( array_map( static fn( $slug ) => lcct_term( $slug )?->term_id, $cat_slugs ) );
	if ( ! $product || ! $ids ) {
		WP_CLI::warning( "{$product_slug}: нет товара или категории" );
		continue;
	}
	wp_set_object_terms( $product->ID, array_values( $ids ), 'product_cat', true );
}

_wc_term_recount( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ), get_taxonomy( 'product_cat' ), true, false );
delete_transient( 'wc_term_counts' );
WP_CLI::success( 'Дерево категорий: ' . wp_count_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) . ' категорий' );
