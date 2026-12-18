<?php
/**
 * LC Товар: галерея и покупка — top of the product page: gallery, brand, title, rating,
 * short description, price, stock, variation choice, quantity, add to cart (WooCommerce's
 * native form and AJAX), wishlist, "buy in one click", perks and a sticky mobile buy bar.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Product\Buy_Data;
use LoveCosmetics\Widgets\Product\Gallery_View;
use LoveCosmetics\Widgets\Product\Product_Context;
use LoveCosmetics\Widgets\Stock_Alerts\Button as Alert_Button;
use LoveCosmetics\Widgets\Variations\Swatch_Group;
use LoveCosmetics\Widgets\Variations\Swatches_View;

defined( 'ABSPATH' ) || exit;

class Product_Main extends Widget_Base {

	/** Parts of the buy box that can be switched off: key => label. */
	private const PARTS = array(
		'brand'    => 'Бренд',
		'rating'   => 'Рейтинг и число отзывов',
		'excerpt'  => 'Краткое описание',
		'stock'    => 'Наличие',
		'qty'      => 'Количество',
		'wishlist' => 'Избранное',
		'sticky'   => 'Панель «В корзину» внизу экрана на телефоне',
	);

	protected function slug(): string {
		return 'product-main';
	}

	public function get_title() {
		return esc_html__( 'LC Товар: галерея и покупка', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-product-images';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'товар', 'карточка', 'купить', 'корзина', 'галерея', 'product', 'add to cart' ) );
	}

	protected function extra_styles(): array {
		return array( Assets::SWATCH_HANDLE );
	}

	protected function extra_scripts(): array {
		return array( 'wc-add-to-cart', Assets::SWATCH_HANDLE );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_product', array( 'label' => esc_html__( 'Товар', 'lovecosmetics-widgets' ) ) );
		Product_Context::add_controls( $this );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег названия', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h1', 'options' => array( 'h1' => 'H1', 'h2' => 'H2' ) ) );
		$this->add_control( 'show_thumbs', array( 'label' => esc_html__( 'Миниатюры галереи', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_badge', array( 'label' => esc_html__( 'Бейдж скидки на фото', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'image_fit', array( 'label' => esc_html__( 'Главное фото', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'contain', 'options' => array( 'contain' => esc_html__( 'Целиком (упаковка на фоне)', 'lovecosmetics-widgets' ), 'cover' => esc_html__( 'Заполнить (фото)', 'lovecosmetics-widgets' ) ), 'prefix_class' => 'lc-pdp-fit-' ) );
		foreach ( self::PARTS as $key => $label ) {
			$this->add_control( 'show_' . $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'brand' === $key ? 'before' : 'none' ) );
		}
		$this->add_control( 'excerpt_words', array( 'label' => esc_html__( 'Нет краткого описания — первые слова описания', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 30, 'condition' => array( 'show_excerpt' => 'yes' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_texts', array( 'label' => esc_html__( 'Тексты', 'lovecosmetics-widgets' ) ) );
		$texts = array(
			'add_text'       => array( 'Кнопка «В корзину»', 'Добавить в корзину' ),
			'choose_text'    => array( 'Кнопка, пока вариант не выбран', 'Выберите вариант' ),
			'oos_text'       => array( 'Кнопка, если нет в наличии', 'Нет в наличии' ),
			'notify_text'    => array( 'Кнопка подписки, если нет в наличии', 'Сообщить о поступлении' ),
			'notified_text'  => array( 'Кнопка подписки после подписки', 'Вы подписаны' ),
			'now_text'       => array( 'Кнопка «Купить в 1 клик» (пусто — скрыть)', 'Купить в 1 клик' ),
			'sticky_text'    => array( 'Кнопка нижней панели', 'В корзину' ),
			'in_stock_text'  => array( 'Наличие: есть', 'В наличии' ),
			'low_stock_text' => array( 'Наличие: мало ({qty} — остаток)', 'Осталось {qty} шт.' ),
			'oos_stock_text' => array( 'Наличие: нет', 'Нет в наличии' ),
			'backorder_text' => array( 'Наличие: под заказ', 'Под заказ' ),
			'reviews_forms'  => array( 'Слово «отзыв» для 1, 2, 5', 'отзыв, отзыва, отзывов' ),
			'reviews_anchor' => array( 'Ссылка рейтинга ведёт к (якорь блока отзывов)', '#reviews' ),
			'qty_label'      => array( 'Подпись поля количества (для экранных дикторов)', 'Количество' ),
			'photo_label'    => array( 'Подпись миниатюры ({n} — номер)', 'Фото {n}' ),
		);
		foreach ( $texts as $key => [ $label, $default ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ) );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'section_perks', array( 'label' => esc_html__( 'Преимущества под кнопкой', 'lovecosmetics-widgets' ) ) );
		$perk = new Repeater();
		$perk->add_control( 'icon', array( 'label' => esc_html__( 'Иконка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'truck', 'options' => Icons::options() ) );
		$perk->add_control( 'text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$this->add_control(
			'perks',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $perk->get_controls(),
				'title_field' => '{{{ text }}}',
				'default'     => array(
					array( 'icon' => 'truck', 'text' => 'Доставка завтра по Гродно' ),
					array( 'icon' => 'gift', 'text' => 'Миниатюра в подарок' ),
					array( 'icon' => 'shield', 'text' => 'Оригинал из Кореи' ),
					array( 'icon' => 'check', 'text' => 'Возврат 14 дней' ),
				),
			)
		);
		$this->end_controls_section();

		$this->register_style_controls();
	}

	private function register_style_controls(): void {
		$this->start_controls_section( 'style_layout', array( 'label' => esc_html__( 'Сетка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'cols', array( 'label' => esc_html__( 'Колонки: галерея / покупка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '1.1fr 1fr', 'tablet_default' => '1fr', 'mobile_default' => '1fr', 'selectors' => array( '{{WRAPPER}} .lc-pdp' => 'grid-template-columns: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'gap', array( 'label' => esc_html__( 'Расстояние', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 96 ) ), 'selectors' => array( '{{WRAPPER}} .lc-pdp' => 'gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'gallery_bg', array( 'label' => esc_html__( 'Фон под фото', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-pdp' => '--lc-pdp-media-bg: {{VALUE}};' ) ) );
		$this->add_control( 'title_color', array( 'label' => esc_html__( 'Цвет названия', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-pdp__title' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'selector' => '{{WRAPPER}} .lc-pdp__title' ) );
		$this->add_control( 'price_color', array( 'label' => esc_html__( 'Цвет цены', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-pdp__current' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'price_typo', 'selector' => '{{WRAPPER}} .lc-pdp__current' ) );
		$this->add_control( 'opt_active', array( 'label' => esc_html__( 'Цвет выбранного варианта', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-pdp__opts button[aria-pressed="true"]' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ) ) );
		$this->add_control( 'perk_bg', array( 'label' => esc_html__( 'Фон преимуществ', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-pdp__perks li' => 'background-color: {{VALUE}};' ) ) );
		$this->end_controls_section();
		$this->add_button_style_controls( 'add_btn', '{{WRAPPER}} .lc-pdp__add', esc_html__( 'Кнопка «В корзину»', 'lovecosmetics-widgets' ) );
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s       = $this->get_settings_for_display();
		$product = Product_Context::resolve( $s );
		if ( ! $product ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Товар: выберите товар в настройках или поставьте виджет на страницу товара.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$data = Buy_Data::from( $product, $this->stock_texts( $s ) );
		$id   = 'lc-pdp-' . $this->get_id();

		printf(
			'<div class="lc lc-pdp" id="%1$s" data-lc-pdp data-lc-variations="%2$s" data-lc-texts="%3$s"%4$s>',
			esc_attr( $id ),
			esc_attr( (string) wp_json_encode( $data['variations'] ) ),
			esc_attr( (string) wp_json_encode( array( 'add' => $s['add_text'], 'choose' => $s['choose_text'], 'oos' => $s['oos_text'] ) ) ),
			$product->is_in_stock() ? '' : ' data-lc-sold-out="' . (int) $product->get_id() . '"'
		);
		echo Gallery_View::render( // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
			$product,
			array(
				'thumbs' => 'yes' === $s['show_thumbs'],
				'badge'  => 'yes' === $s['show_badge'] ? (int) $data['view']['discount'] : 0,
				'labels' => array( 'photo' => (string) $s['photo_label'], 'group' => __( 'Фото товара', 'lovecosmetics-widgets' ) ),
			)
		);
		echo '<div class="lc-pdp__info">';
		$this->render_head( $s, $product );
		$this->render_price( $data['view'], $s );
		$this->render_form( $s, $product, $data );
		$this->render_perks( $s );
		echo '</div>';
		if ( 'yes' === $s['show_sticky'] ) {
			$this->render_sticky( $s, $product, $data['view'], $this->alert_id( $product, $data ) );
		}
		echo '</div>';
	}

	private function stock_texts( array $s ): array {
		return array(
			'in_stock'     => (string) $s['in_stock_text'],
			'low_stock'    => (string) $s['low_stock_text'],
			'out_of_stock' => (string) $s['oos_stock_text'],
			'backorder'    => (string) $s['backorder_text'],
		);
	}

	private function render_head( array $s, \WC_Product $product ): void {
		if ( 'yes' === $s['show_brand'] ) {
			$brands = get_the_terms( $product->get_id(), 'product_brand' );
			if ( $brands && ! is_wp_error( $brands ) ) {
				$link = get_term_link( $brands[0] );
				printf( '<p class="lc-pdp__brand"><a href="%1$s">%2$s</a></p>', esc_url( is_wp_error( $link ) ? '' : $link ), esc_html( $brands[0]->name ) );
			}
		}
		$tag = 'h2' === $s['title_tag'] ? 'h2' : 'h1';
		printf( '<%1$s class="lc-h1 lc-pdp__title">%2$s</%1$s>', esc_attr( $tag ), esc_html( $product->get_name() ) );

		$count = (int) $product->get_review_count();
		if ( 'yes' === $s['show_rating'] && $count > 0 ) {
			$avg = (float) $product->get_average_rating();
			printf(
				'<p class="lc-pdp__rating"><span class="lc-stars" style="--lc-rating:%1$s" role="img" aria-label="%2$s"></span><a href="%3$s">%4$s</a></p>',
				esc_attr( (string) $avg ),
				/* translators: %s: average rating */
				esc_attr( sprintf( __( 'Оценка %s из 5', 'lovecosmetics-widgets' ), number_format_i18n( $avg, 1 ) ) ),
				esc_url( (string) $s['reviews_anchor'] ),
				esc_html( Term_Query::count_label( $count, array_map( 'trim', explode( ',', (string) $s['reviews_forms'] ) ) + array( '', '', '' ) ) )
			);
		}
		if ( 'yes' === $s['show_excerpt'] ) {
			$excerpt = $product->get_short_description();
			if ( '' === trim( wp_strip_all_tags( $excerpt ) ) && (int) $s['excerpt_words'] > 0 ) {
				$excerpt = wp_trim_words( $product->get_description(), (int) $s['excerpt_words'] );
			}
			if ( '' !== trim( wp_strip_all_tags( $excerpt ) ) ) {
				echo '<div class="lc-pdp__lead">' . wp_kses_post( wpautop( $excerpt ) ) . '</div>';
			}
		}
	}

	private function render_price( array $view, array $s ): void {
		$p = $view['price'];
		printf(
			'<p class="lc-pdp__price"><b class="lc-pdp__current" data-lc-current>%1$s</b><s data-lc-regular%2$s><span class="lc-visually-hidden">%3$s </span><span data-lc-regular-amount>%4$s</span></s><span class="lc-tag lc-tag--sale" data-lc-discount%5$s>%6$s</span></p>',
			esc_html( ( $p['from'] ? __( 'от', 'lovecosmetics-widgets' ) . ' ' : '' ) . $p['current'] ),
			'' === $p['regular'] ? ' hidden' : '',
			esc_html__( 'Старая цена:', 'lovecosmetics-widgets' ),
			esc_html( $p['regular'] ),
			$view['discount'] > 0 ? '' : ' hidden',
			esc_html( $view['discount'] > 0 ? '−' . $view['discount'] . '%' : '' )
		);
		printf(
			'<p class="lc-pdp__save" data-lc-save%1$s>%2$s <span>%3$s</span></p>',
			'' === $p['save'] ? ' hidden' : '',
			esc_html__( 'Выгода', 'lovecosmetics-widgets' ),
			esc_html( $p['save'] )
		);
		if ( 'yes' === $s['show_stock'] ) {
			printf( '<p class="lc-pdp__stock is-%1$s" data-lc-stock role="status">%2$s</p>', esc_attr( $view['stock']['state'] ), esc_html( $view['stock']['text'] ) );
		}
	}

	/** Product or variation to wait for, 0 when the shown one can be bought or no variation is chosen yet. */
	private function alert_id( \WC_Product $product, array $data ): int {
		return 'out' === $data['view']['stock']['state'] ? (int) $data['view']['id'] : 0;
	}

	/** WooCommerce's own add-to-cart form; the script switches it to AJAX and keeps it in sync. */
	private function render_form( array $s, \WC_Product $product, array $data ): void {
		$view     = $data['view'];
		$variable = $product instanceof \WC_Product_Variable;
		$alert_id = $this->alert_id( $product, $data );
		printf( '<form class="lc-pdp__form cart" method="post" action="%1$s" enctype="multipart/form-data">', esc_url( $product->get_permalink() ) );

		// Native radios/selects named attribute_pa_x inside form.cart: without JS the form still posts the choice.
		$chosen = $data['selected']['attrs'] ?? array();
		foreach ( $data['attributes'] as $attr ) {
			echo Swatches_View::render( Swatch_Group::page( $attr, $data['variations'], $chosen ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}

		$buyable  = $view['buyable'];
		$cart_id  = $buyable ? $view['id'] : 0;
		$btn_text = $buyable ? $s['add_text'] : ( $variable && ! $data['selected'] && $product->is_in_stock() ? $s['choose_text'] : $s['oos_text'] );

		if ( $variable ) {
			printf( '<input type="hidden" name="variation_id" value="%d" data-lc-variation>', (int) ( $data['selected']['id'] ?? 0 ) );
		}
		echo '<div class="lc-pdp__buy">';
		if ( 'yes' === $s['show_qty'] && ! $product->is_sold_individually() ) {
			printf(
				'<div class="lc-qty" data-lc-qty-box%5$s><button type="button" data-lc-step="-1" aria-label="%1$s">−</button><input type="number" name="quantity" value="1" min="1"%2$s step="1" inputmode="numeric" aria-label="%3$s" data-lc-qty><button type="button" data-lc-step="1" aria-label="%4$s">+</button></div>',
				esc_attr__( 'Меньше', 'lovecosmetics-widgets' ),
				'' !== $view['max'] ? ' max="' . (int) $view['max'] . '"' : '',
				esc_attr( $s['qty_label'] ),
				esc_attr__( 'Больше', 'lovecosmetics-widgets' ),
				$alert_id ? ' hidden' : ''
			);
		} else {
			echo '<input type="hidden" name="quantity" value="1" data-lc-qty>';
		}
		// name="add-to-cart" is the parent for the plain form; data-product_id is what the AJAX call adds.
		printf(
			'<button type="submit" name="add-to-cart" value="%1$d" class="lc-btn lc-btn--primary lc-pdp__add add_to_cart_button ajax_add_to_cart" data-product_id="%2$s" data-quantity="1" data-lc-add%3$s>%4$s</button>',
			$product->get_id(),
			$cart_id ? (int) $cart_id : '',
			( $buyable ? '' : ' disabled' ) . ( $alert_id ? ' hidden' : '' ),
			esc_html( $btn_text )
		);
		echo Alert_Button::page( $alert_id, $product->get_name(), (string) $s['notify_text'], (string) $s['notified_text'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		if ( 'yes' === $s['show_wishlist'] ) {
			echo (string) apply_filters( 'lcw/card/wishlist_html', '', $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- integration markup.
		}
		echo '</div>';

		if ( '' !== trim( (string) $s['now_text'] ) ) {
			printf(
				'<a class="lc-btn lc-btn--outline lc-pdp__now" href="%1$s" data-lc-now%2$s>%3$s</a>',
				esc_url( $cart_id ? add_query_arg( array( 'add-to-cart' => $cart_id, 'quantity' => 1 ), wc_get_checkout_url() ) : '#' ),
				$cart_id ? '' : ' hidden',
				esc_html( $s['now_text'] )
			);
		}
		echo '</form>';
	}

	private function render_perks( array $s ): void {
		$items = '';
		foreach ( (array) $s['perks'] as $perk ) {
			if ( '' !== trim( (string) $perk['text'] ) ) {
				$items .= '<li>' . Icons::svg( (string) $perk['icon'] ) . '<span>' . esc_html( $perk['text'] ) . '</span></li>';
			}
		}
		if ( '' !== $items ) {
			echo '<ul class="lc-pdp__perks">' . $items . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		}
	}

	private function render_sticky( array $s, \WC_Product $product, array $view, int $alert_id ): void {
		printf(
			'<div class="lc-pdp__sticky" data-lc-sticky hidden><div class="lc-pdp__sticky-info"><small>%1$s</small><b data-lc-sticky-price>%2$s</b></div><button type="button" class="lc-btn lc-btn--primary" data-lc-sticky-add data-text="%3$s" data-notify="%4$s">%5$s</button></div>',
			esc_html( $product->get_name() ),
			esc_html( $view['price']['current'] ),
			esc_attr( $s['sticky_text'] ),
			esc_attr( $s['notify_text'] ),
			esc_html( $alert_id ? $s['notify_text'] : $s['sticky_text'] )
		);
	}
}
