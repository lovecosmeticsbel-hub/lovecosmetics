<?php
/**
 * Integration tests: delivery by order sum, "delivery → payment" rule, LC checkout layout.
 * Local site with sample data (tools/import/sample-delivery.php) only:
 *   tools/wp.sh eval-file /tools/tests/checkout.php
 * Runs as a guest (no --user): a logged-in run would empty that user's saved cart.
 * Exits with code 1 on any failure.
 */

use LoveCosmetics\Widgets\Shipping\Tiers;

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;

$check = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	if ( $ok ) {
		++$lc_passed;
		WP_CLI::log( "  ok   {$name}" );
		return;
	}
	++$lc_failed;
	WP_CLI::log( "  FAIL {$name}" . ( '' !== $detail ? " — {$detail}" : '' ) );
};

/** Instance id of a sample LC delivery by title in the zone "Беларусь" (tools/import/sample-delivery.php). */
$instance = static function ( string $title ): int {
	foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
		foreach ( $zone['shipping_methods'] as $method ) {
			if ( str_starts_with( $method->id, 'lc_' ) && $title === $method->get_title() && 'Беларусь' === $zone['zone_name'] ) {
				return (int) $method->instance_id;
			}
		}
	}
	return 0;
};

$gateways_for = static function ( string $rate_id ): array {
	WC()->session->set( 'chosen_shipping_methods', array( $rate_id ) );
	return array_keys( WC()->payment_gateways()->get_available_payment_gateways() );
};

/* ── Tiers (pure) ─────────────────────────────────────────────── */
WP_CLI::log( 'Tiers' );
$tiers = Tiers::parse( "100 = 0\n0 = 7\nмусор\n80,5 : 3" );
$check( 'parse sorts and reads both separators', array( 0.0, 80.5, 100.0 ) === array_column( $tiers, 'from' ) );
$check( 'cost below second tier', 7.0 === Tiers::cost( $tiers, 50 ) );
$check( 'cost at a tier boundary', 3.0 === Tiers::cost( $tiers, 80.5 ) );
$check( 'free from 100', 0.0 === Tiers::cost( $tiers, 100 ) );
$check( 'below first tier = unavailable', null === Tiers::cost( Tiers::parse( '30 = 5' ), 10 ) );
$check( 'next cheaper tier', 80.5 === ( Tiers::next( $tiers, 50 )['from'] ?? null ) );
$check( 'no next tier when free', null === Tiers::next( $tiers, 120 ) );

/* ── Cart, shipping and payment rule ──────────────────────────── */
WP_CLI::log( 'Delivery and payment' );
if ( get_current_user_id() ) {
	WP_CLI::error( 'Run without --user: the test empties the cart of the current user.' );
}
wc_load_cart();
WC()->cart->empty_cart();
$product = wc_get_products( array( 'type' => 'simple', 'status' => 'publish', 'stock_status' => 'instock', 'limit' => 1, 'orderby' => 'price', 'order' => 'ASC' ) )[0] ?? null;
$check( 'a simple product exists', null !== $product );
WC()->cart->add_to_cart( $product->get_id(), 1 );
WC()->customer->set_billing_country( 'BY' );
WC()->customer->set_shipping_country( 'BY' );
WC()->customer->set_shipping_postcode( '220000' );
WC()->customer->set_billing_postcode( '220000' );
WC()->cart->calculate_shipping();
WC()->cart->calculate_totals();

$belpost  = $instance( 'Белпочта' );
$europost = $instance( 'Европочта (на пункт выдачи)' );
$check( 'sample deliveries exist (run sample-delivery.php)', $belpost > 0 && $europost > 0 );

$rates = array_keys( WC()->shipping()->get_packages()[0]['rates'] ?? array() );
$check( 'Беларусь zone offers Белпочта', in_array( 'lc_tiered:' . $belpost, $rates, true ), implode( ', ', $rates ) );

