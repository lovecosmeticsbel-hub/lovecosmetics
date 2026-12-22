<?php
/**
 * The gift range: two kinds (electronic certificate sent by e-mail, plastic card delivered like an order)
 * in the same nominals. Each kind + sum is a WooCommerce product found by SKU (tools/import/gift-cards.php
 * creates them); this class maps between "kind + sum" and products.
 */

namespace LoveCosmetics\Widgets\Gift_Cards;

defined( 'ABSPATH' ) || exit;

final class Catalog {

	public const ECERT = 'ecert';
	public const CARD  = 'card';

	public const SUMS = array( 50, 100, 150, 200, 250, 300, 350, 400, 450, 500 );

	/** Product category of all gift products (slug). */
	public const CATEGORY = 'podarochnye-sertifikaty';

	/** Kind => product naming; %d is the sum. `virtual`: no delivery. */
	public const KINDS = array(
		self::ECERT => array(
			'sku'     => 'lc-gift-%d',
			'slug'    => 'podarochnyj-sertifikat-%d',
			'name'    => 'Подарочный сертификат %d Br',
			'image'   => 'gift-card-%d',
			'virtual' => true,
		),
		self::CARD  => array(
			'sku'     => 'lc-giftcard-%d',
			'slug'    => 'podarochnaya-karta-%d',
			'name'    => 'Подарочная карта %d Br',
			'image'   => 'gift-plastic-%d',
			'virtual' => false,
		),
	);

	/** Term id of CATEGORY; 0 when it does not exist. */
	public static function category_id(): int {
		$term = get_term_by( 'slug', self::CATEGORY, 'product_cat' );
		return $term instanceof \WP_Term ? (int) $term->term_id : 0;
	}

	public static function sku( string $kind, int $sum ): string {
		return sprintf( self::KINDS[ $kind ]['sku'], $sum );
	}

	/** Product id of kind + sum that can be bought now; 0 when there is none. */
	public static function product_id( string $kind, int $sum ): int {
		if ( ! isset( self::KINDS[ $kind ] ) || ! in_array( $sum, self::SUMS, true ) ) {
			return 0;
		}
		$product = wc_get_product( wc_get_product_id_by_sku( self::sku( $kind, $sum ) ) );
		return $product && 'publish' === $product->get_status() && $product->is_purchasable() && $product->is_in_stock()
			? $product->get_id()
			: 0;
	}

	/** Kind of a gift product, or null for any other product. */
	public static function kind_of( \WC_Product $product ): ?string {
		$sku = (string) $product->get_sku();
		foreach ( self::KINDS as $kind => $spec ) {
			foreach ( self::SUMS as $sum ) {
				if ( sprintf( $spec['sku'], $sum ) === $sku ) {
					return $kind;
				}
			}
		}
		return null;
	}

	/**
	 * What can be bought: kind => sum => product id. Kinds without products are left out.
	 *
	 * @return array<string, array<int, int>>
	 */
	public static function offers(): array {
		$offers = array();
		foreach ( array_keys( self::KINDS ) as $kind ) {
			foreach ( self::SUMS as $sum ) {
				$id = self::product_id( $kind, $sum );
				if ( $id ) {
					$offers[ $kind ][ $sum ] = $id;
				}
			}
		}
		return $offers;
	}
}
