<?php
/**
 * LC Корзина — the WooCommerce cart in the store's design: items with quantity and remove,
 * coupon, free-delivery progress, totals and the checkout button. Uses WooCommerce's own cart
 * form handler (POST to this page, nonce, redirect back); the script sends the same requests
 * in the background and swaps the block, then refreshes WooCommerce cart fragments.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Cart\Line_Price;
use LoveCosmetics\Widgets\Cart\Price_View;
use LoveCosmetics\Widgets\Cart\Shipping_Progress;
use LoveCosmetics\Widgets\Cart\Totals;
use LoveCosmetics\Widgets\Components\Icons;

defined( 'ABSPATH' ) || exit;

class Cart extends Widget_Base {

	/** False when WooCommerce found errors in the cart (e.g. a line out of stock): checkout is not offered. */
	private bool $can_checkout = true;

	protected function slug(): string {
		return 'cart';
	}

	public function get_title() {
		return esc_html__( 'LC Корзина', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-cart';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'корзина', 'cart', 'промокод', 'итого' ) );
	}

	protected function extra_scripts(): array {
		return array( 'wc-cart-fragments' );
	}

	/** Prices and the sale badge look like on the product cards. */
	protected function extra_styles(): array {
		return array( Assets::CARD_HANDLE );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_links', array( 'label' => esc_html__( 'Корзина', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'checkout_link', array( 'label' => esc_html__( 'Страница оформления (пусто — оформление WooCommerce)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL ) );
		$this->add_control( 'shop_link', array( 'label' => esc_html__( 'Ссылка «Продолжить покупки» (пусто — каталог)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL ) );
		$this->add_control( 'show_coupon', array( 'label' => esc_html__( 'Поле промокода', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_progress', array( 'label' => esc_html__( 'Сколько осталось до бесплатной доставки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_texts', array( 'label' => esc_html__( 'Тексты', 'lovecosmetics-widgets' ) ) );
		$texts = array(
			'summary_title'  => array( 'Заголовок итога', 'Ваш заказ' ),
			'checkout_text'  => array( 'Кнопка оформления', 'Оформить заказ' ),
			'continue_text'  => array( 'Продолжить покупки', 'Продолжить покупки' ),
			'secure_text'    => array( 'Под кнопкой (пусто — скрыть)', 'Безопасная оплата · данные защищены' ),
			'coupon_text'    => array( 'Поле промокода', 'Промокод' ),
			'coupon_btn'     => array( 'Кнопка промокода', 'Применить' ),
			'update_text'    => array( 'Кнопка «Обновить» (видна без JavaScript)', 'Обновить корзину' ),
			'subtotal_text'  => array( 'Строка «Товары»', 'Товары' ),
			'regular_text'   => array( 'Товары без скидки (есть товары по акции)', 'Товары без скидки' ),
			'sale_text'      => array( 'Скидка на товары по акции', 'Скидка на товары' ),
			'discount_text'  => array( 'Строка скидки по промокоду', 'Промокод' ),
			'shipping_text'  => array( 'Строка доставки', 'Доставка' ),
			'later_text'     => array( 'Доставка ещё не посчитана', 'при оформлении' ),
			'free_text'      => array( 'Бесплатно', 'Бесплатно' ),
			'total_text'     => array( 'Строка итога', 'К оплате' ),
			'benefit_text'   => array( 'Общая выгода', 'Ваша выгода' ),
			'save_text'      => array( 'Выгода по товару', 'Выгода' ),
			'sale_label'     => array( 'Цена по акции (для экранных дикторов)', 'Цена по акции:' ),
			'old_label'      => array( 'Старая цена (для экранных дикторов)', 'Старая цена:' ),
			'progress_text'  => array( 'До бесплатной доставки ({sum})', 'До бесплатной доставки — {sum}' ),
			'progress_done'  => array( 'Доставка уже бесплатная', 'Доставка бесплатно' ),
			'progress_cheap' => array( 'До более дешёвой доставки ({sum}, {cost})', 'Ещё {sum} — и доставка {cost}' ),
			'empty_title'    => array( 'Пустая корзина: заголовок', 'Корзина пуста' ),
			'empty_text'     => array( 'Пустая корзина: текст', 'Загляните в бестселлеры — там лучшие средства по отзывам покупателей.' ),
			'empty_btn'      => array( 'Пустая корзина: кнопка', 'В каталог' ),
			'remove_label'   => array( 'Удалить (для экранных дикторов, {name})', 'Удалить {name}' ),
			'qty_label'      => array( 'Количество (для экранных дикторов)', 'Количество' ),
		);
		foreach ( $texts as $key => [ $label, $default ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ) );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'style_cart', array( 'label' => esc_html__( 'Корзина', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'cols', array( 'label' => esc_html__( 'Колонки: товары / итог', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '1fr 380px', 'tablet_default' => '1fr', 'mobile_default' => '1fr', 'selectors' => array( '{{WRAPPER}} .lc-cart__grid' => 'grid-template-columns: {{VALUE}};' ) ) );
		$this->add_control( 'summary_bg', array( 'label' => esc_html__( 'Фон итога и строк', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cart' => '--lc-cart-surface: {{VALUE}};' ) ) );
		$this->add_control( 'total_color', array( 'label' => esc_html__( 'Цвет сумм', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cart' => '--lc-cart-accent: {{VALUE}};' ) ) );
		$this->end_controls_section();
		$this->add_button_style_controls( 'checkout_btn', '{{WRAPPER}} .lc-cart__checkout', esc_html__( 'Кнопка оформления', 'lovecosmetics-widgets' ) );
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}
		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		$s    = $this->get_settings_for_display();
		$id   = 'lc-cart-' . $this->get_id();
		$cart = WC()->cart;
		$cart->calculate_totals();
		$live = ! \Elementor\Plugin::$instance->editor->is_edit_mode();
		if ( $live && ! $cart->is_empty() ) {
			do_action( 'woocommerce_check_cart_items' ); // As WooCommerce's own cart: out of stock lines etc. become error notices.
		}
		$this->can_checkout = 0 === wc_notice_count( 'error' );

		printf( '<div class="lc lc-cart" id="%s" data-lc-cart aria-live="polite">', esc_attr( $id ) );
		if ( $live ) {
			echo '<div class="lc-cart__notices">';
			wc_print_notices();
			echo '</div>';
		}
		$cart->is_empty() ? $this->render_empty( $s ) : $this->render_cart( $s, $id );
		echo '</div>';
	}

	private function base_url(): string {
		$url = get_permalink();
		return $url ? $url : home_url( add_query_arg( array() ) );
	}

	private function link( array $s, string $key, string $fallback ): string {
		$url = (string) ( $s[ $key ]['url'] ?? '' );
		return '' !== $url ? $url : $fallback;
	}

	private function render_empty( array $s ): void {
		printf(
			'<div class="lc-cart__empty">%1$s<h2 class="lc-h2">%2$s</h2><p>%3$s</p><a class="lc-btn lc-btn--primary" href="%4$s">%5$s</a></div>',
			Icons::svg( 'bag', 'lc-ico lc-cart__empty-ico' ), // phpcs:ignore WordPress.Security.EscapeOutput
			esc_html( $s['empty_title'] ),
			esc_html( $s['empty_text'] ),
			esc_url( $this->link( $s, 'shop_link', wc_get_page_permalink( 'shop' ) ) ),
			esc_html( $s['empty_btn'] )
		);
	}

	private function render_cart( array $s, string $id ): void {
		printf( '<form class="lc-cart__grid" method="post" action="%s" data-lc-cart-form>', esc_url( $this->base_url() ) );
		// First submit button = what Enter in a field triggers: update the cart.
		printf( '<button type="submit" name="update_cart" value="1" class="lc-visually-hidden" tabindex="-1" aria-hidden="true">%s</button>', esc_html( $s['update_text'] ) );
		wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' );
		echo '<section class="lc-cart__items" aria-label="' . esc_attr__( 'Товары в корзине', 'lovecosmetics-widgets' ) . '"><ul class="lc-cart__list">';
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			$this->render_row( $s, (string) $key, $item, $id );
		}
		echo '</ul><div class="lc-cart__below">';
		printf( '<a class="lc-btn lc-btn--outline" href="%1$s">%2$s %3$s</a>', esc_url( $this->link( $s, 'shop_link', wc_get_page_permalink( 'shop' ) ) ), Icons::svg( 'arrow-l' ), esc_html( $s['continue_text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		printf( '<button type="submit" name="update_cart" value="1" class="lc-btn lc-btn--outline lc-cart__update">%s</button>', esc_html( $s['update_text'] ) );
		echo '</div></section>';
		$this->render_summary( $s, $id );
		echo '</form>';
	}

	private function render_row( array $s, string $key, array $item, string $id ): void {
		$product = apply_filters( 'woocommerce_cart_item_product', $item['data'], $item, $key );
		if ( ! $product instanceof \WC_Product || ! $product->exists() || $item['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $item, $key ) ) {
			return;
		}
		$link   = apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $item ) : '', $item, $key );
		$name   = wp_strip_all_tags( apply_filters( 'woocommerce_cart_item_name', $product->get_name(), $item, $key ) );
		$remove = add_query_arg( array( 'remove_item' => $key, '_wpnonce' => wp_create_nonce( 'woocommerce-cart' ) ), $this->base_url() );
		$thumb  = $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) );

		$out = ! $product->is_in_stock() || ! $product->has_enough_stock( $item['quantity'] );
		echo $out ? '<li class="lc-cart__row lc-cart__row--out">' : '<li class="lc-cart__row">';
		printf( '<a class="lc-cart__thumb" href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a>', esc_url( $link ), $thumb ); // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
		$price  = Line_Price::for_item( $item );
		$badge  = Price_View::badge( $price, 'lc-cart__badge' );
		printf( '<div class="lc-cart__info"><a class="lc-cart__name" href="%1$s">%2$s</a>%3$s<p class="lc-cart__unit">%4$s%5$s</p>%6$s</div>', esc_url( $link ), esc_html( $name ), wp_kses_post( wc_get_formatted_cart_item_data( $item ) ), $badge, wp_kses_post( wc_price( $price['unit'] ) ), $out ? '<p class="lc-cart__out">' . esc_html__( 'Нет в наличии', 'lovecosmetics-widgets' ) . '</p>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- badge holds an int.
		echo '<div class="lc-cart__qty">';
		if ( $product->is_sold_individually() ) {
			printf( '<span>1</span><input type="hidden" name="cart[%s][qty]" value="1">', esc_attr( $key ) );
		} else {
			$max = $product->get_max_purchase_quantity();
			printf(
				'<div class="lc-qty"><button type="button" data-lc-step="-1" aria-label="%1$s">−</button><input type="number" name="cart[%2$s][qty]" value="%3$d" min="0"%4$s step="1" inputmode="numeric" aria-label="%5$s" data-lc-cart-qty><button type="button" data-lc-step="1" aria-label="%6$s">+</button></div>',
				esc_attr__( 'Меньше', 'lovecosmetics-widgets' ),
				esc_attr( $key ),
				(int) $item['quantity'],
				$max > 0 ? ' max="' . (int) $max . '"' : '',
				esc_attr( $s['qty_label'] . ': ' . $name ),
				esc_attr__( 'Больше', 'lovecosmetics-widgets' )
			);
		}
		echo '</div>';
		$this->render_line_price( $s, $price );
		printf( '<a class="lc-cart__remove" href="%1$s" aria-label="%2$s" data-lc-cart-link>%3$s</a>', esc_url( $remove ), esc_attr( str_replace( '{name}', $name, (string) $s['remove_label'] ) ), Icons::svg( 'close' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</li>';
	}

	/** Line total like the card price: sale amount, struck regular amount and the saving; else the plain amount. */
	private function render_line_price( array $s, array $price ): void {
		echo '<div class="lc-cart__line">' . wp_kses_post( Price_View::amount( $price, array_intersect_key( $s, Price_View::TEXTS ) ) ) . '</div>';
	}

	private function render_summary( array $s, string $id ): void {
		printf( '<aside class="lc-cart__summary" aria-labelledby="%1$s-sum"><h2 class="lc-cart__title" id="%1$s-sum">%2$s</h2>', esc_attr( $id ), esc_html( $s['summary_title'] ) );
		if ( 'yes' === $s['show_progress'] ) {
			$this->render_progress( $s );
		}
		if ( 'yes' === $s['show_coupon'] && wc_coupons_enabled() ) {
			printf(
				'<div class="lc-cart__coupon"><label class="lc-visually-hidden" for="%1$s-coupon">%2$s</label><input type="text" id="%1$s-coupon" name="coupon_code" placeholder="%2$s" autocomplete="off"><button type="submit" name="apply_coupon" value="1" class="lc-btn lc-btn--outline">%3$s</button></div>',
				esc_attr( $id ),
				esc_attr( $s['coupon_text'] ),
				esc_html( $s['coupon_btn'] )
			);
		}
		$labels = array(
			'subtotal'       => esc_html( $s['subtotal_text'] ),
			'regular'        => esc_html( $s['regular_text'] ),
			'sale'           => esc_html( $s['sale_text'] ),
			'discount'       => esc_html( $s['discount_text'] ),
			'shipping'       => esc_html( $s['shipping_text'] ),
			'shipping_later' => (string) $s['later_text'],
			'free'           => (string) $s['free_text'],
		);
		echo '<dl class="lc-cart__rows">';
		foreach ( self::with_discount_row( Totals::rows( $labels, $this->base_url() ), $labels['discount'] ) as $row ) {
			printf( '<div class="lc-cart__r lc-cart__r--%1$s"><dt>%2$s</dt><dd>%3$s</dd></div>', esc_attr( $row['class'] ), wp_kses_post( $row['label'] ), wp_kses_post( $row['value'] ) );
		}
		echo '</dl>';
		printf( '<dl class="lc-cart__total"><div><dt>%1$s</dt><dd>%2$s</dd></div></dl>', esc_html( $s['total_text'] ), wp_kses_post( WC()->cart->get_total() ) );
		$benefit = Totals::benefit();
		if ( round( $benefit, wc_get_price_decimals() ) > 0 ) {
			printf( '<p class="lc-cart__benefit">%1$s <b>%2$s</b></p>', esc_html( $s['benefit_text'] ), wp_kses_post( wc_price( $benefit ) ) );
		}
		if ( $this->can_checkout ) {
			printf( '<a class="lc-btn lc-btn--primary lc-cart__checkout" href="%1$s">%2$s</a>', esc_url( $this->link( $s, 'checkout_link', wc_get_checkout_url() ) ), esc_html( $s['checkout_text'] ) );
		} else { // Checkout would only send the shopper back here: the notices above say what to fix.
			printf( '<span class="lc-btn lc-btn--primary lc-cart__checkout" aria-disabled="true">%s</span>', esc_html( $s['checkout_text'] ) );
		}
		if ( '' !== trim( (string) $s['secure_text'] ) ) {
			echo '<p class="lc-cart__secure">' . Icons::svg( 'lock' ) . esc_html( $s['secure_text'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</aside>';
	}

	private static function progress_text( array $s, array $p ): string {
		if ( $p['left'] <= 0 ) {
			return (string) $s['progress_done'];
		}
		$sum = wp_strip_all_tags( wc_price( $p['left'] ) );
		if ( $p['cost'] > 0 ) {
			return strtr( (string) $s['progress_cheap'], array( '{sum}' => $sum, '{cost}' => wp_strip_all_tags( wc_price( $p['cost'] ) ) ) );
		}
		return str_replace( '{sum}', $sum, (string) $s['progress_text'] );
	}

	/** The layout always shows the coupon line, after the item rows: "—" until a coupon is applied. */
	private static function with_discount_row( array $rows, string $label ): array {
		if ( in_array( 'discount', array_column( $rows, 'class' ), true ) ) {
			return $rows;
		}
		$after = count( array_intersect( array_column( $rows, 'class' ), array( 'subtotal', 'regular', 'sale' ) ) );
		array_splice( $rows, $after, 0, array( array( 'label' => $label, 'value' => '—', 'class' => 'discount-none' ) ) );
		return $rows;
	}

	private function render_progress( array $s ): void {
		$p = Shipping_Progress::get();
		if ( ! $p ) {
			return;
		}
		$text = self::progress_text( $s, $p );
		printf(
			'<div class="lc-cart__progress"><p>%1$s</p><span class="lc-cart__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="%2$d" aria-label="%1$s"><i style="width:%2$d%%"></i></span></div>',
			esc_html( $text ),
			(int) $p['percent']
		);
	}
}
