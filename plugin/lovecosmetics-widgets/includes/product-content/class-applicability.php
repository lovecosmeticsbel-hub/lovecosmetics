<?php
/**
 * What does not have to be filled in for a product: gift certificates need no cosmetic data at all,
 * a comb needs no composition, mascara has no skin type. Set per category («Не требуется заполнять»),
 * subcategories follow their parent; a single product can be marked as not cosmetic.
 * Used by the list filter, the editor hints and the audit; the site itself does not depend on it.
 */

namespace LoveCosmetics\Widgets\Product_Content;

use LoveCosmetics\Widgets\Gift_Cards\Catalog;

defined( 'ABSPATH' ) || exit;

final class Applicability {

	/** Term meta of a category: list of keys(); absent — DEFAULTS. */
	public const CATEGORY_META = 'lcw_not_required';
	/** Post meta: '1' — an accessory, needs none of keys(). */
	public const PRODUCT_META = '_lcw_not_cosmetic';

	/** Category slug => keys, until the owner sets another list. */
	private const DEFAULTS = array(
		'rascheski'     => array( 'composition', 'usage', 'size', 'actives', 'type' ),
		'makiyazh'      => array( 'type' ),
		'nabory-i-boksy' => array( 'size' ), // Several volumes in one box.
	);

	/** @return array<string, string> */
	public static function keys(): array {
		return array(
			'composition' => __( 'Состав', 'lovecosmetics-widgets' ),
			'usage'       => __( 'Способ применения', 'lovecosmetics-widgets' ),
			'size'        => __( 'Объём, вес или количество', 'lovecosmetics-widgets' ),
			'actives'     => __( 'Активные компоненты', 'lovecosmetics-widgets' ),
			'type'        => __( 'Тип кожи или волос', 'lovecosmetics-widgets' ),
			'country'     => __( 'Страна', 'lovecosmetics-widgets' ),
		);
	}

	/** Own list of a category. @return string[] */
	public static function for_term( \WP_Term $term ): array {
		if ( Catalog::CATEGORY === $term->slug ) {
			return array_keys( self::keys() );
		}
		$stored = get_term_meta( $term->term_id, self::CATEGORY_META, true );
		return is_array( $stored ) ? $stored : ( self::DEFAULTS[ $term->slug ] ?? array() );
	}

	/** Category id => keys not needed there, parents included. Categories without exceptions are left out. @return array<int, string[]> */
	public static function categories(): array {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		$terms = is_wp_error( $terms ) ? array() : array_column( $terms, null, 'term_id' );
		$out   = array();
		foreach ( $terms as $id => $term ) {
			$keys = array();
			for ( $at = $term; $at; $at = $terms[ $at->parent ] ?? null ) {
				$keys = array_merge( $keys, self::for_term( $at ) );
			}
			if ( $keys ) {
				$out[ (int) $id ] = array_values( array_unique( $keys ) );
			}
		}
		return $out;
	}

	/** SQL condition on wp_posts: the key has to be filled in for the product. */
	public static function sql( string $key ): string {
		global $wpdb;
		$ids = array_keys( array_filter( self::categories(), static fn( $keys ) => in_array( $key, $keys, true ) ) );
		$sql = '';
		if ( 'country' !== $key ) {
			$sql = $wpdb->prepare( "NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} nc WHERE nc.post_id = {$wpdb->posts}.ID AND nc.meta_key = %s)", self::PRODUCT_META );
		}
		if ( $ids ) {
			$sql .= ( $sql ? ' AND ' : '' ) . "NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} g JOIN {$wpdb->term_taxonomy} gt ON gt.term_taxonomy_id = g.term_taxonomy_id WHERE g.object_id = {$wpdb->posts}.ID AND gt.taxonomy = 'product_cat' AND gt.term_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . '))';
		}
		return $sql ? '(' . $sql . ')' : '1=1';
	}
}
