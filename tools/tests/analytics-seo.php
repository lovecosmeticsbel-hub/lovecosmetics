<?php
/**
 * Integration tests: GA4 (settings, item data, cart event queue, purchase once per order, card data)
 * and SEO (robots.txt lines, noindex rules, canonical of term archives, sitemap exclusions).
 * Local site with products imported; run without --user (the cart of the current user is emptied):
 *   tools/wp.sh eval-file /tools/tests/analytics-seo.php
 * No e-mail leaves the site (pre_wp_mail). Sets a test Measurement ID for the run and restores the option afterwards. Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Analytics\Event_Queue;
use LoveCosmetics\Widgets\Analytics\Item_Data;
use LoveCosmetics\Widgets\Analytics\Page_Events;
use LoveCosmetics\Widgets\Analytics\Settings;
use LoveCosmetics\Widgets\Analytics\Tag;
use LoveCosmetics\Widgets\Analytics\Tracker;
use LoveCosmetics\Widgets\Seo\Canonical;
use LoveCosmetics\Widgets\Seo\Indexing;
use LoveCosmetics\Widgets\Seo\Robots;
use LoveCosmetics\Widgets\Seo\Sitemap;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

if ( get_current_user_id() ) {
	WP_CLI::error( 'Run without --user: the test empties the cart of the current user.' );
}

$saved_option = get_option( Settings::OPTION, null );
add_filter( 'pre_wp_mail', '__return_false' ); // Order status changes must not send e-mail.

/* ── Settings ─────────────────────────────────────────────────────── */

WP_CLI::log( 'GA4 settings' );
$check( 'valid id kept, upper-cased', 'G-ABC123XYZ9' === Settings::sanitize( array( 'measurement_id' => ' g-abc123xyz9 ' ) )['measurement_id'] );
$check( 'UA / GTM ids rejected', '' === Settings::sanitize( array( 'measurement_id' => 'UA-1234-1' ) )['measurement_id'] && '' === Settings::sanitize( array( 'measurement_id' => 'GTM-ABCD12' ) )['measurement_id'] );
$check( 'markup in id rejected', '' === Settings::sanitize( array( 'measurement_id' => 'G-AB"><script>' ) )['measurement_id'] );
$check( 'staff excluded by default', true === Settings::sanitize( array() )['exclude_staff'] );

update_option( Settings::OPTION, array( 'measurement_id' => 'G-TEST12345', 'exclude_staff' => true, 'debug' => false ) );
Tracker::reset();
// The plugin wires the storefront hooks at load only when an id was already saved.
if ( ! has_action( 'woocommerce_add_to_cart', array( Event_Queue::class, 'on_add' ) ) ) {
	Event_Queue::register_hooks();
	Tag::register_hooks();
}
$check( 'tracking on for a visitor', Tracker::is_active() );
$check( 'no conflicting GA plugin locally', array() === Tracker::conflicts() );
$conflict = static fn() => array( 'Other GA plugin' );
add_filter( 'lcw/analytics/conflicts', $conflict );
Tracker::reset();
$check( 'another GA plugin switches tracking off (no double events)', ! Tracker::is_active() );
remove_filter( 'lcw/analytics/conflicts', $conflict );
$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0] ?? null;
if ( $admin ) {
	wp_set_current_user( $admin->ID );
	Tracker::reset();
	$check( 'administrator not tracked', ! Tracker::is_active() );
	wp_set_current_user( 0 );
}
Tracker::reset();

/* ── Item data ────────────────────────────────────────────────────── */

WP_CLI::log( 'GA4 items' );
$check( 'BYR reported as BYN', 'BYN' === Item_Data::currency( 'BYR' ) && 'EUR' === Item_Data::currency( 'EUR' ) );

