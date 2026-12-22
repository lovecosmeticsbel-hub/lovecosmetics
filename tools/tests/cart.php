<?php
/**
 * Integration tests: sale prices in LC Корзина — per line (regular, sale, percent, saving), the
 * «Ваш заказ» rows (items at regular prices, sale discount, coupon, delivery, total, benefit) and
 * the same numbers in the header mini cart and at checkout, and the card's percent. Mixsoon Galactomyces Ferment Essence (110 → 45 Br) is the reference.
 * Local site with sample data (tools/import/sample-delivery.php) only, as a guest:
 *   tools/wp.sh eval-file /tools/tests/cart.php
 * Exits with code 1 on any failure.
 */

use LoveCosmetics\Widgets\Cart\Line_Price;
use LoveCosmetics\Widgets\Cart\Totals;
use LoveCosmetics\Widgets\Components\Page_Content;

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};
$same = static fn( float $a, float $b ): bool => abs( $a - $b ) < 0.005;
$text = static fn( string $html ): string => trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );

if ( get_current_user_id() ) {
	WP_CLI::error( 'Run without --user: the test empties the cart of the current user.' );
}
$essence = wc_get_products( array( 'sku' => '', 's' => 'Mixsoon Galactomyces Ferment Essence', 'limit' => 1 ) )[0] ?? null;
if ( ! $essence || 110.0 !== (float) $essence->get_regular_price() || 45.0 !== (float) $essence->get_sale_price() ) {
	WP_CLI::error( 'Reference product Mixsoon Galactomyces Ferment Essence (110 → 45) not found.' );
}
$plain = wc_get_products( array( 'type' => 'simple', 'status' => 'publish', 'stock_status' => 'instock', 'limit' => 20 ) );
$plain = array_values( array_filter( $plain, static fn( $p ) => ! $p->is_on_sale() && (float) $p->get_price() > 0 ) )[0] ?? null;

wc_load_cart();
WC()->cart->empty_cart();
foreach ( WC()->cart->get_applied_coupons() as $code ) {
	WC()->cart->remove_coupon( $code );
}
WC()->customer->set_billing_country( 'BY' );
WC()->customer->set_shipping_country( 'BY' );
WC()->customer->set_shipping_postcode( '220000' );
WC()->customer->set_billing_postcode( '220000' );
$recalc = static function () {
	WC()->cart->calculate_shipping();
	WC()->cart->calculate_totals();
};
$item_of = static function ( int $product_id ): array {
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( (int) $item['data']->get_id() === $product_id ) {
			return $item;
		}
	}
	return array();
};

/* ── One line ─────────────────────────────────────────────────── */
WP_CLI::log( 'Sale line: Mixsoon essence' );
$key = WC()->cart->add_to_cart( $essence->get_id(), 1 );
$recalc();
$one = Line_Price::for_item( $item_of( $essence->get_id() ) );
$check( '1 pc: sale 45, regular 110, −59%, saving 65', $one['on_sale'] && $same( $one['line'], 45 ) && $same( $one['line_regular'], 110 ) && 59 === $one['percent'] && $same( $one['save'], 65 ), wp_json_encode( $one ) );
WC()->cart->set_quantity( $key, 2 );
$recalc();
$two = Line_Price::for_item( $item_of( $essence->get_id() ) );
$check( '2 pcs: sale 90, regular 220, still −59%, saving 130', $same( $two['line'], 90 ) && $same( $two['line_regular'], 220 ) && 59 === $two['percent'] && $same( $two['save'], 130 ), wp_json_encode( $two ) );
$check( 'line amount is WooCommerce\'s own line subtotal', $same( $two['line'], (float) WC()->cart->get_subtotal() ) );

if ( $plain ) {
	WC()->cart->add_to_cart( $plain->get_id(), 1 );
	$recalc();
	$reg = Line_Price::for_item( $item_of( $plain->get_id() ) );
	$check( 'product without a sale: only its price, no saving or percent', ! $reg['on_sale'] && 0 === $reg['percent'] && $same( $reg['save'], 0 ) && $same( $reg['line'], (float) $plain->get_price() ) && $same( $reg['line_regular'], $reg['line'] ) );
}

