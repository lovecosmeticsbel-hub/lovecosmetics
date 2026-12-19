<?php
/**
 * Delivery methods of a zone by the owner's price list (docs/spec/delivery-checkout.md): adds the missing
 * ones, sets names, notes and prices, puts them in order and switches the old flat rates (price in the
 * name) off — not deleted, can be switched on again in WooCommerce → Shipping. Idempotent. Payment limits
 * of existing methods are kept. Run by hand after a backup; deploy.sh does not run it:
 *   wp eval-file tools/deploy/delivery-methods.php [zone id, default 0 = «Остальной мир»] --user=<admin>
 */

defined( 'ABSPATH' ) || exit;

/** In the shop's order: [method id, start of the current name (null = the only one of its kind), settings]; pickup keeps its settings. */
const LCDM_METHODS = array(
	array( 'local_pickup', null, array() ),
	array( 'lc_evropochta', null, array( 'title' => 'Европочта (на пункт выдачи)', 'note' => 'До отделения', 'tiers' => "0 = 6.34\n100 = 0" ) ),
	array( 'lc_evropochta_courier', null, array( 'title' => 'Европочта (курьер, до двери)', 'note' => 'Бесплатная доставка от 100 Br не действует', 'tiers' => '0 = 12.94', 'postcode' => 'no' ) ),
	array( 'lc_tiered', 'Белпочта', array( 'title' => 'Белпочта', 'note' => 'Отправка после оплаты через ЕРИП', 'tiers' => "0 = 7\n100 = 0" ) ),
	array( 'lc_tiered', 'Доставка по г. Гродно', array( 'title' => 'Доставка по г. Гродно', 'note' => '', 'tiers' => "0 = 7\n100 = 0", 'city' => 'Гродно' ) ),
);

const LCDM_DEFAULTS = array( 'payments' => array(), 'pay_notice' => '', 'tax_status' => 'none' );

$lcdm_zone = new WC_Shipping_Zone( (int) ( $args[0] ?? 0 ) );
lcdm_print( 'Было', $lcdm_zone );
foreach ( LCDM_METHODS as $i => [ $id, $name, $settings ] ) {
	$instance = lcdm_find( $lcdm_zone, $id, $name );
	if ( ! $instance && $settings ) {
		$instance = (int) $lcdm_zone->add_shipping_method( $id );
	}
	if ( ! $instance ) {
		continue;
	}
	if ( $settings ) {
		$key = "woocommerce_{$id}_{$instance}_settings";
		update_option( $key, array_merge( LCDM_DEFAULTS, (array) get_option( $key, array() ), $settings ) );
	}
	lcdm_row( $instance, array( 'method_order' => $i + 1 ) );
}
foreach ( $lcdm_zone->get_shipping_methods() as $method ) {
	if ( 'flat_rate' === $method->id ) {
		lcdm_row( (int) $method->instance_id, array( 'is_enabled' => 0, 'method_order' => 90 ) );
	}
}
WC_Cache_Helper::get_transient_version( 'shipping', true );
lcdm_print( 'Стало', $lcdm_zone );

function lcdm_find( WC_Shipping_Zone $zone, string $id, ?string $name ): int {
	foreach ( $zone->get_shipping_methods() as $method ) {
		if ( $id === $method->id && ( null === $name || str_starts_with( (string) $method->get_title(), $name ) ) ) {
			return (int) $method->instance_id;
		}
	}
	return 0;
}

function lcdm_row( int $instance, array $data ): void {
	global $wpdb;
	$wpdb->update( $wpdb->prefix . 'woocommerce_shipping_zone_methods', $data, array( 'instance_id' => $instance ) );
}

function lcdm_print( string $title, WC_Shipping_Zone $zone ): void {
	WP_CLI::log( $title . ': «' . $zone->get_zone_name() . '»' );
	foreach ( $zone->get_shipping_methods() as $method ) {
		WP_CLI::log( sprintf( '  [%s] %s:%d %s | %s', 'yes' === $method->enabled ? 'x' : ' ', $method->id, $method->instance_id, $method->get_title(), str_replace( "\n", ', ', (string) $method->get_option( 'tiers' ) ) ) );
	}
}
