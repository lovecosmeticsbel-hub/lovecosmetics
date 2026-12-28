<?php
/**
 * Integration tests: Европочта. The API is replaced by a stub (pre_http_request): no real parcel is
 * ever created. Checks settings, the office list, the «Европочта» delivery (6.34 Br, free from 100 Br),
 * the office picker and its validation at checkout, the office on the order, the request of a new
 * parcel, status, cancel, labels and API errors. Local site with LC delivery zones:
 *   tools/wp.sh eval-file /tools/tests/evropochta.php
 * Runs as a guest (no --user). Exits with code 1 on any failure.
 */

use LoveCosmetics\Widgets\Evropochta\Method;
use LoveCosmetics\Widgets\Evropochta\Payload;
use LoveCosmetics\Widgets\Evropochta\Settings;
use LoveCosmetics\Widgets\Evropochta\Shipment;
use LoveCosmetics\Widgets\Evropochta\Store_Choice;
use LoveCosmetics\Widgets\Evropochta\Stores;
use LoveCosmetics\Widgets\Shipping\Free_Threshold;

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

if ( get_current_user_id() ) {
	WP_CLI::error( 'Run without --user: the test empties the cart of the current user.' );
}

/* ── API stub ─────────────────────────────────────────────────── */
$saved_options = array();
foreach ( array( 'url' => 'https://ep.test/api/external/postal/create', 'token' => 'test-token', 'store' => '40130190', 'unn' => '591058276', 'cod' => array( 'cod' ), 'declared' => 'no', 'notify' => 'yes' ) as $key => $value ) {
	$saved_options[ $key ] = get_option( 'lcw_ep_' . $key, null );
	update_option( 'lcw_ep_' . $key, $value );
}
$saved_backup = get_option( 'lcw_ep_stores_backup', null );

$calls = array();
$stub  = array(
	'GET /stores'                          => array( 200, array(
		array( 'id' => 40130190, 'type' => 1, 'city' => 'г. Гродно', 'ops_name' => 'Отделение №777 г. Гродно, ул. Я. Купалы, 87', 'working_hours' => '10:00-22:00' ),
		array( 'id' => 40130020, 'type' => 1, 'city' => 'г. Гродно', 'ops_name' => 'Отделение №37 г. Гродно, ул. Соломовой, 104/1', 'working_hours' => '09:00-21:00' ),
		array( 'id' => 70130014, 'type' => 3, 'city' => 'г. Гродно', 'ops_name' => 'Отделение №4000 СКЛАД', 'working_hours' => '' ),
		array( 'id' => 40130320, 'type' => 4, 'city' => 'г. Гродно', 'ops_name' => 'Отделение №445 г. Гродно, ул. Суворова, 298', 'working_hours' => '' ),
		array( 'id' => 50000001, 'type' => 1, 'city' => 'аг. Озёры', 'ops_name' => 'Отделение №900 аг. Озёры', 'working_hours' => '' ),
		array( 'id' => 70130010, 'type' => 1, 'city' => 'г. Минск', 'ops_name' => 'Отделение №1 г. Минск, ул. Монтажников, 2', 'working_hours' => '09:00-21:00' ),
	) ),
	'POST /postal/create'                  => array( 200, array( 'number' => 'BY080000000001', 'status' => array( 'name' => 'Заявка создана', 'value' => 0 ), 'full_price' => 7.5 ) ),
	'GET /postal/BY080000000001'           => array( 200, array( 'number' => 'BY080000000001', 'status' => array( 'value' => 20, 'name' => 'Принято в ОПС' ) ) ),
	'POST /postal/BY080000000001/cancel'   => array( 200, array( 'number' => 'BY080000000001', 'status' => array( 'value' => 99, 'name' => 'Отменено' ) ) ),
	'GET /label/address/BY080000000001'    => array( 200, '%PDF-1.4 a5' ),
	'GET /label/thermal/BY080000000001'    => array( 200, '%PDF-1.4 thermal' ),
);
$http = static function ( $pre, $args, $url ) use ( &$calls, &$stub ) {
	if ( ! str_starts_with( $url, 'https://ep.test/' ) ) {
		return $pre;
	}
	$path    = (string) preg_replace( '#^https://ep\.test/api/external#', '', strtok( $url, '?' ) );
	$key     = $args['method'] . ' ' . $path;
	$calls[] = array( 'key' => $key, 'token' => $args['headers']['Token'] ?? '', 'body' => isset( $args['body'] ) ? json_decode( $args['body'], true ) : null );
	[ $code, $body ] = $stub[ $key ] ?? array( 404, array( 'message' => 'not stubbed: ' . $key ) );
	return array(
		'headers'  => array( 'content-type' => is_string( $body ) ? 'application/pdf' : 'application/json' ),
		'body'     => is_string( $body ) ? $body : wp_json_encode( $body ),
		'response' => array( 'code' => $code, 'message' => '' ),
		'cookies'  => array(),
		'filename' => null,
	);
};
add_filter( 'pre_http_request', $http, 10, 3 );
// Anything else that leaks to the real API fails loudly instead of creating a parcel.
add_filter( 'pre_http_request', static fn( $pre, $args, $url ) => str_contains( $url, 'evropochta' ) ? new WP_Error( 'blocked', 'real API call in test' ) : $pre, 5, 3 );