/* ── Variation ────────────────────────────────────────────────── */
WP_CLI::log( 'Sale variation' );
$attr = new WC_Product_Attribute();
$attr->set_name( 'Объём' );
$attr->set_options( array( '50 мл', '100 мл' ) );
$attr->set_visible( true );
$attr->set_variation( true );
$var_parent = new WC_Product_Variable();
$var_parent->set_name( 'LC test variable' );
$var_parent->set_status( 'publish' );
$var_parent->set_attributes( array( $attr ) );
$var_parent->save();
$variations = array();
foreach ( array( '50 мл' => array( 40, '' ), '100 мл' => array( 80, 60 ) ) as $value => [ $regular, $sale ] ) {
	$v = new WC_Product_Variation();
	$v->set_parent_id( $var_parent->get_id() );
	$v->set_attributes( array( sanitize_title( 'Объём' ) => $value ) );
	$v->set_regular_price( (string) $regular );
	$v->set_sale_price( (string) $sale );
	$v->set_status( 'publish' );
	$v->save();
	$variations[ $value ] = $v;
}
WC_Product_Variable::sync( $var_parent->get_id() );
$big = $variations['100 мл'];
WC()->cart->add_to_cart( $var_parent->get_id(), 3, $big->get_id(), array( 'attribute_' . sanitize_title( 'Объём' ) => '100 мл' ) );
$recalc();
$var = Line_Price::for_item( $item_of( $big->get_id() ) );
$check( 'variation on sale uses its own prices: 3 × 60 of 3 × 80, −25%', $same( $var['line'], 180 ) && $same( $var['line_regular'], 240 ) && 25 === $var['percent'] && $same( $var['save'], 60 ), wp_json_encode( $var ) );

/* ── «Ваш заказ» ──────────────────────────────────────────────── */
WP_CLI::log( 'Order summary' );
$labels = array( 'subtotal' => 'Товары', 'regular' => 'Товары без скидки', 'sale' => 'Скидка на товары', 'discount' => 'Промокод', 'shipping' => 'Доставка', 'shipping_later' => 'при оформлении', 'free' => 'Бесплатно' );
$value  = static function ( array $rows, string $class ) use ( $text ): ?float {
	foreach ( $rows as $row ) {
		if ( $class === $row['class'] ) {
			return (float) preg_replace( '~[^0-9.]~', '', str_replace( ',', '.', $text( $row['value'] ) ) );
		}
	}
	return null;
};
$sale_sum = Line_Price::cart();
$rows     = Totals::rows( $labels, home_url( '/' ) );
$check( 'items at regular prices and the sale discount instead of one subtotal row', null === $value( $rows, 'subtotal' ) && $same( (float) $value( $rows, 'regular' ), $sale_sum['regular'] ) && $same( (float) $value( $rows, 'sale' ), $sale_sum['save'] ) );
$check( 'regular − sale discount = WooCommerce subtotal (nothing taken off twice)', $same( $sale_sum['regular'] - $sale_sum['save'], (float) WC()->cart->get_subtotal() ) );
$check( 'without the extra labels (checkout) one subtotal row as before', null !== $value( Totals::rows( array_diff_key( $labels, array( 'regular' => 1, 'sale' => 1 ) ), home_url( '/' ) ), 'subtotal' ) );

$coupon = new WC_Coupon();
$coupon->set_code( 'lc-test-ten' );
$coupon->set_discount_type( 'percent' );
$coupon->set_amount( 10 );
$coupon->save();
WC()->cart->apply_coupon( 'lc-test-ten' );
$recalc();
$rows    = Totals::rows( $labels, home_url( '/' ) );
$coupon_off = (float) WC()->cart->get_discount_total();
$check( 'coupon row: 10% of what the items cost after the sale', $same( (float) $value( $rows, 'discount' ), $coupon_off ) && $same( $coupon_off, round( WC()->cart->get_subtotal() * 0.1, 2 ) ) );
$check( 'benefit = sale discount + coupon', $same( Totals::benefit(), $sale_sum['save'] + $coupon_off ) );

foreach ( array_slice( array_keys( WC()->shipping()->get_packages()[0]['rates'] ?? array() ), 0, 2 ) as $rate_id ) {
	WC()->session->set( 'chosen_shipping_methods', array( $rate_id ) );
	$recalc();
	$ship = (float) WC()->cart->get_shipping_total();
	$check( "total = regular − sale − coupon + delivery ({$rate_id})", $same( $sale_sum['regular'] - $sale_sum['save'] - $coupon_off + $ship + (float) WC()->cart->get_fee_total(), (float) WC()->cart->get_total( 'edit' ) ), (string) WC()->cart->get_total( 'edit' ) );
}

