<?php
/**
 * LC Brands — WooCommerce product_brand terms: marquee band (home), card grid (brands page) or carousel.
 * Links are real brand archive URLs; logos come from the brand thumbnail.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Brands\Brand_Profile;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Components\Track_Layout;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

class Brands extends Widget_Base {

	use Track_Layout;

	private const TAXONOMY = 'product_brand';

	protected function slug(): string {
		return 'brands';
	}

	public function get_title() {
		return esc_html__( 'LC Бренды', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-logo';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'бренды', 'brands', 'логотипы', 'marquee', 'woocommerce' ) );
	}

	protected function extra_scripts(): array {
		return array( Assets::CAROUSEL_HANDLE );
	}

	protected function register_controls() {
		$this->add_heading_controls( array( 'title' => esc_html__( 'Только оригинальные бренды', 'lovecosmetics-widgets' ), 'more' => esc_html__( 'Все бренды', 'lovecosmetics-widgets' ) ) );
		$this->register_source_controls();
		$this->add_track_layout_controls(
			array(
				'layout'  => 'marquee',
				'layouts' => array( 'marquee' => esc_html__( 'Бегущая строка', 'lovecosmetics-widgets' ) ),
				'cols'    => array( 4, 3, 2 ),
			)
		);
		$this->register_item_controls();

		$this->add_heading_style_controls();
		$this->register_band_style_controls();
		$this->register_item_style_controls();
		$this->add_track_nav_style_controls();
	}

	/* ── Content ────────────────────────────────────────────────────── */

	private function register_source_controls(): void {
		$this->start_controls_section( 'section_source', array( 'label' => esc_html__( 'Бренды', 'lovecosmetics-widgets' ) ) );
		if ( ! taxonomy_exists( self::TAXONOMY ) ) {
			$this->add_control( 'no_tax', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Таксономия брендов WooCommerce (product_brand) не найдена.', 'lovecosmetics-widgets' ), 'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning' ) );
		}
		$this->add_control( 'source', array( 'label' => esc_html__( 'Источник', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'all', 'options' => array( 'all' => esc_html__( 'Все бренды', 'lovecosmetics-widgets' ), 'manual' => esc_html__( 'Выбрать вручную', 'lovecosmetics-widgets' ) ) ) );
		$this->add_control( 'include', array( 'label' => esc_html__( 'Бренды', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => self::TAXONOMY, 'label_block' => true, 'condition' => array( 'source' => 'manual' ) ) );
		$this->add_control( 'exclude', array( 'label' => esc_html__( 'Исключить бренды', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => self::TAXONOMY, 'label_block' => true, 'condition' => array( 'source' => 'all' ) ) );
		$this->add_control(
			'orderby',
			array(
				'label'   => esc_html__( 'Сортировка', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'name',
				'options' => array(
					'name'    => esc_html__( 'По алфавиту', 'lovecosmetics-widgets' ),
					'count'   => esc_html__( 'По количеству товаров', 'lovecosmetics-widgets' ),
					'include' => esc_html__( 'Как выбрано вручную', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'order', array( 'label' => esc_html__( 'Направление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'ASC', 'options' => array( 'ASC' => esc_html__( 'По возрастанию', 'lovecosmetics-widgets' ), 'DESC' => esc_html__( 'По убыванию', 'lovecosmetics-widgets' ) ), 'condition' => array( 'orderby!' => 'include' ) ) );
		$this->add_control( 'limit', array( 'label' => esc_html__( 'Количество (0 — все)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 0 ) );
		$this->add_control( 'hide_empty', array( 'label' => esc_html__( 'Скрывать бренды без товаров', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();
	}

	private function register_item_controls(): void {
		$this->start_controls_section( 'section_item', array( 'label' => esc_html__( 'Бренд', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'show_logo', array( 'label' => esc_html__( 'Логотип (если загружен)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ) );
		$this->add_control( 'show_name', array( 'label' => esc_html__( 'Название', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Без логотипа название показывается всегда.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_desc', array( 'label' => esc_html__( 'Описание бренда', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'layout!' => 'marquee' ) ) );
		$this->add_control( 'show_count', array( 'label' => esc_html__( 'Количество товаров', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'layout!' => 'marquee' ) ) );
		$this->add_control( 'show_az', array( 'label' => esc_html__( 'Алфавитный указатель A–Z', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Буквы над сеткой ведут к первому бренду на эту букву.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'condition' => array( 'layout' => 'grid' ) ) );
		$this->add_control( 'az_label', array( 'label' => esc_html__( 'Название указателя (для экранных дикторов)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Алфавитный указатель', 'lovecosmetics-widgets' ), 'condition' => array( 'layout' => 'grid', 'show_az' => 'yes' ) ) );
		$this->add_control( 'mixed_type', array( 'label' => esc_html__( 'Чередовать начертания', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Курсив и капитель через одно название, как в макете.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'layout' => 'marquee' ) ) );
		$this->add_control( 'marquee_duration', array( 'label' => esc_html__( 'Скорость: секунд на круг', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 5, 'max' => 200, 'default' => 40, 'selectors' => array( '{{WRAPPER}} .lc-brands' => '--lc-marquee-dur: {{VALUE}}s;' ), 'condition' => array( 'layout' => 'marquee' ) ) );
		$this->end_controls_section();
	}

	/* ── Style ──────────────────────────────────────────────────────── */

	private function register_band_style_controls(): void {
		$this->start_controls_section( 'style_band', array( 'label' => esc_html__( 'Фон блока', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'layout' => 'marquee' ) ) );
		$this->add_control( 'band_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-brands--marquee' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'band_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-brands--marquee' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'band_padding', array( 'label' => esc_html__( 'Внутренние отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-brands--marquee' => 'padding: {{TOP}}{{UNIT}} 0 {{BOTTOM}}{{UNIT}}; --lc-band-x: {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'marquee_gap', array( 'label' => esc_html__( 'Расстояние между брендами', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 16, 'max' => 120 ) ), 'selectors' => array( '{{WRAPPER}} .lc-brands' => '--lc-marquee-gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'fade_edges', array( 'label' => esc_html__( 'Растворение по краям', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'lc-fade-' ) );
		$this->end_controls_section();
	}

	private function register_item_style_controls(): void {
		$this->start_controls_section( 'style_item', array( 'label' => esc_html__( 'Бренд', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$card = array( 'layout!' => 'marquee' );
		$this->add_control( 'card_bg', array( 'label' => esc_html__( 'Фон карточки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-brands__card' => 'background-color: {{VALUE}};' ), 'condition' => $card ) );
		$this->add_responsive_control( 'card_radius', array( 'label' => esc_html__( 'Скругление карточки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-brands__card' => 'border-radius: {{SIZE}}{{UNIT}};' ), 'condition' => $card ) );
		$this->add_responsive_control( 'card_padding', array( 'label' => esc_html__( 'Отступы карточки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-brands__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ), 'condition' => $card ) );
		$this->add_responsive_control( 'card_min_h', array( 'label' => esc_html__( 'Мин. высота карточки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 60, 'max' => 400 ) ), 'selectors' => array( '{{WRAPPER}} .lc-brands__card' => 'min-height: {{SIZE}}{{UNIT}};' ), 'condition' => $card ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'card_shadow_hover', 'label' => esc_html__( 'Тень при наведении', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-brands__card:hover, {{WRAPPER}} .lc-brands__card:focus-visible', 'condition' => $card ) );
		$this->add_responsive_control( 'logo_h', array( 'label' => esc_html__( 'Высота логотипа', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 16, 'max' => 160 ) ), 'selectors' => array( '{{WRAPPER}} .lc-brands__logo' => 'height: {{SIZE}}{{UNIT}};' ), 'condition' => array( 'show_logo' => 'yes' ), 'separator' => 'before' ) );
		$this->add_control( 'name_color', array( 'label' => esc_html__( 'Название: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-brands__name' => 'color: {{VALUE}};' ), 'separator' => 'before' ) );
		$this->add_control( 'name_hover_color', array( 'label' => esc_html__( 'Название: цвет при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-brands__link:hover .lc-brands__name, {{WRAPPER}} .lc-brands__link:focus-visible .lc-brands__name' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'idle_opacity', array( 'label' => esc_html__( 'Прозрачность в покое', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0.1, 'max' => 1, 'step' => 0.02 ) ), 'selectors' => array( '{{WRAPPER}} .lc-brands' => '--lc-brand-idle: {{SIZE}};' ), 'condition' => array( 'layout' => 'marquee' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'name_typo', 'label' => esc_html__( 'Название: шрифт', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-brands__name' ) );
		$this->add_control( 'desc_color', array( 'label' => esc_html__( 'Описание: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-brands__desc' => 'color: {{VALUE}};' ), 'separator' => 'before', 'condition' => $card ) );
		$this->add_control( 'count_color', array( 'label' => esc_html__( 'Количество: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-brands__cnt' => 'color: {{VALUE}};' ), 'condition' => $card ) );
		$this->end_controls_section();
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	/** @return \WP_Term[] */
	private function brands( array $s ): array {
		return Term_Query::terms(
			self::TAXONOMY,
			array(
				'source'     => $s['source'],
				'include'    => $s['include'] ?? array(),
				'exclude'    => 'all' === $s['source'] ? ( $s['exclude'] ?? array() ) : array(),
				'orderby'    => $s['orderby'],
				'order'      => $s['order'],
				'limit'      => $s['limit'],
				'hide_empty' => 'yes' === $s['hide_empty'],
			)
		);
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$brands = $this->brands( $s );

		if ( ! $brands ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Бренды: нет брендов для показа.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}

		$marquee = 'marquee' === $s['layout'];
		$wrapper = 'yes' === $s['show_heading'] && '' !== trim( (string) $s['heading_title'] ) ? 'section' : 'div';
		$classes = 'lc lc-brands lc-brands--' . ( $marquee ? 'marquee' : 'cards' ) . ( $marquee && 'yes' === $s['mixed_type'] ? ' lc-brands--mixed' : '' );

		printf( '<%1$s class="%2$s">', esc_attr( $wrapper ), esc_attr( $classes ) );
		$this->render_heading();
		$marquee ? $this->render_marquee( $brands, $s ) : $this->render_cards( $brands, $s );
		printf( '</%s>', esc_attr( $wrapper ) );
	}

	/** Two identical tracks scroll as one loop; the copy is hidden from AT and skipped by Tab. */
	private function render_marquee( array $brands, array $s ): void {
		echo '<div class="lc-marquee">';
		foreach ( array( false, true ) as $copy ) {
			printf( '<ul class="lc-marquee__track"%s>', $copy ? ' aria-hidden="true"' : '' );
			foreach ( $brands as $brand ) {
				printf( '<li><a class="lc-brands__link" href="%s"%s>%s</a></li>', esc_url( (string) get_term_link( $brand ) ), $copy ? ' tabindex="-1"' : '', $this->brand_face( $brand, $s ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- brand_face escapes.
			}
			echo '</ul>';
		}
		echo '</div>';
	}

	private function render_cards( array $brands, array $s ): void {
		$track_id = 'lc-track-' . $this->get_id();
		echo '<div class="lc-brands__body"' . $this->carousel_attr( $s ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
		$anchors = 'grid' === $s['layout'] && 'yes' === ( $s['show_az'] ?? '' ) ? $this->render_az( $brands, $s ) : array();
		echo $this->track_open( $s, $track_id, $s['heading_title'] ?: __( 'Бренды', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
		foreach ( $brands as $brand ) {
			$anchor = $anchors[ $brand->term_id ] ?? '';
			printf( '<li class="lc-track__item"%2$s><a class="lc-brands__link lc-brands__card" href="%1$s">', esc_url( (string) get_term_link( $brand ) ), $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
			echo $this->brand_face( $brand, $s ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapes inside.
			$desc = 'yes' === $s['show_desc'] ? $this->card_text( $brand ) : '';
			if ( '' !== $desc ) {
				echo '<span class="lc-brands__desc">' . esc_html( $desc ) . '</span>';
			}
			if ( 'yes' === $s['show_count'] ) {
				echo '<small class="lc-brands__cnt">' . esc_html( Term_Query::count_label( Term_Query::count( $brand ) ) ) . ' →</small>';
			}
			echo '</a></li>';
		}
		echo '</ul>';
		$this->render_track_nav( $s, $track_id );
		echo '</div>';
	}

	/** Card line: the brand tagline, else the start of its description. */
	private function card_text( \WP_Term $brand ): string {
		$tagline = Brand_Profile::tagline( $brand );
		return '' !== $tagline ? $tagline : wp_trim_words( wp_strip_all_tags( $brand->description ), 12 );
	}

	/**
	 * A–Z index: one link per first letter, pointing at the first brand with that letter.
	 *
	 * @return array<int,string> term_id => anchor id of the brands that start a letter.
	 */
	private function render_az( array $brands, array $s ): array {
		$letters = array();
		foreach ( $brands as $brand ) {
			$letter = mb_strtoupper( mb_substr( trim( $brand->name ), 0, 1 ) );
			if ( '' !== $letter && ! isset( $letters[ $letter ] ) ) {
				$letters[ $letter ] = $brand->term_id;
			}
		}
		uksort( $letters, 'strnatcasecmp' );
		$anchors = array();
		echo '<nav class="lc-brands__az" aria-label="' . esc_attr( $s['az_label'] ?? '' ) . '">';
		foreach ( $letters as $letter => $term_id ) {
			$anchors[ $term_id ] = 'lc-az-' . $this->get_id() . '-' . count( $anchors );
			printf( '<a href="#%1$s">%2$s</a>', esc_attr( $anchors[ $term_id ] ), esc_html( (string) $letter ) );
		}
		echo '</nav>';
		return $anchors;
	}

	/** Logo and/or name. Without a logo the name is always shown, so a link never ends up empty. */
	private function brand_face( \WP_Term $brand, array $s ): string {
		$logo_id   = 'yes' === $s['show_logo'] ? Term_Query::image_id( $brand ) : 0;
		$show_name = ! $logo_id || 'yes' === $s['show_name'];
		$logo      = $logo_id ? wp_get_attachment_image( $logo_id, 'medium', false, array( 'class' => 'lc-brands__logo', 'alt' => $show_name ? '' : $brand->name, 'loading' => 'lazy' ) ) : '';
		$name      = $show_name || ! $logo ? '<span class="lc-brands__name">' . esc_html( $brand->name ) . '</span>' : '';
		return $logo . $name;
	}
}
