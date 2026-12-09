<?php
/**
 * Integration tests: wishlist (storage, REST, card heart), LC My account helpers (menu icons,
 * status pills), order-received styles and the account / wishlist / sale / brands / blog drafts.
 * Local site, after building pages/{wishlist,account,sale,brands,blog}.json:
 *   tools/wp.sh eval-file /tools/tests/account-wishlist.php
 * Runs as a guest (no --user): it switches to a temporary customer it creates and deletes.
 * Removes every post and user it creates. Exits with code 1 on any failure.
 */

use LoveCosmetics\Widgets\Wishlist\Store;
use LoveCosmetics\Widgets\Wishlist\Wishlist;
use LoveCosmetics\Widgets\Account\Nav_Icons;
use LoveCosmetics\Widgets\Account\Order_Status;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Page_Widgets;
use LoveCosmetics\Widgets\Components\Product_Card;

defined( 'ABSPATH' ) || exit;

if ( get_current_user_id() ) {
	WP_CLI::error( 'Run without --user: this test switches to a temporary customer and must not touch a real account.' );
}

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$classes = array( Store::class, Wishlist::class, Nav_Icons::class, Order_Status::class, 'LoveCosmetics\Widgets\Wishlist\Rest_Controller', 'LoveCosmetics\Widgets\Account\Hooks' );
$check( 'classes exist', count( array_filter( $classes, 'class_exists' ) ) === count( $classes ) );
if ( count( array_filter( $classes, 'class_exists' ) ) !== count( $classes ) ) {
	WP_CLI::halt( 1 );
}

require_once ABSPATH . 'wp-admin/includes/user.php';

/* ── Fixtures ─────────────────────────────────────────────────── */
$published = (int) ( wc_get_products( array( 'status' => 'publish', 'limit' => 1, 'return' => 'ids', 'visibility' => 'visible' ) )[0] ?? 0 );
$check( 'a published product exists', $published > 0 );
$draft_product = new WC_Product_Simple();
$draft_product->set_name( 'lc test draft product' );
$draft_product->set_status( 'draft' );
$draft_product->set_regular_price( '10' );
$draft = $draft_product->save();
$post  = wp_insert_post( array( 'post_type' => 'post', 'post_title' => 'lc test post', 'post_status' => 'publish' ) );
$user  = wp_insert_user( array( 'user_login' => 'lc_test_wishlist_' . wp_rand(), 'user_pass' => wp_generate_password(), 'user_email' => 'lc-test-' . wp_rand() . '@example.test', 'role' => 'customer' ) );
$check( 'fixtures created', $draft > 0 && $post > 0 && ! is_wp_error( $user ) );

/* ── Storage ──────────────────────────────────────────────────── */
WP_CLI::log( 'Storage' );
$clean = Store::sanitize_ids( array( $published, 'abc', -5, $draft, $post, $published, 999999999 ) );
$check( 'only published products, unique', array( $published ) === $clean, wp_json_encode( $clean ) );
$check( 'comma string accepted', array( $published ) === Store::sanitize_ids( "{$published},{$post}" ) );
$check( 'guest: nothing stored', array() === Store::get( 0 ) );

/* ── REST ─────────────────────────────────────────────────────── */
WP_CLI::log( 'REST' );
$request = static function ( string $method, string $route, array $params = array(), string $nonce = '' ) {
	$req = new WP_REST_Request( $method, '/lcw/v1' . $route );
	if ( 'GET' === $method ) {
		$req->set_query_params( $params );
	} else {
		$req->set_header( 'Content-Type', 'application/json' );
		$req->set_body( (string) wp_json_encode( $params ) );
	}
	if ( '' !== $nonce ) {
		$req->set_header( 'X-WP-Nonce', $nonce );
	}
	return rest_do_request( $req );
};

$res = $request( 'POST', '/wishlist', array( 'ids' => array( $published ) ) );
$check( 'save as guest: 401', 401 === $res->get_status(), (string) $res->get_status() );