/* ── Settings and helpers ─────────────────────────────────────── */
WP_CLI::log( 'Settings' );
$check( 'method URL is cut to the API host', 'https://ep.test' === Settings::api_url(), Settings::api_url() );
$check( 'configured', Settings::configured() );
$check( 'УНН digits', 591058276 === Settings::unn() );
foreach ( array( '+375 (29) 123-45-67' => '375291234567', '8 029 123 45 67' => '375291234567', '29 1234567' => '375291234567' ) as $in => $out ) {
	$check( "phone «{$in}»", $out === Payload::phone( $in ), Payload::phone( $in ) );
}

/* ── Office list ──────────────────────────────────────────────── */
WP_CLI::log( 'Offices' );
Stores::flush();
$stores = Stores::all();
$ids    = array_column( $stores, 'id' );
$check( 'token sent in the Token header', 'test-token' === ( $calls[0]['token'] ?? '' ) );
$check( 'warehouses (type 3) left out', ! in_array( 70130014, $ids, true ) && in_array( 40130320, $ids, true ) );
$check( 'regional centres first, then others', array( 'Минск', 'Гродно', 'Гродно', 'Гродно', 'аг. Озёры' ) === array_column( $stores, 'city' ), implode( ', ', array_column( $stores, 'city' ) ) );
$check( 'offices of a city in number order', array( 40130020, 40130320, 40130190 ) === array_slice( $ids, 1, 3 ), implode( ', ', $ids ) );
$check( 'find by id', 'Отделение №777 г. Гродно, ул. Я. Купалы, 87' === ( Stores::find( 40130190 )['name'] ?? '' ) );
$check( 'label keeps the name when it has the city', 'Отделение №777 г. Гродно, ул. Я. Купалы, 87' === Stores::label( Stores::find( 40130190 ) ) );
$before = count( $calls );
Stores::all();
$check( 'list is cached', count( $calls ) === $before );
$stub['GET /stores'] = array( 500, array( 'message' => 'down' ) );
Stores::flush();
$check( 'API down: last good list is used', 5 === count( Stores::all() ) );
$stub['GET /stores'][0] = 200;
$rest = rest_do_request( new WP_REST_Request( 'GET', '/lcw/v1/evropochta/stores' ) );
$check( 'REST list of offices', 200 === $rest->get_status() && 5 === count( (array) $rest->get_data() ) );

