<?php
/**
 * Where a product search form goes: a page with the LC catalog (query in ?q=, see
 * Catalog_Request::SEARCH_VAR), or, when no page is set, WooCommerce's product search
 * on the theme (?s=…&post_type=product).
 */

namespace LoveCosmetics\Widgets\Catalog;

defined( 'ABSPATH' ) || exit;

final class Search_Target {

	private function __construct(
		public readonly string $action,
		public readonly string $field,
		public readonly array $hidden
	) {}

	public static function for_page( string $page_url ): self {
		$page_url = trim( $page_url );
		if ( '' === $page_url || '#' === $page_url ) {
			return new self( home_url( '/' ), 's', array( 'post_type' => 'product' ) );
		}
		// A GET form drops the query string of its action, so keep it as hidden fields.
		$query = array();
		wp_parse_str( (string) wp_parse_url( $page_url, PHP_URL_QUERY ), $query );
		unset( $query[ Catalog_Request::SEARCH_VAR ] );
		return new self( strtok( $page_url, '?#' ), Catalog_Request::SEARCH_VAR, $query );
	}

	/** Link to the results for one term (search hints). */
	public function url( string $term ): string {
		return add_query_arg( array_map( 'rawurlencode', array_merge( $this->hidden, array( $this->field => $term ) ) ), $this->action );
	}

	/** Hidden inputs that go with the search field. */
	public function hidden_inputs(): string {
		$out = '';
		foreach ( $this->hidden as $name => $value ) {
			if ( is_scalar( $value ) ) {
				$out .= sprintf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( (string) $name ), esc_attr( (string) $value ) );
			}
		}
		return $out;
	}
}