if ( ! is_wp_error( $user ) ) {
	wp_set_current_user( $user );
	$res = $request( 'POST', '/wishlist', array( 'ids' => array( $published ) ) );
	$check( 'save without nonce: 403', 403 === $res->get_status(), (string) $res->get_status() );
	$res = $request( 'POST', '/wishlist', array( 'ids' => array( $published ) ), 'invalid-nonce' );
	$check( 'save with invalid nonce: 403', 403 === $res->get_status(), (string) $res->get_status() );
	$check( 'rejected saves stored nothing', array() === Store::get( $user ) );

	$nonce = wp_create_nonce( 'wp_rest' );
	$res   = $request( 'POST', '/wishlist', array( 'ids' => array( $published, $draft, $post, 'x', $published ) ), $nonce );
	$check( 'save with valid nonce: 200', 200 === $res->get_status(), (string) $res->get_status() );
	$check( 'saved ids filtered to published products', array( $published ) === ( $res->get_data()['ids'] ?? null ), wp_json_encode( $res->get_data() ) );
	$check( 'stored in user meta', array( $published ) === array_map( 'intval', (array) get_user_meta( $user, Store::META, true ) ) );
	$res = $request( 'GET', '/wishlist', array(), $nonce );
	$check( 'read own list', 200 === $res->get_status() && array( $published ) === ( $res->get_data()['ids'] ?? null ) );
	wp_set_current_user( 0 );
}

$res  = $request( 'GET', '/wishlist/cards', array( 'ids' => "{$draft},{$post},{$published},0" ) );
$data = $res->get_data();
$html = (string) ( $data['html'] ?? '' );
$check( 'cards: 200 for guests', 200 === $res->get_status() );
$check( 'cards: ids filtered', array( $published ) === ( $data['ids'] ?? null ), wp_json_encode( $data['ids'] ?? null ) );
$check( 'cards: product card html', str_contains( $html, 'class="lc-track__item"' ) && str_contains( $html, 'data-product-id="' . $published . '"' ) && 1 === substr_count( $html, 'data-lc-card' ) );
$check( 'cards: no draft or post', ! str_contains( $html, 'data-product-id="' . $draft . '"' ) && ! str_contains( $html, 'data-product-id="' . $post . '"' ) );
$res = $request( 'GET', '/wishlist/cards', array( 'ids' => '' ) );
$check( 'cards: empty list', 200 === $res->get_status() && '' === ( $res->get_data()['html'] ?? null ) );

/* ── Card heart ───────────────────────────────────────────────── */
WP_CLI::log( 'Card heart' );
$product = wc_get_product( $published );
$button  = (string) apply_filters( 'lcw/card/wishlist_html', '', $product );
$check( 'filter prints the heart toggle', str_contains( $button, 'data-lc-wish="' . $published . '"' ) && str_contains( $button, 'aria-pressed="false"' ) && str_contains( $button, 'type="button"' ) && str_contains( $button, 'lc-card__wish' ) );
$check( 'heart has an accessible name', (bool) preg_match( '/aria-label="[^"]+"/', $button ) );
$check( 'filter keeps html of another integration', 'PLUGIN' === apply_filters( 'lcw/card/wishlist_html', 'PLUGIN', $product ) );
$check( 'default priority (10), so plugins can replace it', 10 === has_filter( 'lcw/card/wishlist_html', array( Wishlist::class, 'card_button' ) ) );
$check( 'product card contains the heart', str_contains( Product_Card::render( $product, array(), array( 'heading_tag' => 'h3' ) ), 'data-lc-wish="' . $published . '"' ) );
$check( 'header badge markup', str_contains( Wishlist::count_badge(), 'data-lc-wish-count' ) );

/* ── Account helpers ──────────────────────────────────────────── */
WP_CLI::log( 'Account' );
$check( 'nav icons: known endpoints', 'home' === Nav_Icons::icon( 'dashboard' ) && 'orders' === Nav_Icons::icon( 'orders' ) && 'pin' === Nav_Icons::icon( 'edit-address' ) && 'user' === Nav_Icons::icon( 'edit-account' ) && 'logout' === Nav_Icons::icon( 'customer-logout' ) );
$check( 'nav icons: unknown endpoint gets the fallback', Nav_Icons::FALLBACK === Nav_Icons::icon( 'some-plugin-endpoint' ) && '' !== Icons::svg( Nav_Icons::FALLBACK ) );
$icons_ok = true;
foreach ( array( 'dashboard', 'orders', 'downloads', 'edit-address', 'payment-methods', 'edit-account', 'customer-logout', 'lc-wishlist' ) as $endpoint ) {
	$icons_ok = $icons_ok && '' !== Icons::svg( Nav_Icons::icon( $endpoint ) );
}
$check( 'nav icons: every mapped icon exists', $icons_ok );
$css = Nav_Icons::css( array( 'orders', 'x"><script>' ) );
$check( 'nav icon css: masks per item, no markup injection', str_contains( $css, 'navigation-link--orders{--lc-acc-ico:url("data:image/svg+xml,' ) && ! str_contains( $css, '<' ) && ! str_contains( $css, '">' ) );

