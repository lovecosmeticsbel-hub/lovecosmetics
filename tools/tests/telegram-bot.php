<?php
/**
 * Integration tests: Telegram order messages. Runs the real classes of «Notify Bot for WooCommerce»
 * (the plugin folder must exist locally, not activated); Telegram is a stub (pre_http_request), nothing is sent.
 *   tools/wp.sh eval-file /tools/tests/telegram-bot.php
 */

use LoveCosmetics\Widgets\Evropochta\Method;
use LoveCosmetics\Widgets\Evropochta\Store_Choice;
use LoveCosmetics\Widgets\Telegram\Bot_Guard;

defined( 'ABSPATH' ) || exit;

$dir = WP_PLUGIN_DIR . '/notify-bot-woocommerce';
if ( ! is_dir( $dir ) ) {
	WP_CLI::warning( 'Skipped: put notify-bot-woocommerce 2.6.1 into the plugins folder.' );
	return;
}

$failed = 0;
$check  = static function ( string $name, bool $ok, string $detail = '' ) use ( &$failed ) {
	$ok || ++$failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$token    = '123456789:TEST_token_TEST_token_TEST_token_1';
$template = "{order.icon} <b><u>#{order.status_tag}</u></b>\nOrder: <a href=\"{order.edit_url}\">{order.id}</a>\n{products}\nTotal: {total}\nRecipient: {billing.first_name} {billing.last_name}\nAddress: {billing.city} - {billing.address_1}\nPhone: {billing.phone}\nNotes: {order.notes}\nShipping Method: {shipping.method_title}\n{evropochta.full_address}\nPayment Method: {payment.method_title}\nUTM Source: {order.source}";
$options  = array(
	'wootb_setting_token'    => $token,
	'wootb_setting_template' => $template,
	'wootb_setting_users'    => '{"111111111":{"id":111111111},"222222222":{"id":222222222}}',
	'wootb_use_proxy'        => 'no',
	'wootb_send_queue'       => array(),
);
$saved    = array();
foreach ( $options as $key => $value ) {
	$saved[ $key ] = get_option( $key, null );
	update_option( $key, $value );
}

defined( 'WOOTB_PLUGIN_DIR' ) || define( 'WOOTB_PLUGIN_DIR', $dir ); // The bot reads its default template from here.
foreach ( array( 'Singleton', 'TelegramAdaptor', 'TelegramAPI', 'TelegramKeyboard', 'PersianDate', 'WooCommerceAdaptor', 'Initializer' ) as $class ) {
	require_once "$dir/includes/$class.php";
}

$calls = array();
$reply = 'ok';
$stub  = static function ( $pre, $args, $url ) use ( &$calls, &$reply ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! in_array( $host, array( 'api.telegram.org', 'tlbot.devnow.ir' ), true ) ) {
		return $pre;
	}
	parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
	$calls[] = array( 'host' => $host, 'method' => basename( wp_parse_url( $url, PHP_URL_PATH ) ) ) + $query;
	if ( 'timeout' === $reply ) {
		$result = new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 5001 milliseconds with 0 bytes received' );
	} elseif ( 'bad' === $reply ) {
		$result = array( 'response' => array( 'code' => 400 ), 'body' => '{"ok":false,"error_code":400,"description":"Bad Request: can\'t parse entities: Unsupported start tag \"Иванова\" at 123456789"}' );
	} else {
		$result = array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'ok' => true, 'result' => array( 'message_id' => count( $calls ) ) ) ) );
	}
	do_action( 'http_api_debug', $result, 'response', 'stub', $args, $url ); // A short-circuited request does not fire it.
	return $result;
};
add_filter( 'pre_http_request', $stub, 10, 3 );

$logs = array();
$tap  = static function ( $message, $level, $context ) use ( &$logs ) {
	if ( Bot_Guard::LOG_SOURCE === ( $context['source'] ?? '' ) ) {
		$logs[ $message ] = $message; // Called once per log handler.
	}
	return $message;
};
add_filter( 'woocommerce_logger_log_message', $tap, 10, 3 );
ini_set( 'error_log', '/dev/null' ); // The bot repeats its failures there.

$bot = WOOTB\includes\Initializer::getInstance();
$bot->reloadTelegramBot();

$product = new WC_Product_Simple();
$product->set_name( 'Сыворотка SKIN&LAB 30 мл' );
$product->set_regular_price( '20' );
$product->save();