$all  = $gateways_for( 'lc_evropochta:' . $europost );
$only = $gateways_for( 'lc_tiered:' . $belpost );
$check( 'Европочта: all gateways', count( $all ) >= 2, implode( ', ', $all ) );
$check( 'Белпочта: only ЕРИП (bacs)', array( 'bacs' ) === $only, implode( ', ', $only ) );

$sum   = (float) WC()->cart->get_subtotal();
$rate  = WC()->shipping()->get_packages()[0]['rates'][ 'lc_evropochta:' . $europost ] ?? null;
$check( 'Европочта cost follows the tiers', $rate && (float) $rate->get_cost() === Tiers::cost( Tiers::parse( "0 = 6.34\n100 = 0" ), $sum ), $rate ? $rate->get_cost() . " at {$sum}" : 'no rate' );

WP_CLI::log( 'Free delivery progress' );
$progress = 'LoveCosmetics\Widgets\Cart\Shipping_Progress';
WC()->session->set( 'chosen_shipping_methods', array( 'lc_evropochta:' . $europost ) );
WC()->cart->calculate_totals();
$p = $progress::get();
if ( $sum < 100 ) {
	$check( 'below 100: amount left to free Европочта', $p && abs( $p['left'] - ( 100 - $sum ) ) < 0.01, wp_json_encode( $p ) );
}
WC()->cart->set_quantity( array_key_first( WC()->cart->get_cart() ), (int) ceil( 150 / max( 1, (float) $product->get_price() ) ) + 1 );
WC()->cart->calculate_totals();
$p = $progress::get();
$check( 'from 100: free Европочта, full bar', $p && 0.0 === (float) $p['left'] && 100 === $p['percent'], wp_json_encode( $p ) );
WC()->cart->set_quantity( array_key_first( WC()->cart->get_cart() ), 1 );
WC()->cart->calculate_totals();

/* ── LC checkout layout ───────────────────────────────────────── */
WP_CLI::log( 'Checkout layout' );
$context = 'LoveCosmetics\Widgets\Checkout\Context';
$check( 'context class exists', class_exists( $context ) );

