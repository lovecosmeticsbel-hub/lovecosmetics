<?php
/**
 * My account dashboard additions in the LC widget: stat cards (orders, last order, total spent)
 * and the latest orders table. Numbers come from WooCommerce's customer functions.
 */

namespace LoveCosmetics\Widgets\Account;

defined( 'ABSPATH' ) || exit;

final class Dashboard {

	public static function render(): void {
		$user = get_current_user_id();
		if ( $user <= 0 ) {
			return;
		}
		if ( 'yes' === Context::setting( 'show_stats' ) ) {
			self::stats( $user );
		}
		$limit = (int) Context::setting( 'recent_count' );
		if ( $limit > 0 ) {
			self::recent( $user, $limit );
		}
	}

	private static function stats( int $user ): void {
		$last  = wc_get_customer_last_order( $user );
		$cards = array(
			array( Context::text( 'stat_orders', __( 'Заказов', 'lovecosmetics-widgets' ) ), esc_html( number_format_i18n( wc_get_customer_order_count( $user ) ) ), '' ),
			array( Context::text( 'stat_last', __( 'Последний заказ', 'lovecosmetics-widgets' ) ), $last ? esc_html( '№' . $last->get_order_number() ) : '—', '' ),
			array( Context::text( 'stat_spent', __( 'Потрачено', 'lovecosmetics-widgets' ) ), wp_kses_post( wc_price( (float) wc_get_customer_total_spent( $user ) ) ), ' lc-stat--accent' ),
		);
		echo '<div class="lc-acc__dash">';
		foreach ( $cards as [ $label, $value, $mod ] ) {
			printf( '<div class="lc-stat%1$s"><small>%2$s</small><b>%3$s</b></div>', esc_attr( $mod ), esc_html( $label ), $value ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		}
		echo '</div>';
	}

	private static function recent( int $user, int $limit ): void {
		$orders = wc_get_orders( array( 'customer_id' => $user, 'limit' => min( 10, $limit ), 'orderby' => 'date', 'order' => 'DESC' ) );
		if ( ! $orders ) {
			return;
		}
		echo '<div class="lc-acc__panel lc-acc__recent">';
		printf(
			'<div class="lc-acc__panel-head"><h2 class="lc-acc__h">%1$s</h2><a class="lc-btn lc-btn--link" href="%2$s">%3$s</a></div>',
			esc_html( Context::text( 'recent_title', __( 'Последние заказы', 'lovecosmetics-widgets' ) ) ),
			esc_url( wc_get_account_endpoint_url( 'orders' ) ),
			esc_html( Context::text( 'recent_more', __( 'Все заказы', 'lovecosmetics-widgets' ) ) )
		);
		printf(
			'<table class="lc-orders"><thead><tr><th scope="col">%1$s</th><th scope="col">%2$s</th><th scope="col">%3$s</th><th scope="col">%4$s</th><th scope="col">%5$s</th></tr></thead><tbody>',
			esc_html__( 'Заказ', 'lovecosmetics-widgets' ),
			esc_html__( 'Дата', 'lovecosmetics-widgets' ),
			esc_html__( 'Статус', 'lovecosmetics-widgets' ),
			esc_html__( 'Товары', 'lovecosmetics-widgets' ),
			esc_html__( 'Сумма', 'lovecosmetics-widgets' )
		);
		foreach ( $orders as $order ) {
			if ( ! $order instanceof \WC_Order ) {
				continue;
			}
			printf(
				'<tr><td><a href="%1$s">%2$s</a></td><td>%3$s</td><td>%4$s</td><td>%5$s</td><td><b>%6$s</b></td></tr>',
				esc_url( $order->get_view_order_url() ),
				esc_html( '№' . $order->get_order_number() ),
				esc_html( wc_format_datetime( $order->get_date_created() ) ),
				Order_Status::pill( $order ), // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
				/* translators: %s: number of items. */
				esc_html( sprintf( __( '%s шт.', 'lovecosmetics-widgets' ), number_format_i18n( $order->get_item_count() ) ) ),
				wp_kses_post( $order->get_formatted_order_total() )
			);
		}
		echo '</tbody></table></div>';
	}
}
