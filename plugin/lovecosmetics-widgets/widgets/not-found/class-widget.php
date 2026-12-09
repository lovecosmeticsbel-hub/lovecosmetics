<?php
/**
 * LC Страница 404: big number, title, text and a product search form in a coloured block,
 * plus a side tile with a product image that leads to the catalog (or any link).
 * Shown for missing URLs by the Not_Found module when its page is chosen.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Utils;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Catalog\Search_Target;
use LoveCosmetics\Widgets\Components\Link_Target;

defined( 'ABSPATH' ) || exit;

class Not_Found extends Widget_Base {

	private const TAGS = array( 'h1', 'h2', 'p' );

	protected function slug(): string {
		return 'not-found';
	}

	public function get_title() {
		return esc_html__( 'LC Страница 404', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-error-404';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( '404', 'ошибка', 'не найдена', 'поиск', 'not found', 'error' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_main', array( 'label' => esc_html__( 'Основной блок', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'number', array( 'label' => esc_html__( 'Крупное число', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '404' ) );
		$this->add_control( 'title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => "Страница ушла на\u{00A0}маску", 'label_block' => true ) );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h1', 'options' => array_combine( self::TAGS, array( 'H1', 'H2', 'p' ) ) ) );
		$this->add_control( 'text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'default' => 'Возможно, ссылка устарела. Попробуйте поиск или загляните в каталог.' ) );
		$this->add_control( 'show_search', array( 'label' => esc_html__( 'Поиск товаров', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ) );
		$this->add_control( 'search_page', array( 'label' => esc_html__( 'Страница результатов поиска (необязательно)', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Страница с виджетом «LC Каталог» (запрос уходит как ?q=). Пусто — обычный поиск товаров WooCommerce.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'options' => false, 'condition' => array( 'show_search' => 'yes' ) ) );
		$this->add_control( 'search_text', array( 'label' => esc_html__( 'Подсказка в поле', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Что ищем?', 'condition' => array( 'show_search' => 'yes' ) ) );
		$this->add_control( 'search_btn', array( 'label' => esc_html__( 'Кнопка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Найти', 'condition' => array( 'show_search' => 'yes' ) ) );
		$this->add_control( 'search_label', array( 'label' => esc_html__( 'Поле поиска (для экранных дикторов)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Поиск', 'condition' => array( 'show_search' => 'yes' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_tile', array( 'label' => esc_html__( 'Плитка с товаром', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'show_tile', array( 'label' => esc_html__( 'Показывать плитку', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'tile_image', array( 'label' => esc_html__( 'Картинка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => Utils::get_placeholder_image_src() ), 'condition' => array( 'show_tile' => 'yes' ) ) );
		$this->add_control( 'tile_label', array( 'label' => esc_html__( 'Подпись', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Пока вы здесь — маска недели', 'label_block' => true, 'condition' => array( 'show_tile' => 'yes' ) ) );
		Link_Target::add_controls( $this, 'tile_', array( 'show_tile' => 'yes' ), esc_html__( 'Плитка ведёт', 'lovecosmetics-widgets' ) );
		$this->end_controls_section();

		$this->register_style_controls();
	}

	private function register_style_controls(): void {
		$this->start_controls_section( 'style_main', array( 'label' => esc_html__( 'Основной блок', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$colors = array(
			'main_bg'     => array( 'Фон', '{{WRAPPER}} .lc-e404__main', 'background-color' ),
			'num_color'   => array( 'Цвет числа', '{{WRAPPER}} .lc-e404__num', 'color' ),
			'title_color' => array( 'Цвет заголовка', '{{WRAPPER}} .lc-e404__title', 'color' ),
			'text_color'  => array( 'Цвет текста', '{{WRAPPER}} .lc-e404__text', 'color' ),
		);
		foreach ( $colors as $key => [ $label, $selector, $prop ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $selector => $prop . ': {{VALUE}};' ) ) );
		}
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'num_typo', 'label' => esc_html__( 'Шрифт числа', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-e404__num' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => esc_html__( 'Шрифт заголовка', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-e404__title' ) );
		$this->add_responsive_control( 'main_padding', array( 'label' => esc_html__( 'Отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-e404__main' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'min_height', array( 'label' => esc_html__( 'Минимальная высота', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px', 'vh' ), 'range' => array( 'px' => array( 'min' => 200, 'max' => 900 ), 'vh' => array( 'min' => 20, 'max' => 100 ) ), 'selectors' => array( '{{WRAPPER}} .lc-e404' => 'min-height: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_tile', array( 'label' => esc_html__( 'Плитка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'show_tile' => 'yes' ) ) );
		$this->add_control( 'tile_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-e404__tile' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'tile_label_color', array( 'label' => esc_html__( 'Цвет подписи', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-e404__tile-label' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'tile_img_size', array( 'label' => esc_html__( 'Размер картинки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( '%' ), 'range' => array( '%' => array( 'min' => 30, 'max' => 100 ) ), 'selectors' => array( '{{WRAPPER}} .lc-e404__tile img' => 'width: {{SIZE}}%; height: {{SIZE}}%;' ) ) );
		$this->end_controls_section();

		$this->add_button_style_controls( 'search_button', '{{WRAPPER}} .lc-e404__search .lc-btn', esc_html__( 'Кнопка поиска', 'lovecosmetics-widgets' ) );
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$tile = 'yes' === $s['show_tile'] ? $this->tile_html( $s ) : '';

		printf( '<div class="lc lc-e404%s">', '' === $tile ? ' lc-e404--single' : '' );
		echo '<div class="lc-e404__main">';
		if ( '' !== trim( (string) $s['number'] ) ) {
			echo '<p class="lc-e404__num">' . esc_html( $s['number'] ) . '</p>';
		}
		if ( '' !== trim( (string) $s['title'] ) ) {
			$tag = in_array( $s['title_tag'], self::TAGS, true ) ? $s['title_tag'] : 'h1';
			printf( '<%1$s class="lc-e404__title">%2$s</%1$s>', tag_escape( $tag ), esc_html( $s['title'] ) );
		}
		if ( '' !== trim( (string) $s['text'] ) ) {
			echo '<p class="lc-e404__text">' . esc_html( $s['text'] ) . '</p>';
		}
		if ( 'yes' === $s['show_search'] ) {
			$this->render_search( $s );
		}
		echo '</div>';
		echo $tile; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in tile_html().
		echo '</div>';
	}

	private function render_search( array $s ): void {
		$target = Search_Target::for_page( (string) ( $s['search_page']['url'] ?? '' ) );
		$id     = 'lc-e404-q-' . $this->get_id();
		printf(
			'<form class="lc-e404__search" role="search" method="get" action="%1$s"><label class="lc-visually-hidden" for="%2$s">%3$s</label><input class="lc-input" id="%2$s" type="search" name="%4$s" placeholder="%5$s" autocomplete="off">%6$s<button class="lc-btn lc-btn--light" type="submit">%7$s</button></form>',
			esc_url( $target->action ),
			esc_attr( $id ),
			esc_html( $s['search_label'] ),
			esc_attr( $target->field ),
			esc_attr( $s['search_text'] ),
			$target->hidden_inputs(), // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
			esc_html( $s['search_btn'] )
		);
	}

	private function tile_html( array $s ): string {
		$image = $s['tile_image'] ?? array();
		$img   = ! empty( $image['id'] )
			? wp_get_attachment_image( (int) $image['id'], 'large', false, array( 'alt' => '', 'loading' => 'lazy' ) )
			: ( ! empty( $image['url'] ) ? '<img src="' . esc_url( $image['url'] ) . '" alt="" loading="lazy">' : '' );
		$label = '' !== trim( (string) $s['tile_label'] ) ? '<span class="lc-e404__tile-label">' . esc_html( $s['tile_label'] ) . '</span>' : '';
		$url   = (string) ( Link_Target::resolve( $s, 'tile_' )['url'] ?? '' );
		if ( '' === $img && '' === $label ) {
			return '';
		}
		return '' !== $url
			? '<a class="lc-e404__tile" href="' . esc_url( $url ) . '">' . $label . $img . '</a>'
			: '<div class="lc-e404__tile">' . $label . $img . '</div>';
	}
}