if ( class_exists( $context ) ) {
	WC()->session->set( 'chosen_shipping_methods', array( 'lc_evropochta:' . $europost ) );
	add_filter( 'woocommerce_is_checkout', '__return_true' );

	$plain = do_shortcode( '[woocommerce_checkout]' );
	$check( 'outside the widget WooCommerce templates are untouched', ! str_contains( $plain, 'name="lc_checkout"' ) );

	$context::begin( array() );
	$html = do_shortcode( '[woocommerce_checkout]' );
	$context::end();
	$check( 'context ends after render', ! $context::active() );

	foreach ( array_keys( WC()->checkout()->get_checkout_fields( 'billing' ) ) as $key ) {
		$count = substr_count( $html, 'id="' . $key . '"' );
		$check( "billing field {$key} printed once", 1 === $count, "found {$count}" );
	}
	$must = array(
		'checkout form'         => 'class="checkout woocommerce-checkout',
		'LC flag'               => 'name="lc_checkout"',
		'shipping options'      => 'class="lc-co-ship',
		'shipping radio'        => 'name="shipping_method[0]"',
		'payment fragment'      => 'class="woocommerce-checkout-payment',
		'review fragment'       => 'woocommerce-checkout-review-order-table',
		'place order button'    => 'id="place_order"',
		'checkout nonce'        => 'name="woocommerce-process-checkout-nonce"',
		'order notes'           => 'id="order_comments"',
		'payment method radios' => 'name="payment_method"',
	);
	foreach ( $must as $name => $needle ) {
		$check( "{$name} present", str_contains( $html, $needle ) );
	}
	$check( 'shipping radios printed once', 1 === substr_count( $html, 'value="lc_evropochta:' . $europost . '"' ) );

	WP_CLI::log( 'AJAX refresh (update_order_review)' );
	$_POST['post_data'] = 'billing_country=BY&lc_checkout=1';
	$fragments          = apply_filters( 'woocommerce_update_order_review_fragments', array() );
	$check( 'LC request: shipping options fragment', isset( $fragments['.lc-co-ship'] ) && str_contains( $fragments['.lc-co-ship'], 'shipping_method[0]' ) );
	ob_start();
	woocommerce_checkout_payment();
	$payment = ob_get_clean();
	$check( 'LC request: payment fragment has no place-order button (it sits in the summary)', ! str_contains( $payment, 'id="place_order"' ) );

	WC()->session->set( 'chosen_shipping_methods', array( 'lc_tiered:' . $belpost ) );
	ob_start();
	woocommerce_checkout_payment();
	$payment = ob_get_clean();
	$check( 'LC request + Белпочта: only ЕРИП radio', 1 === substr_count( $payment, 'name="payment_method"' ) && str_contains( $payment, 'value="bacs"' ) );
	$check( 'LC request + Белпочта: notice under the methods', str_contains( $payment, 'lc-pay-notice' ) );

	WP_CLI::log( 'Payment step hidden (pay after the manager\'s call)' );
	unset( $_POST['post_data'] );
	WC()->session->set( 'chosen_shipping_methods', array( 'lc_evropochta:' . $europost ) );
	WC()->session->set( 'chosen_payment_method', 'bacs' );
	$context::begin( array( 'payment_step' => 'hide', 'pay_later' => 'Менеджер свяжется с вами.' ) );
	$hidden = do_shortcode( '[woocommerce_checkout]' );
	$context::end();
	$check( 'payment block stays in the form, out of sight', str_contains( $hidden, '<div class="lc-co__pay" hidden>' ) && str_contains( $hidden, 'class="woocommerce-checkout-payment' ) );
	$check( 'no «Оплата» step heading: two numbered steps', 2 === substr_count( $hidden, 'class="lc-co__step"' ) );
	$check( 'form tells checkout AJAX the step is hidden', str_contains( $hidden, 'name="lc_pay_hidden"' ) );
	$check( 'manager method is the chosen one', (bool) preg_match( '~value="lc_manager"[^>]*checked~', $hidden ) );
	$check( 'hint under the order button', str_contains( $hidden, '<p class="lc-co__paylater">Менеджер свяжется с вами.</p>' ) );
	$_POST['post_data'] = 'billing_country=BY&lc_checkout=1&lc_pay_hidden=1';
	WC()->session->set( 'chosen_payment_method', 'bacs' );
	ob_start();
	woocommerce_checkout_payment();
	$payment = ob_get_clean();
	$check( 'AJAX refresh keeps the manager method chosen', (bool) preg_match( '~value="lc_manager"[^>]*checked~', $payment ) );
	$_POST['post_data'] = 'billing_country=BY&lc_checkout=1';
	$context::begin( array() );
	$shown = do_shortcode( '[woocommerce_checkout]' );
	$context::end();
	$check( 'step shown by default', str_contains( $shown, 'class="lc-co__card lc-co__pay"' ) && ! str_contains( $shown, 'lc_pay_hidden' ) );

	$_POST['post_data'] = 'billing_country=BY';
	$fragments          = apply_filters( 'woocommerce_update_order_review_fragments', array() );
	$check( 'plain request: no LC fragment', ! isset( $fragments['.lc-co-ship'] ) );
	unset( $_POST['post_data'] );
	remove_filter( 'woocommerce_is_checkout', '__return_true' );
}

WC()->cart->empty_cart();
WC()->session->set( 'chosen_shipping_methods', array() );

