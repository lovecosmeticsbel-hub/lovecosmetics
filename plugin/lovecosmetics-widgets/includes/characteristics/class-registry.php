<?php
/**
 * The store's descriptive characteristics as global WooCommerce attributes: which ones exist, under
 * which names products carried them as plain text, and which a new product gets by default.
 * Attributes that already exist on the site are used as they are (found by slug or by name).
 */

namespace LoveCosmetics\Widgets\Characteristics;

defined( 'ABSPATH' ) || exit;

final class Registry {

	/** Term meta of a product category: taxonomies of its new products. */
	public const CATEGORY_META = 'lcw_default_attributes';

	/**
	 * slug: without pa_, up to 28 characters. names: local spellings met in products (compared by key()).
	 * ordered: values keep the order set in the product, so «Активные компоненты» are not sorted by name.
	 */
	private const ATTRIBUTES = array(
		'volume'        => array( 'slug' => 'obem', 'label' => 'Объем (мл)', 'names' => array( 'Объём (мл)', 'Объем' ), 'orderby' => 'name_num', 'default' => true ),
		'actives'       => array( 'slug' => 'aktivnye-komponenty', 'label' => 'Активные компоненты', 'names' => array( 'Активные компонеты' ), 'orderby' => 'name', 'default' => true, 'ordered' => true ),
		'skin'          => array( 'slug' => 'tip-kozhi', 'label' => 'Тип кожи', 'names' => array( 'Типы кожи' ), 'orderby' => 'menu_order', 'default' => true, 'ordered' => true ),
		'country'       => array( 'slug' => 'strana', 'label' => 'Страна', 'names' => array( 'Страна производства', 'Страна производитель' ), 'orderby' => 'name', 'default' => true ),
		'hair'          => array( 'slug' => 'tip-volos', 'label' => 'Тип волос', 'names' => array(), 'orderby' => 'menu_order', 'ordered' => true ),
		'function'      => array( 'slug' => 'funkcziya', 'label' => 'Функция', 'names' => array( 'Фунция', 'Эффект' ), 'orderby' => 'name', 'ordered' => true ),
		'weight'        => array( 'slug' => 'ves', 'label' => 'Вес (г)', 'names' => array( 'Вес (гр)', 'Объём (гр)', 'Объём (г)' ), 'orderby' => 'name_num' ),
		'quantity'      => array( 'slug' => 'kolichestvo', 'label' => 'Количество', 'names' => array( 'Количество (шт)' ), 'orderby' => 'name_num' ),
		'brand_country' => array( 'slug' => 'strana-brenda', 'label' => 'Страна бренда', 'names' => array(), 'orderby' => 'name' ),
	);

	/** Local attribute that repeats the brand. */
	public const MANUFACTURER = array( 'Производитель', 'Произвожитель', 'Произвоидитель' );

	/** Values the owner asked to offer although no product had them as they are. */
	private const SEED = array( 'actives' => array( 'Гиалуронат натрия', 'Салициловая кислота' ) );

	/** Characteristics that count as the size of a product. */
	public const SIZE = array( 'volume', 'weight', 'quantity' );

	public static function register_hooks(): void {
		foreach ( self::ATTRIBUTES as $row ) {
			if ( ! empty( $row['ordered'] ) ) {
				add_filter( 'woocommerce_taxonomy_args_pa_' . $row['slug'], array( self::class, 'keep_order' ) );
			}
		}
	}

	/** Core feature: with `sort` the order of assignment is stored, with `args` it is used on reading. */
	public static function keep_order( array $args ): array {
		$args['sort'] = true;
		$args['args'] = array( 'orderby' => 'term_order' );
		return $args;
	}

	/** @return array<string, array> */
	public static function all(): array {
		return self::ATTRIBUTES;
	}

