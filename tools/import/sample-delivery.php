<?php
/**
 * LOCAL TEST DATA ONLY. Delivery and payment like the store's:
 *  - zone "Минск" (Belarus, postcodes 220*): courier, pickup, Европочта, Белпочта;
 *  - zone "Беларусь": Европочта, Белпочта;
 *  - costs by order sum (LC: доставка по сумме заказа), Белпочта — only ЕРИП;
 *  - built-in test gateways renamed: bacs → «ЕРИП (тест)», cheque → «Картой онлайн (тест)», cod → «При получении».
 * Everything created is recorded in the option lc_sample_delivery and can be undone:
 *   tools/wp.sh eval-file /tools/import/sample-delivery.php --user=admin
 *   tools/wp.sh eval-file /tools/import/sample-delivery.php revert --user=admin
 */

defined( 'ABSPATH' ) || exit;

if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) && ! str_contains( home_url(), 'localhost' ) ) {
	WP_CLI::error( 'Только для локальной копии.' );
}

const LC_DELIVERY_STATE = 'lc_sample_delivery';

const LC_GATEWAYS = array(
	'bacs'   => array( 'ЕРИП (тест)', 'Оплата через интернет-банкинг или инфокиоск. Тестовый способ: заказ ждёт оплаты.' ),
	'cheque' => array( 'Картой онлайн (тест)', 'Visa, Mastercard, Белкарт. Тестовый способ: заказ ждёт оплаты.' ),
	'cod'    => array( 'При получении', 'Наличными или картой курьеру.' ),
);

/** zone => [ [title, note, tiers, payments, notice] ] ; 'pickup' = WooCommerce local pickup. */
const LC_ZONES = array(
	'Минск'    => array(
		'postcodes' => array( '220*' ),
		'methods'   => array(
			array( 'Курьер по Минску', 'Завтра, 10:00–22:00', "0 = 7\n100 = 0", array(), '' ),
			'pickup',
			array( 'Европочта', '2–3 дня, до отделения', "0 = 5\n80 = 3\n150 = 0", array(), '' ),
			array( 'Белпочта', '3–5 дней по Беларуси', "0 = 6\n150 = 0", array( 'bacs' ), 'При доставке Белпочтой доступна только оплата через ЕРИП.' ),
		),
	),
	'Беларусь' => array(
		'postcodes' => array(),
		'methods'   => array(
			array( 'Европочта', '2–4 дня, до отделения', "0 = 5\n80 = 3\n150 = 0", array(), '' ),
			array( 'Белпочта', '3–5 дней по Беларуси', "0 = 6\n150 = 0", array( 'bacs' ), 'При доставке Белпочтой доступна только оплата через ЕРИП.' ),
		),
	),
);

in_array( 'revert', (array) ( $args ?? array() ), true ) ? lc_delivery_revert() : lc_delivery_apply();

function lc_delivery_apply(): void {
	if ( get_option( LC_DELIVERY_STATE ) ) {
		WP_CLI::error( 'Уже применено. Сначала: … sample-delivery.php revert' );
	}
	$state = array( 'zones' => array(), 'gateways' => array() );
	foreach ( LC_GATEWAYS as $id => [ $title, $description ] ) {
		$key                        = 'woocommerce_' . $id . '_settings';
		$state['gateways'][ $key ] = get_option( $key, null );
		update_option( $key, array_merge( (array) get_option( $key, array() ), array( 'enabled' => 'yes', 'title' => $title, 'description' => $description ) ) );
	}
	foreach ( LC_ZONES as $name => $zone_spec ) {
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( $name );
		$zone->add_location( 'BY', 'country' );
		foreach ( $zone_spec['postcodes'] as $postcode ) {
			$zone->add_location( $postcode, 'postcode' );
		}
		$zone->save();
		foreach ( $zone_spec['methods'] as $spec ) {
			lc_delivery_add_method( $zone, $spec );
		}
		$state['zones'][] = $zone->get_id();
		WP_CLI::log( "Зона {$name}: " . count( $zone_spec['methods'] ) . ' способа' );
	}
	update_option( LC_DELIVERY_STATE, $state, false );
	WC_Cache_Helper::get_transient_version( 'shipping', true );
	WP_CLI::success( 'Доставка и оплата настроены.' );
}

function lc_delivery_add_method( WC_Shipping_Zone $zone, $spec ): void {
	if ( 'pickup' === $spec ) {
		$instance = $zone->add_shipping_method( 'local_pickup' );
		update_option( 'woocommerce_local_pickup_' . $instance . '_settings', array( 'title' => 'Самовывоз', 'cost' => '', 'tax_status' => 'none' ) );
		return;
	}
	[ $title, $note, $tiers, $payments, $notice ] = $spec;
	$instance = $zone->add_shipping_method( 'lc_tiered' );
	update_option(
		'woocommerce_lc_tiered_' . $instance . '_settings',
		array( 'title' => $title, 'note' => $note, 'tiers' => $tiers, 'payments' => $payments, 'pay_notice' => $notice, 'tax_status' => 'none' )
	);
}

function lc_delivery_revert(): void {
	$state = get_option( LC_DELIVERY_STATE );
	if ( ! $state ) {
		WP_CLI::error( 'Нечего откатывать.' );
	}
	foreach ( (array) $state['zones'] as $zone_id ) {
		$zone = new WC_Shipping_Zone( (int) $zone_id );
		foreach ( $zone->get_shipping_methods() as $method ) {
			delete_option( $method->get_instance_option_key() );
		}
		$zone->delete();
	}
	foreach ( (array) $state['gateways'] as $key => $value ) {
		null === $value ? delete_option( $key ) : update_option( $key, $value );
	}
	delete_option( LC_DELIVERY_STATE );
	WC_Cache_Helper::get_transient_version( 'shipping', true );
	WP_CLI::success( 'Тестовая доставка и оплата удалены.' );
}
