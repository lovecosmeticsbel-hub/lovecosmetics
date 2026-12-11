<?php
/**
 * Integration tests: gift certificates are products. Three nominals (50, 100, 200 Br) exist as
 * virtual products, the certificates page puts the chosen one in the cart, and the link lands on
 * a clean cart address (a refresh does not add it again).
 * Local site, after tools/import/gift-cards.php and building pages/certificates.json:
 *   tools/wp.sh eval-file /tools/tests/gift-cards.php
 * Exits with code 1 on any failure.
 */

use LoveCosmetics\Widgets\Cart\Buy_Link;
use LoveCosmetics\Widgets\Components\Link_Target;
use LoveCosmetics\Widgets\Components\Page_Content;

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

WP_CLI::log( 'Products' );
$cards = array();
foreach ( array( 50, 100, 200 ) as $sum ) {
	$product = wc_get_product( wc_get_product_id_by_sku( "lc-gift-$sum" ) );
	$check( "certificate $sum Br exists", $product instanceof WC_Product );
	if ( ! $product instanceof WC_Product ) {
		continue;
	}
	$cards[ $sum ] = $product;
	$check( "$sum Br: price $sum", (float) $product->get_price() === (float) $sum, (string) $product->get_price() );
	$check( "$sum Br: virtual, no delivery", $product->is_virtual() );
	$check( "$sum Br: can be bought", $product->is_purchasable() && $product->is_in_stock() );
	$check( "$sum Br: has a picture", $product->get_image_id() > 0 );
	$check( "$sum Br: not in the catalogue listing", 'hidden' === $product->get_catalog_visibility() );
}
if ( 3 !== count( $cards ) ) {
	WP_CLI::halt( 1 );
}

WP_CLI::log( 'Link that puts a product in the cart' );
$id   = $cards[100]->get_id();
$url  = Link_Target::resolve( array( 'link_type' => 'add_to_cart', 'link_add_to_cart' => (string) $id ) )['url'];
$args = array();
wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $args );
$check( 'link goes to the cart', str_starts_with( $url, wc_get_cart_url() ), $url );
$check( 'link adds this product', (string) $id === ( $args['add-to-cart'] ?? '' ), $url );
$draft = wp_insert_post( array( 'post_type' => 'product', 'post_status' => 'draft', 'post_title' => 'lc test draft' ) );
$check( 'no link to a product that cannot be bought', '' === Link_Target::resolve( array( 'link_type' => 'add_to_cart', 'link_add_to_cart' => (string) $draft ) )['url'] );
wp_delete_post( $draft, true );
$check( 'after adding, lands on the clean cart address', wc_get_cart_url() === Buy_Link::redirect( false, array( Buy_Link::PARAM => '1' ) ) );
$check( 'other add-to-cart requests keep their behaviour', false === Buy_Link::redirect( false, array() ) );

WP_CLI::log( 'Cart' );
wc_load_cart();
WC()->cart->empty_cart();
WC()->cart->add_to_cart( $id );
$check( 'certificate goes into the cart', 1 === WC()->cart->get_cart_contents_count() && 100.0 === (float) WC()->cart->get_subtotal() );
$check( 'cart with only a certificate needs no delivery', ! WC()->cart->needs_shipping() );
WC()->cart->empty_cart();

WP_CLI::log( 'Certificates page' );
$page = get_page_by_path( 'lc-certificates-draft' ) ?: get_page_by_path( 'sertifikaty' );
$check( 'certificates page exists (build pages/certificates.json)', $page instanceof WP_Post );
$html = $page instanceof WP_Post ? Page_Content::html( $page->ID ) : '';
preg_match( '~<section[^>]*lc-split[\s\S]*?</section>~', $html, $split );
$split = $split[0] ?? '';
foreach ( $cards as $sum => $product ) {
	$check( "$sum Br chip puts it in the cart", (bool) preg_match( '~<a [^>]*href="[^"]*add-to-cart=' . $product->get_id() . '[^"]*"[^>]*>' . $sum . ' Br</a>~', $split ) );
}
$check( '«Купить сертификат» puts 100 Br in the cart', (bool) preg_match( '~href="[^"]*add-to-cart=' . $id . '[^"]*"[^>]*>[\s\S]{0,200}Купить сертификат~', $split ) );
$check( 'no promise of e-mail delivery', ! str_contains( $split, 'на почту' ) );

WP_CLI::log( "\n$lc_passed passed, $lc_failed failed" );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
