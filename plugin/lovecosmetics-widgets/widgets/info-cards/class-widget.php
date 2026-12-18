<?php
/**
 * LC Карточки с иконкой: icon + title + text + an accent note line (price, term),
 * e.g. delivery methods. White cards in 2–4 columns.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Icons;

defined( 'ABSPATH' ) || exit;

class Info_Cards extends Widget_Base {

	protected function slug(): string {
		return 'info-cards';
	}

	public function get_title() {
		return esc_html__( 'LC Карточки с иконкой', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-icon-box';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'доставка', 'карточки', 'иконка', 'delivery', 'cards', 'icon' ) );
	}

	protected function register_controls() {
		$this->add_heading_controls();

		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Карточки', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		$r->add_control( 'icon', array( 'label' => esc_html__( 'Иконка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'truck', 'options' => array( '' => esc_html__( 'Нет', 'lovecosmetics-widgets' ) ) + Icons::options() ) );
		$r->add_control( 'title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ) );
		$r->add_control( 'note', array( 'label' => esc_html__( 'Акцентная строка (цена, срок)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Карточки', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array( 'icon' => 'truck', 'title' => 'Курьер по Гродно', 'text' => 'На следующий день, интервал 10:00–22:00. Звоним за час.', 'note' => '7 Br · бесплатно от 100 Br' ),
					array( 'icon' => 'box', 'title' => 'По Беларуси', 'text' => 'Европочта до отделения — 6.34 Br, Белпочта (отправка после оплаты через ЕРИП) — 7 Br, бесплатно от 100 Br.', 'note' => 'Курьер Европочты до двери — 12.94 Br при любой сумме' ),
					array( 'icon' => 'pin', 'title' => 'Самовывоз', 'text' => 'Найдуса, 1, пом. 208, Гродно — в день заказа после 16:00.', 'note' => 'Бесплатно' ),
				),
			)
		);
		$this->add_responsive_control( 'columns', array( 'label' => esc_html__( 'Колонок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 4, 'default' => 3, 'mobile_default' => 1, 'selectors' => array( '{{WRAPPER}} .lc-icards__list' => '--lc-cols: {{VALUE}};' ) ) );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег заголовков', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p' ) ) );
		$this->end_controls_section();

		$this->add_heading_style_controls();
		$this->start_controls_section( 'style_card', array( 'label' => esc_html__( 'Карточка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'card_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-icards__card' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'card_padding', array( 'label' => esc_html__( 'Отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-icards__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_control( 'icon_color', array( 'label' => esc_html__( 'Цвет иконки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-icards__ico' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'icon_size', array( 'label' => esc_html__( 'Размер иконки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 16, 'max' => 120 ) ), 'selectors' => array( '{{WRAPPER}} .lc-icards__ico' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'title_color', array( 'label' => esc_html__( 'Цвет заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-icards__title' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-icards__title' ) );
		$this->add_control( 'text_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-icards__text' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'text_typo', 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-icards__text' ) );
		$this->add_control( 'note_color', array( 'label' => esc_html__( 'Цвет акцентной строки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-icards__note' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'note_typo', 'label' => esc_html__( 'Акцентная строка', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-icards__note' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = array_filter( (array) $s['items'], static fn( $i ) => '' !== trim( ( $i['title'] ?? '' ) . ( $i['text'] ?? '' ) . ( $i['note'] ?? '' ) ) );

		if ( ! $items ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Карточки с иконкой: добавьте карточки.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$tag = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'p' ), true ) ? $s['title_tag'] : 'h3';

		echo '<div class="lc lc-icards">';
		$this->render_heading();
		echo '<ul class="lc-icards__list">';
		foreach ( $items as $item ) {
			echo '<li class="lc-icards__card elementor-repeater-item-' . esc_attr( $item['_id'] ?? '' ) . '">';
			echo Icons::svg( (string) $item['icon'], 'lc-icards__ico' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
			if ( '' !== trim( (string) $item['title'] ) ) {
				printf( '<%1$s class="lc-icards__title">%2$s</%1$s>', tag_escape( $tag ), esc_html( $item['title'] ) );
			}
			if ( '' !== trim( (string) $item['text'] ) ) {
				echo '<p class="lc-icards__text">' . esc_html( $item['text'] ) . '</p>';
			}
			if ( '' !== trim( (string) $item['note'] ) ) {
				echo '<p class="lc-icards__note">' . esc_html( $item['note'] ) . '</p>';
			}
			echo '</li>';
		}
		echo '</ul></div>';
	}
}
