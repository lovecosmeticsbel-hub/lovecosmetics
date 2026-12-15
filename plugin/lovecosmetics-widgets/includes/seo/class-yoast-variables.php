<?php
/**
 * Store variables for Yoast title and description templates, built only from WooCommerce data,
 * so every new product, category or brand gets meaningful metadata without manual input.
 * A value typed into Yoast's own fields for a page always wins over the template.
 *   %%lc_brand%%          brand of the product (product_brand)
 *   %%lc_product_desc%%   «Brand · category, 50 мл. Для сухой и нормальной кожи. Активные компоненты: …» + store tail
 *   %%lc_term_desc%%      «N средств: Brand1, Brand2, Brand3.» + store tail, for categories and brands;
 *                         for journal rubrics «N статей …» + the journal line. The term's own description,
 *                         when it has one, comes first.
 * Products with few attributes get the first sentence of their short description.
 */

namespace LoveCosmetics\Widgets\Seo;

use LoveCosmetics\Widgets\Components\Term_Query;

defined( 'ABSPATH' ) || exit;

final class Yoast_Variables {

	/** Google shows about this many characters of a description. */
	private const MAX = 155;

	/** Per taxonomy: what its items are called, the fallback lead without data, the closing line. */
	private const TERMS = array(
		'product_cat'   => array( 'forms' => array( 'средство', 'средства', 'средств' ), 'lead' => '%s: корейская косметика', 'tail' => 'store' ),
		'product_brand' => array( 'forms' => array( 'средство', 'средства', 'средств' ), 'lead' => 'Корейская косметика %s', 'tail' => 'store' ),
		'category'      => array( 'forms' => array( 'статья', 'статьи', 'статей' ), 'lead' => 'Статьи о теме «%s»', 'tail' => 'journal' ),
	);

	public static function register_hooks(): void {
		add_action( 'wpseo_register_extra_replacements', array( self::class, 'register' ) );
	}

	public static function register(): void {
		wpseo_register_var_replacement( '%%lc_brand%%', array( self::class, 'brand' ), 'advanced', __( 'Бренд товара', 'lovecosmetics-widgets' ) );
		wpseo_register_var_replacement( '%%lc_product_desc%%', array( self::class, 'product_desc' ), 'advanced', __( 'Описание товара из бренда, категории и атрибутов', 'lovecosmetics-widgets' ) );
		wpseo_register_var_replacement( '%%lc_term_desc%%', array( self::class, 'term_desc' ), 'advanced', __( 'Описание категории или бренда: число товаров и бренды', 'lovecosmetics-widgets' ) );
	}

	/** The store's closing line of every generated description. */
	public static function tail(): string {
		return __( 'Оригинальная косметика: самовывоз в Гродно, доставка по Беларуси.', 'lovecosmetics-widgets' );
	}

	/** Closing line of journal rubrics. */
	public static function journal_tail(): string {
		return __( 'Журнал LoveCosmetics о корейском уходе за кожей.', 'lovecosmetics-widgets' );
	}

	/** @param mixed $var_name Unused (Yoast passes the variable name). @param mixed $args Post or term. */
	public static function brand( $var_name = '', $args = null ): string {
		$product = self::product( $args );
		return $product ? self::first_term_name( $product->get_id(), 'product_brand' ) : '';
	}

	public static function product_desc( $var_name = '', $args = null ): string {
		$product = self::product( $args );
		return $product ? self::describe_product( $product ) : '';
	}

	public static function term_desc( $var_name = '', $args = null ): string {
		$term = $args instanceof \WP_Term ? $args : ( is_object( $args ) && isset( $args->term_id ) ? get_term( (int) $args->term_id ) : get_queried_object() );
		return $term instanceof \WP_Term ? self::describe_term( $term ) : '';
	}

	/** Parts from WooCommerce data; less important ones are dropped until the text fits. */
	public static function describe_product( \WC_Product $product ): string {
		$head   = implode( ' · ', array_filter( array( self::first_term_name( $product->get_id(), 'product_brand' ), self::category( $product ) ) ) );
		$volume = $product->is_type( 'variable' ) ? '' : self::volume( $product );
		$data   = array_values( array_filter( array( self::skin( $product ), self::actives( $product ) ) ) );
		$lead   = count( $data ) < 2 ? self::first_sentence( $product->get_short_description() ?: $product->get_description() ) : '';
		$parts  = array_values( array_filter( array_merge( array( trim( $head . ( '' !== $volume ? ', ' . $volume : '' ) ), $lead ), $data ) ) );
		while ( $parts ) {
			$text = self::sentences( array_merge( $parts, array( self::tail() ) ) );
			if ( mb_strlen( $text ) <= self::MAX ) {
				return $text;
			}
			array_pop( $parts );
		}
		return self::tail();
	}

	public static function describe_term( \WP_Term $term ): string {
		$kind   = self::TERMS[ $term->taxonomy ] ?? self::TERMS['product_cat'];
		$tail   = 'journal' === $kind['tail'] ? self::journal_tail() : self::tail();
		$name   = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
		$count  = (int) $term->count;
		$brands = 'product_cat' === $term->taxonomy ? self::top_brands( $term ) : array();
		$lead   = $count > 0 ? Term_Query::count_label( $count, $kind['forms'] ) : '';
		$lead  .= $brands ? ( '' !== $lead ? ': ' : '' ) . implode( ', ', $brands ) : '';
		$own    = self::first_sentence( $term->description );
		if ( '' === $own && '' === $lead ) {
			$lead = sprintf( $kind['lead'], $name );
		}
		foreach ( array( array( $own, $lead ), array( $own ), array( $lead ) ) as $parts ) {
			$text = self::sentences( array_merge( array_filter( $parts ), array( $tail ) ) );
			if ( mb_strlen( $text ) <= self::MAX ) {
				return $text;
			}
		}
		return $tail;
	}

