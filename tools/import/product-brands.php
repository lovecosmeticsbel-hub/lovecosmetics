<?php
/**
 * Brand for products that have none, taken from the product name: the brand whose name stands in the
 * title as whole words ("Celimax", "Derma:B", "VT Cosmetics"). The longest name wins; a tie or no match
 * leaves the product as it is. Products that already have a brand are never touched. Idempotent.
 *   tools/wp.sh eval-file /tools/import/product-brands.php
 */

defined( 'ABSPATH' ) || exit;

/** Short names used in product titles => brand slug. */
const LCPB_ALIASES = array(
	'Manyo' => 'manyo-factory',
);

/** "Derma:B Ultra" → "derma b ultra": lowercase words, punctuation as a separator. */
function lcpb_words( string $text ): string {
	$words = preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $text ), -1, PREG_SPLIT_NO_EMPTY );
	return implode( ' ', $words );
}

/** @return array<string,WP_Term> brand words => term, aliases included. */
function lcpb_brand_index(): array {
	$index = array();
	$terms = get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => false ) );
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$index[ lcpb_words( $term->name ) ] = $term;
	}
	foreach ( LCPB_ALIASES as $alias => $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_brand' );
		if ( $term instanceof WP_Term ) {
			$index[ lcpb_words( $alias ) ] = $term;
		}
	}
	unset( $index[''] );
	return $index;
}

/** Brand named in the title, or null when there is none or two different ones fit equally well. */
function lcpb_match( string $title, array $index ): ?WP_Term {
	$haystack = ' ' . lcpb_words( $title ) . ' ';
	$best     = null;
	$best_len = 0;
	$tie      = false;
	foreach ( $index as $words => $term ) {
		if ( ! str_contains( $haystack, ' ' . $words . ' ' ) ) {
			continue;
		}
		$len = mb_strlen( (string) $words );
		if ( $len > $best_len ) {
			list( $best, $best_len, $tie ) = array( $term, $len, false );
		} elseif ( $len === $best_len && $term->term_id !== $best->term_id ) {
			$tie = true;
		}
	}
	return $tie ? null : $best;
}

/** @return int[] products (any status) without a brand. */
function lcpb_products_without_brand(): array {
	return get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'any',
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'tax_query'      => array( array( 'taxonomy' => 'product_brand', 'operator' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

if ( defined( 'LCPB_LIB_ONLY' ) ) {
	return;
}

$lcpb_index = lcpb_brand_index();
$lcpb_done  = 0;
foreach ( lcpb_products_without_brand() as $lcpb_id ) {
	$lcpb_title = get_the_title( $lcpb_id );
	$lcpb_term  = lcpb_match( $lcpb_title, $lcpb_index );
	if ( ! $lcpb_term ) {
		WP_CLI::warning( "#{$lcpb_id} {$lcpb_title}: бренд не найден" );
		continue;
	}
	wp_set_object_terms( $lcpb_id, array( $lcpb_term->term_id ), 'product_brand' );
	if ( function_exists( '_wc_recount_terms_by_product' ) ) {
		_wc_recount_terms_by_product( $lcpb_id ); // Visible "N товаров" counts in term meta.
	}
	WP_CLI::log( "#{$lcpb_id} {$lcpb_title} → {$lcpb_term->name}" );
	++$lcpb_done;
}
WP_CLI::success( "Бренды товаров: {$lcpb_done}" );
