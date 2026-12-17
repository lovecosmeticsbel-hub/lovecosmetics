<?php
/**
 * Integration tests: store emails in the LoveCosmetics look (includes/emails, templates/woocommerce/emails).
 * Sends every WooCommerce email for a temporary order (sale item, variation, promo code, delivery,
 * «оплата после звонка менеджера») and checks the HTML: frame, palette, order data, prices and
 * savings, manager details, payment wording (never «paid» for an unpaid order), mail-client safe
 * markup. Mail is caught (pre_wp_mail) — nothing leaves the machine. Rendered letters are saved to
 * tools/shots/emails/*.html for screenshots.
 *   tools/wp.sh eval-file /tools/tests/emails.php
 * Removes the order, coupon and user it creates. Exits with code 1 on any failure.
 */

use LoveCosmetics\Widgets\Emails\Brand;
use LoveCosmetics\Widgets\Emails\Emails;
use LoveCosmetics\Widgets\Emails\Payment_State;
use LoveCosmetics\Widgets\Emails\Regular_Price;
use LoveCosmetics\Widgets\Emails\Templates;
use LoveCosmetics\Widgets\Emails\Texts;
use LoveCosmetics\Widgets\Checkout\Manager_Gateway;

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$check( 'module classes exist', class_exists( Emails::class ) && class_exists( Templates::class ) );
if ( ! class_exists( Emails::class ) ) {
	WP_CLI::halt( 1 );
}
// Until the module is registered in Plugin, the test wires it itself.
if ( false === has_filter( 'wc_get_template', array( Templates::class, 'locate' ) ) ) {
	WP_CLI::log( '  (module not registered in Plugin yet: hooks added by the test)' );
	Emails::register_hooks();
	Texts::hook_emails( WC()->mailer() );
}

/* ── Catch mail ───────────────────────────────────────────────── */
$lc_mails = array();
add_filter(
	'pre_wp_mail',
	static function ( $short, $atts ) use ( &$lc_mails ) {
		$lc_mails[] = $atts;
		return true;
	},
	10,
	2
);
$last_mail = static function () use ( &$lc_mails ): array {
	return $lc_mails ? end( $lc_mails ) : array( 'subject' => '', 'message' => '', 'to' => '' );
};
$out_dir = '/tools/shots/emails';
wp_mkdir_p( $out_dir );

/* ── Fixtures ─────────────────────────────────────────────────── */
$find = static function ( array $args ): ?WC_Product {
	foreach ( wc_get_products( $args + array( 'status' => 'publish', 'limit' => 30 ) ) as $p ) {
		if ( $p->get_image_id() && $p->is_purchasable() && '' !== $p->get_regular_price() ) {
			return $p;
		}
	}
	return null;
};
$sale_ids   = wc_get_product_ids_on_sale();
$on_sale    = $find( array( 'type' => 'simple', 'include' => $sale_ids ) );
$regular    = $find( array( 'type' => 'simple', 'exclude' => $sale_ids ) );
$variation  = null;
foreach ( wc_get_products( array( 'type' => 'variable', 'status' => 'publish', 'limit' => 20 ) ) as $lc_parent ) {
	$lc_child = $lc_parent->get_children() ? wc_get_product( $lc_parent->get_children()[0] ) : null;
	if ( $lc_child && '' !== $lc_child->get_regular_price() ) {
		$variation = $lc_child;
		break;
	}
}
$check( 'fixtures: sale product, regular product, variation', $on_sale && $regular && $variation );
if ( ! $on_sale || ! $regular || ! $variation ) {
	WP_CLI::halt( 1 );
}
if ( ! $on_sale->get_sku() ) {
	$on_sale->set_sku( 'LC-TEST-' . $on_sale->get_id() );
	$on_sale->save();
	$lc_sku_added = $on_sale->get_id();
}

$coupon = new WC_Coupon();
$coupon->set_code( 'lctestmail' . wp_rand( 100, 999 ) );
$coupon->set_discount_type( 'percent' );
$coupon->set_amount( 10 );
$coupon->save();

$user_id = wp_insert_user( array( 'user_login' => 'lc_test_mail_' . wp_rand(), 'user_pass' => wp_generate_password(), 'user_email' => 'lc-test-mail-' . wp_rand() . '@example.test', 'first_name' => 'Анна', 'role' => 'customer' ) );