/* ── Delivery in the cart ─────────────────────────────────────── */
WP_CLI::log( 'Delivery' );
$check( 'method registered', isset( WC()->shipping()->get_shipping_methods()[ Method::ID ] ) );
$instance = 0;
foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
	foreach ( $zone['shipping_methods'] as $method ) {
		if ( Method::ID === $method->id && 'Беларусь' === $zone['zone_name'] ) {
			$instance = (int) $method->instance_id;
		}
	}
}
$check( 'Европочта in the Беларусь zone (add it in WooCommerce → Shipping)', $instance > 0 );
$method = $instance ? WC_Shipping_Zones::get_shipping_method( $instance ) : null;
$check( 'default price: 6.34, free from 100', $method && "0 = 6.34\n100 = 0" === $method->get_option( 'tiers' ), $method ? $method->get_option( 'tiers' ) : '' );
$check( 'free threshold sees Европочта', null !== Free_Threshold::lowest() );

wc_load_cart();
WC()->cart->empty_cart();
$product = wc_get_products( array( 'type' => 'simple', 'status' => 'publish', 'stock_status' => 'instock', 'limit' => 1, 'orderby' => 'price', 'order' => 'ASC' ) )[0] ?? null;
WC()->cart->add_to_cart( $product->get_id(), 1 );
foreach ( array( 'billing', 'shipping' ) as $type ) {
	WC()->customer->{"set_{$type}_country"}( 'BY' );
	WC()->customer->{"set_{$type}_postcode"}( '220000' );
}
WC()->customer->set_billing_city( 'г. Гродно' );
$rate_id = Method::ID . ':' . $instance;
$rate_at = static function () use ( $rate_id ) {
	WC()->cart->calculate_shipping();
	WC()->cart->calculate_totals();
	return WC()->shipping()->get_packages()[0]['rates'][ $rate_id ] ?? null;
};
$rate = $rate_at();
$sum  = (float) WC()->cart->get_subtotal();
$check( 'rate offered', null !== $rate );
if ( $sum < 100 ) {
	$check( 'below 100 Br: 6.34', $rate && 6.34 === (float) $rate->get_cost(), $rate ? $rate->get_cost() . " at {$sum}" : '' );
	$check( 'name has no price', $rate && 'Европочта (на пункт выдачи)' === $rate->get_label(), $rate ? $rate->get_label() : '' );
}
$key = array_key_first( WC()->cart->get_cart() );
WC()->cart->set_quantity( $key, (int) ceil( 100 / max( 1, (float) $product->get_price() ) ) + 1 );
$rate = $rate_at();
$courier_id = (string) current( preg_grep( '/^lc_evropochta_courier:/', array_keys( WC()->shipping()->get_packages()[0]['rates'] ) ) );
$check( 'courier is paid from 100 Br too: 12.94', '' !== $courier_id && 12.94 === (float) WC()->shipping()->get_packages()[0]['rates'][ $courier_id ]->get_cost() );
$check( 'from 100 Br: free', $rate && 0.0 === (float) $rate->get_cost(), $rate ? (string) $rate->get_cost() : '' );
WC()->session->set( 'chosen_shipping_methods', array( $courier_id ) );
WC()->cart->calculate_totals();
$check( 'total = goods + delivery', abs( (float) WC()->cart->get_total( 'edit' ) - (float) WC()->cart->get_cart_contents_total() - 12.94 ) < 0.01, (string) WC()->cart->get_total( 'edit' ) );
WC()->cart->set_quantity( $key, 1 );
WC()->session->set( 'chosen_shipping_methods', array( $rate_id ) );
$rate_at();
if ( $sum < 100 ) {
	$check( 'below 100 Br the total includes 6.34', abs( (float) WC()->cart->get_total( 'edit' ) - $sum - 6.34 ) < 0.01, (string) WC()->cart->get_total( 'edit' ) );
}

