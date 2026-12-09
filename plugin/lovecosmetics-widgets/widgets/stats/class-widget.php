<?php
/**
 * LC Цифры: a row of big numbers with captions ("30k+ покупателей") in white cards.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Stats extends Widget_Base {

	protected function slug(): string {
		return 'stats';
	}

	public function get_title() {
		return esc_html__( 'LC Цифры', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-counter';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'цифры', 'статистика', 'о нас', 'stats', 'numbers' ) );
	}

	protected function register_controls() {
		$this->add_heading_controls();

		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Цифры', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		$r->add_control( 'value', array( 'label' => esc_html__( 'Число', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT ) );
		$r->add_control( 'label', array( 'label' => esc_html__( 'Подпись', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Цифры', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ value }}} {{{ label }}}',
				'default'     => array(
					array( 'value' => '30k+', 'label' => 'покупателей' ),
					array( 'value' => '12', 'label' => 'корейских брендов' ),
					array( 'value' => '400+', 'label' => 'средств в каталоге' ),
					array( 'value' => '4.9', 'label' => 'средняя оценка' ),
				),
			)
		);
		$this->add_responsive_control( 'columns', array( 'label' => esc_html__( 'Колонок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 6, 'default' => 4, 'tablet_default' => 2, 'mobile_default' => 2, 'selectors' => array( '{{WRAPPER}} .lc-stats__list' => '--lc-cols: {{VALUE}};' ) ) );
		$this->end_controls_section();

		$this->add_heading_style_controls();
		$this->start_controls_section( 'style_items', array( 'label' => esc_html__( 'Карточки', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'card_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-stats__item' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'card_padding', array( 'label' => esc_html__( 'Отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-stats__item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_control( 'value_color', array( 'label' => esc_html__( 'Цвет числа', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-stats__value' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'value_typo', 'label' => esc_html__( 'Число', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-stats__value' ) );
		$this->add_control( 'label_color', array( 'label' => esc_html__( 'Цвет подписи', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-stats__label' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'label_typo', 'label' => esc_html__( 'Подпись', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-stats__label' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = array_filter( (array) $s['items'], static fn( $i ) => '' !== trim( ( $i['value'] ?? '' ) . ( $i['label'] ?? '' ) ) );

		if ( ! $items ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Цифры: добавьте цифры.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		echo '<div class="lc lc-stats">';
		$this->render_heading();
		echo '<ul class="lc-stats__list">';
		foreach ( $items as $item ) {
			printf(
				'<li class="lc-stats__item elementor-repeater-item-%1$s"><b class="lc-stats__value">%2$s</b><span class="lc-stats__label">%3$s</span></li>',
				esc_attr( $item['_id'] ?? '' ),
				esc_html( $item['value'] ),
				esc_html( $item['label'] )
			);
		}
		echo '</ul></div>';
	}
}
