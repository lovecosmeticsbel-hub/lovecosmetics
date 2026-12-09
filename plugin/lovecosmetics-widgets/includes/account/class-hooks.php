<?php
/**
 * WooCommerce hooks used by the LC My account widget. They are attached only while the widget
 * prints [woocommerce_my_account] (attach/detach around the shortcode), so WooCommerce's own
 * My account page elsewhere is unchanged. Templates stay WooCommerce's: the widget adds the
 * customer card, menu labels and icons, status pills and dashboard stats through hooks.
 */

namespace LoveCosmetics\Widgets\Account;

defined( 'ABSPATH' ) || exit;

final class Hooks {

	/** Menu endpoint => widget setting with its label. */
	public const LABELS = array(
		'dashboard'       => 'label_dashboard',
		'orders'          => 'label_orders',
		'downloads'       => 'label_downloads',
		'edit-address'    => 'label_edit_address',
		'edit-account'    => 'label_edit_account',
		'customer-logout' => 'label_logout',
	);

	public const WISHLIST = 'lc-wishlist';

	/** hook => [callback, priority, args]; filters and actions alike. */
	private const HOOKS = array(
		'woocommerce_account_menu_items'                      => array( 'menu_items', 20, 1 ),
		'woocommerce_get_endpoint_url'                        => array( 'endpoint_url', 20, 4 ),
		'woocommerce_get_myaccount_page_permalink'            => array( 'page_permalink', 20, 1 ),
		'woocommerce_before_account_navigation'               => array( 'open_side', 5, 0 ),
		'woocommerce_after_account_navigation'                => array( 'close_side', 50, 0 ),
		'woocommerce_my_account_my_orders_column_order-status' => array( 'status_cell', 10, 1 ),
		'woocommerce_account_dashboard'                       => array( 'dashboard', 10, 0 ),
		'woocommerce_login_form_end'                          => array( 'redirect_field', 10, 0 ),
		'woocommerce_register_form_end'                       => array( 'redirect_field', 10, 0 ),
	);

	public static function attach(): void {
		foreach ( self::HOOKS as $hook => [ $method, $priority, $args ] ) {
			add_filter( $hook, array( self::class, $method ), $priority, $args );
		}
	}

	public static function detach(): void {
		foreach ( self::HOOKS as $hook => [ $method, $priority ] ) {
			remove_filter( $hook, array( self::class, $method ), $priority );
		}
	}

	/* ── Menu ───────────────────────────────────────────────────────── */

	/** Widget labels, optional "downloads" hiding and an optional wishlist link before "log out". */
	public static function menu_items( $items ): array {
		$items = (array) $items;
		foreach ( self::LABELS as $endpoint => $key ) {
			if ( isset( $items[ $endpoint ] ) ) {
				$items[ $endpoint ] = Context::text( $key, (string) $items[ $endpoint ] );
			}
		}
		if ( 'yes' === Context::setting( 'hide_downloads' ) ) {
			unset( $items['downloads'] );
		}
		if ( '' !== self::wishlist_url() ) {
			$logout = isset( $items['customer-logout'] ) ? array( 'customer-logout' => $items['customer-logout'] ) : array();
			unset( $items['customer-logout'] );
			$items[ self::WISHLIST ] = Context::text( 'label_wishlist', __( 'Избранное', 'lovecosmetics-widgets' ) );
			$items                  += $logout;
		}
		return $items;
	}

	public static function endpoint_url( $url, $endpoint, $value = '', $permalink = '' ) {
		return self::WISHLIST === $endpoint && '' !== self::wishlist_url() ? self::wishlist_url() : $url;
	}

	/** Menu links, logout and lost password stay on the page with the widget. */
	public static function page_permalink( $url ) {
		return '' !== Context::page_url() ? Context::page_url() : $url;
	}

	private static function wishlist_url(): string {
		$link = Context::setting( 'wishlist_link' );
		return is_array( $link ) ? trim( (string) ( $link['url'] ?? '' ) ) : '';
	}

	/* ── Side column: customer card + menu ──────────────────────────── */

	public static function open_side(): void {
		echo '<aside class="lc-acc__side">';
		$user = wp_get_current_user();
		if ( $user->exists() ) {
			$first = trim( (string) $user->first_name );
			$last  = trim( (string) $user->last_name );
			$name  = '' !== $first ? $first . ( '' !== $last ? ' ' . mb_substr( $last, 0, 1 ) . '.' : '' ) : $user->display_name;
			printf(
				'<div class="lc-acc__who"><span class="lc-acc__ava" aria-hidden="true">%1$s</span><div class="lc-acc__who-text"><b>%2$s</b><small>%3$s</small></div></div>',
				esc_html( mb_strtoupper( mb_substr( $name, 0, 1 ) ) ),
				esc_html( $name ),
				esc_html( $user->user_email )
			);
		}
		echo '<style>' . Nav_Icons::css( array_keys( wc_get_account_menu_items() ) ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- data URIs are rawurlencoded, classes sanitized.
	}

	public static function close_side(): void {
		echo '</aside>';
	}

	/* ── Orders table and dashboard ─────────────────────────────────── */

	public static function status_cell( $order ): void {
		if ( $order instanceof \WC_Order ) {
			echo Order_Status::pill( $order ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
	}

	public static function dashboard(): void {
		Dashboard::render();
	}

	/** After login/registration WooCommerce returns to this page instead of its own My account page. */
	public static function redirect_field(): void {
		if ( '' !== Context::page_url() ) {
			printf( '<input type="hidden" name="redirect" value="%s">', esc_url( Context::page_url() ) );
		}
	}
}
