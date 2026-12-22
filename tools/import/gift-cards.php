<?php
/**
 * Gift products, both kinds in every nominal of Gift_Cards\Catalog (50 to 500 Br in steps of 50):
 * electronic certificates (virtual, sent by the manager to the recipient's e-mail) and plastic cards
 * (delivered like an order). Shown in the catalogue and search, in the category LCGC_CATEGORY (created when
 * missing; its description is the lead under the category heading), and bought from the gift page as well.
 * Picture: design image gift-card-<sum> / gift-plastic-<sum> (design-media.php uploads it).
 * Found by SKU, so a second run only brings name, price and picture back in line.
 * Run: tools/wp.sh eval-file /tools/import/gift-cards.php   (deploy.sh full runs it)
 */

use LoveCosmetics\Widgets\Gift_Cards\Catalog;

defined( 'ABSPATH' ) || exit;

const LCGC_TEXTS = array(
	Catalog::ECERT => 'Электронный подарочный сертификат LoveCosmetics номиналом %d Br. Менеджер отправит его на почту получателя после оплаты.',
	Catalog::CARD  => 'Пластиковая подарочная карта LoveCosmetics номиналом %d Br в конверте. Доставка как у обычного заказа.',
);

const LCGC_CATEGORY = array(
	'slug'        => 'podarochnye-sertifikaty',
	'name'        => 'Подарочные сертификаты',
	// Lead under the category heading (LC page head shows the term description) and Yoast's description.
	'description' => 'Электронный сертификат придёт получателю на почту, пластиковая карта — в конверте с доставкой. Номиналы от 50 до 500 Br.',
);

function lcgc_category_id(): int {
	$term = get_term_by( 'slug', LCGC_CATEGORY['slug'], 'product_cat' );
	if ( $term ) {
		wp_update_term( (int) $term->term_id, 'product_cat', array( 'description' => LCGC_CATEGORY['description'] ) );
		return (int) $term->term_id;
	}
	$made = wp_insert_term( LCGC_CATEGORY['name'], 'product_cat', array( 'slug' => LCGC_CATEGORY['slug'], 'description' => LCGC_CATEGORY['description'] ) );
	if ( is_wp_error( $made ) ) {
		WP_CLI::error( 'Категория подарочных сертификатов: ' . $made->get_error_message() );
	}
	return (int) $made['term_id'];
}

function lcgc_media_id( string $key ): int {
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => '_lc_media_key', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	return $ids ? (int) $ids[0] : 0;
}

function lcgc_save( string $kind, int $sum, int $category ): string {
	$spec    = Catalog::KINDS[ $kind ];
	$sku     = Catalog::sku( $kind, $sum );
	$id      = wc_get_product_id_by_sku( $sku );
	$product = $id ? wc_get_product( $id ) : new WC_Product_Simple();
	$created = ! $id;
	if ( $created ) {
		$product->set_sku( $sku );
		$product->set_slug( sprintf( $spec['slug'], $sum ) );
	}
	$product->set_name( sprintf( $spec['name'], $sum ) );
	$product->set_status( 'publish' );
	$product->set_regular_price( (string) $sum );
	$product->set_virtual( $spec['virtual'] );
	$product->set_manage_stock( false );
	$product->set_stock_status( 'instock' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_category_ids( array( $category ) );
	$product->set_reviews_allowed( false );
	$product->set_short_description( sprintf( LCGC_TEXTS[ $kind ], $sum ) );
	$image = lcgc_media_id( sprintf( $spec['image'], $sum ) );
	if ( $image ) {
		$product->set_image_id( $image );
	}
	$product->save();
	return ( $created ? 'создан' : 'обновлён' ) . ": {$product->get_name()} (#{$product->get_id()})" . ( $image ? '' : ', без картинки' );
}

if ( ! class_exists( Catalog::class ) ) {
	WP_CLI::error( 'Плагин lovecosmetics-widgets не активен.' );
}
$category = lcgc_category_id();
$count    = 0;
foreach ( array_keys( Catalog::KINDS ) as $kind ) {
	foreach ( Catalog::SUMS as $sum ) {
		WP_CLI::log( lcgc_save( $kind, $sum, $category ) );
		++$count;
	}
}
WP_CLI::success( "Подарочные сертификаты и карты: $count." );