$gift = wc_get_product( wc_get_product_id_by_sku( 'lc-gift-450' ) );
$check( 'electronic certificate 450 Br exists', $gift && $gift->is_virtual() );
if ( $gift && $sum < 100 ) {
	$gift_key = WC()->cart->add_to_cart( $gift->get_id(), 1 );
	$rate     = $rate_at();
	$check( 'cream + certificate 450 Br: free (the whole cart counts)', $gift_key && $rate && 0.0 === (float) $rate->get_cost(), $rate ? (string) $rate->get_cost() : 'no rate' );
	WC()->cart->remove_cart_item( $gift_key );
	$rate = $rate_at();
	$check( 'certificate removed: 6.34 again', $rate && 6.34 === (float) $rate->get_cost() );
}

/* ── Checkout: picker and validation ──────────────────────────── */
WP_CLI::log( 'Checkout' );
WC()->session->set( 'chosen_shipping_methods', array( $rate_id ) );
WC()->session->set( 'lc_ep_store', 0 );
add_filter( 'woocommerce_is_checkout', '__return_true' );
LoveCosmetics\Widgets\Checkout\Context::begin( array() );
$html = do_shortcode( '[woocommerce_checkout]' );
LoveCosmetics\Widgets\Checkout\Context::end();
$check( 'picker under the delivery options', str_contains( $html, 'data-lc-ep' ) && str_contains( $html, 'name="lc_ep_store"' ) );
$check( 'picker knows the buyer city', str_contains( $html, 'data-city="г. Гродно"' ) );
$check( 'picker script on the checkout widget', in_array( 'lcw-evropochta-picker', ( new LoveCosmetics\Widgets\Widgets_Lib\Checkout() )->get_script_depends(), true ) );

$errors = new WP_Error();
$_POST  = array();
Store_Choice::validate( array(), $errors );
$check( 'no office: error', in_array( Store_Choice::FIELD, $errors->get_error_codes(), true ) );
$errors = new WP_Error();
$_POST  = array( Store_Choice::FIELD => '70130014' );
Store_Choice::validate( array(), $errors );
$check( 'warehouse is not an office: error', $errors->has_errors() );
$errors = new WP_Error();
$_POST  = array( Store_Choice::FIELD => '40130190' );
Store_Choice::validate( array(), $errors );
$check( 'valid office: no error', ! $errors->has_errors() );
Store_Choice::remember( 'billing_city=x&lc_ep_store=40130020' );
$check( 'checkout refresh remembers the office', 40130020 === Store_Choice::current() );
LoveCosmetics\Widgets\Checkout\Context::begin( array() );
$html = LoveCosmetics\Widgets\Checkout\Shipping_Options::html();
LoveCosmetics\Widgets\Checkout\Context::end();
$check( 'refreshed picker keeps the office', str_contains( $html, 'data-selected="40130020"' ) && str_contains( $html, 'Отделение №37' ) );
WC()->session->set( 'chosen_shipping_methods', array( 'flat_rate:999' ) );
$errors = new WP_Error();
$_POST  = array();
Store_Choice::validate( array(), $errors );
$check( 'other delivery: office not required', ! $errors->has_errors() );