WP_CLI::log( 'Phone' );
$phone = 'LoveCosmetics\Widgets\Checkout\Phone_Field';
$check( 'phone is required in WooCommerce settings', 'required' === get_option( 'woocommerce_checkout_phone_field' ) );
$billing = WC()->countries->get_address_fields( 'BY', 'billing_' );
$check( 'checkout phone field is required', ! empty( $billing['billing_phone']['required'] ) );
foreach ( array( '+375 (33) 304-10-05', '+375333041005', '80291234567', '29 123-45-67' ) as $number ) {
	$check( "dialable: {$number}", $phone::dialable( $number ) );
}
foreach ( array( '123', '+375 29', 'позвоните мне', '+375-29-abc-45-67', '1234567890123456' ) as $number ) {
	$check( "not dialable: {$number}", ! $phone::dialable( $number ) );
}
$errors = new WP_Error();
$phone::validate( array( 'billing_phone' => '12345' ), $errors );
$check( 'short number stops the order with a message', in_array( 'billing_phone_invalid', $errors->get_error_codes(), true ) );
$check( 'the message names the country and an example', str_contains( (string) $errors->get_error_message( 'billing_phone_invalid' ), '+375' ) && str_contains( (string) $errors->get_error_message( 'billing_phone_invalid' ), '29 123-45-67' ) );
$errors = new WP_Error();
$phone::validate( array( 'billing_phone' => '+375 33 304-10-05' ), $errors );
$check( 'good number passes', ! $errors->has_errors() );
$errors = new WP_Error( 'billing_phone_validation', 'WooCommerce: not a phone' );
$phone::validate( array( 'billing_phone' => 'abc' ), $errors );
$check( 'no second message after WooCommerce\'s own phone error', 1 === count( $errors->get_error_codes() ) );

WP_CLI::log( 'Phone: country code' );
$number = 'LoveCosmetics\Widgets\Checkout\Phone_Number';
$normal = array(
	array( '29 123-45-67', 'BY', '+375291234567' ),
	array( '(29) 1234567', 'BY', '+375291234567' ),
	array( '80291234567', 'BY', '+375291234567' ),
	array( '8 029 123 45 67', 'BY', '+375291234567' ),
	array( '375291234567', 'BY', '+375291234567' ),
	array( '+375 (33) 304-10-05', 'BY', '+375333041005' ),
	array( '17 123-45-67', 'BY', '+375171234567' ),
	array( '912 345-67-89', 'RU', '+79123456789' ),
	array( '89123456789', 'RU', '+79123456789' ),
	array( '+7 912 345 67 89', 'BY', '+79123456789' ),
	array( '+7 701 234 56 78', 'BY', '+77012345678' ),
	array( '0501234567', 'UA', '+380501234567' ),
	array( '512 345 678', 'PL', '+48512345678' ),
	array( '00375291234567', 'PL', '+375291234567' ),
	array( '612 34567', 'LT', '+37061234567' ),
);
foreach ( $normal as list( $in, $iso, $out ) ) {
	$got = $number::normalize( $in, $iso );
	$check( "normalize «{$in}» ({$iso}) → {$out}", $out === $got, (string) $got );
}
$bad = array(
	array( '', 'BY' ),
	array( '29 123-45-6', 'BY' ),
	array( '29 123-45-678', 'BY' ),
	array( '99 123-45-67', 'BY' ),
	array( '291234567', 'RU' ),
	array( '+375 29', 'BY' ),
	array( '+999 123456789', 'BY' ),
	array( 'позвоните', 'BY' ),
	array( '29 123-45-67 доб. 1', 'BY' ),
	array( '+7 512 345 67 89', 'BY' ),
);
foreach ( $bad as list( $in, $iso ) ) {
	$got = $number::normalize( $in, $iso );
	$check( "rejected «{$in}» ({$iso})", null === $got, (string) $got );
}
$check( 'unknown country falls back to Belarus', '+375291234567' === $number::normalize( '291234567', 'XX' ) );
$check( 'stored form is recognised', $number::is_international( '+375291234567' ) && ! $number::is_international( '375291234567' ) && ! $number::is_international( '+375 29 123-45-67' ) );
$check( 'split: Belarus', array( 'iso' => 'BY', 'national' => '291234567' ) === $number::split( '+375 29 123-45-67' ) );
$check( 'split: Kazakhstan by its leading 7', array( 'iso' => 'KZ', 'national' => '7012345678' ) === $number::split( '+77012345678' ) );
$check( 'split: Russia', array( 'iso' => 'RU', 'national' => '9123456789' ) === $number::split( '+79123456789' ) );
$check( 'split: old national entry read as Belarus', array( 'iso' => 'BY', 'national' => '291234567' ) === $number::split( '80291234567' ) );
$check( 'split: broken number keeps its digits', array( 'iso' => 'BY', 'national' => '12' ) === $number::split( '12' ) );
$check( 'format by the country groups', '29 123-45-67' === $number::format( '291234567', 'BY' ) && '912 345-67-89' === $number::format( '9123456789', 'RU' ) && '29 1' === $number::format( '291', 'BY' ) );
$check( 'example for Belarus', '29 123-45-67' === $number::example( 'BY' ) );
$countries = LoveCosmetics\Widgets\Checkout\Phone_Countries::all();
$check( 'Belarus is first in the list', 'BY' === array_key_first( $countries ) );
$check( 'every shipping country has a phone code', ! array_diff( (array) get_option( 'woocommerce_specific_allowed_countries' ), array_keys( $countries ) ) );
$check( 'flag emoji', "\u{1F1E7}\u{1F1FE}" === LoveCosmetics\Widgets\Checkout\Phone_Countries::flag( 'BY' ) );

