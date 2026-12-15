<?php
/**
 * LC Product Collection — one widget for every product shelf: bestsellers, new arrivals,
 * sale, recommendations, manual picks. Data always comes from WooCommerce.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Product\Product_Context;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Product_Card;
use LoveCosmetics\Widgets\Components\Product_Query;
use LoveCosmetics\Widgets\Components\Track_Layout;
use LoveCosmetics\Widgets\Components\Card_Controls;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

class Product_Collection extends Widget_Base {

	use Track_Layout;
	use Card_Controls;

	protected function slug(): string {
		return 'product-collection';
	}

	public function get_title() {
		return esc_html__( 'LC Подборка товаров', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-products';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'товары', 'products', 'хиты', 'новинки', 'акции', 'карусель', 'woocommerce' ) );
	}

	protected function extra_styles(): array {
		return array( Assets::CARD_HANDLE );
	}

	protected function extra_scripts(): array {
		return array( Assets::CAROUSEL_HANDLE, Assets::CART_HANDLE );
	}

	protected function register_controls() {
		$this->add_heading_controls( array( 'title' => esc_html__( 'Бестселлеры', 'lovecosmetics-widgets' ), 'more' => esc_html__( 'Смотреть все', 'lovecosmetics-widgets' ) ) );
		$this->register_source_controls();
		$this->register_query_controls();
		$this->add_track_layout_controls( array( 'layout' => 'carousel', 'cols' => array( 4, 3, 1.4 ) ) );
		$this->register_intro_controls();
		$this->register_card_controls();
		$this->register_footer_controls();

		$this->add_heading_style_controls();
		$this->register_card_style_controls();
		$this->register_price_style_controls();
		$this->register_badge_style_controls();
		$this->add_track_nav_style_controls();
		$this->register_intro_style_controls();
		$this->add_button_style_controls( 'footer_btn', '{{WRAPPER}} .lc-pcol__footer .lc-btn', esc_html__( 'Кнопка внизу', 'lovecosmetics-widgets' ) );
	}

	/* ── Content controls ───────────────────────────────────────────── */

	private function register_source_controls(): void {
		$this->start_controls_section( 'section_source', array( 'label' => esc_html__( 'Источник товаров', 'lovecosmetics-widgets' ) ) );

		$this->add_control(
			'source',
			array(
				'label'   => esc_html__( 'Показывать', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bestsellers',
				'options' => array(
					'all'         => esc_html__( 'Все товары', 'lovecosmetics-widgets' ),
					'manual'      => esc_html__( 'Выбранные вручную', 'lovecosmetics-widgets' ),
					'category'    => esc_html__( 'Из категорий', 'lovecosmetics-widgets' ),
					'brand'       => esc_html__( 'Бренды', 'lovecosmetics-widgets' ),
					'tag'         => esc_html__( 'Метки', 'lovecosmetics-widgets' ),
					'attribute'   => esc_html__( 'По атрибутам', 'lovecosmetics-widgets' ),
					'sale'        => esc_html__( 'Акционные (со скидкой)', 'lovecosmetics-widgets' ),
					'new'         => esc_html__( 'Новинки', 'lovecosmetics-widgets' ),
					'bestsellers' => esc_html__( 'Хиты продаж', 'lovecosmetics-widgets' ),
					'featured'    => esc_html__( 'Рекомендуемые WooCommerce', 'lovecosmetics-widgets' ),
					'top_rated'   => esc_html__( 'С лучшим рейтингом', 'lovecosmetics-widgets' ),
					'related'     => esc_html__( 'Похожие (на странице товара)', 'lovecosmetics-widgets' ),
					'upsells'     => esc_html__( 'Апсейлы (на странице товара)', 'lovecosmetics-widgets' ),
					'cross_sells' => esc_html__( 'Кросс-сейлы (на странице товара)', 'lovecosmetics-widgets' ),
				),
			)
		);

		$this->add_control( 'manual_ids', array( 'label' => esc_html__( 'Товары (порядок сохраняется)', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product', 'label_block' => true, 'condition' => array( 'source' => 'manual' ) ) );
		$this->add_control( 'category_ids', array( 'label' => esc_html__( 'Категории', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product_cat', 'label_block' => true, 'condition' => array( 'source' => 'category' ) ) );
		$this->add_control( 'include_children', array( 'label' => esc_html__( 'Включая подкатегории', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'source' => 'category' ) ) );
		$this->add_control( 'brand_ids', array( 'label' => esc_html__( 'Бренды', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product_brand', 'label_block' => true, 'condition' => array( 'source' => 'brand' ) ) );
		$this->add_control( 'tag_ids', array( 'label' => esc_html__( 'Метки', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product_tag', 'label_block' => true, 'condition' => array( 'source' => 'tag' ) ) );
		$this->add_control(
			'attribute_term_ids',
			array(
				'label'       => esc_html__( 'Значения атрибутов', 'lovecosmetics-widgets' ),
				'description' => esc_html__( 'Значения одного атрибута объединяются через «ИЛИ», разных атрибутов — через «И».', 'lovecosmetics-widgets' ),
				'type'        => Search_Select_Control::TYPE,
				'search_type' => 'pa_term',
				'label_block' => true,
				'condition'   => array( 'source' => 'attribute' ),
			)
		);
		$this->add_control( 'new_days', array( 'label' => esc_html__( 'Не старше, дней (0 — без ограничения)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 0, 'condition' => array( 'source' => 'new' ) ) );
		$this->add_control(
			'context_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Подборка строится от товара открытой страницы; на другой странице — от выбранного ниже.', 'lovecosmetics-widgets' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				'condition'       => array( 'source' => array( 'related', 'upsells', 'cross_sells' ) ),
			)
		);
		Product_Context::add_controls( $this, 'context_', array( 'source' => array( 'related', 'upsells', 'cross_sells' ) ) );
		$this->end_controls_section();
	}

	private function register_query_controls(): void {
		$this->start_controls_section( 'section_query', array( 'label' => esc_html__( 'Выборка и сортировка', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'limit', array( 'label' => esc_html__( 'Количество товаров', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 48, 'default' => 8 ) );
		$this->add_control(
			'orderby',
			array(
				'label'   => esc_html__( 'Сортировка', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'default',
				'options' => array(
					'default'    => esc_html__( 'По умолчанию для источника', 'lovecosmetics-widgets' ),
					'manual'     => esc_html__( 'Как выбрано вручную', 'lovecosmetics-widgets' ),
					'date'       => esc_html__( 'По дате', 'lovecosmetics-widgets' ),
					'price'      => esc_html__( 'По цене', 'lovecosmetics-widgets' ),
					'popularity' => esc_html__( 'По популярности', 'lovecosmetics-widgets' ),
					'rating'     => esc_html__( 'По рейтингу', 'lovecosmetics-widgets' ),
					'title'      => esc_html__( 'По названию', 'lovecosmetics-widgets' ),
					'menu_order' => esc_html__( 'Порядок в WooCommerce', 'lovecosmetics-widgets' ),
					'rand'       => esc_html__( 'Случайно', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'order', array( 'label' => esc_html__( 'Порядок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'DESC', 'options' => array( 'DESC' => esc_html__( 'По убыванию', 'lovecosmetics-widgets' ), 'ASC' => esc_html__( 'По возрастанию', 'lovecosmetics-widgets' ) ), 'condition' => array( 'orderby' => array( 'date', 'price', 'title', 'menu_order' ) ) ) );
		$this->add_control( 'hide_out_of_stock', array( 'label' => esc_html__( 'Скрыть отсутствующие', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'avoid_duplicates', array( 'label' => esc_html__( 'Не повторять товары из подборок выше', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ) );
		$this->add_control( 'exclude_ids', array( 'label' => esc_html__( 'Исключить товары', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product', 'label_block' => true, 'separator' => 'before' ) );
		$this->add_control( 'exclude_category_ids', array( 'label' => esc_html__( 'Исключить категории', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product_cat', 'label_block' => true ) );
		$this->add_control( 'exclude_brand_ids', array( 'label' => esc_html__( 'Исключить бренды', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product_brand', 'label_block' => true ) );
		$this->add_control( 'empty_text', array( 'label' => esc_html__( 'Текст, если товаров нет (пусто — скрыть блок)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true, 'separator' => 'before' ) );
		$this->end_controls_section();
	}

	private function register_intro_controls(): void {
		$this->start_controls_section( 'section_intro', array( 'label' => esc_html__( 'Вводная карточка', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'show_intro', array( 'label' => esc_html__( 'Показывать', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ) );
		$this->add_control( 'intro_eyebrow', array( 'label' => esc_html__( 'Надзаголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'condition' => array( 'show_intro' => 'yes' ) ) );
		$this->add_control( 'intro_title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Новинки', 'lovecosmetics-widgets' ), 'label_block' => true, 'condition' => array( 'show_intro' => 'yes' ) ) );
		$this->add_control( 'intro_text', array( 'label' => esc_html__( 'Описание', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'default' => '', 'condition' => array( 'show_intro' => 'yes' ) ) );
		$this->add_control( 'intro_btn_text', array( 'label' => esc_html__( 'Текст кнопки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Все новинки', 'lovecosmetics-widgets' ), 'condition' => array( 'show_intro' => 'yes' ) ) );
		$this->add_control( 'intro_btn_link', array( 'label' => esc_html__( 'Ссылка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'dynamic' => array( 'active' => true ), 'condition' => array( 'show_intro' => 'yes' ) ) );
		$this->add_control( 'intro_btn_style', array( 'label' => esc_html__( 'Вид кнопки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'primary', 'options' => $this->button_variants(), 'condition' => array( 'show_intro' => 'yes' ) ) );
		$this->end_controls_section();
	}

	private function register_footer_controls(): void {
		$this->start_controls_section( 'section_footer', array( 'label' => esc_html__( 'Кнопка внизу', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'footer_btn_text', array( 'label' => esc_html__( 'Текст (пусто — без кнопки)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '' ) );
		$this->add_control( 'footer_btn_link', array( 'label' => esc_html__( 'Ссылка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'dynamic' => array( 'active' => true ) ) );
		$this->add_control( 'footer_btn_style', array( 'label' => esc_html__( 'Вид', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'outline', 'options' => $this->button_variants() ) );
		$this->add_responsive_control(
			'footer_align',
			array(
				'label'     => esc_html__( 'Выравнивание', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'flex-start' => array( 'title' => esc_html__( 'Слева', 'lovecosmetics-widgets' ), 'icon' => 'eicon-h-align-left' ),
					'center'     => array( 'title' => esc_html__( 'По центру', 'lovecosmetics-widgets' ), 'icon' => 'eicon-h-align-center' ),
					'flex-end'   => array( 'title' => esc_html__( 'Справа', 'lovecosmetics-widgets' ), 'icon' => 'eicon-h-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .lc-pcol__footer' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/* ── Style controls ─────────────────────────────────────────────── */

	private function register_intro_style_controls(): void {
		$this->start_controls_section( 'style_intro', array( 'label' => esc_html__( 'Вводная карточка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'show_intro' => 'yes' ) ) );
		$this->add_group_control( Group_Control_Background::get_type(), array( 'name' => 'intro_bg', 'types' => array( 'classic', 'gradient' ), 'selector' => '{{WRAPPER}} .lc-pcol__intro' ) );
		$this->add_control( 'intro_title_color', array( 'label' => esc_html__( 'Цвет заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-pcol__intro .lc-h2' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'intro_title_typo', 'selector' => '{{WRAPPER}} .lc-pcol__intro .lc-h2' ) );
		$this->add_control( 'intro_text_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-pcol__intro-text, {{WRAPPER}} .lc-pcol__eyebrow' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'intro_width', array( 'label' => esc_html__( 'Ширина', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px', '%' ), 'range' => array( 'px' => array( 'min' => 180, 'max' => 600 ), '%' => array( 'min' => 10, 'max' => 50 ) ), 'selectors' => array( '{{WRAPPER}} .lc-pcol--intro .lc-pcol__body' => '--lc-intro-w: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'intro_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-pcol__intro' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'intro_padding', array( 'label' => esc_html__( 'Отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-pcol__intro' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->end_controls_section();
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	private function query_settings( array $s ): array {
		$keys = array( 'source', 'manual_ids', 'category_ids', 'include_children', 'brand_ids', 'tag_ids', 'attribute_term_ids', 'new_days', 'limit', 'orderby', 'order', 'exclude_ids', 'exclude_category_ids', 'exclude_brand_ids' );
		$out  = array_intersect_key( $s, array_flip( $keys ) );
		$out['include_children']  = 'yes' === ( $s['include_children'] ?? '' );
		$out['hide_out_of_stock'] = 'yes' === ( $s['hide_out_of_stock'] ?? '' ) || 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' );
		$out['avoid_duplicates']  = 'yes' === ( $s['avoid_duplicates'] ?? '' );
		$out['context_product']   = Product_Context::resolve( $s, 'context_' );
		return $out;
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$products = Product_Query::products( $this->query_settings( $s ) );
		$editor   = \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( ! $products && '' === trim( (string) $s['empty_text'] ) ) {
			if ( $editor ) {
				echo '<div class="lc lc-pcol__empty">' . esc_html__( 'LC Подборка товаров: по выбранным условиям товаров нет. Измените источник или фильтры.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}

		[ $show, $opts ]   = $this->card_settings( $s );
		$opts['list_name'] = trim( (string) $s['heading_title'] ) ?: __( 'Подборка товаров', 'lovecosmetics-widgets' );
		$intro    = 'yes' === $s['show_intro'];
		$track_id = 'lc-track-' . $this->get_id();
		$classes  = 'lc lc-pcol' . ( $intro ? ' lc-pcol--intro' : '' );
		$wrapper  = 'yes' === $s['show_heading'] && '' !== trim( (string) $s['heading_title'] ) ? 'section' : 'div';

		printf( '<%1$s class="%2$s">', esc_attr( $wrapper ), esc_attr( $classes ) );
		$this->render_heading();

		$carousel_attr = $products ? $this->carousel_attr( $s ) : '';
		echo '<div class="lc-pcol__body"' . $carousel_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.

		if ( $intro ) {
			$this->render_intro( $s );
		}

		echo '<div class="lc-pcol__main">';
		if ( $products ) {
			echo $this->track_open( $s, $track_id, $s['heading_title'] ?: __( 'Товары', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
			foreach ( $products as $product ) {
				echo '<li class="lc-track__item">' . Product_Card::render( $product, $show, $opts ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- template escapes.
			}
			echo '</ul>';
		} else {
			echo '<p class="lc-pcol__empty">' . esc_html( $s['empty_text'] ) . '</p>';
		}

		if ( $products ) {
			$this->render_track_nav( $s, $track_id );
		}
		echo '</div></div>';

		if ( ! empty( $s['footer_btn_text'] ) && ! empty( $s['footer_btn_link']['url'] ) ) {
			echo '<div class="lc-pcol__footer">';
			$this->render_button( 'footer_btn_link', $s['footer_btn_text'], $s['footer_btn_style'] );
			echo '</div>';
		}
		printf( '</%s>', esc_attr( $wrapper ) );
	}

	private function render_intro( array $s ): void {
		echo '<div class="lc-pcol__intro"><div class="lc-pcol__intro-top">';
		if ( $s['intro_eyebrow'] ) {
			echo '<p class="lc-pcol__eyebrow">' . esc_html( $s['intro_eyebrow'] ) . '</p>';
		}
		if ( $s['intro_title'] ) {
			echo '<p class="lc-h2">' . esc_html( $s['intro_title'] ) . '</p>';
		}
		if ( $s['intro_text'] ) {
			echo '<p class="lc-pcol__intro-text">' . esc_html( $s['intro_text'] ) . '</p>';
		}
		echo '</div>';
		if ( $s['intro_btn_text'] && ! empty( $s['intro_btn_link']['url'] ) ) {
			$this->render_button( 'intro_btn_link', $s['intro_btn_text'], $s['intro_btn_style'] );
		}
		echo '</div>';
	}
}
