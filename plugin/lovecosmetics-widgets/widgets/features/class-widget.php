<?php
/**
 * LC Features — one widget for "icon/illustration + title + text" blocks:
 * ingredients (intro column + cards), store benefits strip, plain cards, numbered skincare steps
 * (cards in a row, or a vertical step-by-step instruction; no HowTo markup — Google no longer shows it).
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Link_Target;

defined( 'ABSPATH' ) || exit;

class Features extends Widget_Base {

	private const LAYOUTS = array( 'intro', 'strip', 'cards', 'steps', 'steps-list' );

	/** Layouts rendered as an ordered list. */
	private const ORDERED = array( 'steps', 'steps-list' );

	protected function slug(): string {
		return 'features';
	}

	public function get_title() {
		return esc_html__( 'LC Карточки: ингредиенты, преимущества, шаги', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-info-box';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'преимущества', 'ингредиенты', 'шаги', 'тип кожи', 'features', 'benefits', 'icon' ) );
	}

	protected function register_controls() {
		$this->add_heading_controls();
		$this->register_layout_controls();
		$this->register_intro_controls();
		$this->register_items_controls();

		$this->add_heading_style_controls();
		$this->register_card_style_controls();
		$this->register_intro_style_controls();
		$this->add_button_style_controls( 'intro_btn', '{{WRAPPER}} .lc-feat__intro .lc-btn', esc_html__( 'Кнопка вступления', 'lovecosmetics-widgets' ) );
	}

	/* ── Content ────────────────────────────────────────────────────── */

	private function register_layout_controls(): void {
		$this->start_controls_section( 'section_layout', array( 'label' => esc_html__( 'Вид', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => esc_html__( 'Вид', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'intro',
				'options' => array(
					'intro' => esc_html__( 'Вступление + карточки (ингредиенты)', 'lovecosmetics-widgets' ),
					'strip' => esc_html__( 'Полоса преимуществ (иконка слева)', 'lovecosmetics-widgets' ),
					'cards' => esc_html__( 'Карточки по центру', 'lovecosmetics-widgets' ),
					'steps' => esc_html__( 'Шаги с номерами', 'lovecosmetics-widgets' ),
					'steps-list' => esc_html__( 'Пошаговая инструкция (шаги списком)', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_responsive_control( 'columns', array( 'label' => esc_html__( 'Колонок с карточками', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — как в макете для выбранного вида.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 6, 'selectors' => array( '{{WRAPPER}} .lc-feat__list' => '--lc-cols: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'gap', array( 'label' => esc_html__( 'Расстояние', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-feat' => '--lc-feat-gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'item_tag', array( 'label' => esc_html__( 'Тег заголовков карточек', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h3', 'options' => array( 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p' ) ) );
		$this->end_controls_section();
	}

	private function register_intro_controls(): void {
		$this->start_controls_section( 'section_intro', array( 'label' => esc_html__( 'Вступление', 'lovecosmetics-widgets' ), 'condition' => array( 'layout' => 'intro' ) ) );
		$this->add_control( 'intro_title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Слово в [квадратных скобках] выделяется подчёркиванием, как в макете.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => 'Честные [ингредиенты] из Кореи' ) );
		$this->add_control( 'intro_tag', array( 'label' => esc_html__( 'HTML-тег', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'p' => 'p' ) ) );
		$this->add_control( 'intro_text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 4, 'default' => 'Персик, рис, керамиды и PDRN — каждый компонент работает на здоровье кожи. Мы рассказываем, что внутри, без сложных слов.' ) );
		$this->add_control( 'intro_btn_text', array( 'label' => esc_html__( 'Кнопка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Все ингредиенты' ) );
		$this->add_control( 'intro_btn_style', array( 'label' => esc_html__( 'Вид кнопки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'outline', 'options' => $this->button_variants() ) );
		Link_Target::add_controls( $this, 'intro_', array(), esc_html__( 'Кнопка ведёт', 'lovecosmetics-widgets' ) );
		$this->end_controls_section();
	}

	private function register_items_controls(): void {
		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Карточки', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		$r->add_control( 'media', array( 'label' => esc_html__( 'Картинка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'icon', 'options' => array( 'icon' => esc_html__( 'Иконка / иллюстрация', 'lovecosmetics-widgets' ), 'image' => esc_html__( 'Изображение', 'lovecosmetics-widgets' ), 'none' => esc_html__( 'Нет', 'lovecosmetics-widgets' ) ) ) );
		$r->add_control( 'icon', array( 'label' => esc_html__( 'Иконка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'leaf', 'options' => Icons::options( true ), 'condition' => array( 'media' => 'icon' ) ) );
		$r->add_control( 'image', array( 'label' => esc_html__( 'Изображение', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ), 'condition' => array( 'media' => 'image' ) ) );
		$r->add_control( 'title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2 ) );
		Link_Target::add_controls( $r );
		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Карточки', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array( 'icon' => 'peach', 'title' => 'Персик', 'text' => 'Ниацин и экстракт персика выравнивают тон и дарят мягкое сияние' ),
					array( 'icon' => 'rice', 'title' => 'Рис', 'text' => 'Ферментированный рис и керамиды укрепляют защитный барьер' ),
				),
			)
		);
		$this->end_controls_section();
	}

	/* ── Style ──────────────────────────────────────────────────────── */

	private function register_card_style_controls(): void {
		$this->start_controls_section( 'style_card', array( 'label' => esc_html__( 'Карточка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'card_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-feat__card' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'card_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-feat__card' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'card_padding', array( 'label' => esc_html__( 'Отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-feat__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'icon_size', array( 'label' => esc_html__( 'Размер иконки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 16, 'max' => 260 ) ), 'selectors' => array( '{{WRAPPER}} .lc-feat__media' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'icon_color', array( 'label' => esc_html__( 'Цвет иконки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-feat__media' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'title_color', array( 'label' => esc_html__( 'Заголовок: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-feat__title' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => esc_html__( 'Заголовок: шрифт', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-feat__title' ) );
		$this->add_control( 'text_color', array( 'label' => esc_html__( 'Текст: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-feat__text' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'text_typo', 'label' => esc_html__( 'Текст: шрифт', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-feat__text' ) );
		$this->end_controls_section();
	}

	private function register_intro_style_controls(): void {
		$this->start_controls_section( 'style_intro', array( 'label' => esc_html__( 'Вступление', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'layout' => 'intro' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'intro_title_typo', 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-feat__intro-title' ) );
		$this->add_control( 'intro_title_color', array( 'label' => esc_html__( 'Цвет заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-feat__intro-title' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'hl_color', array( 'label' => esc_html__( 'Цвет выделения', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-hl' => '--lc-hl: {{VALUE}};' ) ) );
		$this->add_control( 'intro_text_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-feat__intro-text' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s      = $this->get_settings_for_display();
		$layout = in_array( $s['layout'], self::LAYOUTS, true ) ? $s['layout'] : 'intro';
		$items  = array_values( array_filter( (array) $s['items'], static fn( $i ) => '' !== trim( $i['title'] . $i['text'] ) ) );

		if ( ! $items && 'intro' !== $layout ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Карточки: добавьте карточки.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$wrapper = 'yes' === $s['show_heading'] && '' !== trim( (string) $s['heading_title'] ) || 'intro' === $layout ? 'section' : 'div';

		printf( '<%1$s class="lc lc-feat lc-feat--%2$s">', esc_attr( $wrapper ), esc_attr( $layout ) );
		$this->render_heading();
		echo '<div class="lc-feat__body">';
		if ( 'intro' === $layout ) {
			$this->render_intro( $s );
		}
		if ( $items ) {
			$list = in_array( $layout, self::ORDERED, true ) ? 'ol' : 'ul';
			echo '<' . $list . ' class="lc-feat__list">'; // phpcs:ignore WordPress.Security.EscapeOutput -- literal tag.
			foreach ( $items as $index => $item ) {
				$this->render_item( $item, (int) $index, $s );
			}
			echo '</' . $list . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- literal tag.
		}
		echo '</div>';
		printf( '</%s>', esc_attr( $wrapper ) );
	}

	private function render_intro( array $s ): void {
		$tag   = in_array( $s['intro_tag'], array( 'h2', 'h3', 'p' ), true ) ? $s['intro_tag'] : 'h2';
		$title = preg_replace( '/\[(.+?)\]/u', '<span class="lc-hl">$1</span>', esc_html( (string) $s['intro_title'] ) );
		echo '<div class="lc-feat__intro">';
		if ( '' !== trim( (string) $s['intro_title'] ) ) {
			printf( '<%1$s class="lc-h2 lc-feat__intro-title">%2$s</%1$s>', tag_escape( $tag ), $title ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped before markup is added.
		}
		if ( '' !== trim( (string) $s['intro_text'] ) ) {
			echo '<p class="lc-feat__intro-text">' . esc_html( $s['intro_text'] ) . '</p>';
		}
		$link = Link_Target::resolve( $s, 'intro_' );
		if ( '' !== trim( (string) $s['intro_btn_text'] ) && ! empty( $link['url'] ) ) {
			$variant = array_key_exists( $s['intro_btn_style'], $this->button_variants() ) ? $s['intro_btn_style'] : 'outline';
			$this->add_link_attributes( 'intro_btn', $link );
			$this->add_render_attribute( 'intro_btn', 'class', 'lc-btn lc-btn--' . $variant );
			printf( '<a %1$s>%2$s</a>', $this->get_render_attribute_string( 'intro_btn' ), esc_html( $s['intro_btn_text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor escapes.
		}
		echo '</div>';
	}

	private function render_item( array $item, int $index, array $s ): void {
		$link = Link_Target::resolve( $item );
		$tag  = in_array( $s['item_tag'], array( 'h3', 'h4', 'p' ), true ) ? $s['item_tag'] : 'h3';

		echo '<li class="lc-feat__item elementor-repeater-item-' . esc_attr( $item['_id'] ) . '">';
		if ( empty( $link['url'] ) ) {
			echo '<div class="lc-feat__card">';
		} else {
			$key = 'feat_' . $index;
			$this->add_link_attributes( $key, $link );
			$this->add_render_attribute( $key, 'class', 'lc-feat__card lc-feat__card--link' );
			echo '<a ' . $this->get_render_attribute_string( $key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor escapes.
		}
		echo $this->media( $item ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG or core image markup.
		echo '<div class="lc-feat__txt">';
		if ( '' !== trim( (string) $item['title'] ) ) {
			printf( '<%1$s class="lc-feat__title">%2$s</%1$s>', tag_escape( $tag ), esc_html( $item['title'] ) );
		}
		if ( '' !== trim( (string) $item['text'] ) ) {
			echo '<span class="lc-feat__text">' . esc_html( $item['text'] ) . '</span>';
		}
		echo '</div>';
		echo empty( $link['url'] ) ? '</div>' : '</a>';
		echo '</li>';
	}

	private function media( array $item ): string {
		$renderers = array(
			'icon'  => static fn() => Icons::svg( (string) $item['icon'], 'lc-feat__media lc-feat__media--icon' ),
			'image' => static fn() => ! empty( $item['image']['id'] ) ? wp_get_attachment_image( (int) $item['image']['id'], 'medium', false, array( 'class' => 'lc-feat__media lc-feat__media--img', 'alt' => '', 'loading' => 'lazy' ) ) : '',
		);
		return isset( $renderers[ $item['media'] ] ) ? $renderers[ $item['media'] ]() : '';
	}
}
