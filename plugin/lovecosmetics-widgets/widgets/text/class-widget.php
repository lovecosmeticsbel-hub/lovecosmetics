<?php
/**
 * LC Текстовый блок: an article-style text (SEO text under a category, delivery terms,
 * "about us" paragraphs) in the design's prose style. The text is typed in the widget or
 * taken from the description of a category or brand.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Term_Context;

defined( 'ABSPATH' ) || exit;

class Text extends Widget_Base {

	protected function slug(): string {
		return 'text';
	}

	public function get_title() {
		return esc_html__( 'LC Текстовый блок', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-text';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'текст', 'seo', 'описание', 'статья', 'text', 'prose' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => esc_html__( 'Текст берётся', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'manual',
				'options' => array(
					'manual' => esc_html__( 'Из поля ниже', 'lovecosmetics-widgets' ),
					'term'   => esc_html__( 'Из описания категории или бренда', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => '' ) );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'p' => 'p' ) ) );
		$this->add_control( 'content', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::WYSIWYG, 'default' => '', 'condition' => array( 'source' => 'manual' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_term', array( 'label' => esc_html__( 'Категория или бренд', 'lovecosmetics-widgets' ), 'condition' => array( 'source' => 'term' ) ) );
		Term_Context::add_controls( $this );
		$this->end_controls_section();

		$this->start_controls_section( 'style_text', array( 'label' => esc_html__( 'Оформление', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'max_width', array( 'label' => esc_html__( 'Ширина текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px', '%' ), 'range' => array( 'px' => array( 'min' => 320, 'max' => 1400 ) ), 'selectors' => array( '{{WRAPPER}} .lc-prose' => 'max-width: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'title_color', array( 'label' => esc_html__( 'Цвет заголовков', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-prose :is(h2,h3,.lc-prose__title)' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-prose__title' ) );
		$this->add_control( 'text_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-prose' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'text_typo', 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-prose' ) );
		$this->add_control( 'link_color', array( 'label' => esc_html__( 'Цвет ссылок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-prose a' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$term = 'term' === $s['source'] ? Term_Context::resolve( $s ) : null;
		$body = 'term' === $s['source'] ? ( $term ? wpautop( $term->description ) : '' ) : (string) $s['content'];

		if ( '' === trim( wp_strip_all_tags( $body ) ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Текстовый блок: текста нет. Введите его или заполните описание категории / бренда в WooCommerce.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$tag = in_array( $s['title_tag'], array( 'h2', 'h3', 'p' ), true ) ? $s['title_tag'] : 'h2';
		echo '<section class="lc lc-prose">';
		if ( '' !== trim( (string) $s['title'] ) ) {
			printf( '<%1$s class="lc-prose__title">%2$s</%1$s>', tag_escape( $tag ), esc_html( $s['title'] ) );
		}
		echo wp_kses_post( $body );
		echo '</section>';
	}
}
