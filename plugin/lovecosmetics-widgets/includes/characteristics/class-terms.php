<?php
/**
 * Values of the global attributes: search that ignores case, «ё», look-alike letters and the
 * dictionary's other spellings, so one value is never created twice.
 */

namespace LoveCosmetics\Widgets\Characteristics;

defined( 'ABSPATH' ) || exit;

final class Terms {

	/** @var array<string, array<string, \WP_Term>> */
	private static array $index = array();

	public static function find( string $taxonomy, string $value ): ?\WP_Term {
		$index = self::index( $taxonomy );
		foreach ( self::spellings( $taxonomy, $value ) as $spelling ) {
			$key = self::key( $taxonomy, $spelling );
			if ( isset( $index[ $key ] ) ) {
				return $index[ $key ];
			}
		}
		return null;
	}

	public static function find_or_create( string $taxonomy, string $value ): \WP_Term {
		$term = self::find( $taxonomy, $value );
		if ( $term ) {
			return $term;
		}
		$result = wp_insert_term( $value, $taxonomy );
		if ( is_wp_error( $result ) ) {
			throw new \RuntimeException( $taxonomy . ' «' . $value . '»: ' . $result->get_error_message() );
		}
		unset( self::$index[ $taxonomy ] );
		return get_term( $result['term_id'], $taxonomy );
	}

	/** Other spellings by value name, for the search field in the product editor. @return array<string, string> */
	public static function search_words(): array {
		$out = array();
		foreach ( Normalizer::dictionary() as $value => $names ) {
			$out[ Registry::key( $value ) ] = implode( ' | ', array_merge( $names['ru'], array_map( static fn( $n ) => rtrim( $n, ' *' ), $names['inci'] ) ) );
		}
		return $out;
	}

	public static function flush(): void {
		self::$index = array();
	}

	/** @return string[] The value itself first, then the dictionary's spellings of it. */
	private static function spellings( string $taxonomy, string $value ): array {
		if ( Registry::taxonomy( 'actives' ) !== $taxonomy ) {
			return array( $value );
		}
		$known = Normalizer::normalize( 'actives', $value )['values'];
		if ( 1 !== count( $known ) ) {
			return array( $value );
		}
		return array_merge( array( $value, $known[0] ), Normalizer::dictionary()[ $known[0] ]['ru'] ?? array() );
	}

	/** Numbers are compared as numbers: «1,2» = «1.2» = «1,20». */
	private static function key( string $taxonomy, string $value ): string {
		if ( preg_match( '~^\s*(\d+(?:[.,]\d+)?)\s*(?:мл|г|гр|шт)?\.?\s*$~iu', $value, $m ) ) {
			return 'n' . (float) str_replace( ',', '.', $m[1] );
		}
		return Registry::key( $value );
	}

	private static function index( string $taxonomy ): array {
		if ( ! isset( self::$index[ $taxonomy ] ) ) {
			self::$index[ $taxonomy ] = array();
			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'orderby' => 'term_id' ) );
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				self::$index[ $taxonomy ][ self::key( $taxonomy, $term->name ) ] ??= $term;
			}
		}
		return self::$index[ $taxonomy ];
	}
}
