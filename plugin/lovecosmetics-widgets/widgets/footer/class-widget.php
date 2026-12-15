<?php
/**
 * LC Футер — big brand line, newsletter sign-up, social links, link columns from WordPress
 * menus (Внешний вид → Меню) and a bottom line with copyright and payment badges.
 * Shown on every page through "LoveCosmetics → Шапка и подвал".
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Newsletter\Subscribe_Controller;

defined( 'ABSPATH' ) || exit;

class Footer extends Widget_Base {

	/** Social networks: icon key => name. */
	private const NETWORKS = array(
		'instagram' => 'Instagram',
		'telegram'  => 'Telegram',
		'tiktok'    => 'TikTok',
		'vk'        => 'ВКонтакте',
		'viber'     => 'Viber',
	);

	/** Editable texts: control => [label, default]. */
	private const TEXTS = array(
		'sub_label'       => array( 'Поле e-mail (для экранных дикторов)', 'E-mail' ),
		'sub_placeholder' => array( 'Подсказка в поле', 'E-mail для −10% на первый заказ' ),
		'sub_button'      => array( 'Кнопка', 'Подписаться' ),
		'sub_success'     => array( 'Сообщение об успехе', 'Спасибо! Промокод уже в почте' ),
		'sub_invalid'     => array( 'Ошибка: неверный e-mail', 'Проверьте e-mail' ),
		'sub_failed'      => array( 'Ошибка отправки', 'Не получилось отправить. Попробуйте ещё раз' ),
	);

	protected function slug(): string {
		return 'footer';
	}

	public function get_title() {
		return esc_html__( 'LC Футер', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-footer';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'футер', 'подвал', 'footer', 'подписка', 'соцсети' ) );
	}

	protected function register_controls() {
		$this->register_brand_controls();
		$this->register_subscribe_controls();
		$this->register_socials_controls();
		$this->register_columns_controls();
		$this->register_bottom_controls();
		$this->register_style_controls();
	}

	private function register_brand_controls(): void {
		$this->start_controls_section( 'section_brand', array( 'label' => esc_html__( 'Крупная надпись', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'big_text', array( 'label' => esc_html__( 'Текст (перенос строки — Enter)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'default' => "love\nyour skin" ) );
		$this->end_controls_section();
	}

	private function register_subscribe_controls(): void {
		$this->start_controls_section( 'section_subscribe', array( 'label' => esc_html__( 'Подписка', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'show_subscribe', array( 'label' => esc_html__( 'Показывать форму', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'description' => esc_html__( 'Адрес уходит на почту сайта и в хук lcw_newsletter_subscribe (подключение сервиса рассылок). Плагин адреса не хранит.', 'lovecosmetics-widgets' ) ) );
		foreach ( self::TEXTS as $key => $text ) {
			$this->add_control( $key, array( 'label' => esc_html( $text[0] ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => $text[1], 'condition' => array( 'show_subscribe' => 'yes' ) ) );
		}
		$this->end_controls_section();
	}

	private function register_socials_controls(): void {
		$this->start_controls_section( 'section_socials', array( 'label' => esc_html__( 'Соцсети', 'lovecosmetics-widgets' ) ) );
		$repeater = new Repeater();
		$repeater->add_control( 'network', array( 'label' => esc_html__( 'Сеть', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'instagram', 'options' => self::NETWORKS ) );
		$repeater->add_control( 'url', array( 'label' => esc_html__( 'Ссылка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'default' => array( 'url' => '#', 'is_external' => true ) ) );
		$this->add_control(
			'socials',
			array(
				'label'       => esc_html__( 'Ссылки', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ network }}}',
				'default'     => array_map( static fn( $key ) => array( 'network' => $key, 'url' => array( 'url' => '#', 'is_external' => true ) ), array_keys( self::NETWORKS ) ),
			)
		);
		$this->add_control( 'socials_label', array( 'label' => esc_html__( 'Подпись для экранных дикторов', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'LoveCosmetics в {network}', 'description' => esc_html__( '{network} — название сети.', 'lovecosmetics-widgets' ) ) );
		$this->end_controls_section();
	}

	private function register_columns_controls(): void {
		$this->start_controls_section( 'section_columns', array( 'label' => esc_html__( 'Колонки ссылок', 'lovecosmetics-widgets' ) ) );
		$repeater = new Repeater();
		$repeater->add_control( 'title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Магазин' ) );
		$repeater->add_control( 'menu', array( 'label' => esc_html__( 'Меню', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'options' => $this->menu_options(), 'default' => '', 'description' => esc_html__( 'Ссылки колонки — пункты меню из Внешний вид → Меню.', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'columns',
			array(
				'label'       => esc_html__( 'Колонки', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array( array( 'title' => 'Магазин' ), array( 'title' => 'Покупателям' ), array( 'title' => 'LoveCosmetics' ) ),
			)
		);
		$this->end_controls_section();
	}

	private function register_bottom_controls(): void {
		$this->start_controls_section( 'section_bottom', array( 'label' => esc_html__( 'Нижняя строка', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'copyright', array( 'label' => esc_html__( 'Копирайт', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => '© {year} LoveCosmetics. Оригинальная корейская косметика', 'description' => esc_html__( '{year} — текущий год.', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'payments', array( 'label' => esc_html__( 'Способы оплаты (через запятую)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => '', 'description' => esc_html__( 'Пусто — значки не выводятся.', 'lovecosmetics-widgets' ) ) );
		$this->end_controls_section();
	}

	private function register_style_controls(): void {
		$this->start_controls_section( 'style_footer', array( 'label' => esc_html__( 'Футер', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-ftr' => '--lc-ftr-bg: {{VALUE}};' ) ) );
		$this->add_control( 'text_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-ftr' => '--lc-ftr-text: {{VALUE}};' ) ) );
		$this->add_control( 'hover_color', array( 'label' => esc_html__( 'Цвет ссылок при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-ftr' => '--lc-ftr-hover: {{VALUE}};' ) ) );
		$this->add_control( 'muted_color', array( 'label' => esc_html__( 'Цвет заголовков колонок и нижней строки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-ftr' => '--lc-ftr-muted: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'radius', array( 'label' => esc_html__( 'Скругление верхних углов', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ), 'selectors' => array( '{{WRAPPER}} .lc-ftr' => '--lc-ftr-radius: {{SIZE}}px;' ) ) );
		$this->add_responsive_control( 'inner_width', array( 'label' => esc_html__( 'Ширина содержимого', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 960, 'max' => 1920 ) ), 'selectors' => array( '{{WRAPPER}} .lc-ftr' => '--lc-ftr-max: {{SIZE}}px;' ) ) );
		$this->add_control( 'big_color', array( 'label' => esc_html__( 'Цвет крупной надписи', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-ftr__big' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'big_typo', 'label' => esc_html__( 'Крупная надпись', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-ftr__big' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'links_typo', 'label' => esc_html__( 'Ссылки колонок', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-ftr__links a' ) );
		$this->end_controls_section();
	}

	/** @return array<string,string> Menu id => name, with an empty choice first. */
	private function menu_options(): array {
		$options = array( '' => esc_html__( '— Выберите меню —', 'lovecosmetics-widgets' ) );
		foreach ( wp_get_nav_menus() as $menu ) {
			$options[ (string) $menu->term_id ] = $menu->name;
		}
		return $options;
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo '<footer class="lc lc-ftr"><div class="lc-ftr__in"><div class="lc-ftr__top"><div class="lc-ftr__brand">';
		if ( '' !== trim( (string) $s['big_text'] ) ) {
			echo '<p class="lc-ftr__big">' . nl2br( esc_html( trim( (string) $s['big_text'] ) ) ) . '</p>';
		}
		if ( 'yes' === $s['show_subscribe'] ) {
			$this->render_subscribe( $s );
		}
		$this->render_socials( $s );
		echo '</div>';
		foreach ( (array) $s['columns'] as $column ) {
			$this->render_column( $column );
		}
		echo '</div>';
		$this->render_bottom( $s );
		echo '</div></footer>';
	}

	private function render_subscribe( array $s ): void {
		$id = 'lc-ftr-sub-' . $this->get_id();
		printf(
			'<form class="lc-ftr__sub" novalidate data-lc-subscribe data-endpoint="%1$s" data-nonce="%2$s" data-invalid="%3$s" data-failed="%4$s" data-success="%5$s">',
			esc_url( Subscribe_Controller::url() ),
			esc_attr( wp_create_nonce( 'wp_rest' ) ),
			esc_attr( $s['sub_invalid'] ),
			esc_attr( $s['sub_failed'] ),
			esc_attr( $s['sub_success'] )
		);
		printf(
			'<label class="lc-visually-hidden" for="%1$s">%2$s</label><input class="lc-ftr__email" id="%1$s" type="email" name="email" placeholder="%3$s" autocomplete="email" required>',
			esc_attr( $id ),
			esc_html( $s['sub_label'] ),
			esc_attr( $s['sub_placeholder'] )
		);
		echo '<span class="lc-ftr__hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></span>';
		printf( '<button class="lc-ftr__btn" type="submit">%s</button></form>', esc_html( $s['sub_button'] ) );
		echo '<p class="lc-ftr__msg" role="status" aria-live="polite"></p>';
	}

	private function render_socials( array $s ): void {
		$items = array_filter( (array) $s['socials'], static fn( $item ) => isset( self::NETWORKS[ $item['network'] ?? '' ] ) && '' !== (string) ( $item['url']['url'] ?? '' ) );
		if ( ! $items ) {
			return;
		}
		echo '<ul class="lc-ftr__socials">';
		foreach ( $items as $i => $item ) {
			$attr = 'social_' . $i;
			$this->add_link_attributes( $attr, $item['url'] );
			$this->add_render_attribute( $attr, 'aria-label', strtr( (string) $s['socials_label'], array( '{network}' => self::NETWORKS[ $item['network'] ] ) ) );
			printf( '<li><a %1$s>%2$s</a></li>', $this->get_render_attribute_string( $attr ), Icons::svg( $item['network'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor escapes attributes; icon is static SVG.
		}
		echo '</ul>';
	}

	private function render_column( array $column ): void {
		$menu  = (int) ( $column['menu'] ?? 0 );
		$links = $menu ? wp_nav_menu(
			array(
				'menu'        => $menu,
				'depth'       => 1,
				'container'   => false,
				'menu_class'  => 'lc-ftr__links',
				'fallback_cb' => false,
				'echo'        => false,
			)
		) : '';
		if ( ! $links && '' === trim( (string) $column['title'] ) ) {
			return;
		}
		printf( '<nav class="lc-ftr__col" aria-label="%1$s"><h2 class="lc-ftr__title">%2$s</h2>%3$s</nav>', esc_attr( $column['title'] ), esc_html( $column['title'] ), $links ? $links : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- wp_nav_menu output.
	}

	private function render_bottom( array $s ): void {
		$payments = array_filter( array_map( 'trim', explode( ',', (string) $s['payments'] ) ) );
		echo '<div class="lc-ftr__bottom"><span>' . esc_html( strtr( (string) $s['copyright'], array( '{year}' => wp_date( 'Y' ) ) ) ) . '</span>';
		if ( $payments ) {
			echo '<span class="lc-ftr__pay">' . implode( '', array_map( static fn( $p ) => '<span>' . esc_html( $p ) . '</span>', $payments ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	}
}