/* ── Order form: address and email ────────────────────────────── */
WP_CLI::log( 'Order form' );
// A new checkout object each time: WooCommerce keeps the fields of the first call.
$place = static function ( string $rate, array $change = array() ): array {
	$checkout = new class() extends WC_Checkout {
		public function errors( array $data ): WP_Error {
			$errors = new WP_Error();
			$this->validate_posted_data( $data, $errors );
			return $errors;
		}
	};
	$_POST = $change + array(
		'billing_first_name' => 'Анна', 'billing_last_name' => 'Иванова', 'billing_phone' => '+375 29 123-45-67', 'billing_email' => '', 'billing_country' => 'BY',
		'billing_address_1' => '', 'billing_city' => '', 'billing_state' => '', 'billing_postcode' => '',
		'shipping_method' => array( $rate ), 'payment_method' => 'lc_manager', 'woocommerce-process-checkout-nonce' => 'x', Store_Choice::FIELD => '40130190',
	);
	$data  = $checkout->get_posted_data();
	return array( $checkout, $data, $checkout->errors( $data ) );
};
$codes = static fn( WP_Error $e ): string => implode( ', ', $e->get_error_codes() );
[ , , $errors ] = $place( $rate_id );
$check( 'to an office: no address, no email — accepted', ! $errors->has_errors(), $codes( $errors ) );
[ , , $errors ] = $place( $courier_id );
$check( 'by courier: the address is required, the email is not', (bool) array_intersect( array( 'billing_address_1_required', 'billing_city_required' ), $errors->get_error_codes() ) && ! in_array( 'billing_email_required', $errors->get_error_codes(), true ), $codes( $errors ) );
$check( 'by courier: no postcode asked', ! in_array( 'billing_postcode_required', $errors->get_error_codes(), true ), $codes( $errors ) );
$other = array( 'pickup' => '', 'Белпочта' => '', 'Гродно' => '' );
foreach ( WC()->shipping()->get_packages()[0]['rates'] as $id => $r ) {
	$name           = 'local_pickup' === $r->get_method_id() ? 'pickup' : ( str_contains( $r->get_label(), 'Гродно' ) ? 'Гродно' : $r->get_label() );
	$other[ $name ] = $id;
}
[ , , $errors ] = $place( $other['pickup'] );
$check( 'pickup: no address — accepted', '' !== $other['pickup'] && ! $errors->has_errors(), $codes( $errors ) );
[ , , $errors ] = $place( $other['Белпочта'] );
$check( 'Белпочта: address and postcode are required', in_array( 'billing_postcode_required', $errors->get_error_codes(), true ) && in_array( 'billing_address_1_required', $errors->get_error_codes(), true ), $codes( $errors ) );
[ , , $errors ] = $place( $other['Гродно'] );
$check( 'Гродно: only the street is required', array( 'billing_address_1_required' ) === $errors->get_error_codes(), $codes( $errors ) );
[ $checkout, $data, $errors ] = $place( $other['Гродно'], array( 'billing_address_1' => 'ул. Советская, 5', 'billing_city' => 'Минск', 'billing_state' => 'Минск', 'billing_postcode' => '220000' ) );
WC()->session->set( 'chosen_shipping_methods', array( $other['Гродно'] ) );
$rate_at();
$placed = wc_get_order( $checkout->create_order( $data ) );
$check( 'Гродно: the city is put into the order instead of the profile one', ! $errors->has_errors() && $placed && array( 'ул. Советская, 5', 'Гродно', 'Гродно', '', '' ) === array( $placed->get_billing_address_1(), $placed->get_billing_city(), $placed->get_shipping_city(), $placed->get_billing_state(), $placed->get_billing_postcode() ), $codes( $errors ) );
$check( 'Telegram: another delivery — empty', $placed && '' === ( apply_filters( 'wootb_message_interpolate', array( 'evropochta.full_address' => 'stale' ), $placed->get_id() )['evropochta.full_address'] ?? null ) );
$placed && $placed->delete( true );
WC()->session->set( 'order_awaiting_payment', null );
WC()->session->set( 'chosen_shipping_methods', array( $rate_id ) );
$rate_at();
[ , , $errors ] = $place( $rate_id, array( 'billing_email' => 'not-an-email' ) );
$check( 'a mistyped email is still an error', $errors->has_errors() );
[ $checkout, $data, $errors ] = $place( $rate_id, array( 'billing_address_1' => 'ул. Старая, 1', 'billing_city' => 'Минск', 'billing_postcode' => 'bad postcode!' ) );
$check( 'a hidden profile address does not stop the order', ! $errors->has_errors(), $codes( $errors ) );
WC()->session->set( 'chosen_shipping_methods', array( $rate_id ) );
$rate_at();
$placed = wc_get_order( $checkout->create_order( $data ) );
$check( 'order to an office: no buyer address, the office is saved', $placed && '' === $placed->get_billing_address_1() . $placed->get_billing_city() . $placed->get_shipping_address_1() . $placed->get_shipping_city() && 'BY' === $placed->get_billing_country() && 40130190 === Store_Choice::order_store_id( $placed ) );
$telegram = static fn( $o ) => apply_filters( 'wootb_message_interpolate', array( 'evropochta.full_address' => 'stale' ), $o ? $o->get_id() : 0 )['evropochta.full_address'] ?? null;
$check( 'Telegram: a placed order gives the buyer office', 'Отделение №777 г. Гродно, ул. Я. Купалы, 87' === $telegram( $placed ), wp_json_encode( $telegram( $placed ), JSON_UNESCAPED_UNICODE ) );
$check( 'one address per order (no «ship to a different address»)', ! WC()->cart->needs_shipping_address() );
$placed && $placed->delete( true );
$_POST = array();
WC()->session->set( 'order_awaiting_payment', null );