// Classic checkout: posted national number + picked country → stored international form.
$_POST['lc_phone_country'] = 'RU';
$posted = $phone::normalize_posted( array( 'billing_phone' => '8 912 345-67-89' ) );
$check( 'posted: country picker + national → +7…', '+79123456789' === $posted['billing_phone'], (string) $posted['billing_phone'] );
$errors = new WP_Error();
$phone::validate( array( 'billing_phone' => '29 123-45-67' ), $errors );
$check( 'posted: Belarusian number with Russia picked is refused', in_array( 'billing_phone_invalid', $errors->get_error_codes(), true ) && str_contains( (string) $errors->get_error_message( 'billing_phone_invalid' ), 'Россия' ) );
$_POST['lc_phone_country'] = '<script>';
$posted = $phone::normalize_posted( array( 'billing_phone' => '29 123-45-67' ) );
$check( 'posted: bad country value → Belarus', '+375291234567' === $posted['billing_phone'] );
unset( $_POST['lc_phone_country'] );
$posted = $phone::normalize_posted( array( 'billing_phone' => '29 123-45' ) );
$check( 'posted: invalid number left as typed (validation reports it)', '29 123-45' === $posted['billing_phone'] );
$check( 'posted: no phone, nothing added', array( 'billing_email' => '' ) === $phone::normalize_posted( array( 'billing_email' => '' ) ) );
$check( 'posted-data hook registered', false !== has_filter( 'woocommerce_checkout_posted_data', array( $phone, 'normalize_posted' ) ) );