$simple = wc_get_products( array( 'limit' => 1, 'type' => 'simple', 'status' => 'publish', 'stock_status' => 'instock', 'virtual' => false, 'category' => array( get_term( (int) get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ), 'fields' => 'ids', 'number' => 1 ) )[0] )->slug ) ) )[0] ?? null;
if ( ! $simple ) {
	WP_CLI::error( 'No simple product in stock: import products first.' );
}
$item = Item_Data::from_product( $simple, 2 );
$check( 'item_id = SKU or id', $item['item_id'] === ( $simple->get_sku() ?: (string) $simple->get_id() ) );
$check( 'item_name = product name', $item['item_name'] === $simple->get_name() );
$check( 'price = shown price', abs( $item['price'] - (float) wc_get_price_to_display( $simple ) ) < 0.01 );
$check( 'quantity kept', 2 === $item['quantity'] );
$check( 'category path starts at the top level', isset( $item['item_category'] ) && 0 === get_term_by( 'name', $item['item_category'], 'product_cat' )->parent, wp_json_encode( $item, JSON_UNESCAPED_UNICODE ) );
$gift = wc_get_products( array( 'limit' => 1, 'sku' => 'lc-gift-50' ) )[0] ?? null;
if ( $gift && ! array_diff( $gift->get_category_ids(), array( (int) get_option( 'default_product_cat' ) ) ) ) {
	$check( '"Uncategorized" is not reported as a category', ! isset( Item_Data::from_product( $gift )['item_category'] ) );
}

// A product on sale: price and discount from WooCommerce.
$orig_sale = $simple->get_sale_price();
$regular   = (float) $simple->get_regular_price();
if ( $regular > 2 ) {
	$simple->set_sale_price( (string) ( $regular - 1 ) );
	$simple->save();
	$sale_item = Item_Data::from_product( wc_get_product( $simple->get_id() ) );
	$check( 'sale: discount = regular − sale', abs( ( $sale_item['discount'] ?? 0 ) - 1.0 ) < 0.01, wp_json_encode( $sale_item ) );
	$simple->set_sale_price( $orig_sale );
	$simple->save();
}

$variable = wc_get_products( array( 'limit' => 1, 'type' => 'variable', 'status' => 'publish' ) )[0] ?? null;
$variation = $variable ? wc_get_product( $variable->get_children()[0] ?? 0 ) : null;
if ( $variation instanceof WC_Product_Variation ) {
	$v_item = Item_Data::from_product( $variation );
	$check( 'variation reported under its parent', $v_item['item_id'] === ( $variable->get_sku() ?: (string) $variable->get_id() ) && $v_item['item_name'] === $variable->get_name() );
	$check( 'variation has item_variant', ! empty( $v_item['item_variant'] ), wp_json_encode( $v_item ) );
}

/* ── Cart events ──────────────────────────────────────────────────── */

WP_CLI::log( 'GA4 cart events' );
wc_load_cart();
WC()->cart->empty_cart();
Event_Queue::take();
$names = static fn( array $events ): array => array_map( static fn( $e ) => $e['name'] . ':' . ( $e['params']['items'][0]['quantity'] ?? '' ), $events );

$key = WC()->cart->add_to_cart( $simple->get_id(), 1 );
$check( 'add → add_to_cart ×1', array( 'add_to_cart:1' ) === $names( Event_Queue::take() ) );
WC()->cart->add_to_cart( $simple->get_id(), 2 );
$check( 'adding to an existing line → one add_to_cart ×2 (no extra quantity event)', array( 'add_to_cart:2' ) === $names( Event_Queue::take() ) );
WC()->cart->set_quantity( $key, 5 );
$check( 'quantity 3 → 5 → add_to_cart ×2', array( 'add_to_cart:2' ) === $names( Event_Queue::take() ) );
WC()->cart->set_quantity( $key, 1 );
$check( 'quantity 5 → 1 → remove_from_cart ×4', array( 'remove_from_cart:4' ) === $names( Event_Queue::take() ) );
WC()->cart->remove_cart_item( $key );
$removed = Event_Queue::take();
$check( 'remove line → remove_from_cart ×1', array( 'remove_from_cart:1' ) === $names( $removed ) );
$check( 'event value = price × quantity, currency set', abs( $removed[0]['params']['value'] - $item['price'] ) < 0.01 && 'BYN' === $removed[0]['params']['currency'] );
WC()->cart->restore_cart_item( $key );
$check( 'undo remove → add_to_cart', array( 'add_to_cart:1' ) === $names( Event_Queue::take() ) );
$check( 'queue emptied by take()', array() === Event_Queue::take() );
WC()->cart->add_to_cart( $simple->get_id(), 1 );
$fragments = Tag::cart_fragments( array() );
$check( 'cart fragments carry the waiting events', str_contains( $fragments['script#lcw-ga-queue'] ?? '', '"add_to_cart"' ) );
$check( 'fragment JSON cannot close the script element', ! preg_match( '#</script>.*</script>#s', $fragments['script#lcw-ga-queue'] ?? '' ) );