/* ── Order and parcel ─────────────────────────────────────────── */
WP_CLI::log( 'Parcel' );
$order = wc_create_order();
$order->add_product( $product, 2 );
$order->set_billing_first_name( 'Анна' );
$order->set_billing_last_name( 'Иванова' );
$order->set_billing_phone( '+375 (29) 123-45-67' );
$order->set_billing_email( 'buyer@example.com' );
$order->set_payment_method( 'cod' );
$ship = new WC_Order_Item_Shipping();
$ship->set_props( array( 'method_id' => Method::ID, 'instance_id' => $instance, 'method_title' => 'Европочта', 'total' => '6.34' ) );
$_POST = array( Store_Choice::FIELD => '40130190' );
Store_Choice::save( $ship, 0, array(), $order );
$_POST = array();
$order->add_item( $ship );
$order->calculate_totals();
$order->save();
$order = wc_get_order( $order->get_id() );
$check( 'office id on the shipping line', 40130190 === Store_Choice::order_store_id( $order ) );
$check( 'office shown as «Отделение»', str_contains( (string) current( $order->get_shipping_methods() )->get_meta( 'Отделение' ), '№777' ) );


/* {evropochta.full_address} of the Telegram bot */
$line = current( $order->get_shipping_methods() );
$line->update_meta_data( Store_Choice::META_ID, 70130010 );
$line->update_meta_data( 'Отделение', 'Отделение №1 г. Минск, ул. Монтажников, 2' );
$line->save();
$calls = array();
Stores::flush();
$check( 'Telegram: the buyer office, not the shop one', 'Отделение №1 г. Минск, ул. Монтажников, 2' === $telegram( $order ) && '40130190' === (string) Settings::start_store() );
$check( 'Telegram: no API requests', array() === $calls );
$line->update_meta_data( 'Отделение', 'Отделение №1 <ТЦ> A&B' );
$line->save();
$check( 'Telegram: HTML characters escaped', 'Отделение №1  A&amp;B' === $telegram( $order ) || 'Отделение №1 A&amp;B' === $telegram( $order ), (string) $telegram( $order ) );
$line->update_meta_data( Store_Choice::META_ID, 40130190 );
$line->update_meta_data( 'Отделение', 'Отделение №777 г. Гродно, ул. Я. Купалы, 87' );
$line->save();
$order = wc_get_order( $order->get_id() );
$check( 'Telegram: unknown order — empty', '' === $telegram( null ) );
$fields = apply_filters( 'woocommerce_get_settings_wootb', array( array( 'id' => 'wootb_setting_template', 'type' => 'textarea' ), array( 'id' => 'wootb_link_mode' ) ), 'template' );
$check( 'Telegram: the variable is listed at the template field only', str_contains( $fields[0]['desc'] ?? '', '{evropochta.full_address}' ) && ! isset( $fields[1]['desc'] ) );

