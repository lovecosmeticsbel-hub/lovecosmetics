<?php
/**
 * Breadcrumb trail and its markup (schema.org BreadcrumbList microdata).
 * On real pages the trail is WooCommerce's own WC_Breadcrumb; for a category or brand picked
 * in a widget on another page it is built the same way WooCommerce builds it for that archive:
 * home → shop → parent categories → term.
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Breadcrumbs {

	/**
	 * @return array<int,array{0:string,1:string}> [label, url] pairs; the last one is the current page.
	 */
	public static function trail( ?\WP_Term $term, string $home, string $shop_label ): array {
		$crumbs = $term && $term !== Term_Context::viewed() ? self::term_trail( $term, $home ) : self::native_trail( $home );

		// Elementor preview requests have no query context: fall back to home + this page.
		if ( count( $crumbs ) < 2 && '' !== get_the_title() ) {
			$crumbs[] = array( get_the_title(), '' );
		}
		return self::rename_shop( $crumbs, $shop_label );
	}

	/** home → shop → the product's category with its parents → product (as WooCommerce does on a product page). */
	public static function product_trail( \WC_Product $product, string $home, string $shop_label ): array {
		$term   = self::main_category( $product );
		$crumbs = $term ? self::term_trail( $term, $home ) : self::term_trail_root( $home );
		if ( $term ) {
			$link = get_term_link( $term );
			$crumbs[ array_key_last( $crumbs ) ][1] = is_wp_error( $link ) ? '' : $link;
		}
		$crumbs[] = array( $product->get_name(), '' );
		return self::rename_shop( $crumbs, $shop_label );
	}

	/** The deepest category, the way WooCommerce picks it (wc_get_product_terms ordered by parent). */
	private static function main_category( \WC_Product $product ): ?\WP_Term {
		$terms = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'orderby' => 'parent', 'order' => 'DESC' ) );
		return $terms && $terms[0] instanceof \WP_Term ? $terms[0] : null;
	}

	/** WooCommerce endpoints whose own title is the page heading («Заказ принят»); the account keeps its H1. */
	private const HEADING_ENDPOINTS = array(
		'order-received' => true,
		'order-pay'      => true,
	);

	/**
	 * Gives the page's crumb a custom name. On a WooCommerce endpoint (/checkout/order-received/…,
	 * /my-account/orders/) the last crumb is the endpoint, so the page is the one before it.
	 */
	public static function name_page( array $crumbs, string $name ): array {
		if ( ! $crumbs ) {
			return $crumbs;
		}
		$index = array_key_last( $crumbs );
		if ( '' !== self::endpoint() && count( $crumbs ) > 2 ) {
			--$index;
		}
		$crumbs[ $index ][0] = $name;
		return $crumbs;
	}

	/** Adds a crumb right after the first one (home): Главная → Блог → … ; skipped if already there. */
	public static function insert_parent( array $crumbs, string $label, string $url ): array {
		if ( count( $crumbs ) < 2 || in_array( $label, array_column( $crumbs, 0 ), true ) ) {
			return $crumbs;
		}
		array_splice( $crumbs, 1, 0, array( array( $label, $url ) ) );
		return $crumbs;
	}

	/** The endpoint title when it should be the H1, else ''. */
	public static function endpoint_heading(): string {
		$endpoint = self::endpoint();
		return isset( self::HEADING_ENDPOINTS[ $endpoint ] ) ? (string) WC()->query->get_endpoint_title( $endpoint ) : '';
	}

	private static function endpoint(): string {
		return function_exists( 'WC' ) && WC()->query && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() ? (string) WC()->query->get_current_endpoint() : '';
	}

	public static function render( array $crumbs ): string {
		if ( count( $crumbs ) < 2 ) {
			return '';
		}
		$last  = count( $crumbs ) - 1;
		$items = '';
		foreach ( array_values( $crumbs ) as $i => $crumb ) {
			$name  = wp_strip_all_tags( (string) $crumb[0] );
			$inner = $i < $last && ! empty( $crumb[1] )
				? sprintf( '<a itemprop="item" href="%1$s"><span itemprop="name">%2$s</span></a>', esc_url( $crumb[1] ), esc_html( $name ) )
				: sprintf( '<span itemprop="name"%2$s>%1$s</span>', esc_html( $name ), $i === $last ? ' aria-current="page"' : '' );
			$items .= sprintf( '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">%1$s<meta itemprop="position" content="%2$d"></li>', $inner, $i + 1 );
		}
		return sprintf( '<nav class="lc-crumbs" aria-label="%1$s"><ol itemscope itemtype="https://schema.org/BreadcrumbList">%2$s</ol></nav>', esc_attr__( 'Хлебные крошки', 'lovecosmetics-widgets' ), $items );
	}

	private static function native_trail( string $home ): array {
		if ( ! class_exists( '\WC_Breadcrumb' ) ) {
			return '' !== $home ? array( array( $home, home_url( '/' ) ) ) : array();
		}
		$trail = new \WC_Breadcrumb();
		if ( '' !== $home ) {
			$trail->add_crumb( $home, home_url( '/' ) );
		}
		return $trail->generate();
	}

	/** home → shop page (when it is published and not the front page). */
	private static function term_trail_root( string $home ): array {
		$crumbs = '' !== $home ? array( array( $home, home_url( '/' ) ) ) : array();
		$shop   = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0;
		if ( $shop > 0 && 'publish' === get_post_status( $shop ) && (int) get_option( 'page_on_front' ) !== $shop ) {
			$crumbs[] = array( get_the_title( $shop ), (string) get_permalink( $shop ) );
		}
		return $crumbs;
	}

	private static function term_trail( \WP_Term $term, string $home ): array {
		$crumbs = self::term_trail_root( $home );
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, $term->taxonomy );
			$link     = $ancestor instanceof \WP_Term ? get_term_link( $ancestor ) : '';
			if ( $ancestor instanceof \WP_Term && ! is_wp_error( $link ) ) {
				$crumbs[] = array( $ancestor->name, $link );
			}
		}
		$crumbs[] = array( $term->name, '' );
		return $crumbs;
	}

	/** The shop page crumb gets the store's own wording ("Каталог") instead of the page title. */
	private static function rename_shop( array $crumbs, string $label ): array {
		$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
		if ( '' === trim( $label ) || '' === $shop ) {
			return $crumbs;
		}
		foreach ( $crumbs as $i => $crumb ) {
			if ( ! empty( $crumb[1] ) && untrailingslashit( $crumb[1] ) === untrailingslashit( $shop ) ) {
				$crumbs[ $i ][0] = $label;
			}
		}
		return $crumbs;
	}
}