$make = static function ( string $title, string $office, string $note = '' ) use ( $product ) {
	$order = wc_create_order();
	$order->add_product( $product, 1 );
	$order->set_billing_first_name( 'Анна' );
	$order->set_billing_phone( '+375290000000' );
	$order->set_customer_note( $note );
	$line = new WC_Order_Item_Shipping();
	$line->set_method_title( $title );
	if ( '' !== $office ) {
		$line->set_method_id( Method::ID );
		$line->add_meta_data( Store_Choice::META_ID, 70132560 );
		$line->add_meta_data( 'Отделение', $office );
	}
	$order->add_item( $line );
	$order->calculate_totals();
	$order->save();
	return $order;
};
$ids    = static fn( $order ) => json_decode( wc_get_order( $order->get_id() )->get_meta( 'WooTelegramMessageIds' ) ?: '[]', true );
$orders = array();
add_filter( 'pre_wp_mail', '__return_true' );

/* Deliveries and statuses */
$office = 'Отделение №565 г. Минск, ул. Якуба Коласа, 59/1-1';
foreach ( array( 'Европочта (на пункт выдачи)' => $office, 'Европочта (курьер)' => '', 'Белпочта' => '', 'Самовывоз' => '', 'Доставка по Гродно' => '' ) as $title => $place ) {
	$orders[] = $order = $make( $title, $place );
	foreach ( array( 'pending', 'on-hold', 'processing', 'completed', 'cancelled', 'refunded', 'failed' ) as $status ) {
		$order->set_status( $status );
		$order->save();
		$calls = array();
		$bot->sendUpdateToBot( wc_get_order( $order->get_id() ) );
		$text = (string) ( $calls[0]['text'] ?? '' );
		$good = 2 === count( $calls ) && 2 === count( $ids( $order ) ) && 'api.telegram.org' === $calls[0]['host']
			&& str_contains( $text, "Shipping Method: $title" ) && ( '' !== $place ) === str_contains( $text, $office )
			&& str_contains( $text, 'SKIN&LAB' ) && ! preg_match( '/\{[\w.]+}/', $text );
		$check( "$title / $status: message built, sent directly, ids saved", $good, wp_json_encode( $calls, JSON_UNESCAPED_UNICODE ) );
	}
}

/* Buyer's text */
$orders[] = $order = $make( 'Белпочта', '', 'звонить <3 после 5 & до < 9' );
$calls    = array();
$bot->sendUpdateToBot( $order );
$check( 'buyer note with < and & keeps the whole message', str_contains( $calls[0]['text'] ?? '', 'звонить &lt;3 после 5 &amp; до &lt; 9' ) && str_contains( $calls[0]['text'] ?? '', 'Payment Method' ), $calls[0]['text'] ?? '' );

/* Failures */
$orders[] = $order = $make( 'Самовывоз', '' );
$reply    = 'timeout';
$logs     = array();
$bot->sendUpdateToBot( $order );
$check( 'timeout: ids stay empty', array() === $ids( $order ) );
$check( 'timeout: one record, no repeats', 1 === count( $logs ), wp_json_encode( array_values( $logs ), JSON_UNESCAPED_UNICODE ) );
$reply = 'bad';
$bot->sendUpdateToBot( $order );
$all = implode( "\n", $logs );
$check( 'Telegram refusal is logged with its reason', str_contains( $all, 'код: 400' ) && str_contains( $all, "can't parse entities" ) && str_contains( $all, '#' . $order->get_id() ), $all );
$check( 'log: no token, chat id, name or phone', ! preg_match( '/TEST_token|111111111|222222222|123456789|Иванова|Анна|37529/', $all ), $all );
$reply = 'ok';
$bot->sendUpdateToBot( $order );
$check( 'after the failure the message is delivered', 2 === count( $ids( $order ) ) );

/* Proxy switch */
$calls = array();
update_option( 'wootb_use_proxy', 'yes' );
$bot->reloadTelegramBot();
$bot->telegram->getInfo();
$check( 'proxy switched on by hand is respected', 'tlbot.devnow.ir' === ( $calls[0]['host'] ?? '' ) );
$fields = apply_filters( 'woocommerce_get_settings_wootb', array( array( 'id' => 'wootb_use_proxy', 'desc' => 'x' ) ), '' );
$check( 'proxy field has a warning', str_contains( $fields[0]['desc'], 'Не включать' ) );

/* Clean up */
remove_filter( 'pre_http_request', $stub, 10 );
foreach ( $orders as $order ) {
	$order->delete( true );
}
$product->delete( true );
foreach ( $saved as $key => $value ) {
	null === $value ? delete_option( $key ) : update_option( $key, $value );
}
$failed ? WP_CLI::error( "$failed failed" ) : WP_CLI::success( 'telegram-bot: all passed' );