	/** First sentence of a text without markup, cut to whole words when it is long. */
	private static function first_sentence( string $html ): string {
		$text = trim( (string) preg_replace( '~\s+~u', ' ', html_entity_decode( wp_strip_all_tags( strip_shortcodes( $html ) ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( '' === $text ) {
			return '';
		}
		$text = preg_match( '~^(.{20,}?[.!?])(\s|$)~u', $text, $m ) ? $m[1] : $text;
		if ( mb_strlen( $text ) > 100 ) {
			$text = (string) preg_replace( '~\s+\S*$~u', '', mb_substr( $text, 0, 100 ) );
		}
		return rtrim( $text, ' ,;:—-' );
	}

	private static function product( $args ): ?\WC_Product {
		$id = $args instanceof \WP_Post ? $args->ID : ( is_object( $args ) && isset( $args->ID ) ? (int) $args->ID : get_the_ID() );
		$product = $id ? wc_get_product( $id ) : null;
		return $product instanceof \WC_Product ? $product : null;
	}

	private static function first_term_name( int $post_id, string $taxonomy ): string {
		$terms = get_the_terms( $post_id, $taxonomy );
		return $terms && ! is_wp_error( $terms ) ? html_entity_decode( $terms[0]->name, ENT_QUOTES, 'UTF-8' ) : '';
	}

	/** The deepest category, without the placeholder one. */
	private static function category( \WC_Product $product ): string {
		$terms = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'orderby' => 'parent', 'order' => 'DESC' ) );
		foreach ( $terms as $term ) {
			if ( (int) $term->term_id !== (int) Term_Query::placeholder_category() ) {
				return html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
			}
		}
		return '';
	}

	/** «Объём (мл)» / «Объем (мл)» → «50 мл». */
	private static function volume( \WC_Product $product ): string {
		$value = self::attribute( $product, array( 'объём (мл)', 'объем (мл)' ) );
		return '' !== $value && preg_match( '~^[\d.,]+$~u', $value ) ? $value . ' мл' : '';
	}

	/** «для нормальной кожи, для сухой кожи» → «Для нормальной и сухой кожи». */
	private static function skin( \WC_Product $product ): string {
		$value = self::attribute( $product, array( 'тип кожи' ) );
		if ( '' === $value ) {
			return '';
		}
		$kinds = array_values( array_filter( array_map( static fn( $v ) => trim( (string) preg_replace( '~^(для\s+)|(\s+кожи)$~u', '', mb_strtolower( trim( $v ) ) ) ), explode( ',', $value ) ) ) );
		if ( ! $kinds ) {
			return '';
		}
		if ( in_array( 'всех типов', $kinds, true ) ) {
			return 'Для всех типов кожи';
		}
		$last = array_pop( $kinds );
		return 'Для ' . ( $kinds ? implode( ', ', $kinds ) . ' и ' : '' ) . $last . ' кожи';
	}

	/** First two active ingredients. */
	private static function actives( \WC_Product $product ): string {
		$value = self::attribute( $product, array( 'активные компоненты' ) );
		$list  = array_slice( array_filter( array_map( 'trim', explode( ',', $value ) ) ), 0, 2 );
		return $list ? 'Активные компоненты: ' . implode( ', ', $list ) : '';
	}

	/** Value of a product attribute found by its label (local attributes have no fixed key). */
	private static function attribute( \WC_Product $product, array $labels ): string {
		foreach ( $product->get_attributes() as $key => $attribute ) {
			$label = mb_strtolower( wc_attribute_label( $attribute->get_name(), $product ) );
			if ( in_array( $label, $labels, true ) ) {
				return trim( html_entity_decode( (string) $product->get_attribute( $key ), ENT_QUOTES, 'UTF-8' ) );
			}
		}
		return '';
	}

	/** Three brands with the most products in a category. */
	private static function top_brands( \WP_Term $term ): array {
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => 200,
				'no_found_rows'  => true,
				'tax_query'      => array( array( 'taxonomy' => $term->taxonomy, 'terms' => array( $term->term_id ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery -- metadata of one archive.
			)
		);
		$count = array();
		foreach ( $ids ? wp_get_object_terms( $ids, 'product_brand', array( 'fields' => 'all_with_object_id' ) ) : array() as $brand ) {
			$name           = html_entity_decode( $brand->name, ENT_QUOTES, 'UTF-8' );
			$count[ $name ] = ( $count[ $name ] ?? 0 ) + 1;
		}
		arsort( $count );
		return array_slice( array_keys( $count ), 0, 3 );
	}

	/** Joins parts into sentences: each ends with a full stop. */
	private static function sentences( array $parts ): string {
		return implode( ' ', array_map( static fn( $p ) => preg_match( '~[!?]$~u', rtrim( (string) $p ) ) ? rtrim( (string) $p ) : rtrim( (string) $p, '. ' ) . '.', $parts ) );
	}
}