/* ── Rendered cart and checkout ───────────────────────────────── */
WP_CLI::log( 'Cart page and checkout' );
$cart_page = get_page_by_path( 'lc-cart-draft' );
$html      = $cart_page ? Page_Content::html( $cart_page->ID ) : '';
$check( 'sale line: badge −59%', str_contains( $html, '<span class="lc-tag lc-tag--sale lc-cart__badge">−59%</span>' ) );
$check( 'sale line: amount in the sale colour next to the struck regular amount', (bool) preg_match( '~<p class="lc-card__price lc-card__price--sale">.*?90[.,]00.*?<s>.*?220[.,]00.*?</s></p>~s', $html ) );
$check( 'sale line: «Выгода» with the saving under the price', (bool) preg_match( '~<p class="lc-card__save">Выгода <span>.*?130[.,]00.*?</span></p>~s', $html ) );
if ( $plain ) {
	$check( 'line without a sale: plain amount only', (bool) preg_match( '~<div class="lc-cart__line"><p class="lc-card__price"><span class="woocommerce-Price-amount~', $html ) );
}
$check( 'summary: regular, sale, coupon, delivery rows in this order', (bool) preg_match( '~lc-cart__r--regular.*?lc-cart__r--sale.*?lc-cart__r--discount.*?lc-cart__r--shipping~s', $html ) );
$check( 'summary: «Ваша выгода»', (bool) preg_match( '~<p class="lc-cart__benefit">Ваша выгода <b>~', $html ) );
$check( 'card styles are loaded with the cart', in_array( 'lcw-card', ( new LoveCosmetics\Widgets\Widgets_Lib\Cart() )->get_style_depends(), true ) );
preg_match( '~<dl class="lc-cart__total">.*?</dl>~s', $html, $total_html );
$check( 'cart total = WooCommerce total', str_contains( $text( $total_html[0] ?? '' ), $text( WC()->cart->get_total() ) ) );
ob_start();
include LCW_DIR . 'templates/woocommerce/checkout/review-order.php'; // the LC summary (WooCommerce loads it on the LC checkout page)
$review = ob_get_clean();
$check( 'checkout shows the same total', str_contains( $text( $review ), $text( WC()->cart->get_total() ) ) );
$check( 'checkout line: badge, sale amount, struck regular, saving', str_contains( $review, '<span class="lc-tag lc-tag--sale lc-co-sum__badge">−59%</span>' ) && (bool) preg_match( '~lc-card__price--sale">.*?90[.,]00.*?<s>.*?220[.,]00.*?lc-card__save">Выгода <span>.*?130[.,]00~s', $review ) );
$check( 'checkout rows: regular, sale discount, coupon', (bool) preg_match( '~lc-co-sum__r--regular.*?lc-co-sum__r--sale.*?lc-co-sum__r--discount~s', $review ) );
$check( 'checkout: «Ваша выгода» = cart benefit', str_contains( $text( $review ), 'Ваша выгода ' . $text( wc_price( Totals::benefit() ) ) ) );

WP_CLI::log( 'Header mini cart' );
ob_start();
woocommerce_mini_cart();
$mini = ob_get_clean();
$check( 'mini line: badge, 2 × sale price next to the struck regular price', (bool) preg_match( '~<div class="lc-mini__unit"><span class="lc-tag lc-tag--sale lc-mini__badge">−59%</span><span class="lc-mini__qty">2 ×</span><p class="lc-card__price lc-card__price--sale">.*?45[.,]00.*?<s>.*?110[.,]00~s', $mini ) );
$check( 'mini line: line amount and its saving', (bool) preg_match( '~<div class="lc-mini__line"><p class="lc-card__price lc-card__price--sale">.*?90[.,]00.*?lc-card__save">Выгода <span>.*?130[.,]00~s', $mini ) );
$check( 'mini summary: regular, sale, coupon, subtotal in this order', (bool) preg_match( '~lc-mini__r--regular.*?lc-mini__r--sale.*?lc-mini__r--discount.*?lc-mini__r--after~s', $mini ) );
$check( 'mini subtotal = items after sale and coupon, without delivery', $same( Totals::after_coupons(), (float) WC()->cart->get_subtotal() - $coupon_off ) && (bool) preg_match( '~lc-mini__r--after"><span>Подытог</span><span>(.*?)</span></span>~s', $mini, $after_m ) && $text( $after_m[1] ) === $text( wc_price( Totals::after_coupons() ) ) );
$check( 'mini summary: the same benefit as the cart', str_contains( $text( $mini ), 'Ваша выгода' . $text( wc_price( Totals::benefit() ) ) ) );
$check( 'no WooCommerce «Подытог:» line next to ours', ! str_contains( $mini, 'woocommerce-mini-cart__total total"><strong>' ) );
$check( 'mini cart buttons kept', str_contains( $mini, 'woocommerce-mini-cart__buttons' ) );
$check( 'card styles are loaded with the header and checkout', in_array( 'lcw-card', ( new LoveCosmetics\Widgets\Widgets_Lib\Header() )->get_style_depends(), true ) && in_array( 'lcw-card', ( new LoveCosmetics\Widgets\Widgets_Lib\Checkout() )->get_style_depends(), true ) );
$check( 'product card shows the same −59%', 59 === LoveCosmetics\Widgets\Components\Card_Data::discount( $essence ) );