// Markup of the field on the checkout.
add_filter( 'woocommerce_is_checkout', '__return_true' );
$html = woocommerce_form_field( 'billing_phone', array( 'type' => 'tel', 'label' => 'Телефон', 'required' => true, 'return' => true ), '+7 912 345 67 89' );
$check( 'field: country picker before the number', str_contains( $html, 'name="lc_phone_country"' ) && strpos( $html, 'lc_phone_country' ) < strpos( $html, 'name="billing_phone"' ) );
$check( 'field: saved number split into country and national part', (bool) preg_match( '~<option value="RU" selected~', $html ) && str_contains( $html, 'value="912 345-67-89"' ), $html );
$check( 'field: national input is a tel with numeric keyboard', str_contains( $html, 'type="tel"' ) && str_contains( $html, 'inputmode="tel"' ) );
$check( 'field: rules for the script', str_contains( $html, 'data-lc-tel="' ) && str_contains( $html, '&quot;dial&quot;:&quot;375&quot;' ) );
$check( 'field: error line for the script', str_contains( $html, 'class="lc-tel__error"' ) && str_contains( $html, 'role="alert"' ) );
$check( 'field: script enqueued', wp_script_is( $phone::SCRIPT, 'enqueued' ) );
$html = woocommerce_form_field( 'billing_phone', array( 'type' => 'tel', 'return' => true ), '' );
$check( 'field: empty phone → Belarus chosen', (bool) preg_match( '~<option value="BY" selected~', $html ) );
$other = woocommerce_form_field( 'shipping_phone', array( 'type' => 'tel', 'return' => true ), '' );
$check( 'other tel fields untouched', ! str_contains( $other, 'lc-tel' ) );
remove_filter( 'woocommerce_is_checkout', '__return_true' );
$html = woocommerce_form_field( 'billing_phone', array( 'type' => 'tel', 'return' => true ), '' );
$check( 'outside checkout (account addresses): plain field', ! str_contains( $html, 'lc-tel' ) );

$block_order = wc_create_order();
$block_order->set_shipping_phone( '555' );
$post_req = new WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
try {
	$phone::validate_block( $block_order, $post_req );
	$check( 'Checkout block: short number stops the order', false );
} catch ( Automattic\WooCommerce\StoreApi\Exceptions\RouteException $e ) {
	$check( 'Checkout block: short number stops the order', 'billing_phone_invalid' === $e->getErrorCode() );
}
$put_ok = true;
try {
	$phone::validate_block( $block_order, new WP_REST_Request( 'PUT', '/wc/store/v1/checkout' ) );
} catch ( Exception $e ) {
	$put_ok = false;
}
$check( 'Checkout block: draft updates (PUT) are not blocked', $put_ok );
$block_order->set_billing_phone( '+375 33 304-10-05' );
$block_ok = true;
try {
	$phone::validate_block( $block_order, $post_req );
} catch ( Exception $e ) {
	$block_ok = false;
}
$check( 'Checkout block: good billing number passes', $block_ok );
$check( 'Checkout block: number saved in the international form', '+375333041005' === $block_order->get_billing_phone() );
$block_order->set_billing_phone( '29 123-45-67' );
$phone::validate_block( $block_order, $post_req );
$check( 'Checkout block: number without a code read as Belarusian', '+375291234567' === $block_order->get_billing_phone() );
$check( 'Checkout block hook registered', false !== has_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $phone, 'validate_block' ) ) );
$block_order->delete( true );

add_filter( 'woocommerce_is_checkout', '__return_true' );
$fields = $phone::decorate( array( 'billing_phone' => array( 'required' => true ) ) );
$check( 'checkout: hint about the call-back under the phone', $phone::DEFAULT_NOTE === ( $fields['billing_phone']['description'] ?? '' ) && '29 123-45-67' === ( $fields['billing_phone']['placeholder'] ?? '' ) );
$check( 'checkout: the field takes the national part', 'tel-national' === ( $fields['billing_phone']['autocomplete'] ?? '' ) );
$fields = $phone::decorate( array( 'billing_phone' => array( 'required' => false ) ) );
$check( 'optional phone: no hint', ! isset( $fields['billing_phone']['description'] ) );
remove_filter( 'woocommerce_is_checkout', '__return_true' );
$fields = $phone::decorate( array( 'billing_phone' => array( 'required' => true ) ) );
$check( 'outside checkout (account addresses): no hint', ! isset( $fields['billing_phone']['description'] ) );

