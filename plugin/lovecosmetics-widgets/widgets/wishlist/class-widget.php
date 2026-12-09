<?php
/**
 * LC Избранное — the visitor's wishlist as product cards. The list lives in the browser
 * (and in user meta for customers), so the widget prints an empty shell and the wishlist
 * script fills it with cards from the REST endpoint (same Product_Card as everywhere).
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Wishlist\Wishlist as Wishlist_Module;

defined( 'ABSPATH' ) || exit;

class Wishlist extends Widget_Base {

	/** Empty state texts: control => [label, default]. */
	private const TEXTS = array(
		'empty_title' => array( 'Пусто: заголовок', 'Пока ничего нет' ),
		'empty_text'  => array( 'Пусто: текст', 'Сохраняйте понравившиеся средства — они будут ждать вас здесь.' ),
		'empty_btn'   => array( 'Пусто: кнопка', 'Перейти в каталог' ),
		'list_label'  => array( 'Название списка (для экранных дикторов)', 'Избранные товары' ),
		'loading'     => array( 'Загрузка', 'Загружаем избранное…' ),
	);

	protected function slug(): string {
		return 'wishlist';
	}

	public function get_title() {
		return esc_html__( 'LC Избранное', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-heart-o';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'избранное', 'wishlist', 'сердечко', 'товары' ) );
	}

	protected function extra_styles(): array {
		return array( Assets::CARD_HANDLE, Wishlist_Module::HANDLE );
	}

	protected function extra_scripts(): array {
		return array( Assets::CART_HANDLE, Wishlist_Module::HANDLE );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => esc_html__( 'Избранное', 'lovecosmetics-widgets' ) ) );
		foreach ( self::TEXTS as $key => [ $label, $default ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ) );
		}
		$this->add_control( 'shop_link', array( 'label' => esc_html__( 'Ссылка кнопки (пусто — магазин WooCommerce)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'dynamic' => array( 'active' => true ) ) );
		$this->add_responsive_control(
			'cols',
			array(
				'label'          => esc_html__( 'Колонки', 'lovecosmetics-widgets' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 4,
				'tablet_default' => 3,
				'mobile_default' => 2,
				'selectors'      => array( '{{WRAPPER}} .lc-wl .lc-track' => '--lc-cols: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'style_empty', array( 'label' => esc_html__( 'Пустое избранное', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'empty_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-wl__empty' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'empty_icon_color', array( 'label' => esc_html__( 'Цвет иконки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-wl__empty-ico' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'empty_title_color', array( 'label' => esc_html__( 'Цвет заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-wl__empty .lc-h2' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'empty_title_typo', 'selector' => '{{WRAPPER}} .lc-wl__empty .lc-h2' ) );
		$this->add_control( 'empty_text_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-wl__empty p' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();
		$this->add_button_style_controls( 'empty_btn', '{{WRAPPER}} .lc-wl__empty .lc-btn', esc_html__( 'Кнопка «В каталог»', 'lovecosmetics-widgets' ) );
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$shop = (string) ( $s['shop_link']['url'] ?? '' );
		$shop = '' !== $shop ? $shop : ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) );
		Wishlist_Module::enqueue();

		// The editor shows the empty state (the list is filled by the script on the site).
		$editor = \Elementor\Plugin::$instance->editor->is_edit_mode();
		echo '<div class="lc lc-wl" data-lc-wishlist>';
		printf( '<p class="lc-wl__loading" data-lc-wish-loading role="status"%2$s>%1$s</p>', esc_html( $s['loading'] ), $editor ? ' hidden' : '' );
		printf(
			'<div class="lc-wl__empty" data-lc-wish-empty%7$s>%1$s<h2 class="lc-h2">%2$s</h2><p>%3$s</p><a class="lc-btn lc-btn--primary" href="%4$s">%5$s%6$s</a></div>',
			Icons::svg( 'heart', 'lc-ico lc-wl__empty-ico' ), // phpcs:ignore WordPress.Security.EscapeOutput -- static svg.
			esc_html( $s['empty_title'] ),
			esc_html( $s['empty_text'] ),
			esc_url( $shop ),
			esc_html( $s['empty_btn'] ),
			Icons::svg( 'arrow' ), // phpcs:ignore WordPress.Security.EscapeOutput -- static svg.
			$editor ? '' : ' hidden'
		);
		printf( '<ul class="lc-track lc-track--grid lc-wl__list" data-lc-wish-list aria-label="%s" hidden></ul>', esc_attr( $s['list_label'] ) );
		echo '</div>';
	}
}