$check( 'letters show the office as the destination', str_contains( LoveCosmetics\Widgets\Emails\Delivery::of( $order )['place'] ?? '', '№777' ) );
$calls  = array();
$result = Shipment::create( $order );
$sent   = $calls[0]['body'] ?? array();
$check( 'parcel created', true === $result, is_wp_error( $result ) ? $result->get_error_message() : '' );
$check( 'to an office, from the shop office', 1 === ( $sent['delivery_type'] ?? 0 ) && 40130190 === ( $sent['store_id_start'] ?? 0 ) && 40130190 === ( $sent['store_id_finish'] ?? 0 ) );
$check( 'receiver', 'Анна' === ( $sent['receiver_name'] ?? '' ) && 'Иванова' === ( $sent['receiver_surname'] ?? '' ) && '375291234567' === ( $sent['receiver_phone_number'] ?? '' ) );
$check( 'УНН and order number', 591058276 === ( $sent['contractor_unn'] ?? 0 ) && (string) $order->get_order_number() === ( $sent['external_id'] ?? '' ) );
$check( 'cash on delivery = order total', abs( (float) ( $sent['payment_amount'] ?? 0 ) - (float) $order->get_total() ) < 0.01, wp_json_encode( $sent ) );
$check( 'no declared value by default', ! isset( $sent['declared_amount'] ) );
$check( 'weight > 0', ( $sent['weight'] ?? 0 ) > 0 );
$order = wc_get_order( $order->get_id() );
$check( 'track number saved', 'BY080000000001' === Shipment::number( $order ) && 'Заявка создана' === $order->get_meta( Shipment::META_STATUS ) );
$notes = wc_get_order_notes( array( 'order_id' => $order->get_id() ) );
$check( 'track number sent to the buyer', (bool) array_filter( $notes, static fn( $n ) => $n->customer_note && str_contains( $n->content, 'BY080000000001' ) ) );
$check( 'second create refused', is_wp_error( Shipment::create( $order ) ) );

$label = Shipment::label( $order, 'thermal' );
$check( 'thermal label PDF', is_array( $label ) && str_starts_with( $label['body'], '%PDF' ) );
$check( 'A5 label PDF', is_array( Shipment::label( $order, 'a5' ) ) );

$check( 'cancel while «Заявка создана»', Shipment::can_cancel( $order ) && true === Shipment::cancel( $order ) );
$order = wc_get_order( $order->get_id() );
$check( 'cancelled: can create again', Shipment::can_create( $order ) && 'Отменено' === $order->get_meta( Shipment::META_STATUS ) );
$check( 'status refresh', true === Shipment::refresh( $order ) && 'Принято в ОПС' === wc_get_order( $order->get_id() )->get_meta( Shipment::META_STATUS ) );

$stub['POST /postal/create'] = array( 400, array( 'message' => 'Значение contractor_unn не соответствует токену' ) );
$order->update_meta_data( Shipment::META_CODE, '99' );
$order->save();
$error = Shipment::create( $order );
$check( 'API error message reaches the manager', is_wp_error( $error ) && str_contains( $error->get_error_message(), 'contractor_unn' ), is_wp_error( $error ) ? $error->get_error_message() : '' );

$order->set_billing_last_name( '' );
$order->set_billing_first_name( 'Анна' );
$problem = Payload::from_order( $order );
$check( 'no surname: clear message', is_wp_error( $problem ) && str_contains( $problem->get_error_message(), 'фамилии' ) );
$order->set_billing_first_name( 'Анна Петрова' );
$split = Payload::from_order( $order );
$check( 'full name in one field is split', is_array( $split ) && 'Петрова' === $split['receiver_surname'] );