$payload = Item_Data::cart_payload();
$check( 'cart payload: items and value', $payload && 1 === count( $payload['items'] ) && $payload['value'] > 0 );
WC()->cart->empty_cart();
Event_Queue::take();

/* ── Purchase once ────────────────────────────────────────────────── */

WP_CLI::log( 'GA4 purchase' );
$order = wc_create_order();
$order->add_product( $simple, 2 );
$order->set_currency( 'BYR' );
$order->calculate_totals();
$order->set_status( 'on-hold' );
$order->save();
$p = Item_Data::order_payload( $order );
$check( 'purchase: transaction_id = order number', (string) $order->get_order_number() === $p['transaction_id'] );
$check( 'purchase: value = order total, currency BYN', abs( $p['value'] - (float) $order->get_total() ) < 0.01 && 'BYN' === $p['currency'] );
$check( 'purchase: item quantity 2', 2 === ( $p['items'][0]['quantity'] ?? 0 ) );

// The thank-you page, as WooCommerce routes it.
global $wp;
$wp->query_vars['order-received'] = $order->get_id();
$_GET['key']                      = $order->get_order_key();
$received = static function () {
	return true;
};
add_filter( 'woocommerce_is_order_received_page', $received );
$first  = array_column( Page_Events::current(), 'name' );
$second = array_column( Page_Events::current(), 'name' );
$check( 'purchase sent on the first visit', in_array( 'purchase', $first, true ) );
$check( 'purchase not sent again on reload', ! in_array( 'purchase', $second, true ) );
$_GET['key'] = 'wrong';
$other       = wc_create_order();
$other->add_product( $simple, 1 );
$other->calculate_totals();
$other->save();
$wp->query_vars['order-received'] = $other->get_id();
$check( 'no purchase without the right order key', ! in_array( 'purchase', array_column( Page_Events::current(), 'name' ), true ) );
remove_filter( 'woocommerce_is_order_received_page', $received );
unset( $wp->query_vars['order-received'], $_GET['key'] );
$order->delete( true );
$other->delete( true );

/* ── Product card ─────────────────────────────────────────────────── */

WP_CLI::log( 'Product card' );
$html = LoveCosmetics\Widgets\Components\Product_Card::render( $simple, array(), array( 'list_name' => 'Хиты' ) );
$check( 'card carries data-lc-item with the list name', (bool) preg_match( '/data-lc-item="([^"]+)"/', $html, $m ) && 'Хиты' === ( json_decode( html_entity_decode( $m[1], ENT_QUOTES ), true )['item_list_name'] ?? '' ) );
update_option( Settings::OPTION, array( 'measurement_id' => '' ) );
Tracker::reset();
$check( 'no data-lc-item when analytics is off', ! str_contains( LoveCosmetics\Widgets\Components\Product_Card::render( $simple ), 'data-lc-item' ) );

/* ── SEO ──────────────────────────────────────────────────────────── */

WP_CLI::log( 'SEO: robots.txt' );
$core = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: https://example.by/wp-sitemap.xml\n";
$txt  = Robots::txt( $core, '1' );
$group = explode( "\n\n", $txt )[0];
$check( 'action URLs disallowed inside the User-agent: * group', str_contains( $group, 'Disallow: /*remove_item=' ) && str_contains( $group, 'Disallow: /*?wc-ajax=' ) );
$check( 'Sitemap line kept', str_contains( $txt, 'Sitemap: https://example.by/wp-sitemap.xml' ) );
$check( 'no page paths blocked (noindex must stay readable)', ! preg_match( '#Disallow: /(cart|checkout|my-account|catalog)#', $txt ) );
$check( 'closed site left alone', "User-agent: *\nDisallow: /\n" === Robots::txt( "User-agent: *\nDisallow: /\n", '0' ) );

