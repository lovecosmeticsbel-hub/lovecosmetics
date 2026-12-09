<?php
/**
 * LC Заголовок страницы: breadcrumbs (WooCommerce's own WC_Breadcrumb trail), H1 and lead.
 * Title and lead can follow the page, category or brand being viewed, so one widget serves
 * the catalog, category, brand and content pages. Plain or "band" (coloured block) look.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Term_Context;
use LoveCosmetics\Widgets\Product\Product_Context;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Components\Breadcrumbs;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

class Page_Head extends Widget_Base {

	protected function slug(): string {
		return 'page-head';
	}

	public function get_title() {
		return esc_html__( 'LC Заголовок страницы', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-header';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'заголовок', 'крошки', 'breadcrumbs', 'title', 'h1' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => esc_html__( 'Содержимое', 'lovecosmetics-widgets' ) ) );
		Term_Context::add_controls( $this, 'term_', 'auto', esc_html__( 'Только страница (без категории или бренда)', 'lovecosmetics-widgets' ) );
		$this->add_control( 'show_crumbs', array( 'label' => esc_html__( 'Хлебные крошки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'home_text', array( 'label' => esc_html__( 'Первая крошка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Главная', 'lovecosmetics-widgets' ), 'condition' => array( 'show_crumbs' => 'yes' ) ) );
		$this->add_control( 'shop_text', array( 'label' => esc_html__( 'Название крошки магазина (пусто — заголовок страницы магазина)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Каталог', 'lovecosmetics-widgets' ), 'label_block' => true, 'condition' => array( 'show_crumbs' => 'yes' ) ) );
		$this->add_control( 'parent_text', array( 'label' => esc_html__( 'Крошка после первой (необязательно)', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Например, «Блог» на шаблоне статьи или рубрики: Главная → Блог → …', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'condition' => array( 'show_crumbs' => 'yes' ) ) );
		$this->add_control( 'parent_link', array( 'label' => esc_html__( 'Ссылка этой крошки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'options' => false, 'condition' => array( 'show_crumbs' => 'yes', 'parent_text!' => '' ) ) );
		$this->add_control( 'crumbs_product', array( 'label' => esc_html__( 'Товар в крошках (для черновика страницы товара)', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Крошки: Главная → Каталог → категории товара → товар. На настоящей странице товара берётся открытый товар.', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product', 'multiple' => false, 'label_block' => true, 'condition' => array( 'show_crumbs' => 'yes' ) ) );
		$this->add_control( 'show_title', array( 'label' => esc_html__( 'Показывать заголовок и подзаголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before', 'description' => esc_html__( 'Выключите, если H1 уже есть ниже (например, в первом экране бренда) — останутся только крошки.', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'title_source',
			array(
				'label'     => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'auto',
				'separator' => 'before',
				'options'   => array(
					'auto'   => esc_html__( 'Авто: страница, категория или бренд', 'lovecosmetics-widgets' ),
					'manual' => esc_html__( 'Свой текст', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'title', array( 'label' => esc_html__( 'Текст заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => '', 'condition' => array( 'title_source' => 'manual' ) ) );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h1', 'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'p' => 'p' ) ) );
		$this->add_control(
			'lead_source',
			array(
				'label'     => esc_html__( 'Подзаголовок', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'manual',
				'separator' => 'before',
				'options'   => array(
					'auto'   => esc_html__( 'Описание категории или бренда, иначе свой текст', 'lovecosmetics-widgets' ),
					'manual' => esc_html__( 'Свой текст', 'lovecosmetics-widgets' ),
					'none'   => esc_html__( 'Нет', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control(
			'lead',
			array(
				'label'       => esc_html__( 'Текст', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => '',
				'description' => esc_html__( '{products} — число товаров, {brands} — число брендов, оба со словом в нужной форме.', 'lovecosmetics-widgets' ),
				'condition'   => array( 'lead_source!' => 'none' ),
			)
		);
		$this->add_control( 'products_forms', array( 'label' => esc_html__( 'Слово после {products} для 1, 2, 5', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'средство, средства, средств', 'condition' => array( 'lead_source!' => 'none' ) ) );
		$this->add_control( 'brands_forms', array( 'label' => esc_html__( 'Слово после {brands} для 1, 2, 5', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'бренда, брендов, брендов', 'condition' => array( 'lead_source!' => 'none' ) ) );
		$this->add_control(
			'variant',
			array(
				'label'     => esc_html__( 'Вид', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'plain',
				'separator' => 'before',
				'options'   => array(
					'plain' => esc_html__( 'Простой', 'lovecosmetics-widgets' ),
					'band'  => esc_html__( 'Цветной блок', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => esc_html__( 'Выравнивание', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => esc_html__( 'Слева', 'lovecosmetics-widgets' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'По центру', 'lovecosmetics-widgets' ), 'icon' => 'eicon-text-align-center' ),
				),
				'selectors_dictionary' => array( 'left' => 'left; --lc-ph-lead-m: 0', 'center' => 'center; --lc-ph-lead-m: auto' ),
				'selectors' => array( '{{WRAPPER}} .lc-ph' => '--lc-ph-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'style_head', array( 'label' => esc_html__( 'Оформление', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'title_color', array( 'label' => esc_html__( 'Цвет заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-ph__title' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'selector' => '{{WRAPPER}} .lc-ph__title' ) );
		$this->add_control( 'lead_color', array( 'label' => esc_html__( 'Цвет подзаголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-ph__lead' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'lead_typo', 'selector' => '{{WRAPPER}} .lc-ph__lead' ) );
		$this->add_responsive_control( 'lead_width', array( 'label' => esc_html__( 'Ширина подзаголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px', '%' ), 'range' => array( 'px' => array( 'min' => 280, 'max' => 1200 ) ), 'selectors' => array( '{{WRAPPER}} .lc-ph__lead' => 'max-width: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'crumbs_color', array( 'label' => esc_html__( 'Цвет крошек', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-crumbs' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'crumbs_current', array( 'label' => esc_html__( 'Цвет текущей крошки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-crumbs [aria-current]' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'band_heading', array( 'label' => esc_html__( 'Цветной блок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before', 'condition' => array( 'variant' => 'band' ) ) );
		$this->add_group_control( Group_Control_Background::get_type(), array( 'name' => 'band_bg', 'types' => array( 'classic', 'gradient' ), 'selector' => '{{WRAPPER}} .lc-ph--band .lc-ph__box', 'condition' => array( 'variant' => 'band' ) ) );
		$this->add_responsive_control( 'band_padding', array( 'label' => esc_html__( 'Отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-ph--band .lc-ph__box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ), 'condition' => array( 'variant' => 'band' ) ) );
		$this->add_responsive_control( 'band_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-ph--band .lc-ph__box' => 'border-radius: {{SIZE}}{{UNIT}};' ), 'condition' => array( 'variant' => 'band' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$term  = Term_Context::resolve( $s );
		$title = 'manual' === $s['title_source'] ? (string) $s['title'] : $this->auto_title( $term );
		$title = Breadcrumbs::endpoint_heading() ?: $title;
		$tag   = in_array( $s['title_tag'], array( 'h1', 'h2', 'p' ), true ) ? $s['title_tag'] : 'h1';
		$lead  = $this->lead( $s, $term );

		printf( '<div class="lc lc-ph lc-ph--%s">', 'band' === $s['variant'] ? 'band' : 'plain' );
		if ( 'yes' === $s['show_crumbs'] ) {
			$product = $this->crumbs_product( $s );
			$crumbs  = $product instanceof \WC_Product
				? Breadcrumbs::product_trail( $product, (string) $s['home_text'], (string) $s['shop_text'] )
				: Breadcrumbs::trail( $term, (string) $s['home_text'], (string) $s['shop_text'] );
			if ( 'manual' === $s['title_source'] && '' !== (string) $s['title'] && ! $product ) {
				// A custom H1 also names the page's crumb (the page's admin title may differ).
				$crumbs = Breadcrumbs::name_page( $crumbs, (string) $s['title'] );
			}
			if ( '' !== trim( (string) ( $s['parent_text'] ?? '' ) ) ) {
				$crumbs = Breadcrumbs::insert_parent( $crumbs, trim( (string) $s['parent_text'] ), (string) ( $s['parent_link']['url'] ?? '' ) );
			}
			echo Breadcrumbs::render( $crumbs ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
		if ( 'yes' === $s['show_title'] ) {
			echo '<header class="lc-ph__box">';
			printf( '<%1$s class="lc-h1 lc-ph__title">%2$s</%1$s>', esc_attr( $tag ), esc_html( $title ) );
			if ( '' !== $lead ) {
				echo '<div class="lc-ph__lead">' . wp_kses_post( wpautop( $lead ) ) . '</div>';
			}
			echo '</header>';
		}
		echo '</div>';
	}

	/** Title of what is being viewed: the bound term, the WooCommerce archive title, else the post title. */
	private function auto_title( ?\WP_Term $term ): string {
		if ( $term ) {
			return $term->name;
		}
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return (string) woocommerce_page_title( false );
		}
		if ( is_category() || is_tag() ) {
			return (string) single_term_title( '', false );
		}
		return (string) get_the_title();
	}

	private function lead( array $s, ?\WP_Term $term ): string {
		if ( 'none' === $s['lead_source'] ) {
			return '';
		}
		$term = $term ?? ( is_category() || is_tag() ? get_queried_object() : null );
		if ( 'auto' === $s['lead_source'] && $term instanceof \WP_Term && '' !== trim( $term->description ) ) {
			return $term->description;
		}
		$text = (string) $s['lead'];
		if ( str_contains( $text, '{products}' ) ) {
			$text = str_replace( '{products}', Term_Query::count_label( Term_Context::product_count( $term ), Term_Context::forms( (string) $s['products_forms'] ) ), $text );
		}
		if ( str_contains( $text, '{brands}' ) ) {
			$brands = get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => true, 'fields' => 'count' ) );
			$text   = str_replace( '{brands}', Term_Query::count_label( is_wp_error( $brands ) ? 0 : (int) $brands, Term_Context::forms( (string) $s['brands_forms'] ) ), $text );
		}
		return $text;
	}

	/** Product for the crumbs Главная → Каталог → categories → product: the viewed one, else the one picked for a draft. */
	private function crumbs_product( array $s ): ?\WC_Product {
		$viewed = Product_Context::viewed();
		if ( $viewed ) {
			return $viewed;
		}
		$picked  = Term_Query::ids( $s['crumbs_product'] ?? '' )[0] ?? 0;
		$product = $picked ? wc_get_product( $picked ) : null;
		return $product instanceof \WC_Product ? $product : null;
	}
}
