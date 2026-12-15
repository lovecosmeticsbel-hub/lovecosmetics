<?php
/**
 * Integration tests: the product card's sale badge. For a product with a volume choice the badge
 * belongs to the chosen variation, not to the product as a whole. Builds its own products and
 * deletes them at the end:
 *   tools/wp.sh eval-file /tools/tests/product-card.php
 * Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Components\Card_Data;
use LoveCosmetics\Widgets\Components\Product_Card;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

/** Variable product with one local attribute «Объём»: [label => [regular, sale]]. */
$make_variable = static function ( array $volumes, string $default ): WC_Product_Variable {
	$attribute = new WC_Product_Attribute();
	$attribute->set_name( 'Объём' );
	$attribute->set_options( array_keys( $volumes ) );
	$attribute->set_visible( true );
	$attribute->set_variation( true );

	$product = new WC_Product_Variable();
	$product->set_name( 'lc test card variable' );
	$product->set_status( 'publish' );
	$product->set_attributes( array( $attribute ) );
	$product->set_default_attributes( array( sanitize_title( 'Объём' ) => $default ) );
	$product->save();

	foreach ( $volumes as $label => [ $regular, $sale ] ) {
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $product->get_id() );
		$variation->set_attributes( array( sanitize_title( 'Объём' ) => $label ) );
		$variation->set_regular_price( (string) $regular );
		$variation->set_sale_price( null === $sale ? '' : (string) $sale );
		$variation->set_stock_status( 'instock' );
		$variation->save();
	}
	WC_Product_Variable::sync( $product->get_id() );
	return wc_get_product( $product->get_id() );
};

$badge = static function ( string $html ): ?array {
	if ( ! preg_match( '~<span class="lc-tag lc-tag--sale" data-lc-sale-badge( hidden)?>([^<]*)</span>~u', $html, $m ) ) {
		return null;
	}
	return array( 'hidden' => '' !== $m[1], 'text' => $m[2] );
};
$chip_discounts = static function ( string $html ): array {
	if ( ! preg_match( '~data-lc-variants="([^"]*)"~', $html, $m ) ) {
		return array();
	}
	$out = array();
	foreach ( (array) json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true ) as $variant ) {
		$out[ $variant['label'] ] = (int) $variant['discount'];
	}
	return $out;
};

$created = array();

WP_CLI::log( 'Chosen variation without a discount' );
$product   = $make_variable( array( '50 мл' => array( 40, null ), '100 мл' => array( 60, 45 ) ), '50 мл' );
$created[] = $product->get_id();
$html      = Product_Card::render( $product );
$b         = $badge( $html );
$check( 'variable product is on sale as a whole', $product->is_on_sale() );
$check( 'card data: discount of the chosen variation is 0', 0 === Card_Data::from_product( $product, array() )['discount'] );
$check( 'sale badge present but hidden', null !== $b && $b['hidden'] && '' === $b['text'], wp_json_encode( $b ) );
$check( 'no visible discount anywhere on the card', ! preg_match( '~lc-tag--sale"[^>]*>−~u', $html ) );
$check( 'variation data carries each variation\'s discount', array( '50 мл' => 0, '100 мл' => 25 ) === $chip_discounts( $html ), wp_json_encode( $chip_discounts( $html ), JSON_UNESCAPED_UNICODE ) );
$check( 'price of the chosen variation is not crossed out', ! str_contains( $html, 'lc-card__price--sale' ) );

WP_CLI::log( 'Chosen variation with a discount' );
$product->set_default_attributes( array( sanitize_title( 'Объём' ) => '100 мл' ) );
$product->save();
$product = wc_get_product( $product->get_id() );
$html    = Product_Card::render( $product );
$b       = $badge( $html );
$check( 'sale badge visible with its percent', null !== $b && ! $b['hidden'] && '−25%' === $b['text'], wp_json_encode( $b, JSON_UNESCAPED_UNICODE ) );
$check( 'crossed-out price shown', str_contains( $html, 'lc-card__price--sale' ) );

WP_CLI::log( 'Badge toggles' );
$html = Product_Card::render( $product, array( 'discount' => false ) );
$check( 'discount badge off in settings → no badge at all', null === $badge( $html ) );
$html = Product_Card::render( $product, array( 'badges' => false ) );
$check( 'badges off → no badge at all', null === $badge( $html ) );

WP_CLI::log( 'Products without chips' );
$simple = new WC_Product_Simple();
$simple->set_name( 'lc test card simple' );
$simple->set_status( 'publish' );
$simple->set_regular_price( '50' );
$simple->set_sale_price( '40' );
$simple->save();
$created[] = $simple->get_id();
$b         = $badge( Product_Card::render( $simple ) );
$check( 'simple product on sale: visible badge −20%', null !== $b && ! $b['hidden'] && '−20%' === $b['text'] );
$simple->set_sale_price( '' );
$simple->save();
$check( 'simple product without sale: no badge', null === $badge( Product_Card::render( wc_get_product( $simple->get_id() ) ) ) );

$script = (string) file_get_contents( LCW_DIR . 'assets/js/card.js' );
$check( 'card.js switches the badge with the chosen variation', str_contains( $script, 'data-lc-sale-badge' ) && str_contains( $script, 'lc:variant-change' ) && str_contains( $script, 'variant.discount' ) );

WP_CLI::log( 'Carousel: arrows above the track, pagination under it (home, pages/home.json)' );
$home = get_page_by_path( 'lc-home-draft' );
$html = $home ? LoveCosmetics\Widgets\Components\Page_Content::html( $home->ID ) : '';
preg_match_all( '~<div class="lc-pcol__body" data-lc-carousel=.*?lc-pcol__main"?>.*?(?=<div class="lc-pcol__footer"|<div class="lc-pcol__body"|</section>|$)~s', $html, $bodies );
$ok = array_filter(
	$bodies[0],
	static function ( $b ) {
		$top   = strpos( $b, '<div class="lc-nav lc-nav--top"><div class="lc-arrows">' );
		$track = strpos( $b, 'lc-track--carousel' );
		$under = strpos( $b, '<div class="lc-nav"><div class="lc-progress"' );
		return false !== $top && false !== $track && false !== $under && $top < $track && $track < $under
			&& 1 === substr_count( $b, 'data-lc-next' );
	}
);
$check( 'every home carousel: arrows above, progress under, one pair of arrows', count( $bodies[0] ) >= 2 && count( $ok ) === count( $bodies[0] ), count( $ok ) . ' of ' . count( $bodies[0] ) );

foreach ( $created as $id ) {
	$p = wc_get_product( $id );
	if ( $p ) {
		foreach ( $p->get_children() as $child ) {
			wp_delete_post( $child, true );
		}
		$p->delete( true );
	}
}

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
