<?php
/**
 * Checkout settings of the shop: the shop in Belarus (Grodno), selling to the CIS and Belarus's
 * neighbours only, Belarus first in the address, one address per order, a required phone (the manager calls back), the "pay after the manager's call"
 * method first among payments, and a Белпочта
 * delivery (payment through ЕРИП only) in every delivery zone that has methods but no Белпочта yet.
 * Idempotent: a second run changes nothing.
 *   tools/wp.sh eval-file /tools/deploy/checkout-settings.php --user=admin   (deploy.sh full runs it)
 */

defined( 'ABSPATH' ) || exit;

/** Belarus, the CIS members and Belarus's neighbours (Poland, Lithuania, Latvia, Ukraine). */
const LCCS_COUNTRIES = array( 'BY', 'RU', 'UA', 'PL', 'LT', 'LV', 'KZ', 'AM', 'AZ', 'KG', 'MD', 'TJ', 'UZ' );

const LCCS_BELPOST = array(
	'title'      => 'Белпочта',
	'note'       => 'Отправка после оплаты через ЕРИП',
	'tiers'      => "0 = 7\n100 = 0",
	'payments'   => array(),
	'pay_notice' => '',
	'tax_status' => 'none',
);

update_option( 'woocommerce_allowed_countries', 'specific' );
update_option( 'woocommerce_specific_allowed_countries', LCCS_COUNTRIES );
update_option( 'woocommerce_ship_to_countries', '' ); // = the selling countries.
// The shop is in Grodno (the address of the pickup point); the WooCommerce default "US:CA" was never right.
if ( ! str_starts_with( (string) get_option( 'woocommerce_default_country' ), 'BY' ) ) {
	update_option( 'woocommerce_default_country', 'BY' );
	update_option( 'woocommerce_store_address', 'ул. Найдуса, 1, пом. 208' );
	update_option( 'woocommerce_store_address_2', '' );
	update_option( 'woocommerce_store_city', 'Гродно' );
}
update_option( 'woocommerce_default_customer_address', 'base' ); // An empty address starts in Belarus.
WP_CLI::log( 'Страны: ' . implode( ', ', LCCS_COUNTRIES ) . '; по умолчанию Беларусь' );
update_option( 'woocommerce_checkout_phone_field', 'required' ); // The manager calls back about every order.
WP_CLI::log( 'Телефон в заказе обязателен' );
update_option( 'woocommerce_ship_to_destination', 'billing_only' ); // One address: no «Доставка по другому адресу?».
WP_CLI::log( 'Один адрес в заказе' );

$lccs_order = (array) get_option( 'woocommerce_gateway_order', array() );
if ( 0 !== ( $lccs_order['lc_manager'] ?? null ) ) {
	$lccs_order = array( 'lc_manager' => 0 ) + array_map( static fn( $n ) => (int) $n + 1, array_diff_key( $lccs_order, array( 'lc_manager' => 0 ) ) );
	update_option( 'woocommerce_gateway_order', $lccs_order );
}
WP_CLI::log( 'Оплата: «после звонка менеджера» первой' );

$lccs_zones = array_merge( array( new WC_Shipping_Zone( 0 ) ), array_map( static fn( $z ) => new WC_Shipping_Zone( $z['id'] ), WC_Shipping_Zones::get_zones() ) );
foreach ( $lccs_zones as $zone ) {
	$methods = $zone->get_shipping_methods();
	if ( ! $methods ) {
		continue;
	}
	$titles = array_map( static fn( $m ) => mb_strtolower( (string) $m->get_title() ), $methods );
	if ( array_filter( $titles, static fn( $t ) => str_starts_with( $t, 'белпочта' ) ) ) {
		continue;
	}
	$instance = $zone->add_shipping_method( 'lc_tiered' );
	update_option( 'woocommerce_lc_tiered_' . $instance . '_settings', LCCS_BELPOST );
	WP_CLI::log( 'Белпочта добавлена в зону «' . $zone->get_zone_name() . '»' );
}
WC_Cache_Helper::get_transient_version( 'shipping', true );
WP_CLI::success( 'Настройки оформления заказа.' );