	/** Taxonomy of a characteristic on this site; null while the attribute does not exist. */
	public static function taxonomy( string $key ): ?string {
		$row = self::ATTRIBUTES[ $key ] ?? null;
		if ( ! $row ) {
			return null;
		}
		$name = 'pa_' . $row['slug'];
		if ( taxonomy_exists( $name ) ) {
			return $name;
		}
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			if ( self::key( $attribute->attribute_label ) === self::key( $row['label'] ) ) {
				$name = wc_attribute_taxonomy_name( $attribute->attribute_name );
				return taxonomy_exists( $name ) ? $name : null;
			}
		}
		return null;
	}

	/** @return array<string, string> Key => taxonomy, only existing attributes. */
	public static function existing(): array {
		return array_filter( array_combine( array_keys( self::ATTRIBUTES ), array_map( array( self::class, 'taxonomy' ), array_keys( self::ATTRIBUTES ) ) ) );
	}

	/** Characteristic that a local attribute name means; null for any other attribute. */
	public static function by_name( string $name ): ?string {
		$wanted = self::key( $name );
		foreach ( self::ATTRIBUTES as $key => $row ) {
			if ( in_array( $wanted, array_map( array( self::class, 'key' ), array_merge( array( $row['label'] ), $row['names'] ) ), true ) ) {
				return $key;
			}
		}
		return null;
	}

	public static function is_manufacturer( string $name ): bool {
		return in_array( self::key( $name ), array_map( array( self::class, 'key' ), self::MANUFACTURER ), true );
	}

	/** Creates the missing global attributes and the seed values. @return string[] Labels of the created ones. */
	public static function create_missing(): array {
		$created = array();
		foreach ( self::ATTRIBUTES as $key => $row ) {
			if ( self::taxonomy( $key ) ) {
				continue;
			}
			$id = wc_create_attribute( array( 'name' => $row['label'], 'slug' => $row['slug'], 'type' => 'select', 'order_by' => $row['orderby'], 'has_archives' => false ) );
			if ( is_wp_error( $id ) ) {
				throw new \RuntimeException( $row['label'] . ': ' . $id->get_error_message() );
			}
			$name = 'pa_' . $row['slug'];
			$args = array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => false, 'rewrite' => false, 'public' => false );
			register_taxonomy( $name, array( 'product' ), apply_filters( "woocommerce_taxonomy_args_{$name}", $args ) );
			// WooCommerce fills this list only at the start of a request.
			$GLOBALS['wc_product_attributes'][ $name ] = wc_get_attribute_taxonomies()[ 'id:' . $id ];
			$created[] = $row['label'];
		}
		foreach ( self::SEED as $key => $values ) {
			foreach ( $values as $value ) {
				Terms::find_or_create( self::taxonomy( $key ), $value );
			}
		}
		return $created;
	}

	/** Taxonomies offered for new products by default. @return string[] */
	public static function default_taxonomies(): array {
		$keys = array_keys( array_filter( self::ATTRIBUTES, static fn( $row ) => ! empty( $row['default'] ) ) );
		return array_values( array_filter( array_map( array( self::class, 'taxonomy' ), $keys ) ) );
	}

	/** Own list of each category that has one. @return array<int, string[]> */
	public static function category_lists(): array {
		$out   = array();
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids', 'meta_key' => self::CATEGORY_META, 'meta_compare' => 'EXISTS' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- a few dozen categories, product edit screen only.
		foreach ( is_wp_error( $terms ) ? array() : $terms as $id ) {
			$out[ (int) $id ] = array_values( array_filter( (array) get_term_meta( $id, self::CATEGORY_META, true ), 'taxonomy_exists' ) );
		}
		return $out;
	}

	/** Comparable form of a name: case, «ё», spaces, Latin look-alikes and quotes do not matter. */
	public static function key( string $text ): string {
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = str_replace( array( 'ё', '™', '®', '«', '»', '"', '’' ), array( 'е', '', '', '', '', '', "'" ), mb_strtolower( $text ) );
		if ( preg_match( '~\p{Cyrillic}~u', $text ) ) {
			$text = strtr( $text, array( 'a' => 'а', 'b' => 'в', 'c' => 'с', 'e' => 'е', 'h' => 'н', 'k' => 'к', 'm' => 'м', 'o' => 'о', 'p' => 'р', 't' => 'т', 'x' => 'х', 'y' => 'у' ) );
		}
		$text = (string) preg_replace( '~\s*([()\-–—/+])\s*~u', '$1', $text );
		return trim( (string) preg_replace( '~[\s\x{00A0}]+~u', ' ', $text ), ' .,;:' );
	}

	/** Brand names compared without punctuation: «Dr. Althea» = «Dr.Althea», Cyrillic «Тorriden» = «Torriden». */
	public static function brand_key( string $name ): string {
		$name = mb_strtolower( remove_accents( html_entity_decode( $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		$name = strtr( $name, array( 'а' => 'a', 'в' => 'b', 'с' => 'c', 'е' => 'e', 'н' => 'h', 'к' => 'k', 'м' => 'm', 'о' => 'o', 'р' => 'p', 'т' => 't', 'х' => 'x', 'у' => 'y' ) );
		return (string) preg_replace( '~[^\p{L}\p{N}]+~u', '', $name );
	}
}
