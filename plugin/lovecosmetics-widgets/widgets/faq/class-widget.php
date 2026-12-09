<?php
/**
 * LC Вопросы и ответы: FAQ accordion (native <details>) grouped into sections, with a sticky
 * side nav of the groups and optional schema.org FAQPage markup. Groups come from the
 * "Раздел" field of a flat repeater (Elementor Free has no nested repeaters).
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Content\Faq_Data;

defined( 'ABSPATH' ) || exit;

class Faq extends Widget_Base {

	protected function slug(): string {
		return 'faq';
	}

	public function get_title() {
		return esc_html__( 'LC Вопросы и ответы', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-accordion';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'faq', 'вопросы', 'ответы', 'аккордеон', 'accordion' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Вопросы', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		$r->add_control( 'group', array( 'label' => esc_html__( 'Раздел', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — тот же раздел, что у вопроса выше.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'question', array( 'label' => esc_html__( 'Вопрос', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'answer', array( 'label' => esc_html__( 'Ответ', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::WYSIWYG ) );
		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Вопросы', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ group ? group + " · " : "" }}}{{{ question }}}',
				'default'     => array(
					array( 'group' => 'Заказ', 'question' => 'Как оформить заказ?', 'answer' => 'Добавьте товары в корзину и нажмите «Оформить заказ». Регистрация не обязательна — можно оформить как гость.' ),
					array( 'group' => '', 'question' => 'Можно ли изменить заказ?', 'answer' => 'Да, пока заказ в статусе «Принят». Напишите нам в Telegram или позвоните.' ),
				),
			)
		);
		$this->add_control( 'show_nav', array( 'label' => esc_html__( 'Меню разделов сбоку', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ) );
		$this->add_control( 'nav_label', array( 'label' => esc_html__( 'Подпись меню для экранных дикторов', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Разделы FAQ', 'lovecosmetics-widgets' ), 'condition' => array( 'show_nav' => 'yes' ) ) );
		$this->add_control( 'group_tag', array( 'label' => esc_html__( 'Тег названий разделов', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'p' => 'p' ) ) );
		$this->add_control( 'open_first', array( 'label' => esc_html__( 'Первый вопрос открыт', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ) );
		$this->add_control( 'schema', array( 'label' => esc_html__( 'Разметка FAQPage для поисковиков', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Выключите, если на странице уже есть другая разметка FAQ.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();

		$this->register_style_controls();
	}

	private function register_style_controls(): void {
		$this->start_controls_section( 'style_nav', array( 'label' => esc_html__( 'Меню разделов', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'show_nav' => 'yes' ) ) );
		$this->add_responsive_control( 'nav_width', array( 'label' => esc_html__( 'Ширина', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 160, 'max' => 420 ) ), 'selectors' => array( '{{WRAPPER}} .lc-faq' => '--lc-faq-nav: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'nav_top', array( 'label' => esc_html__( 'Отступ сверху при прокрутке', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 200 ) ), 'selectors' => array( '{{WRAPPER}} .lc-faq' => '--lc-faq-top: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'nav_typo', 'selector' => '{{WRAPPER}} .lc-faq__nav a' ) );
		$this->add_control( 'nav_bg', array( 'label' => esc_html__( 'Фон пункта', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-faq__nav a' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'nav_color', array( 'label' => esc_html__( 'Цвет пункта', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-faq__nav a' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'nav_bg_hover', array( 'label' => esc_html__( 'Фон при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-faq__nav a:is(:hover,:focus-visible)' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'nav_color_hover', array( 'label' => esc_html__( 'Цвет при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-faq__nav a:is(:hover,:focus-visible)' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_acc', array( 'label' => esc_html__( 'Вопросы и ответы', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'group_color', array( 'label' => esc_html__( 'Цвет названия раздела', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-faq__group' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'group_typo', 'label' => esc_html__( 'Раздел', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-faq__group' ) );
		$this->add_control( 'q_color', array( 'label' => esc_html__( 'Цвет вопроса', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-faq__q' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'q_color_hover', array( 'label' => esc_html__( 'Цвет вопроса при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-faq__q:is(:hover,:focus-visible)' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'q_typo', 'label' => esc_html__( 'Вопрос', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-faq__q' ) );
		$this->add_control( 'a_color', array( 'label' => esc_html__( 'Цвет ответа', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-faq__a' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'a_typo', 'label' => esc_html__( 'Ответ', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-faq__a' ) );
		$this->add_control( 'line_color', array( 'label' => esc_html__( 'Цвет разделителей', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-faq__item' => 'border-color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$groups = Faq_Data::groups( (array) $s['items'] );

		if ( ! $groups ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Вопросы и ответы: добавьте вопросы.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$titled = array_filter( $groups, static fn( $g ) => '' !== $g['title'] );
		$nav    = 'yes' === $s['show_nav'] && count( $titled ) > 1;
		$tag    = in_array( $s['group_tag'], array( 'h2', 'h3', 'p' ), true ) ? $s['group_tag'] : 'h2';

		printf( '<div class="lc lc-faq%s">', $nav ? ' lc-faq--nav' : '' );
		if ( $nav ) {
			printf( '<nav class="lc-faq__nav" aria-label="%s">', esc_attr( $s['nav_label'] ) );
			foreach ( $titled as $i => $group ) {
				printf( '<a href="#%1$s">%2$s</a>', esc_attr( $this->anchor( (int) $i ) ), esc_html( $group['title'] ) );
			}
			echo '</nav>';
		}
		echo '<div class="lc-faq__body">';
		$first = 'yes' === $s['open_first'];
		foreach ( $groups as $i => $group ) {
			if ( '' !== $group['title'] ) {
				printf( '<%1$s class="lc-faq__group" id="%2$s">%3$s</%1$s>', tag_escape( $tag ), esc_attr( $this->anchor( (int) $i ) ), esc_html( $group['title'] ) );
			}
			echo '<div class="lc-faq__list">';
			foreach ( $group['items'] as $item ) {
				printf(
					'<details class="lc-faq__item elementor-repeater-item-%1$s"%2$s><summary class="lc-faq__q"><span class="lc-faq__q-text">%3$s</span><span class="lc-faq__ico" aria-hidden="true"></span></summary><div class="lc-faq__a">%4$s</div></details>',
					esc_attr( $item['_id'] ?? '' ),
					$first ? ' open' : '',
					esc_html( $item['question'] ),
					wp_kses_post( wpautop( (string) $item['answer'] ) )
				);
				$first = false;
			}
			echo '</div>';
		}
		echo '</div>';
		if ( 'yes' === $s['schema'] ) {
			$json = Faq_Data::json_ld( $groups );
			if ( '' !== $json ) {
				echo '<script type="application/ld+json">' . $json . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with tags and ampersands hex-escaped.
			}
		}
		echo '</div>';
	}

	private function anchor( int $index ): string {
		return 'lc-faq-' . $this->get_id() . '-' . $index;
	}
}
