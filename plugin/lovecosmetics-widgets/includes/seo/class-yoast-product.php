<?php
/**
 * The product in Yoast's schema graph instead of WooCommerce's separate script: one graph per page,
 * the Product tied to its page (mainEntityOfPage) and sold by the store's Organization (seller).
 * The data itself is WooCommerce's (WC_Structured_Data::generate_product_data: price in BYN through
 * Schema_Currency, availability, offers of variations, brand, image), so it follows the shop as it changes.
 */

namespace LoveCosmetics\Widgets\Seo;

defined( 'ABSPATH' ) || exit;

final class Yoast_Product {

	/** Markup caught from WooCommerce while generating; null when not capturing. */
	private static ?array $captured = null;

	public static function register_hooks(): void {
		add_filter( 'wpseo_schema_graph', array( self::class, 'graph' ) );
	}

	/** @param mixed $graph Yoast's pieces. */
	public static function graph( $graph ) {
		if ( ! is_array( $graph ) || ! is_singular( 'product' ) ) {
			return $graph;
		}
		$product = wc_get_product( get_queried_object_id() );
		$data    = $product instanceof \WC_Product ? self::markup( $product ) : array();
		if ( ! $data ) {
			return $graph;
		}
		$page = self::webpage_id( $graph );
		if ( '' !== $page ) {
			$data['mainEntityOfPage'] = array( '@id' => $page );
		}
		$graph[] = self::with_seller( $data );
		return $graph;
	}

	/** WooCommerce's Product markup, kept from being printed separately in the footer. */
	public static function markup( \WC_Product $product ): array {
		if ( ! isset( WC()->structured_data ) ) {
			return array();
		}
		self::$captured = array();
		add_filter( 'woocommerce_structured_data_product', array( self::class, 'capture' ), 999 );
		WC()->structured_data->generate_product_data( $product );
		remove_filter( 'woocommerce_structured_data_product', array( self::class, 'capture' ), 999 );
		$data           = self::$captured;
		self::$captured = null;
		unset( $data['@context'] );
		return $data;
	}

	/** @param mixed $markup */
	public static function capture( $markup ): array {
		if ( null !== self::$captured && is_array( $markup ) ) {
			self::$captured = $markup;
			return array(); // WooCommerce keeps only data with a @type: nothing is left for its footer script.
		}
		return is_array( $markup ) ? $markup : array();
	}

	private static function webpage_id( array $graph ): string {
		foreach ( $graph as $piece ) {
			$types = (array) ( $piece['@type'] ?? array() );
			if ( array_intersect( $types, array( 'WebPage', 'ItemPage' ) ) && ! empty( $piece['@id'] ) ) {
				return (string) $piece['@id'];
			}
		}
		return '';
	}

	/** Offers are sold by the store's Organization of the graph rather than a copy of its name. */
	private static function with_seller( array $data ): array {
		$org = array( '@id' => trailingslashit( home_url() ) . '#organization' );
		foreach ( (array) ( $data['offers'] ?? array() ) as $i => $offer ) {
			if ( is_array( $offer ) ) {
				$data['offers'][ $i ]['seller'] = $org;
			}
		}
		return $data;
	}
}
