<?php
/**
 * Integration tests: back-in-stock alerts (docs/spec/stock-alerts.md) — sold-out products in the
 * listings, the bell and the product page button, the endpoint for guests and signed-in buyers,
 * one email per subscriber after the product is back. Builds its own data and deletes it:
 *   tools/wp.sh eval-file /tools/tests/stock-alerts.php
 * No mail leaves the site: wp_mail is intercepted. Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Components\Product_Card;
use LoveCosmetics\Widgets\Components\Product_Query;
use LoveCosmetics\Widgets\Forms\Rate_Limit;
use LoveCosmetics\Widgets\Stock_Alerts\Notifier;
use LoveCosmetics\Widgets\Stock_Alerts\Rest_Controller;
use LoveCosmetics\Widgets\Stock_Alerts\Store;
use LoveCosmetics\Widgets\Widgets_Lib\Product_Collection;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$_SERVER['REMOTE_ADDR'] = '203.0.113.77';
Rate_Limit::reset( Rest_Controller::IP_SCOPE );
wp_set_current_user( 0 );

$mails   = array();
$mail_ok = true;
add_filter(
	'pre_wp_mail',
	static function ( $pre, $atts ) use ( &$mails, &$mail_ok ) {
		$mails[] = $atts;
		return $mail_ok;
	},
	10,
	2
);
$post = static function ( array $body ): WP_REST_Response {
	$request = new WP_REST_Request( 'POST', '/lcw/v1/stock-alert' );
	$request->set_body_params( $body );
	return rest_ensure_response( rest_do_request( $request ) );
};
$queued = static fn( int $id ): array => as_get_scheduled_actions( array( 'hook' => Notifier::SEND_HOOK, 'args' => array( $id ), 'status' => ActionScheduler_Store::STATUS_PENDING ), 'ids' );
$stock  = static function ( int $id, string $status ): void {
	$p = wc_get_product( $id );
	$p->set_stock_status( $status );
	$p->save();
};
$make = static function ( string $name ): int {
	$p = new WC_Product_Simple();
	$p->set_name( $name );
	$p->set_status( 'publish' );
	$p->set_regular_price( '40' );
	$p->set_stock_status( 'outofstock' );
	return $p->save();
};

$id      = $make( 'lc test alert' );
$user_id = wp_insert_user( array( 'user_login' => 'lc-test-alert', 'user_email' => 'lc-buyer@example.test', 'user_pass' => wp_generate_password(), 'role' => 'customer' ) );

WP_CLI::log( 'Listings and buttons' );
$ids = ( new WP_Query( Product_Query::args( array( 'source' => 'manual', 'manual_ids' => array( $id ), 'hide_out_of_stock' => false ) ) ) )->posts;
$check( 'collection query returns a sold-out product', array( $id ) === array_map( 'intval', $ids ) );
$widget = new Product_Collection();
$check( 'collections do not hide sold-out products by default', '' === $widget->get_controls( 'hide_out_of_stock' )['default'] );
$html = Product_Card::render( wc_get_product( $id ) );
$check( 'sold-out card: bell button instead of the cart', str_contains( $html, 'data-lc-alert="' . $id . '"' ) && ! str_contains( $html, 'ajax_add_to_cart' ) );
$check( 'sold-out card: not subscribed yet', str_contains( $html, 'aria-pressed="false" aria-label="Сообщить' ) );

WP_CLI::log( 'Guest' );
$check( 'bad address → 400', 400 === $post( array( 'product_id' => $id, 'email' => 'nope' ) )->get_status() );
$check( 'unknown product → 404', 404 === $post( array( 'product_id' => 99999999, 'email' => 'a@example.test' ) )->get_status() );
$check( 'honeypot: ok, nothing stored', 200 === $post( array( 'product_id' => $id, 'email' => 'bot@example.test', 'website' => 'x' ) )->get_status() && array() === Store::emails( $id ) );
$check( 'address accepted', 200 === $post( array( 'product_id' => $id, 'email' => ' Guest@Example.test ' ) )->get_status() );
$check( 'same address again: same answer, one row', 200 === $post( array( 'product_id' => $id, 'email' => 'guest@example.test' ) )->get_status() && array( 'guest@example.test' ) === Store::emails( $id ) );

WP_CLI::log( 'Signed-in buyer' );
wp_set_current_user( $user_id );
$check( 'account address is used, the sent one is ignored', 200 === $post( array( 'product_id' => $id, 'email' => 'other@example.test' ) )->get_status() && array( 'guest@example.test', 'lc-buyer@example.test' ) === Store::emails( $id ), implode( ',', Store::emails( $id ) ) );
$check( 'list of own products', array( $id ) === Store::product_ids_of( 'lc-buyer@example.test' ) );
wp_set_current_user( 0 );

WP_CLI::log( 'Back in stock' );
do_action( Notifier::SEND_HOOK, $id );
$check( 'still sold out: nothing sent', array() === $mails && 2 === count( Store::emails( $id ) ) );
$stock( $id, 'instock' );
$check( 'stock change queues the sending', 1 === count( $queued( $id ) ), (string) count( $queued( $id ) ) );
$check( 'nothing is sent while the product is being saved', array() === $mails );
$check( 'subscribing to a product in stock → 409', 409 === $post( array( 'product_id' => $id, 'email' => 'late@example.test' ) )->get_status() );
$mail_ok = false;
do_action( Notifier::SEND_HOOK, $id );
$check( 'mail failed: subscribers stay', 2 === count( Store::emails( $id ) ) );
$mails   = array();
$mail_ok = true;
do_action( Notifier::SEND_HOOK, $id );
$to = array_column( $mails, 'to' );
sort( $to );
$check( 'one email to each subscriber', array( 'guest@example.test', 'lc-buyer@example.test' ) === $to, implode( ',', $to ) );
$check( 'subject names the product', 'Снова в наличии: lc test alert' === ( $mails[0]['subject'] ?? '' ), $mails[0]['subject'] ?? '' );
$body = (string) ( $mails[0]['message'] ?? '' );
$check( 'email links to the product', str_contains( $body, esc_url( get_permalink( $id ) ) ) && str_contains( $body, 'Перейти к товару' ) );
$check( 'email has the price', str_contains( $body, '40' ) );
$check( 'list is empty afterwards', array() === Store::emails( $id ) );
do_action( Notifier::SEND_HOOK, $id );
$check( 'no second email', 2 === count( $mails ) );

WP_CLI::log( 'Variation, sweep, copy' );
$attribute = new WC_Product_Attribute();
$attribute->set_name( 'Объём' );
$attribute->set_options( array( '50 мл', '100 мл' ) );
$attribute->set_variation( true );
$parent = new WC_Product_Variable();
$parent->set_name( 'lc test alert variable' );
$parent->set_status( 'publish' );
$parent->set_attributes( array( $attribute ) );
$parent_id  = $parent->save();
$variations = array();
foreach ( array( '50 мл' => 'instock', '100 мл' => 'outofstock' ) as $label => $status ) {
	$v = new WC_Product_Variation();
	$v->set_parent_id( $parent_id );
	$v->set_attributes( array( sanitize_title( 'Объём' ) => $label ) );
	$v->set_regular_price( '30' );
	$v->set_stock_status( $status );
	$variations[] = $v->save();
}
WC_Product_Variable::sync( $parent_id );
$check( 'sold-out variation of a product in stock can be waited for', 200 === $post( array( 'product_id' => $variations[1], 'email' => 'v@example.test' ) )->get_status() );
$stock( $variations[1], 'instock' );
$check( 'variation stock change queues the sending', 1 === count( $queued( $variations[1] ) ) );

Store::add( $id, 'sweep@example.test' );
as_unschedule_all_actions( Notifier::SEND_HOOK );
Notifier::sweep();
$check( 'sweep queues products already in stock', 1 === count( $queued( $id ) ) && 1 === count( $queued( $variations[1] ) ) );
$check( 'hourly sweep is scheduled', (bool) wp_next_scheduled( Notifier::SWEEP_HOOK ) );
$check( 'a copy of the product leaves the subscribers out', in_array( Store::META, apply_filters( 'woocommerce_duplicate_product_exclude_meta', array(), array() ), true ) );

as_unschedule_all_actions( Notifier::SEND_HOOK );
foreach ( array( $id, ...$variations, $parent_id ) as $created ) {
	wp_delete_post( $created, true );
}
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $user_id );
Rate_Limit::reset( Rest_Controller::IP_SCOPE );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