$order = wc_create_order( array( 'customer_id' => is_wp_error( $user_id ) ? 0 : $user_id ) );
$order->add_product( $on_sale, 2 );
$order->add_product( $regular, 1 );
$order->add_product( $variation, 1 );
$address = array( 'first_name' => 'Анна', 'last_name' => 'Тестова', 'address_1' => 'ул. Тестовая, 1', 'city' => 'Минск', 'postcode' => '220000', 'country' => 'BY', 'phone' => '+375 29 111-22-33', 'email' => 'anna@example.test' );
$order->set_address( $address, 'billing' );
$order->set_address( array_diff_key( $address, array( 'email' => 1 ) ), 'shipping' );
$ship = new WC_Order_Item_Shipping();
$ship->set_method_title( 'Белпочта' );
$ship->set_method_id( 'lc_tiered' );
$ship->set_total( 6 );
$ship->add_meta_data( 'lc_note', '3–5 дней по Беларуси', true );
$order->add_item( $ship );
$order->set_payment_method( Manager_Gateway::ID );
$order->set_payment_method_title( 'Оплата после подтверждения заказа' );
$order->set_customer_note( 'Позвоните после 18:00, пожалуйста' );
$order->apply_coupon( $coupon->get_code() );
$order->calculate_totals();
$order->set_status( 'on-hold' );
$order->save();
$check( 'test order created', $order->get_id() > 0 && $order->get_total() > 0, (string) $order->get_total() );

/* ── Units ────────────────────────────────────────────────────── */
WP_CLI::log( 'Units' );
$check( 'manager payment is not «paid» even with a paid date', Payment_State::AFTER_CALL === Payment_State::of( ( static function ( $o ) {
	$c = clone $o;
	$c->set_date_paid( time() );
	return $c;
} )( $order ) ) );
$check( 'a transaction id means paid', Payment_State::PAID === Payment_State::of( ( static function ( $o ) {
	$c = clone $o;
	$c->set_transaction_id( 'tx-1' );
	return $c;
} )( $order ) ) );
$item_probe = new WC_Order_Item_Product();
Regular_Price::remember( $item_probe, 'k', array( 'data' => $on_sale, 'quantity' => 1 ) );
$check( 'regular price kept with a sale item at checkout', abs( (float) $item_probe->get_meta( Regular_Price::META ) - (float) $on_sale->get_regular_price() ) < 0.01, (string) $item_probe->get_meta( Regular_Price::META ) );
$item_probe = new WC_Order_Item_Product();
Regular_Price::remember( $item_probe, 'k', array( 'data' => $regular, 'quantity' => 1 ) );
$check( 'nothing kept for an item without a sale', '' === $item_probe->get_meta( Regular_Price::META ) );
$check( 'theme override of a template is kept', '/theme/woocommerce/emails/email-header.php' === Templates::locate( '/theme/woocommerce/emails/email-header.php', 'emails/email-header.php' ) );
$check( 'WooCommerce file is replaced', str_contains( (string) Templates::locate( WC()->plugin_path() . '/templates/emails/email-header.php', 'emails/email-header.php' ), 'lovecosmetics-widgets/templates/woocommerce/emails/' ) );

