<?php
/**
 * Shared "grid or carousel" layout for list widgets (products, categories, brands, promos):
 * the same controls, nav markup and data attributes everywhere, driven by assets/js/carousel.js.
 */

namespace LoveCosmetics\Widgets\Components;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

trait Track_Layout {

	/**
	 * @param array $d Defaults: layout, layouts (extra options), cols [desktop, tablet, mobile], label.
	 */
	protected function add_track_layout_controls( array $d = array() ): void {
		$layouts = array_merge(
			array(
				'grid'     => esc_html__( 'Сетка', 'lovecosmetics-widgets' ),
				'carousel' => esc_html__( 'Карусель', 'lovecosmetics-widgets' ),
			),
			$d['layouts'] ?? array()
		);
		$cols = $d['cols'] ?? array( 4, 3, 1.4 );

		$this->start_controls_section( 'section_layout', array( 'label' => esc_html__( 'Отображение', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'layout', array( 'label' => esc_html__( 'Вид', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => $d['layout'] ?? 'carousel', 'options' => $layouts ) );
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => esc_html__( 'Колонок / видимых слайдов', 'lovecosmetics-widgets' ),
				'description'    => esc_html__( 'Для карусели можно дробное число, например 1.4 — виден край следующего элемента.', 'lovecosmetics-widgets' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 10,
				'step'           => 0.1,
				'default'        => $cols[0],
				'tablet_default' => $cols[1],
				'mobile_default' => $cols[2],
				'selectors'      => array( '{{WRAPPER}} .lc-track' => '--lc-cols: {{VALUE}};' ),
				'condition'      => array( 'layout' => array( 'grid', 'carousel' ) ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => esc_html__( 'Расстояние между элементами', 'lovecosmetics-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .lc-track' => '--lc-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'scroll_mobile',
			array(
				'label'       => esc_html__( 'Сетка листается на планшете и телефоне', 'lovecosmetics-widgets' ),
				'description' => esc_html__( 'На узких экранах сетка превращается в горизонтальную ленту с колонками планшета/телефона.', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => $d['scroll_mobile'] ?? '',
				'condition'   => array( 'layout' => 'grid' ),
			)
		);
		$carousel = array( 'layout' => 'carousel' );
		$this->add_control( 'arrows', array( 'label' => esc_html__( 'Стрелки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before', 'condition' => $carousel ) );
		$this->add_control( 'pagination', array( 'label' => esc_html__( 'Пагинация', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => $d['pagination'] ?? 'progress', 'options' => array( 'none' => esc_html__( 'Нет', 'lovecosmetics-widgets' ), 'progress' => esc_html__( 'Полоса прогресса', 'lovecosmetics-widgets' ), 'dots' => esc_html__( 'Точки', 'lovecosmetics-widgets' ) ), 'condition' => $carousel ) );
		$this->add_control(
			'nav_position',
			array(
				'label'     => esc_html__( 'Стрелки', 'lovecosmetics-widgets' ),
				'description' => esc_html__( 'Пагинация всегда под лентой.', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'bottom',
				'options'   => array(
					'bottom' => esc_html__( 'Под лентой', 'lovecosmetics-widgets' ),
					'top'    => esc_html__( 'Над лентой', 'lovecosmetics-widgets' ),
				),
				'condition' => array( 'layout' => 'carousel', 'arrows' => 'yes' ),
			)
		);
		$this->add_control( 'autoplay', array( 'label' => esc_html__( 'Автопрокрутка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'condition' => $carousel ) );
		$this->add_control( 'autoplay_speed', array( 'label' => esc_html__( 'Интервал, мс', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 1500, 'step' => 500, 'default' => 5000, 'condition' => array( 'layout' => 'carousel', 'autoplay' => 'yes' ) ) );
		$this->add_control( 'loop', array( 'label' => esc_html__( 'Зацикливание', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'condition' => $carousel ) );
		$this->end_controls_section();
	}

	protected function add_track_nav_style_controls(): void {
		$this->start_controls_section( 'style_nav', array( 'label' => esc_html__( 'Навигация карусели', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'layout' => 'carousel' ) ) );
		$this->add_control( 'arrow_color', array( 'label' => esc_html__( 'Стрелки: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-arrows button' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'arrow_border', array( 'label' => esc_html__( 'Стрелки: граница', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-arrows button' => 'border-color: {{VALUE}};' ) ) );
		$this->add_control( 'arrow_hover_bg', array( 'label' => esc_html__( 'Стрелки: фон при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-arrows button:hover:not(:disabled), {{WRAPPER}} .lc-arrows button:focus-visible' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'arrow_size', array( 'label' => esc_html__( 'Стрелки: размер', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 32, 'max' => 72 ) ), 'selectors' => array( '{{WRAPPER}} .lc-arrows button' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'progress_track', array( 'label' => esc_html__( 'Пагинация: фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-progress, {{WRAPPER}} .lc-dots button' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'progress_bar', array( 'label' => esc_html__( 'Пагинация: активный', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-progress i, {{WRAPPER}} .lc-dots button[aria-current="true"]' => 'background-color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	protected function is_carousel( array $s ): bool {
		return 'carousel' === ( $s['layout'] ?? '' );
	}

	/** data-lc-carousel attribute (leading space) or empty string for non-carousel layouts. */
	protected function carousel_attr( array $s ): string {
		if ( ! $this->is_carousel( $s ) ) {
			return '';
		}
		$opts = array(
			'autoplay' => 'yes' === ( $s['autoplay'] ?? '' ) ? max( 1500, (int) $s['autoplay_speed'] ) : 0,
			'loop'     => 'yes' === ( $s['loop'] ?? '' ),
		);
		return ' data-lc-carousel="' . esc_attr( wp_json_encode( $opts ) ) . '"';
	}

	/** Opening <ul> of the track with the right modifier and a11y attributes. */
	protected function track_open( array $s, string $track_id, string $label, string $extra_class = '' ): string {
		$carousel = $this->is_carousel( $s );
		$classes  = 'lc-track lc-track--' . ( $carousel ? 'carousel' : 'grid' );
		if ( ! $carousel && 'yes' === ( $s['scroll_mobile'] ?? '' ) ) {
			$classes .= ' lc-track--scroll-mobile';
		}
		$nav = $carousel && $this->nav_on_top( $s ) ? '<div class="lc-nav lc-nav--top">' . $this->arrows_html( $track_id ) . '</div>' : '';
		return $nav . sprintf(
			'<ul class="%1$s" id="%2$s"%3$s>',
			esc_attr( trim( $classes . ' ' . $extra_class ) ),
			esc_attr( $track_id ),
			$carousel ? ' tabindex="0" aria-label="' . esc_attr( $label ) . '"' : ''
		);
	}

	/** Arrows above the track: printed by track_open() so they come first in the markup and the tab order. */
	protected function nav_on_top( array $s ): bool {
		return 'yes' === ( $s['arrows'] ?? '' ) && 'top' === ( $s['nav_position'] ?? 'bottom' );
	}

	/** Under the track (call after the closing </ul>): pagination, plus the arrows unless they are above. */
	protected function render_track_nav( array $s, string $track_id ): void {
		if ( ! $this->is_carousel( $s ) ) {
			return;
		}
		$pagination = array(
			'progress' => '<div class="lc-progress" aria-hidden="true"><i></i></div>',
			'dots'     => '<div class="lc-dots"></div>',
		);
		$html       = ( $pagination[ $s['pagination'] ?? '' ] ?? '' )
			. ( 'yes' === ( $s['arrows'] ?? '' ) && ! $this->nav_on_top( $s ) ? $this->arrows_html( $track_id ) : '' );
		if ( '' !== $html ) {
			echo '<div class="lc-nav">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup and escaped arrows.
		}
	}

	private function arrows_html( string $track_id ): string {
		return sprintf(
			'<div class="lc-arrows"><button type="button" data-lc-prev aria-controls="%1$s" aria-label="%2$s">%3$s</button><button type="button" data-lc-next aria-controls="%1$s" aria-label="%4$s">%5$s</button></div>',
			esc_attr( $track_id ),
			esc_attr__( 'Назад', 'lovecosmetics-widgets' ),
			Icons::svg( 'arrow-l' ),
			esc_attr__( 'Вперёд', 'lovecosmetics-widgets' ),
			Icons::svg( 'arrow' )
		);
	}
}
