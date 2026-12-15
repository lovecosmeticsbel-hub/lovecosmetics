<?php
/**
 * Product card settings shared by every widget that lists products
 * (collections, catalog): what the card shows, its labels and its style.
 */

namespace LoveCosmetics\Widgets\Components;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;

defined( 'ABSPATH' ) || exit;

trait Card_Controls {

	protected function register_card_controls(): void {
		$this->start_controls_section( 'section_card', array( 'label' => esc_html__( 'Карточка товара', 'lovecosmetics-widgets' ) ) );
		$toggles = array(
			'image'         => esc_html__( 'Изображение', 'lovecosmetics-widgets' ),
			'hover_image'   => esc_html__( 'Второе изображение при наведении', 'lovecosmetics-widgets' ),
			'title'         => esc_html__( 'Название', 'lovecosmetics-widgets' ),
			'brand'         => esc_html__( 'Бренд', 'lovecosmetics-widgets' ),
			'category'      => esc_html__( 'Категория', 'lovecosmetics-widgets' ),
			'subtitle'      => esc_html__( 'Подпись под названием', 'lovecosmetics-widgets' ),
			'price'         => esc_html__( 'Цена', 'lovecosmetics-widgets' ),
			'regular_price' => esc_html__( 'Старая цена', 'lovecosmetics-widgets' ),
			'save'          => esc_html__( 'Размер выгоды', 'lovecosmetics-widgets' ),
			'badges'        => esc_html__( 'Бейджи', 'lovecosmetics-widgets' ),
			'discount'      => esc_html__( 'Бейдж скидки, %', 'lovecosmetics-widgets' ),
			'rating'        => esc_html__( 'Рейтинг', 'lovecosmetics-widgets' ),
			'stock'         => esc_html__( 'Наличие', 'lovecosmetics-widgets' ),
			'chips'         => esc_html__( 'Выбор варианта (объём, оттенок)', 'lovecosmetics-widgets' ),
			'add_to_cart'   => esc_html__( 'Кнопка «В корзину»', 'lovecosmetics-widgets' ),
			'wishlist'      => esc_html__( 'Избранное', 'lovecosmetics-widgets' ),
			'quick_view'    => esc_html__( 'Быстрый просмотр', 'lovecosmetics-widgets' ),
		);
		foreach ( $toggles as $key => $label ) {
			$this->add_control(
				'show_' . $key,
				array(
					'label'   => $label,
					'type'    => Controls_Manager::SWITCHER,
					'default' => Product_Card::SHOW_DEFAULTS[ $key ] ? 'yes' : '',
				)
			);
		}
		$this->add_control(
			'integration_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Избранное и быстрый просмотр выводятся плагином или темой, которые их обеспечивают на сайте. Если такого модуля нет, кнопки не показываются.', 'lovecosmetics-widgets' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->add_control( 'subtitle_source', array( 'label' => esc_html__( 'Подпись берётся из', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'attribute', 'separator' => 'before', 'options' => array( 'short' => esc_html__( 'Краткого описания', 'lovecosmetics-widgets' ), 'attribute' => esc_html__( 'Атрибута товара', 'lovecosmetics-widgets' ) ), 'condition' => array( 'show_subtitle' => 'yes' ) ) );
		$this->add_control( 'subtitle_attr', array( 'label' => esc_html__( 'Название атрибута', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Тип кожи', 'condition' => array( 'show_subtitle' => 'yes', 'subtitle_source' => 'attribute' ) ) );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег названия товара', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p' ) ) );
		$this->add_control( 'badge_new_days', array( 'label' => esc_html__( 'Бейдж «Новинка» — товары не старше, дней', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 30, 'condition' => array( 'show_badges' => 'yes' ) ) );
		$this->add_control( 'label_new', array( 'label' => esc_html__( 'Текст бейджа новинки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Новинка', 'lovecosmetics-widgets' ), 'condition' => array( 'show_badges' => 'yes' ) ) );
		$this->add_control( 'label_featured', array( 'label' => esc_html__( 'Текст бейджа рекомендуемого', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Хит', 'lovecosmetics-widgets' ), 'condition' => array( 'show_badges' => 'yes' ) ) );
		$this->add_control( 'label_oos', array( 'label' => esc_html__( 'Текст «Нет в наличии»', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Нет в наличии', 'lovecosmetics-widgets' ), 'condition' => array( 'show_badges' => 'yes' ) ) );
		$this->end_controls_section();
	}

	protected function register_card_style_controls(): void {
		$this->start_controls_section( 'style_card', array( 'label' => esc_html__( 'Карточка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'card_bg', array( 'label' => esc_html__( 'Фон карточки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card' => '--lc-card-bg: {{VALUE}};' ) ) );
		$this->add_control( 'card_media_bg', array( 'label' => esc_html__( 'Фон под фото', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card' => '--lc-card-media-bg: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'card_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-card' => '--lc-card-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'card_padding', array( 'label' => esc_html__( 'Отступы текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-card' => '--lc-card-pad: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_group_control( Group_Control_Border::get_type(), array( 'name' => 'card_border', 'selector' => '{{WRAPPER}} .lc-card' ) );
		$this->start_controls_tabs( 'card_tabs' );
		$this->start_controls_tab( 'card_tab_normal', array( 'label' => esc_html__( 'Обычное', 'lovecosmetics-widgets' ) ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'card_shadow', 'selector' => '{{WRAPPER}} .lc-card' ) );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_tab_hover', array( 'label' => esc_html__( 'Наведение', 'lovecosmetics-widgets' ) ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'card_shadow_hover', 'selector' => '{{WRAPPER}} .lc-card:hover, {{WRAPPER}} .lc-card:focus-within' ) );
		$this->add_control( 'card_lift', array( 'label' => esc_html__( 'Подъём при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'yes', 'selectors_dictionary' => array( '' => 'none' ), 'selectors' => array( '{{WRAPPER}} .lc-card:hover, {{WRAPPER}} .lc-card:focus-within' => 'transform: {{VALUE}};' ) ) );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control( 'card_title_heading', array( 'label' => esc_html__( 'Название', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'card_title_typo', 'selector' => '{{WRAPPER}} .lc-card__title' ) );
		$this->add_control( 'card_title_color', array( 'label' => esc_html__( 'Цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card__title' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'card_title_hover', array( 'label' => esc_html__( 'Цвет при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card__title a:hover' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'card_cat_color', array( 'label' => esc_html__( 'Цвет категории', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card__cat' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'card_brand_color', array( 'label' => esc_html__( 'Цвет бренда', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card__brand' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'card_sub_color', array( 'label' => esc_html__( 'Цвет подписи', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card__subtitle' => 'color: {{VALUE}};' ) ) );

		$this->add_control( 'card_btn_heading', array( 'label' => esc_html__( 'Кнопка «В корзину»', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_responsive_control( 'card_btn_size', array( 'label' => esc_html__( 'Размер', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 32, 'max' => 64 ) ), 'selectors' => array( '{{WRAPPER}} .lc-card__add' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ) ) );
		$this->start_controls_tabs( 'card_btn_tabs' );
		foreach ( array( 'normal' => esc_html__( 'Обычное', 'lovecosmetics-widgets' ), 'hover' => esc_html__( 'Наведение и фокус', 'lovecosmetics-widgets' ) ) as $state => $label ) {
			$sel = 'normal' === $state ? '{{WRAPPER}} .lc-card__add' : '{{WRAPPER}} .lc-card__add:hover, {{WRAPPER}} .lc-card__add:focus-visible';
			$this->start_controls_tab( 'card_btn_tab_' . $state, array( 'label' => $label ) );
			$this->add_control( 'card_btn_color_' . $state, array( 'label' => esc_html__( 'Иконка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $sel => 'color: {{VALUE}};' ) ) );
			$this->add_control( 'card_btn_bg_' . $state, array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $sel => 'background-color: {{VALUE}};' ) ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_control( 'chips_heading', array( 'label' => esc_html__( 'Варианты', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control( 'chips_border', array( 'label' => esc_html__( 'Граница', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-sw--card .lc-sw__text, {{WRAPPER}} .lc-sw--card .lc-sw__select' => 'border-color: {{VALUE}};' ) ) );
		$this->add_control( 'chips_active_bg', array( 'label' => esc_html__( 'Фон выбранного', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-sw--card .lc-sw__input:checked + .lc-sw__text' => 'background-color: {{VALUE}}; border-color: {{VALUE}};', '{{WRAPPER}} .lc-sw--card .lc-sw__input:checked + .lc-sw__dot' => 'box-shadow: inset 0 0 0 1px rgba(0,0,0,.08), 0 0 0 2px #fff, 0 0 0 4px {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	protected function register_price_style_controls(): void {
		$this->start_controls_section( 'style_price', array( 'label' => esc_html__( 'Цена', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'price_typo', 'selector' => '{{WRAPPER}} .lc-card__price' ) );
		$this->add_control( 'price_color', array( 'label' => esc_html__( 'Цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card__price' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'price_sale_color', array( 'label' => esc_html__( 'Цвет акционной цены', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card__price--sale' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'price_old_color', array( 'label' => esc_html__( 'Цвет старой цены', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card__price s' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'price_save_color', array( 'label' => esc_html__( 'Цвет выгоды', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-card__save' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	protected function register_badge_style_controls(): void {
		$this->start_controls_section( 'style_badges', array( 'label' => esc_html__( 'Бейджи', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		foreach ( array( 'sale' => esc_html__( 'Скидка', 'lovecosmetics-widgets' ), 'new' => esc_html__( 'Новинка', 'lovecosmetics-widgets' ), 'featured' => esc_html__( 'Рекомендуемый', 'lovecosmetics-widgets' ), 'oos' => esc_html__( 'Нет в наличии', 'lovecosmetics-widgets' ) ) as $type => $label ) {
			$sel = '{{WRAPPER}} .lc-tag--' . $type;
			$this->add_control( 'badge_' . $type . '_heading', array( 'label' => $label, 'type' => Controls_Manager::HEADING, 'separator' => 'sale' === $type ? 'none' : 'before' ) );
			$this->add_control( 'badge_' . $type . '_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $sel => 'background-color: {{VALUE}};' ) ) );
			$this->add_control( 'badge_' . $type . '_color', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $sel => 'color: {{VALUE}};' ) ) );
		}
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'badge_typo', 'selector' => '{{WRAPPER}} .lc-card__badges .lc-tag', 'separator' => 'before' ) );
		$this->add_responsive_control( 'badge_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 30 ) ), 'selectors' => array( '{{WRAPPER}} .lc-card__badges .lc-tag' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_section();
	}

	protected function card_settings( array $s ): array {
		$show = array();
		foreach ( array_keys( Product_Card::SHOW_DEFAULTS ) as $key ) {
			$show[ $key ] = 'yes' === ( $s[ 'show_' . $key ] ?? '' );
		}
		return array(
			$show,
			array(
				'new_days'      => (int) ( $s['badge_new_days'] ?? 30 ),
				'subtitle'      => $s['subtitle_source'] ?? 'none',
				'subtitle_attr' => $s['subtitle_attr'] ?? '',
				'heading_tag'   => $s['title_tag'] ?? 'h3',
				'labels'        => array(
					'new'      => $s['label_new'] ?? '',
					'featured' => $s['label_featured'] ?? '',
					'oos'      => $s['label_oos'] ?? '',
				),
			),
		);
	}
}