WP_CLI::log( 'SEO: noindex' );
$closed = Indexing::closed_page_ids();
foreach ( array( 'cart', 'checkout', 'myaccount' ) as $wc_page ) {
	$id = (int) wc_get_page_id( $wc_page );
	if ( $id > 0 ) {
		$check( "WooCommerce {$wc_page} page closed", in_array( $id, $closed, true ) );
	}
}
$_GET = array( 'orderby' => 'price' );
$check( 'sorted listing is narrowed', Indexing::is_narrowed_request() );
$_GET = array( 'filter_brand' => array( 'a' ) );
$check( 'filtered listing is narrowed', Indexing::is_narrowed_request() );
$_GET = array( 'filter_brand' => '', 'product-page' => '2' );
$check( 'empty filter and pagination are not narrowing', ! Indexing::is_narrowed_request() );
$_GET = array( 'q' => 'крем' );
$check( 'catalog search is narrowed', Indexing::is_narrowed_request() );
$_GET = array();

WP_CLI::log( 'SEO: canonical' );
$cat = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 1, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) )[0] ?? null;
if ( $cat ) {
	global $wp_query;
	$wp_query = new WP_Query( array( 'product_cat' => $cat->slug ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- test of the archive context.
	$wp_query->queried_object    = $cat;
	$wp_query->queried_object_id = $cat->term_id;
	$check( 'category archive canonical = term link', get_term_link( $cat ) === Canonical::archive_url(), Canonical::archive_url() );
	set_query_var( 'paged', 3 );
	$check( 'page 3 canonical points to itself', str_ends_with( untrailingslashit( Canonical::archive_url() ), '/page/3' ), Canonical::archive_url() );
	set_query_var( 'paged', 0 );
	$_GET = array( 'product-page' => '2', 'orderby' => 'price' );
	$check( 'LC catalog page 2 keeps product-page, drops sorting', str_contains( Canonical::archive_url(), 'product-page=2' ) && ! str_contains( Canonical::archive_url(), 'orderby' ) );
	$_GET = array();
	wp_reset_query();
}

WP_CLI::log( 'SEO: currency in WooCommerce markup' );
$markup = LoveCosmetics\Widgets\Seo\Schema_Currency::fix(
	array(
		'@type'  => 'Product',
		'offers' => array(
			array(
				'priceCurrency'      => 'BYR',
				'priceSpecification' => array( array( 'priceCurrency' => 'BYR', 'price' => '10' ) ),
			),
		),
	)
);
$check( 'offer currency BYR → BYN', 'BYN' === $markup['offers'][0]['priceCurrency'] );
$check( 'nested priceSpecification BYR → BYN', 'BYN' === $markup['offers'][0]['priceSpecification'][0]['priceCurrency'] );
$check( 'other currencies untouched', 'EUR' === LoveCosmetics\Widgets\Seo\Schema_Currency::fix( array( 'priceCurrency' => 'EUR' ) )['priceCurrency'] );
$check( 'price left as is', '10' === $markup['offers'][0]['priceSpecification'][0]['price'] );

WP_CLI::log( 'SEO: sitemap' );
$check( 'author sitemap removed', false === Sitemap::provider( new stdClass(), 'users' ) );
$check( 'only taxonomies with pages', array( 'product_cat', 'product_brand', 'category' ) === array_keys( Sitemap::taxonomies( array( 'product_cat' => 1, 'product_brand' => 1, 'category' => 1, 'product_tag' => 1, 'post_tag' => 1, 'post_format' => 1 ) ) ) );
$page_args = Sitemap::posts_query( array(), 'page' );
$check( 'service pages out of the sitemap', array() === array_diff( $closed, $page_args['post__not_in'] ?? array() ) );
$product_args = Sitemap::posts_query( array(), 'product' );
$check( 'hidden products out of the sitemap', 'NOT IN' === ( $product_args['tax_query'][0]['operator'] ?? '' ) );

/* ── Restore ──────────────────────────────────────────────────────── */

if ( null === $saved_option ) {
	delete_option( Settings::OPTION );
} else {
	update_option( Settings::OPTION, $saved_option );
}

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