/* ── Header: how much is left to free delivery ───────────────────── */
WC()->cart->remove_coupon( 'lc-test-ten' );
WC()->cart->empty_cart();
$threshold = LoveCosmetics\Widgets\Shipping\Free_Threshold::lowest();
$check( 'lowest free delivery sum = 100 (Европочта, sample delivery)', null !== $threshold && $same( $threshold, 100 ), (string) $threshold );
update_option( LoveCosmetics\Widgets\Shipping\Free_Threshold_Setting::OPTION, '120' );
$free_threshold_reset = static function (): void {
	( new ReflectionProperty( LoveCosmetics\Widgets\Shipping\Free_Threshold::class, 'cached' ) )->setValue( null, null );
};
$free_threshold_reset();
$check( 'shop setting «Бесплатная доставка от» wins over the methods', $same( (float) LoveCosmetics\Widgets\Shipping\Free_Threshold::lowest(), 120 ) );
delete_option( LoveCosmetics\Widgets\Shipping\Free_Threshold_Setting::OPTION );
$free_threshold_reset();
$fields = apply_filters( 'woocommerce_shipping_settings', array( array( 'type' => 'title', 'id' => 'shipping_options' ), array( 'type' => 'sectionend', 'id' => 'shipping_options' ) ) );
$check( 'setting field inside WooCommerce shipping options', LoveCosmetics\Widgets\Shipping\Free_Threshold_Setting::OPTION === ( $fields[1]['id'] ?? '' ) );
$check( 'empty cart: no note, the bar keeps its text', '' === LoveCosmetics\Widgets\Cart\Free_Shipping_Note::text() );
WC()->cart->add_to_cart( $essence->get_id(), 1 );
WC()->cart->calculate_totals();
$note = $text( LoveCosmetics\Widgets\Cart\Free_Shipping_Note::text() );
$check( '45 Br in the cart: «осталось» 55', str_starts_with( $note, 'До бесплатной доставки осталось' ) && str_contains( $note, '55' ), $note );
$frag = apply_filters( 'woocommerce_add_to_cart_fragments', array() );
$check( 'note is a cart fragment', isset( $frag['span.lc-ship-note'] ) && str_contains( $frag['span.lc-ship-note'], 'осталось' ) );
$hdr_widget = \Elementor\Plugin::instance()->elements_manager->create_element_instance( array( 'id' => 'lchdr01', 'elType' => 'widget', 'widgetType' => 'lc-header', 'settings' => array() ) );
ob_start();
$hdr_widget->render_content();
$hdr = (string) ob_get_clean();
$check( 'header bar: note, own text and tail', (bool) preg_match( '~<p class="lc-hdr__ann"><span class="lc-ship-note">До бесплатной.*?</span><span class="lc-hdr__ann-text">Бесплатная доставка от 100 Br</span><span class="lc-hdr__ann-tail"> · Подарок к каждому заказу</span></p>~u', $hdr ) );
WC()->cart->add_to_cart( $essence->get_id(), 2 );
WC()->cart->calculate_totals();
$check( '135 Br in the cart: «Доставка бесплатная»', 'Доставка бесплатная' === LoveCosmetics\Widgets\Cart\Free_Shipping_Note::text() );

/* ── A line that ran out of stock after it was added ──────────────── */
WP_CLI::log( 'Out of stock line' );
WC()->cart->empty_cart();
wc_clear_notices();
WC()->cart->add_to_cart( $essence->get_id(), 1 );
$essence_status = $essence->get_stock_status();
$essence->set_stock_status( 'outofstock' );
$essence->save();
WC()->cart->set_session(); // reload items, as the next page view would
WC()->cart->get_cart_from_session();
$html = $cart_page ? Page_Content::html( $cart_page->ID ) : '';
$check( 'cart says why checkout is blocked', (bool) preg_match( '~lc-cart__notices">.*?woocommerce-error.*?Mixsoon~s', $html ) );
$check( 'line marked «Нет в наличии»', (bool) preg_match( '~<li class="lc-cart__row lc-cart__row--out">.*?<p class="lc-cart__out">Нет в наличии</p>~s', $html ) );
$check( 'checkout button disabled', str_contains( $html, '<span class="lc-btn lc-btn--primary lc-cart__checkout" aria-disabled="true">' ) && ! str_contains( $html, 'lc-cart__checkout" href=' ) );
$essence->set_stock_status( $essence_status );
$essence->save();
WC()->cart->empty_cart();
wc_clear_notices();
$html = '';

/* ── Clean up ─────────────────────────────────────────────────── */
WC()->cart->remove_coupon( 'lc-test-ten' );
WC()->cart->empty_cart();
$coupon->delete( true );
foreach ( $variations as $v ) {
	$v->delete( true );
}
$var_parent->delete( true );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
