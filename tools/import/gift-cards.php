<?php
/**
 * Gift certificates as products: 50, 100 and 200 Br, virtual (no delivery), hidden from the catalogue
 * listing, bought from the certificates page. Picture: design image gift-card-<sum> (design-media.php
 * uploads it). Found by SKU, so a second run only brings name, price and picture back in line.
 * Run: tools/wp.sh eval-file /tools/import/gift-cards.php   (deploy.sh full runs it)
 */

defined( 'ABSPATH' ) || exit;

const LCGC_SUMS = array( 50, 100, 200 );

function lcgc_media_id( string $key ): int {
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => '_lc_media_key', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	return $ids ? (int) $ids[0] : 0;
}

function lcgc_save( int $sum ): string {
	$sku     = "lc-gift-$sum";
	$id      = wc_get_product_id_by_sku( $sku );
	$product = $id ? wc_get_product( $id ) : new WC_Product_Simple();
	$created = ! $id;
	if ( $created ) {
		$product->set_sku( $sku );
		$product->set_slug( "podarochnyj-sertifikat-$sum" );
	}
	$product->set_name( "Подарочный сертификат $sum Br" );
	$product->set_status( 'publish' );
	$product->set_regular_price( (string) $sum );
	$product->set_virtual( true );
	$product->set_manage_stock( false );
	$product->set_stock_status( 'instock' );
	$product->set_catalog_visibility( 'hidden' );
	$product->set_reviews_allowed( false );
	$product->set_short_description( "Подарочный сертификат LoveCosmetics номиналом $sum Br." );
	$image = lcgc_media_id( "gift-card-$sum" );
	if ( $image ) {
		$product->set_image_id( $image );
	}
	$product->save();
	return ( $created ? 'создан' : 'обновлён' ) . ": {$product->get_name()} (#{$product->get_id()})" . ( $image ? '' : ', без картинки' );
}

foreach ( LCGC_SUMS as $sum ) {
	WP_CLI::log( lcgc_save( $sum ) );
}
WP_CLI::success( 'Подарочные сертификаты: ' . count( LCGC_SUMS ) . '.' );