$order = wc_create_order();
$order->set_billing_phone( '+375 33 304-10-05' );
$order->set_status( 'processing' );
$text = apply_filters( 'woocommerce_thankyou_order_received_text', 'Спасибо.', $order );
$check( '«Заказ принят» says we will call the number', str_contains( $text, 'позвоним по номеру +375 33 304-10-05' ), $text );
$order->set_status( 'failed' );
$check( 'failed order: no call-back promise', 'Спасибо.' === apply_filters( 'woocommerce_thankyou_order_received_text', 'Спасибо.', $order ) );
$order->delete( true );

WP_CLI::log( 'Manager payment method and countries' );
$gateways = WC()->payment_gateways()->payment_gateways();
$manager  = $gateways['lc_manager'] ?? null;
$check( 'manager payment method registered and on', $manager && 'yes' === $manager->enabled );
$mails = array();
$catch = static function ( $short, $atts ) use ( &$mails ) {
	$mails[] = (string) $atts['subject'];
	return true; // Nothing leaves the machine.
};
add_filter( 'pre_wp_mail', $catch, 10, 2 );
$order = wc_create_order();
$order->set_billing_email( 'buyer@example.test' );
$order->set_billing_phone( '+375 33 304-10-05' );
$order->save();
$result = $manager ? $manager->process_payment( $order->get_id() ) : array();
$order  = wc_get_order( $order->get_id() );
remove_filter( 'pre_wp_mail', $catch, 10 );
$check( 'order placed without paying waits on hold', 'success' === ( $result['result'] ?? '' ) && $order->has_status( 'on-hold' ) );
$check( 'the shop gets the «new order» letter', (bool) array_filter( $mails, static fn( $m ) => str_contains( $m, (string) $order->get_order_number() ) ), implode( ' | ', $mails ) );
$order->delete( true );
$check( 'selling to Belarus, CIS and neighbours only', 'specific' === get_option( 'woocommerce_allowed_countries' ) && array( 'BY', 'RU', 'UA', 'PL', 'LT', 'LV', 'KZ', 'AM', 'AZ', 'KG', 'MD', 'TJ', 'UZ' ) === array_values( (array) get_option( 'woocommerce_specific_allowed_countries' ) ) );
$check( 'Belarus is the default country', 'BY' === WC()->countries->get_base_country() && 'base' === get_option( 'woocommerce_default_customer_address' ) );

WP_CLI::log( 'Checkout page' );
$checkout_page = wc_get_page_id( 'checkout' );
$check( 'WooCommerce checkout page is built with the LC checkout widget', 'builder' === get_post_meta( $checkout_page, '_elementor_edit_mode', true ) && str_contains( (string) get_post_meta( $checkout_page, '_elementor_data', true ), '"widgetType":"lc-checkout"' ) );
$check( 'its text keeps the classic checkout shortcode (no Elementor → WooCommerce checkout)', str_contains( get_post_field( 'post_content', $checkout_page ), '[woocommerce_checkout]' ) && ! has_block( 'woocommerce/checkout', $checkout_page ) );

$cart_page = wc_get_page_id( 'cart' );
$cart_data = (string) get_post_meta( $cart_page, '_elementor_data', true );
$check( 'WooCommerce cart page is built with the LC cart widget', 'builder' === get_post_meta( $cart_page, '_elementor_edit_mode', true ) && str_contains( $cart_data, '"widgetType":"lc-cart"' ) );
$check( 'cart page: «Оформить заказ» goes to WooCommerce checkout (no draft link)', ! str_contains( $cart_data, 'lc-checkout-draft' ) );
$check( 'cart page text keeps the classic cart shortcode', str_contains( get_post_field( 'post_content', $cart_page ), '[woocommerce_cart]' ) && ! has_block( 'woocommerce/cart', $cart_page ) );

$crumbs = LoveCosmetics\Widgets\Components\Breadcrumbs::name_page( array( array( 'Главная', '/' ), array( 'checkout', '/checkout/' ) ), 'Оформление заказа' );
$check( 'custom title names the page crumb', 'Оформление заказа' === $crumbs[1][0] );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