$check( 'status: completed / processing / on-hold / cancelled', 'done' === Order_Status::tone( 'completed' ) && 'active' === Order_Status::tone( 'wc-processing' ) && 'wait' === Order_Status::tone( 'on-hold' ) && 'muted' === Order_Status::tone( 'cancelled' ) );
$check( 'status: unknown → fallback', Order_Status::FALLBACK === Order_Status::tone( 'custom-status' ) );
$style = (string) file_get_contents( LCW_DIR . 'widgets/account/style.css' );
preg_match_all( '/\.lc-status--([a-z]+)\{([^}]*)\}/', $style, $m, PREG_SET_ORDER );
$tones_css = array_column( $m, 1 );
$check( 'status: every tone styled', ! array_diff( Order_Status::TONES, $tones_css ), implode( ',', $tones_css ) );
$bad = array();
foreach ( $m as [ , $tone, $rules ] ) {
	$colors = preg_replace( '/var\(--lc-color-[a-z-]+\)|#fff\b|transparent|inset|0 0 0 1px/', '', $rules );
	if ( preg_match( '/#[0-9a-f]{3,8}|rgb|hsl|green|lime|teal/i', $colors ) ) {
		$bad[] = $tone;
	}
}
$check( 'status pills: palette tokens only, no green', ! $bad && ! preg_match( '/green|#E9F1EA|--ok/i', $style ), implode( ',', $bad ) );

/* ── Order received styles ────────────────────────────────────── */
$co = (string) file_get_contents( LCW_DIR . 'widgets/checkout/style.css' );
$check( 'checkout css: order received section', str_contains( $co, 'Order received' ) && str_contains( $co, '.woocommerce-order-overview' ) && str_contains( $co, 'woocommerce-order-overview__total' ) && str_contains( $co, '.woocommerce-order-details' ) );

/* ── Pages ────────────────────────────────────────────────────── */
WP_CLI::log( 'Pages (build pages/wishlist, account, sale, brands, blog .json)' );
$elementor = \Elementor\Plugin::$instance;
$elementor->widgets_manager->get_widget_types();
$pages = array(
	'lc-wishlist-draft' => array( 'lc-account' => false, 'lc-wishlist' => true, 'classes' => array( 'lc-ph', 'lc-wl', 'data-lc-wishlist', 'data-lc-wish-empty', 'data-lc-wish-list' ) ),
	'lc-account-draft'  => array( 'lc-account' => true, 'classes' => array( 'lc-acc lc-acc--guest', 'lc-acc__art', 'lc-acc__card', 'woocommerce-form-login' ) ),
	'lc-sale-draft'     => array( 'lc-promotions' => true, 'lc-catalog' => true, 'classes' => array( 'lc-promos--bento', 'PEACH20', 'lc-card' ) ),
	'lc-brands-draft'   => array( 'lc-brands' => true, 'classes' => array( 'lc-brands--cards', 'lc-brands__az', 'href="#lc-az-' ) ),
	'blog'              => array( 'lc-posts' => true, 'classes' => array( 'lc-posts__featured', 'lc-posts__cats', 'lc-chip--soft is-active', 'lc-post__title' ) ),
);
foreach ( $pages as $slug => $spec ) {
	$page = get_page_by_path( $slug );
	$check( $slug . ': exists and published', $page && 'publish' === $page->post_status );
	if ( ! $page ) {
		continue;
	}
	foreach ( $spec as $widget => $expected ) {
		if ( 'classes' !== $widget && $expected ) {
			$check( $slug . ': uses ' . $widget, Page_Widgets::has( $page->ID, $widget ) );
		}
	}
	$html    = (string) $elementor->frontend->get_builder_content_for_display( $page->ID );
	$missing = array_values( array_filter( $spec['classes'], static fn( $c ) => ! str_contains( $html, $c ) ) );
	$check( $slug . ': key markup', ! $missing, implode( ', ', $missing ) );
}
$wish_page = get_page_by_path( 'lc-wishlist-draft' );
$header    = get_page_by_path( 'lc-site-header', OBJECT, 'elementor_library' );
$check( 'header template links the wishlist page', $wish_page && $header && str_contains( (string) get_post_meta( $header->ID, '_elementor_data', true ), (string) wp_json_encode( get_permalink( $wish_page ) ) ) );

/* ── Cleanup ──────────────────────────────────────────────────── */
wp_delete_post( $draft, true );
wp_delete_post( $post, true );
if ( ! is_wp_error( $user ) ) {
	wp_delete_user( $user );
}

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
