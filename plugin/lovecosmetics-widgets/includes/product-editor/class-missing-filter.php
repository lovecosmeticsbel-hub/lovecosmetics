<?php
/**
 * «Заполненность» filter in the product list: products without a description, composition, usage,
 * brand or main characteristics, with text attributes or doubts of the migration. What a category
 * does not need (Applicability) is not counted.
 */

namespace LoveCosmetics\Widgets\Product_Editor;

use LoveCosmetics\Widgets\Characteristics\Registry;
use LoveCosmetics\Widgets\Product_Content\Applicability;
use LoveCosmetics\Widgets\Product_Content\Product_Fields;
use LoveCosmetics\Widgets\Product_Content\Review;

defined( 'ABSPATH' ) || exit;

final class Missing_Filter {

	private const PARAM = 'lcw_missing';

	public static function register_hooks(): void {
		add_action( 'restrict_manage_posts', array( self::class, 'dropdown' ), 20 );
		add_filter( 'posts_where', array( self::class, 'where' ), 10, 2 );
	}

	/** @return array<string, string> */
	public static function choices(): array {
		return array(
			'description' => __( 'Нет описания', 'lovecosmetics-widgets' ),
			'short'       => __( 'Нет краткого описания', 'lovecosmetics-widgets' ),
			'composition' => __( 'Нет состава', 'lovecosmetics-widgets' ),
			'usage'       => __( 'Нет способа применения', 'lovecosmetics-widgets' ),
			'brand'       => __( 'Нет бренда', 'lovecosmetics-widgets' ),
			'size'        => __( 'Нет объёма, веса или количества', 'lovecosmetics-widgets' ),
			'actives'     => __( 'Нет активных компонентов', 'lovecosmetics-widgets' ),
			'type'        => __( 'Нет типа кожи или волос', 'lovecosmetics-widgets' ),
			'country'     => __( 'Нет страны', 'lovecosmetics-widgets' ),
			'any'         => __( 'Не заполнено хотя бы одно поле', 'lovecosmetics-widgets' ),
			'local'       => __( 'Есть текстовые атрибуты', 'lovecosmetics-widgets' ),
			'review'      => __( 'Нужна ручная проверка', 'lovecosmetics-widgets' ),
		);
	}

	public static function dropdown( string $post_type ): void {
		if ( 'product' !== $post_type ) {
			return;
		}
		$current = self::current();
		echo '<select name="' . esc_attr( self::PARAM ) . '" aria-label="' . esc_attr__( 'Заполненность', 'lovecosmetics-widgets' ) . '"><option value="">' . esc_html__( 'Заполненность: все', 'lovecosmetics-widgets' ) . '</option>';
		foreach ( self::choices() as $value => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	public static function where( string $where, \WP_Query $query ): string {
		global $pagenow;
		if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) ) {
			return $where;
		}
		$current = self::current();
		return '' === $current ? $where : $where . ' AND ' . self::sql( $current );
	}

	/** Condition on wp_posts for one of choices(). */
	public static function sql( string $what ): string {
		global $wpdb;
		$keys = array( 'size' => Registry::SIZE, 'actives' => array( 'actives' ), 'type' => array( 'skin', 'hair' ), 'country' => array( 'country' ) );
		if ( 'any' === $what ) {
			$all = array_diff( array_keys( self::choices() ), array( 'any', 'local', 'review' ) );
			return '(' . implode( ' OR ', array_map( array( self::class, 'sql' ), $all ) ) . ')';
		}
		switch ( $what ) {
			case 'description':
				return "TRIM({$wpdb->posts}.post_content) = ''";
			case 'short':
				return "TRIM({$wpdb->posts}.post_excerpt) = ''";
			case 'composition':
			case 'usage':
				return $wpdb->prepare( '(' . Applicability::sql( $what ) . " AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} f WHERE f.post_id = {$wpdb->posts}.ID AND f.meta_key = %s AND f.meta_value <> ''))", Product_Fields::META[ $what ] ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Applicability::sql() has ids and a constant only.
			case 'brand':
				return "NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} b JOIN {$wpdb->term_taxonomy} bt ON bt.term_taxonomy_id = b.term_taxonomy_id WHERE b.object_id = {$wpdb->posts}.ID AND bt.taxonomy = 'product_brand') AND " . Applicability::sql( 'country' );
			case 'local':
				return "EXISTS (SELECT 1 FROM {$wpdb->postmeta} l WHERE l.post_id = {$wpdb->posts}.ID AND l.meta_key = '_product_attributes' AND (l.meta_value LIKE '%\"is_taxonomy\";i:0;%' OR l.meta_value LIKE '%\"is_taxonomy\";s:1:\"0\";%'))";
			case 'review':
				return $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->postmeta} v WHERE v.post_id = {$wpdb->posts}.ID AND v.meta_key = %s)", Review::META );
		}
		if ( ! isset( $keys[ $what ] ) ) {
			return '1=1';
		}
		$parts      = array( Applicability::sql( $what ) );
		$taxonomies = array_filter( array_map( array( Registry::class, 'taxonomy' ), $keys[ $what ] ) );
		if ( $taxonomies ) {
			$in      = implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) );
			$parts[] = $wpdb->prepare( "NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} rt ON rt.term_taxonomy_id = r.term_taxonomy_id WHERE r.object_id = {$wpdb->posts}.ID AND rt.taxonomy IN ({$in}))", $taxonomies ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders
		}
		// Text attributes that were not moved to global ones count as filled.
		foreach ( $keys[ $what ] as $key ) {
			$row = Registry::all()[ $key ];
			foreach ( array_unique( array_merge( array( $row['label'] ), $row['names'] ) ) as $name ) {
				$parts[] = $wpdb->prepare( "NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} a WHERE a.post_id = {$wpdb->posts}.ID AND a.meta_key = '_product_attributes' AND a.meta_value LIKE %s)", '%"' . $wpdb->esc_like( $name ) . '"%' );
			}
		}
		return '(' . implode( ' AND ', $parts ) . ')';
	}

	private static function current(): string {
		$value = isset( $_GET[ self::PARAM ] ) ? sanitize_key( wp_unslash( $_GET[ self::PARAM ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- read-only list filter.
		return isset( self::choices()[ $value ] ) ? $value : '';
	}
}