/* ── Courier ──────────────────────────────────────────────────── */
WP_CLI::log( 'Courier' );
foreach (
	array(
		'ул. Ленина, 12-34'           => array( 'ул. Ленина', '12', '34' ),
		'пр-т Купалы 82А, кв. 5'      => array( 'пр-т Купалы', '82А', '5' ),
		'ул. 1 Мая, д. 7'             => array( 'ул. 1 Мая', '7', '' ),
		'Советская 10/2'              => array( 'Советская', '10/2', '' ),
		'ул. Горького, д. 91 к. 2, 14' => array( 'ул. Горького', '91 к. 2', '14' ),
		'ул. Ленина'                  => null,
	) as $line => $want
) {
	$got = LoveCosmetics\Widgets\Evropochta\Address::split( $line );
	$check( "address «{$line}»", $want === ( $got ? array_values( $got ) : null ), wp_json_encode( $got, JSON_UNESCAPED_UNICODE ) );
}
$by_courier = wc_create_order();
$by_courier->add_product( $product, 1 );
$by_courier->set_address( array( 'first_name' => 'Анна', 'last_name' => 'Иванова', 'phone' => '291234567', 'city' => 'Минск', 'address_1' => 'ул. Ленина, 12-34' ), 'billing' );
$ship = new WC_Order_Item_Shipping();
$ship->set_props( array( 'method_id' => 'lc_evropochta_courier', 'method_title' => 'Европочта', 'total' => '12.94' ) );
$by_courier->add_item( $ship );
$by_courier->save();
$sent = Payload::from_order( $by_courier );
$check( 'courier parcel: to the door, with the address, no office', is_array( $sent ) && 2 === $sent['delivery_type'] && 'Минск' === $sent['address_city'] && '12' === $sent['address_house_number'] && ! isset( $sent['store_id_finish'] ), is_wp_error( $sent ) ? $sent->get_error_message() : wp_json_encode( $sent, JSON_UNESCAPED_UNICODE ) );
$check( 'Telegram: courier — empty', '' === $telegram( $by_courier ) );
$by_courier->set_billing_address_1( 'без дома' );
$check( 'courier without a house: clear message', is_wp_error( Payload::from_order( $by_courier ) ) );
$by_courier->delete( true );

/* ── Settings form ────────────────────────────────────────────── */
require_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
WC_Admin_Settings::get_settings_pages();
$check( 'settings section is not named like a shipping method (WooCommerce would not save it)', ! isset( WC()->shipping()->get_shipping_methods()[ Settings::SECTION ] ) );
$GLOBALS['current_tab']     = 'shipping';
$GLOBALS['current_section'] = Settings::SECTION;
$_POST                      = array( 'lcw_ep_url' => 'https://saved.test', 'lcw_ep_token' => 'saved-token', 'lcw_ep_unn' => '591058276', 'lcw_ep_store' => '40130190', 'lcw_ep_weight' => '0.5', 'lcw_ep_cod' => array( 'cod' ), 'lcw_ep_notify' => '1' );
do_action( 'woocommerce_settings_save_shipping' );
$check( 'settings form saves the address and the key', 'https://saved.test' === Settings::api_url() && 'saved-token' === Settings::token() );
$_POST = array();

/* ── Cleanup ──────────────────────────────────────────────────── */
$order->delete( true );
WC()->cart->empty_cart();
foreach ( $saved_options as $key => $value ) {
	null === $value ? delete_option( 'lcw_ep_' . $key ) : update_option( 'lcw_ep_' . $key, $value );
}
null === $saved_backup ? delete_option( 'lcw_ep_stores_backup' ) : update_option( 'lcw_ep_stores_backup', $saved_backup, false );
remove_filter( 'pre_http_request', $http, 10 );
Stores::flush();

WP_CLI::log( "\n{$lc_passed} passed, {$lc_failed} failed" );
if ( $lc_failed ) {
	exit( 1 );
}
