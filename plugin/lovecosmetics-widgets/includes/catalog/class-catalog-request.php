<?php
/**
 * The visitor's catalog selection, read from the query string: chosen categories, brands,
 * attribute terms, price range, availability, sorting and page.
 *
 * Parameter names follow WooCommerce where it has them (orderby, min_price, max_price,
 * filter_<attribute>, product-page); categories and brands use filter_cat / filter_brand,
 * because product_cat / product_brand would turn a page request into a taxonomy archive.
 * Values may come as a comma list (pretty URLs) or as an array (plain form submit).
 * The search query is read from ?q=, not ?s=: on a page, ?s= would make WordPress run its
 * own search instead of showing the page.
 */

namespace LoveCosmetics\Widgets\Catalog;

defined( 'ABSPATH' ) || exit;

final class Catalog_Request {

	public const PAGE_VAR  = 'product-page';
	public const CAT_VAR   = 'filter_cat';
	public const BRAND_VAR = 'filter_brand';
	public const STOCK_VAR = 'filter_stock';
	public const SALE_VAR  = 'filter_sale';
	public const SEARCH_VAR = 'q';

	private const SEARCH_MAX = 100;

	/**
	 * @param array<string,string[]> $terms taxonomy => chosen term slugs.
	 */
	private function __construct(
		public readonly array $terms,
		public readonly ?float $min_price,
		public readonly ?float $max_price,
		public readonly bool $in_stock,
		public readonly bool $on_sale,
		public readonly string $orderby,
		public readonly int $page,
		public readonly string $search = ''
	) {}

	/**
	 * @param string[] $taxonomies Taxonomies the widget filters by (product_cat, product_brand, pa_*).
	 * @param string[] $orders     Allowed orderby keys.
	 */
	public static function from_globals( array $taxonomies, array $orders, string $default_order, bool $with_search = false ): self {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public, read-only filters.
		$terms = array();
		foreach ( $taxonomies as $taxonomy ) {
			$slugs = self::list_value( $_GET[ self::var_for( $taxonomy ) ] ?? '' );
			if ( $slugs ) {
				$terms[ $taxonomy ] = $slugs;
			}
		}
		$orderby = sanitize_key( wp_unslash( $_GET['orderby'] ?? '' ) );

		$request = new self(
			$terms,
			self::price_value( $_GET['min_price'] ?? '' ),
			self::price_value( $_GET['max_price'] ?? '' ),
			'instock' === sanitize_key( wp_unslash( $_GET[ self::STOCK_VAR ] ?? '' ) ),
			'1' === sanitize_key( wp_unslash( $_GET[ self::SALE_VAR ] ?? '' ) ),
			in_array( $orderby, $orders, true ) ? $orderby : $default_order,
			max( 1, absint( $_GET[ self::PAGE_VAR ] ?? 1 ) ),
			$with_search ? self::search_value( $_GET[ self::SEARCH_VAR ] ?? '' ) : ''
		);
		// phpcs:enable
		return $request;
	}

	/** Query-string name for a taxonomy filter. */
	public static function var_for( string $taxonomy ): string {
		$map = array(
			'product_cat'   => self::CAT_VAR,
			'product_brand' => self::BRAND_VAR,
		);
		return $map[ $taxonomy ] ?? 'filter_' . wc_attribute_taxonomy_slug( $taxonomy );
	}

	public function is_filtered(): bool {
		return $this->terms || null !== $this->min_price || null !== $this->max_price || $this->in_stock || $this->on_sale;
	}

	public function has_term( string $taxonomy, string $slug ): bool {
		return in_array( $slug, $this->terms[ $taxonomy ] ?? array(), true );
	}

	/**
	 * Query args describing this selection (without the page), with optional changes;
	 * a null value removes the parameter.
	 */
	public function query_args( array $changes = array() ): array {
		$args = array();
		foreach ( $this->terms as $taxonomy => $slugs ) {
			$args[ self::var_for( $taxonomy ) ] = implode( ',', $slugs );
		}
		$args['min_price']     = $this->min_price;
		$args['max_price']     = $this->max_price;
		$args[ self::STOCK_VAR ] = $this->in_stock ? 'instock' : null;
		$args[ self::SALE_VAR ]  = $this->on_sale ? '1' : null;
		$args['orderby']       = $this->orderby;
		$args[ self::SEARCH_VAR ] = '' !== $this->search ? rawurlencode( $this->search ) : null;

		return array_filter( array_merge( $args, $changes ), static fn( $v ) => null !== $v && '' !== $v );
	}

	/** Same as query_args(), with plain (not URL-encoded) values for hidden form inputs. */
	public function form_args( array $changes = array() ): array {
		$args = $this->query_args( $changes );
		if ( isset( $args[ self::SEARCH_VAR ] ) && ! array_key_exists( self::SEARCH_VAR, $changes ) ) {
			$args[ self::SEARCH_VAR ] = $this->search;
		}
		return $args;
	}

	/** Args with one term removed from its filter. */
	public function without_term( string $taxonomy, string $slug ): array {
		$rest = array_diff( $this->terms[ $taxonomy ] ?? array(), array( $slug ) );
		return $this->query_args( array( self::var_for( $taxonomy ) => $rest ? implode( ',', $rest ) : null ) );
	}

	/** @return string[] */
	private static function list_value( $raw ): array {
		$raw   = is_array( $raw ) ? implode( ',', $raw ) : (string) $raw;
		$slugs = array_map( 'sanitize_title', explode( ',', wp_unslash( $raw ) ) );
		return array_values( array_unique( array_filter( $slugs ) ) );
	}

	private static function search_value( $raw ): string {
		$value = is_scalar( $raw ) ? sanitize_text_field( wp_unslash( (string) $raw ) ) : '';
		return trim( mb_substr( $value, 0, self::SEARCH_MAX ) );
	}

	private static function price_value( $raw ): ?float {
		$raw = is_scalar( $raw ) ? str_replace( ',', '.', trim( (string) wp_unslash( $raw ) ) ) : '';
		return is_numeric( $raw ) && (float) $raw >= 0 ? (float) $raw : null;
	}
}