/* ── Send every email ─────────────────────────────────────────── */
$emails = WC()->mailer()->get_emails();
foreach ( array_keys( $emails ) as $lc_class ) {
	add_filter( 'woocommerce_email_enabled_' . $emails[ $lc_class ]->id, '__return_true' );
}
add_filter( 'woocommerce_new_order_email_allows_resend', '__return_true' ); // the status change above already sent it once.
$render = static function ( string $class, callable $send ) use ( $emails, $last_mail, $out_dir, &$lc_mails ): array {
	$before = count( $lc_mails );
	$send( $emails[ $class ] );
	$mail = count( $lc_mails ) > $before ? $last_mail() : array( 'subject' => '', 'message' => '' );
	file_put_contents( $out_dir . '/' . $emails[ $class ]->id . '.html', (string) $mail['message'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return $mail;
};

$oid     = $order->get_id();
$letters = array(
	'WC_Email_New_Order'                 => $render( 'WC_Email_New_Order', static fn( $e ) => $e->trigger( $oid ) ),
	'WC_Email_Customer_On_Hold_Order'    => $render( 'WC_Email_Customer_On_Hold_Order', static fn( $e ) => $e->trigger( $oid ) ),
	'WC_Email_Customer_Processing_Order' => $render( 'WC_Email_Customer_Processing_Order', static fn( $e ) => $e->trigger( $oid ) ),
	'WC_Email_Customer_Completed_Order'  => $render( 'WC_Email_Customer_Completed_Order', static fn( $e ) => $e->trigger( $oid ) ),
	'WC_Email_Customer_Note'             => $render( 'WC_Email_Customer_Note', static fn( $e ) => $e->trigger( array( 'order_id' => $oid, 'customer_note' => 'Ваш заказ передан в доставку.' ) ) ),
	'WC_Email_Customer_Invoice'          => $render( 'WC_Email_Customer_Invoice', static fn( $e ) => $e->trigger( $oid ) ),
	'WC_Email_Cancelled_Order'           => $render( 'WC_Email_Cancelled_Order', static fn( $e ) => $e->trigger( $oid ) ),
	'WC_Email_Customer_Cancelled_Order'  => $render( 'WC_Email_Customer_Cancelled_Order', static fn( $e ) => $e->trigger( $oid ) ),
	'WC_Email_Failed_Order'              => $render( 'WC_Email_Failed_Order', static fn( $e ) => $e->trigger( $oid ) ),
	'WC_Email_Customer_Failed_Order'     => $render( 'WC_Email_Customer_Failed_Order', static fn( $e ) => $e->trigger( $oid ) ),
);
$refund = wc_create_refund( array( 'order_id' => $oid, 'amount' => 5, 'reason' => 'Тест возврата' ) );
if ( ! is_wp_error( $refund ) ) {
	$letters['WC_Email_Customer_Refunded_Order'] = $render( 'WC_Email_Customer_Refunded_Order', static fn( $e ) => $e->trigger( $oid, true, $refund->get_id() ) );
}
if ( ! is_wp_error( $user_id ) ) {
	$lc_user = get_userdata( $user_id );
	$letters['WC_Email_Customer_New_Account']    = $render( 'WC_Email_Customer_New_Account', static fn( $e ) => $e->trigger( $user_id, '', true ) );
	$letters['WC_Email_Customer_Reset_Password'] = $render( 'WC_Email_Customer_Reset_Password', static fn( $e ) => $e->trigger( $lc_user->user_login, 'testkey123' ) );
	if ( isset( $emails['WC_Email_Customer_Verify_Email'] ) ) {
		$letters['WC_Email_Customer_Verify_Email'] = $render( 'WC_Email_Customer_Verify_Email', static fn( $e ) => $e->trigger( $user_id, home_url( '/my-account/?verify=test' ) ) );
	}
}
$letters['WC_Email_Admin_Payment_Gateway_Enabled'] = $render( 'WC_Email_Admin_Payment_Gateway_Enabled', static fn( $e ) => $e->trigger( WC()->payment_gateways()->payment_gateways()['bacs'] ?? null ) );

/* ── Every email: frame and safe markup ───────────────────────── */
WP_CLI::log( 'Frame' );
$colors = Brand::colors();
foreach ( $letters as $class => $mail ) {
	$html = (string) $mail['message'];
	$id   = $emails[ $class ]->id;
	$bad  = array_filter( array( '#7f54b3', '#8526ff', 'Built with', 'WooCommerce</a>', 'display:flex', 'display: flex', 'display:grid', 'display: grid', 'var(--' ), static fn( $s ) => str_contains( $html, $s ) );
	$check( "{$id}: sent", '' !== $html, 'no mail caught' );
	$check( "{$id}: LC frame, brand colours inlined", str_contains( $html, 'lc-em-card' ) && str_contains( strtolower( $html ), strtolower( $colors['primary'] ) ) && preg_match( '/class="lc-em-card"[^>]*style="[^"]*background-color/i', $html ) );
	$check( "{$id}: no WooCommerce purple, flex, grid or CSS variables", ! $bad, implode( ', ', $bad ) );
	$check( "{$id}: phone layout rules kept", str_contains( $html, '@media only screen and (max-width: 620px)' ) );
	$check( "{$id}: Russian subject", (bool) preg_match( '/[А-Яа-яЁё]/u', (string) $mail['subject'] ), (string) $mail['subject'] );
}

/* ── Order emails: content ────────────────────────────────────── */
WP_CLI::log( 'Order content' );
$strip    = static fn( string $html ): string => html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
$money    = static fn( float $v ): string => html_entity_decode( wp_strip_all_tags( wc_price( $v ) ), ENT_QUOTES, 'UTF-8' );
$hold     = (string) $letters['WC_Email_Customer_On_Hold_Order']['message'];
$hold_txt = $strip( $hold );
$check( 'on-hold subject', 'Мы получили ваш заказ №' . $order->get_order_number() === $letters['WC_Email_Customer_On_Hold_Order']['subject'], $letters['WC_Email_Customer_On_Hold_Order']['subject'] );
$check( 'number, date, status', str_contains( $hold_txt, 'Номер заказа' ) && str_contains( $hold_txt, (string) $order->get_order_number() ) && str_contains( $hold_txt, wc_format_datetime( $order->get_date_created() ) ) && str_contains( $hold_txt, wc_get_order_status_name( 'on-hold' ) ) );
$check( 'no product photos in the order', ! str_contains( $hold, 'lc-em-thumb' ) && ! preg_match( '~<img[^>]+wp-content/uploads/(?!.*logo)~', $hold ) );
$check( 'names and quantity', str_contains( $hold_txt, wp_strip_all_tags( $on_sale->get_name() ) ) && str_contains( $hold_txt, '2 шт. ×' ) );
$sale_line = (float) $on_sale->get_price() * 2;
$check( 'sale and regular amount of the sale line', str_contains( $hold_txt, $money( $sale_line ) ) && str_contains( $hold_txt, $money( (float) $on_sale->get_regular_price() * 2 ) ) && str_contains( $hold, 'line-through' ) );
$check( 'sale badge', (bool) preg_match( '/lc-em-badge[^>]*>−\d+%/u', $hold ) );
$check( 'sale discount row and promo code', str_contains( $hold_txt, 'Скидка на товары' ) && str_contains( $hold_txt, strtoupper( $coupon->get_code() ) ) );
$benefit = ( (float) $on_sale->get_regular_price() - (float) $on_sale->get_price() ) * 2 + (float) $order->get_discount_total();
$check( 'total benefit = sale + promo code', str_contains( $hold_txt, 'Ваша выгода ' . $money( $benefit ) ), $money( $benefit ) );
$check( 'delivery name, cost and term', str_contains( $hold_txt, 'Белпочта' ) && str_contains( $hold_txt, $money( 6 ) ) && str_contains( $hold_txt, '3–5 дней' ) );
$check( 'total is WooCommerce\'s', str_contains( $hold_txt, $money( (float) $order->get_total() ) ) );
$check( 'payment method', str_contains( $hold_txt, 'Оплата после подтверждения заказа' ) );
$check( 'manager will call: phone in the note', str_contains( $hold_txt, 'Менеджер позвонит вам по номеру +375 29 111-22-33' ) );
$check( 'order number and date above the heading', (bool) preg_match( '/lc-em-eyebrow[^>]*>\s*Заказ №' . preg_quote( (string) $order->get_order_number(), '/' ) . ' · /u', $hold ) );
$check( 'inbox preview line', str_contains( $hold, 'lc-em-preview' ) && str_contains( $hold_txt, 'Менеджер позвонит, чтобы подтвердить заказ' ) );
$check( 'buyer footer: reply to the shop', str_contains( $hold_txt, 'просто ответьте на него' ) );
$check( 'store contacts in the footer', str_contains( $hold, 'href="tel:' ) && str_contains( $hold, 'lc-em-footer' ) );
$check( 'button to the order in the account', str_contains( $hold, 'Перейти к заказу' ) && str_contains( $hold, esc_url( $order->get_view_order_url() ) ) );
foreach ( array( 'WC_Email_Customer_On_Hold_Order', 'WC_Email_Customer_Processing_Order', 'WC_Email_New_Order', 'WC_Email_Customer_Invoice' ) as $lc_class ) {
	$lc_txt = $strip( (string) $letters[ $lc_class ]['message'] );
	$check( $emails[ $lc_class ]->id . ': never says the unpaid order is paid', ! preg_match( '/\bОплачен\b|оплачен онлайн|Оплату получили|успешно оплачен|payment has been/u', $lc_txt ) );
}
$check( 'processing: confirmed by the manager', str_contains( $strip( (string) $letters['WC_Email_Customer_Processing_Order']['message'] ), 'Менеджер подтвердил ваш заказ' ) );
$check( 'note email quotes the note', str_contains( $strip( (string) $letters['WC_Email_Customer_Note']['message'] ), 'Ваш заказ передан в доставку.' ) );
if ( isset( $letters['WC_Email_Customer_Refunded_Order'] ) ) {
	$lc_txt = $strip( (string) $letters['WC_Email_Customer_Refunded_Order']['message'] );
	$check( 'partial refund: amount and row', str_contains( $lc_txt, 'Мы вернули часть суммы — ' . $money( 5 ) ) && str_contains( $lc_txt, 'Возврат · Тест возврата' ) );
	$check( 'partial refund subject', str_starts_with( (string) $letters['WC_Email_Customer_Refunded_Order']['subject'], 'Частичный возврат по заказу' ) );
}

/* ── Manager email ────────────────────────────────────────────── */
WP_CLI::log( 'Manager email' );
$admin     = (string) $letters['WC_Email_New_Order']['message'];
$admin_txt = $strip( $admin );
$check( 'subject with number and buyer', 'Новый заказ №' . $order->get_order_number() . ' — Анна Тестова' === $letters['WC_Email_New_Order']['subject'], $letters['WC_Email_New_Order']['subject'] );
$check( 'phone and email are links', str_contains( $admin, 'href="tel:' ) && str_contains( $admin, 'href="mailto:anna@example.test"' ) );
$check( 'SKU', str_contains( $admin_txt, 'Артикул: ' . $on_sale->get_sku() ) );
$check( 'address without the name', str_contains( $admin_txt, 'ул. Тестовая, 1' ) && str_contains( $admin_txt, 'Адрес доставки' ) );
$check( 'payment and its state', str_contains( $admin_txt, 'Оплата после подтверждения заказа' ) );
$check( 'customer note', str_contains( $admin_txt, 'Комментарий покупателя' ) && str_contains( $admin_txt, 'Позвоните после 18:00' ) );
$check( 'call-to-confirm note', str_contains( $admin_txt, 'Позвоните покупателю по номеру' ) );
$check( 'button to the admin', str_contains( $admin, 'Открыть заказ в админ-панели' ) && str_contains( $admin, 'post.php?post=' . $oid ) || str_contains( $admin, 'page=wc-orders&action=edit&id=' . $oid ) || str_contains( $admin, 'page=wc-orders&amp;action=edit&amp;id=' . $oid ) );
$check( 'staff footer: a reply goes to the buyer', str_contains( $admin_txt, 'Ответ на него уйдёт покупателю' ) );
$check( 'contacts before items for the manager', strpos( $admin, 'Покупатель и доставка' ) < strpos( $admin, 'Состав заказа' ) );
$check( 'variation item listed', str_contains( $admin_txt, wp_strip_all_tags( $variation->get_name() ) ) || str_contains( $admin_txt, wp_strip_all_tags( wc_get_product( $variation->get_parent_id() )->get_name() ) ) );

/* ── Account emails ───────────────────────────────────────────── */
WP_CLI::log( 'Account emails' );
if ( isset( $letters['WC_Email_Customer_New_Account'] ) ) {
	$lc_txt = $strip( (string) $letters['WC_Email_Customer_New_Account']['message'] );
	$check( 'new account: greeting, code login, account button', str_contains( $lc_txt, 'Здравствуйте, Анна!' ) && str_contains( $lc_txt, 'Пароль не нужен' ) && str_contains( $lc_txt, 'Личный кабинет' ) );
	$check( 'new account: no set-password link', ! str_contains( $lc_txt, 'Задать пароль' ) );
	$lc_txt = (string) $letters['WC_Email_Customer_Reset_Password']['message'];
	$check( 'reset password: WooCommerce link kept', str_contains( $lc_txt, 'key=testkey123' ) && str_contains( $lc_txt, 'lost-password' ) );
}

/* ── Store's own texts win ────────────────────────────────────── */
$lc_email = $emails['WC_Email_Customer_Processing_Order'];
$lc_email->settings['subject'] = 'Свой заголовок {order_number}';
$check( 'subject typed in WooCommerce settings is kept', 'Свой заголовок {order_number}' === Texts::subject( 'Свой заголовок {order_number}', $order, $lc_email ) );
$lc_email->settings['subject'] = '';

/* ── Cleanup ──────────────────────────────────────────────────── */
if ( ! is_wp_error( $refund ) ) {
	$refund->delete( true );
}
$order->delete( true );
$coupon->delete( true );
if ( ! is_wp_error( $user_id ) ) {
	require_once ABSPATH . 'wp-admin/includes/user.php';
	wp_delete_user( $user_id );
}
if ( isset( $lc_sku_added ) ) {
	$lc_p = wc_get_product( $lc_sku_added );
	$lc_p->set_sku( '' );
	$lc_p->save();
}

WP_CLI::log( '' );
WP_CLI::log( "Saved letters: tools/shots/emails/*.html ({$lc_passed} passed, {$lc_failed} failed)" );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
WP_CLI::success( 'emails ok' );
