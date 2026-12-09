<?php
/**
 * "Which category or brand is this block about": the one being viewed (on a WooCommerce
 * category / brand archive) or one picked in the widget. Lets the same widget fill its title,
 * text, image and counts from store data on archive pages and on hand-built pages alike.
 */

namespace LoveCosmetics\Widgets\Components;

use Elementor\Controls_Manager;
use LoveCosmetics\Widgets\Catalog\Catalog_Facets;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

final class Term_Context {

	/** Taxonomies a block can be about, with the scope key Catalog_Facets uses. */
	private const TAXONOMIES = array(
		'product_cat'   => 'category',
		'product_brand' => 'brand',
	);

	/**
	 * Adds {prefix}source and the term pickers.
	 *
	 * @param string $none_label Label of the "not bound" option; empty to omit it.
	 */
	public static function add_controls( $stack, string $prefix = 'term_', string $default = 'auto', string $none_label = '' ): void {
		$options = array();
		if ( '' !== $none_label ) {
			$options['none'] = $none_label;
		}
		$options += array(
			'auto'          => esc_html__( 'Авто: категория или бренд открытой страницы', 'lovecosmetics-widgets' ),
			'product_cat'   => esc_html__( 'Выбранная категория', 'lovecosmetics-widgets' ),
			'product_brand' => esc_html__( 'Выбранный бренд', 'lovecosmetics-widgets' ),
		);
		$stack->add_control(
			$prefix . 'source',
			array(
				'label'   => esc_html__( 'Данные берутся из', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $default,
				'options' => $options,
			)
		);
		foreach ( array_keys( self::TAXONOMIES ) as $taxonomy ) {
			$stack->add_control(
				$prefix . $taxonomy,
				array(
					'label'       => 'product_cat' === $taxonomy ? esc_html__( 'Категория', 'lovecosmetics-widgets' ) : esc_html__( 'Бренд', 'lovecosmetics-widgets' ),
					'type'        => Search_Select_Control::TYPE,
					'search_type' => $taxonomy,
					'multiple'    => false,
					'label_block' => true,
					'condition'   => array( $prefix . 'source' => $taxonomy ),
				)
			);
		}
	}

	public static function resolve( array $s, string $prefix = 'term_' ): ?\WP_Term {
		$source = (string) ( $s[ $prefix . 'source' ] ?? 'auto' );
		if ( 'auto' === $source ) {
			return self::viewed();
		}
		if ( ! isset( self::TAXONOMIES[ $source ] ) ) {
			return null;
		}
		$id   = Term_Query::ids( $s[ $prefix . $source ] ?? '' )[0] ?? 0;
		$term = $id ? get_term( $id, $source ) : null;
		return $term instanceof \WP_Term ? $term : null;
	}

	/** The product category or brand whose archive is being viewed. */
	public static function viewed(): ?\WP_Term {
		$term = get_queried_object();
		return $term instanceof \WP_Term && isset( self::TAXONOMIES[ $term->taxonomy ] ) ? $term : null;
	}

	/** Visible products of the term (or of the whole catalog when null). */
	public static function product_count( ?\WP_Term $term ): int {
		return ( new Catalog_Facets( self::scope( $term ) ) )->total();
	}

	/** Catalog scope for the term: { category|brand: [id], hide_oos }. */
	public static function scope( ?\WP_Term $term ): array {
		$base = array( 'hide_oos' => 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) );
		if ( $term && isset( self::TAXONOMIES[ $term->taxonomy ] ) ) {
			$base[ self::TAXONOMIES[ $term->taxonomy ] ] = array( $term->term_id );
		}
		return $base;
	}

	/** "1, 2, 5" word forms typed in a control → three strings. */
	public static function forms( string $raw ): array {
		return array_slice( array_pad( array_map( 'trim', explode( ',', $raw ) ), 3, '' ), 0, 3 );
	}
}
