<?php
/**
 * LC Deal of the day — one product in the spotlight: price and discount from WooCommerce,
 * countdown (end of day / end of the sale / a date), sold-vs-left bar from real stock, AJAX add to cart.
 * Product: picked by hand or rotated daily among products on sale.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Chip;
use LoveCosmetics\Widgets\Components\Card_Data;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

class Deal extends Widget_Base {

	/** Timer mode → method returning the end timestamp (or 0). */
	private const TIMER_ENDS = array(
		'day'  => 'end_of_day',
		'sale' => 'end_of_sale',
		'date' => 'end_at_date',
	);

	protected function slug(): string {
		return 'deal';
	}

	public function get_title() {
		return esc_html__( 'LC Акция дня', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-countdown';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'акция', 'deal', 'таймер', 'countdown', 'скидка', 'товар дня' ) );
	}

	protected function extra_scripts(): array {
		return array( Assets::TIMER_HANDLE, Assets::CART_HANDLE );
	}

	protected function register_controls() {
		$this->register_product_controls();
		$this->register_text_controls();
		$this->register_timer_controls();
		$this->register_style_controls();
		$this->add_button_style_controls( 'deal_btn', '{{WRAPPER}} .lc-deal__add', esc_html__( 'Кнопка «В корзину»', 'lovecosmetics-widgets' ) );
	}

	/* ── Content ────────────────────────────────────────────────────── */

	private function register_product_controls(): void {
		$this->start_controls_section( 'section_product', array( 'label' => esc_html__( 'Товар', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => esc_html__( 'Какой товар', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'daily',
				'options' => array(
					'daily'  => esc_html__( 'Каждый день новый товар со скидкой', 'lovecosmetics-widgets' ),
					'best'   => esc_html__( 'Товар с самой большой скидкой', 'lovecosmetics-widgets' ),
					'manual' => esc_html__( 'Выбрать вручную', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'product', array( 'label' => esc_html__( 'Товар', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product', 'multiple' => false, 'label_block' => true, 'condition' => array( 'source' => 'manual' ) ) );
		$this->add_control( 'pool_cat', array( 'label' => esc_html__( 'Только из категорий', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product_cat', 'label_block' => true, 'condition' => array( 'source!' => 'manual' ) ) );
		$this->add_control( 'image', array( 'label' => esc_html__( 'Своё изображение', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — главное фото товара.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$this->end_controls_section();
	}

	private function register_text_controls(): void {
		$this->start_controls_section( 'section_text', array( 'label' => esc_html__( 'Тексты', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'chip', array( 'label' => esc_html__( 'Метка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Акция дня' ) );
		$this->add_control( 'chip_icon', array( 'label' => esc_html__( 'Значок метки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'deal', 'options' => Chip::options() ) );
		$this->add_control( 'title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — название товара.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'HTML-тег заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'p' => 'p' ) ) );
		$this->add_control( 'text', array( 'label' => esc_html__( 'Описание', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — краткое описание товара.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ) );
		$this->add_control( 'show_stock', array( 'label' => esc_html__( 'Шкала «продано / осталось»', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Только для товаров с учётом остатков.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ) );
		$this->add_control( 'stock_text', array( 'label' => esc_html__( 'Текст шкалы', 'lovecosmetics-widgets' ), 'description' => esc_html__( '{sold} — процент проданного, {left} — остаток.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Продано {sold}% · осталось {left} шт.', 'label_block' => true, 'condition' => array( 'show_stock' => 'yes' ) ) );
		$this->add_control( 'show_discount', array( 'label' => esc_html__( 'Круг со скидкой', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'btn_text', array( 'label' => esc_html__( 'Кнопка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'В корзину', 'separator' => 'before' ) );
		$this->add_control( 'choose_text', array( 'label' => esc_html__( 'Кнопка для вариативного товара', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Выбрать' ) );
		$this->add_control( 'more_text', array( 'label' => esc_html__( 'Ссылка на товар', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Подробнее' ) );
		$this->add_control( 'empty_text', array( 'label' => esc_html__( 'Если подходящего товара нет', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — блок не выводится.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'separator' => 'before' ) );
		$this->end_controls_section();
	}

	private function register_timer_controls(): void {
		$this->start_controls_section( 'section_timer', array( 'label' => esc_html__( 'Таймер', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'timer',
			array(
				'label'   => esc_html__( 'Отсчёт до', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'day',
				'options' => array(
					'day'  => esc_html__( 'Конца дня', 'lovecosmetics-widgets' ),
					'sale' => esc_html__( 'Окончания скидки в WooCommerce (иначе — конца дня)', 'lovecosmetics-widgets' ),
					'date' => esc_html__( 'Заданной даты', 'lovecosmetics-widgets' ),
					'none' => esc_html__( 'Без таймера', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'timer_date', array( 'label' => esc_html__( 'Дата и время окончания', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DATE_TIME, 'condition' => array( 'timer' => 'date' ) ) );
		$this->add_control( 'show_days', array( 'label' => esc_html__( 'Показывать дни', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'condition' => array( 'timer' => array( 'sale', 'date' ) ) ) );
		$this->add_control( 'timer_label', array( 'label' => esc_html__( 'Подпись для скринридеров', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'До конца акции', 'condition' => array( 'timer!' => 'none' ) ) );
		$this->end_controls_section();
	}

	/* ── Style ──────────────────────────────────────────────────────── */

	private function register_style_controls(): void {
		$this->start_controls_section( 'style_box', array( 'label' => esc_html__( 'Блок', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'box_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-deal' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'box_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-deal' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'media_bg', array( 'label' => esc_html__( 'Фон под товаром', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-deal__media' => 'background: {{VALUE}};' ) ) );
		$this->add_control( 'disc_bg', array( 'label' => esc_html__( 'Круг со скидкой: фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-deal__disc' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'box_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-deal' => '--lc-deal-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'box_padding', array( 'label' => esc_html__( 'Отступы текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-deal__info' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'box_min_h', array( 'label' => esc_html__( 'Мин. высота', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 240, 'max' => 800 ) ), 'selectors' => array( '{{WRAPPER}} .lc-deal' => 'min-height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'media_first', array( 'label' => esc_html__( 'Фото слева', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'prefix_class' => 'lc-deal-media-first-' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-deal__title', 'separator' => 'before' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'price_typo', 'label' => esc_html__( 'Цена', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-deal__price b' ) );
		$this->end_controls_section();
	}

	/* ── Data ───────────────────────────────────────────────────────── */

	private function pick_product( array $s ): ?\WC_Product {
		if ( 'manual' === $s['source'] ) {
			$id      = Term_Query::ids( $s['product'] ?? '' )[0] ?? 0;
			$product = $id ? wc_get_product( $id ) : null;
			return $product && $product->is_visible() ? $product : null;
		}
		$pool = $this->sale_pool( Term_Query::ids( $s['pool_cat'] ?? array() ) );
		if ( ! $pool ) {
			return null;
		}
		if ( 'best' === $s['source'] ) {
			usort( $pool, static fn( $a, $b ) => $b[1] <=> $a[1] );
			return $pool[0][0];
		}
		// Daily rotation: same product for everyone during a store-local day.
		$day = (int) floor( ( time() + wp_timezone()->getOffset( new \DateTime() ) ) / DAY_IN_SECONDS );
		return $pool[ $day % count( $pool ) ][0];
	}

	/** Visible, in-stock products on sale with their discount: [[WC_Product, percent], …], stable order. */
	private function sale_pool( array $cat_ids ): array {
		$ids = array_map( 'absint', wc_get_product_ids_on_sale() );
		if ( ! $ids ) {
			return array();
		}
		$args = array(
			'include'      => $ids,
			'status'       => 'publish',
			'visibility'   => 'catalog',
			'stock_status' => 'instock',
			'limit'        => 60,
			'orderby'      => 'ID',
			'order'        => 'ASC',
		);
		if ( $cat_ids ) {
			$args['tax_query'] = array( array( 'taxonomy' => 'product_cat', 'terms' => $cat_ids, 'include_children' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$pool = array();
		foreach ( wc_get_products( $args ) as $product ) {
			$discount = Card_Data::from_product( $product, array() )['discount'];
			if ( $discount > 0 ) {
				$pool[] = array( $product, $discount );
			}
		}
		return $pool;
	}

	/** [sold %, left] from managed stock, or null when stock is not tracked. */
	private function stock( \WC_Product $product ): ?array {
		if ( ! $product->managing_stock() || null === $product->get_stock_quantity() ) {
			return null;
		}
		$left  = max( 0, (int) $product->get_stock_quantity() );
		$sold  = max( 0, (int) $product->get_total_sales() );
		$total = $left + $sold;
		return $total > 0 ? array( (int) round( $sold / $total * 100 ), $left ) : null;
	}

	private function end_of_day( \WC_Product $product, array $s ): int {
		return ( new \DateTime( 'tomorrow', wp_timezone() ) )->getTimestamp() - 1;
	}

	private function end_of_sale( \WC_Product $product, array $s ): int {
		$to = $product->get_date_on_sale_to();
		return $to ? $to->getTimestamp() : $this->end_of_day( $product, $s );
	}

	private function end_at_date( \WC_Product $product, array $s ): int {
		if ( empty( $s['timer_date'] ) ) {
			return 0;
		}
		try {
			return ( new \DateTime( $s['timer_date'], wp_timezone() ) )->getTimestamp();
		} catch ( \Exception $e ) {
			return 0;
		}
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s       = $this->get_settings_for_display();
		$product = $this->pick_product( $s );

		if ( ! $product ) {
			$this->render_empty( $s );
			return;
		}
		$d     = Card_Data::from_product( $product, array( 'image_size' => 'woocommerce_single' ) );
		$title = '' !== trim( (string) $s['title'] ) ? $s['title'] : $d['name'];
		$text  = '' !== trim( (string) $s['text'] ) ? $s['text'] : wp_strip_all_tags( $product->get_short_description() );
		$tag   = in_array( $s['title_tag'], array( 'h2', 'h3', 'p' ), true ) ? $s['title_tag'] : 'h2';
		$id    = 'lc-deal-' . $this->get_id();

		printf( '<section class="lc lc-deal" aria-labelledby="%s">', esc_attr( $id ) );
		echo '<div class="lc-deal__info">';
		if ( '' !== trim( (string) $s['chip'] ) ) {
			echo Chip::render( (string) $s['chip'], (string) ( $s['chip_icon'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
		printf( '<%1$s class="lc-deal__title" id="%2$s">%3$s</%1$s>', tag_escape( $tag ), esc_attr( $id ), esc_html( $title ) );
		if ( '' !== trim( $text ) ) {
			echo '<p class="lc-deal__text">' . esc_html( wp_trim_words( $text, 28 ) ) . '</p>';
		}
		$this->render_price( $d['price'] );
		$this->render_timer( $product, $s );
		$this->render_stock( $product, $s );
		$this->render_cta( $d, $s );
		echo '</div>';
		$this->render_media( $product, $d, $s );
		echo '</section>';
	}

	private function render_empty( array $s ): void {
		if ( '' !== trim( (string) $s['empty_text'] ) ) {
			echo '<div class="lc lc-empty lc-deal__empty">' . esc_html( $s['empty_text'] ) . '</div>';
		} elseif ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<div class="lc lc-empty">' . esc_html__( 'LC Акция дня: нет подходящего товара (нужен товар со скидкой в наличии) или товар не выбран.', 'lovecosmetics-widgets' ) . '</div>';
		}
	}

	private function render_price( array $price ): void {
		if ( '' === $price['current'] ) {
			return;
		}
		echo '<p class="lc-deal__price">';
		echo '<b>' . esc_html( Card_Data::plain( $price['current'] ) ) . '</b>';
		if ( '' !== $price['regular'] ) {
			printf( '<s><span class="lc-visually-hidden">%s </span>%s</s>', esc_html__( 'Было', 'lovecosmetics-widgets' ), esc_html( Card_Data::plain( $price['regular'] ) ) );
		}
		echo '</p>';
	}

	private function render_timer( \WC_Product $product, array $s ): void {
		$method = self::TIMER_ENDS[ $s['timer'] ] ?? null;
		$end    = $method ? $this->$method( $product, $s ) : 0;
		if ( $end <= time() ) {
			return;
		}
		$units = array(
			'h' => __( 'часов', 'lovecosmetics-widgets' ),
			'm' => __( 'минут', 'lovecosmetics-widgets' ),
			's' => __( 'секунд', 'lovecosmetics-widgets' ),
		);
		if ( 'yes' === ( $s['show_days'] ?? '' ) && 'day' !== $s['timer'] ) {
			$units = array( 'd' => __( 'дней', 'lovecosmetics-widgets' ) ) + $units;
		}
		printf( '<div class="lc-deal__cd" data-lc-countdown="%1$d" role="timer" aria-label="%2$s">', esc_attr( $end * 1000 ), esc_attr( $s['timer_label'] ) );
		foreach ( $units as $key => $label ) {
			printf( '<span class="lc-deal__cd-u"><b data-lc-cd="%1$s">00</b><small>%2$s</small></span>', esc_attr( $key ), esc_html( $label ) );
		}
		echo '</div>';
	}

	private function render_stock( \WC_Product $product, array $s ): void {
		$stock = 'yes' === $s['show_stock'] ? $this->stock( $product ) : null;
		if ( ! $stock ) {
			return;
		}
		[ $sold, $left ] = $stock;
		$label           = strtr( (string) $s['stock_text'], array( '{sold}' => (string) $sold, '{left}' => (string) $left ) );
		printf(
			'<div class="lc-deal__stock"><div class="lc-deal__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="%1$d" aria-label="%2$s"><i style="width:%1$d%%"></i></div><p>%3$s</p></div>',
			(int) $sold,
			esc_attr__( 'Продано', 'lovecosmetics-widgets' ),
			esc_html( $label )
		);
	}

	private function render_cta( array $d, array $s ): void {
		$cart = $d['cart'];
		echo '<div class="lc-deal__cta">';
		$buttons = array(
			'add'    => fn() => sprintf(
				'<a href="%1$s" data-quantity="1" data-product_id="%2$d" class="lc-btn lc-btn--light lc-deal__add add_to_cart_button ajax_add_to_cart" aria-label="%3$s" rel="nofollow">%4$s%5$s</a>',
				esc_url( $cart['url'] ),
				(int) $cart['product_id'],
				/* translators: %s: product name. */
				esc_attr( sprintf( __( 'Добавить в корзину «%s»', 'lovecosmetics-widgets' ), $d['name'] ) ),
				esc_html( $s['btn_text'] ),
				Icons::svg( 'bag' )
			),
			'choose' => fn() => sprintf( '<a href="%1$s" class="lc-btn lc-btn--light lc-deal__add">%2$s%3$s</a>', esc_url( $cart['url'] ), esc_html( $s['choose_text'] ), Icons::svg( 'arrow' ) ),
		);
		echo isset( $buttons[ $cart['mode'] ] ) ? $buttons[ $cart['mode'] ]() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in closures.
		if ( '' !== trim( (string) $s['more_text'] ) ) {
			printf( '<a class="lc-deal__more" href="%s">%s</a>', esc_url( $d['url'] ), esc_html( $s['more_text'] ) );
		}
		echo '</div>';
	}

	private function render_media( \WC_Product $product, array $d, array $s ): void {
		$image_id = (int) ( $s['image']['id'] ?? 0 ) ?: (int) $product->get_image_id();
		printf( '<a class="lc-deal__media" href="%1$s" tabindex="-1" aria-hidden="true">', esc_url( $d['url'] ) );
		if ( 'yes' === $s['show_discount'] && $d['discount'] > 0 ) {
			echo '<span class="lc-deal__disc">−' . (int) $d['discount'] . '%</span>';
		}
		if ( $image_id ) {
			echo wp_get_attachment_image( $image_id, 'woocommerce_single', false, array( 'alt' => '', 'loading' => 'lazy' ) );
		}
		echo '</a>';
	}
}
