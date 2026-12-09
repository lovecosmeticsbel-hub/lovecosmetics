<?php
/**
 * LC Личный кабинет — WooCommerce's own My account ([woocommerce_my_account]: login,
 * registration, lost password, dashboard, orders, addresses, account details) in the store's
 * look. WooCommerce templates are not replaced: the LC parts come through hooks attached only
 * while this widget renders (see Account\Hooks), the rest is CSS.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Account\Context;
use LoveCosmetics\Widgets\Account\Hooks;

defined( 'ABSPATH' ) || exit;

class Account extends Widget_Base {

	/** Media key of the default login picture (imported design images). */
	private const DEFAULT_ART = 'l-sheetmask';

	/** Guest screen texts: control => [label, default]. */
	private const GUEST_TEXTS = array(
		'welcome_title' => array( 'Заголовок формы', 'Добро пожаловать' ),
		'tab_login'     => array( 'Вкладка «Вход»', 'Вход' ),
		'tab_register'  => array( 'Вкладка «Регистрация»', 'Регистрация' ),
	);

	/** Menu labels: control => [label, default]. Empty — WooCommerce's label. */
	private const MENU_TEXTS = array(
		'label_dashboard'    => array( 'Консоль', 'Обзор' ),
		'label_orders'       => array( 'Заказы', 'Заказы' ),
		'label_downloads'    => array( 'Загрузки', 'Загрузки' ),
		'label_edit_address' => array( 'Адреса', 'Адреса' ),
		'label_edit_account' => array( 'Анкета', 'Профиль' ),
		'label_wishlist'     => array( 'Избранное', 'Избранное' ),
		'label_logout'       => array( 'Выйти', 'Выйти' ),
	);

	/** Dashboard texts: control => [label, default]. */
	private const DASH_TEXTS = array(
		'stat_orders'  => array( 'Карточка: заказов', 'Заказов' ),
		'stat_last'    => array( 'Карточка: последний заказ', 'Последний заказ' ),
		'stat_spent'   => array( 'Карточка: потрачено', 'Потрачено' ),
		'recent_title' => array( 'Заголовок списка заказов', 'Последние заказы' ),
		'recent_more'  => array( 'Ссылка на все заказы', 'Все заказы' ),
	);

	protected function slug(): string {
		return 'account';
	}

	public function get_title() {
		return esc_html__( 'LC Личный кабинет', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-my-account';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'аккаунт', 'кабинет', 'вход', 'регистрация', 'account', 'login', 'woocommerce' ) );
	}

	protected function register_controls() {
		$this->register_guest_controls();
		$this->register_menu_controls();
		$this->register_dashboard_controls();
		$this->register_style_controls();
		$this->add_button_style_controls( 'acc_btn', '{{WRAPPER}} .lc-acc :is(.button,button[type=submit])', esc_html__( 'Кнопки', 'lovecosmetics-widgets' ) );
	}

	/* ── Content ────────────────────────────────────────────────────── */

	private function add_texts( array $texts ): void {
		foreach ( $texts as $key => [ $label, $default ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ) );
		}
	}

	private function register_guest_controls(): void {
		$this->start_controls_section( 'section_guest', array( 'label' => esc_html__( 'Вход и регистрация', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Формы, проверка, регистрация и восстановление пароля — стандартные WooCommerce. Вкладка «Регистрация» появляется, если регистрация включена в WooCommerce → Настройки → Учётные записи.', 'lovecosmetics-widgets' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		$this->add_control( 'art_image', array( 'label' => esc_html__( 'Картинка слева', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ), 'description' => esc_html__( 'Пусто — фото из макета (тканевая маска).', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'art_text', array( 'label' => esc_html__( 'Крупный текст на картинке', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'default' => "love\nyour skin" ) );
		$this->add_texts( self::GUEST_TEXTS );
		$this->end_controls_section();
	}

	private function register_menu_controls(): void {
		$this->start_controls_section( 'section_menu', array( 'label' => esc_html__( 'Меню кабинета', 'lovecosmetics-widgets' ) ) );
		$this->add_texts( self::MENU_TEXTS );
		$this->add_control( 'hide_downloads', array( 'label' => esc_html__( 'Скрыть «Загрузки»', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'В магазине нет скачиваемых товаров.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ) );
		$this->add_control( 'wishlist_link', array( 'label' => esc_html__( 'Ссылка на «Избранное» (пусто — не показывать)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'dynamic' => array( 'active' => true ) ) );
		$this->end_controls_section();
	}

	private function register_dashboard_controls(): void {
		$this->start_controls_section( 'section_dash', array( 'label' => esc_html__( 'Обзор (консоль)', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'show_stats', array( 'label' => esc_html__( 'Карточки с цифрами', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'recent_count', array( 'label' => esc_html__( 'Последних заказов (0 — не показывать)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 10, 'default' => 3 ) );
		$this->add_texts( self::DASH_TEXTS );
		$this->end_controls_section();
	}

	/* ── Style ──────────────────────────────────────────────────────── */

	private function register_style_controls(): void {
		$this->start_controls_section( 'style_acc', array( 'label' => esc_html__( 'Кабинет', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'panel_bg', array( 'label' => esc_html__( 'Фон блоков', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-acc' => '--lc-acc-surface: {{VALUE}};' ) ) );
		$this->add_control( 'accent', array( 'label' => esc_html__( 'Акцент (активный пункт меню, карточка суммы)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-acc' => '--lc-acc-accent: {{VALUE}};' ) ) );
		$this->add_control( 'nav_hover', array( 'label' => esc_html__( 'Фон пункта меню при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-acc' => '--lc-acc-hover: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'side_width', array( 'label' => esc_html__( 'Ширина меню', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 200, 'max' => 400 ) ), 'selectors' => array( '{{WRAPPER}} .lc-acc' => '--lc-acc-side: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'nav_typo', 'label' => esc_html__( 'Пункты меню', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-acc .woocommerce-MyAccount-navigation a' ) );
		$this->add_control( 'art_heading', array( 'label' => esc_html__( 'Вход: картинка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control( 'art_bg', array( 'label' => esc_html__( 'Фон под картинкой', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-acc__art' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'art_color', array( 'label' => esc_html__( 'Цвет крупного текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-acc__big' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'art_typo', 'label' => esc_html__( 'Крупный текст', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-acc__big' ) );
		$this->add_responsive_control( 'auth_min_h', array( 'label' => esc_html__( 'Мин. высота блока входа', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 300, 'max' => 900 ) ), 'selectors' => array( '{{WRAPPER}} .lc-acc__auth' => 'min-height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'title_color', array( 'label' => esc_html__( 'Цвет заголовков', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-acc :is(.lc-acc__title,.lc-acc__h,.woocommerce-MyAccount-content h2,.woocommerce-MyAccount-content h3)' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => esc_html__( 'Заголовок формы входа', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-acc__title' ) );
		$this->end_controls_section();
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}
		$s     = $this->get_settings_for_display();
		$texts = array_intersect_key( $s, self::GUEST_TEXTS + self::MENU_TEXTS + self::DASH_TEXTS + array_flip( array( 'hide_downloads', 'wishlist_link', 'show_stats', 'recent_count' ) ) );

		Context::begin( $texts, $this->page_url() );
		Hooks::attach();
		$html = do_shortcode( '[woocommerce_my_account]' );
		Hooks::detach();
		Context::end();

		if ( is_user_logged_in() ) {
			echo '<div class="lc lc-acc lc-acc--user">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce output.
			return;
		}
		$this->render_guest( $s, $html );
	}

	/** Login / registration / lost password: picture on the left, WooCommerce forms in a card. */
	private function render_guest( array $s, string $html ): void {
		$tabs = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
		printf(
			'<div class="lc lc-acc lc-acc--guest"><div class="lc-acc__auth"><div class="lc-acc__art">%1$s<p class="lc-acc__big">%2$s</p></div><div class="lc-acc__card"%3$s><h1 class="lc-h2 lc-acc__title">%4$s</h1>%5$s</div></div></div>',
			$this->art_image( $s ), // phpcs:ignore WordPress.Security.EscapeOutput -- core attachment markup.
			nl2br( esc_html( (string) $s['art_text'] ) ), // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
			$tabs ? sprintf( ' data-lc-auth-tabs data-login="%1$s" data-register="%2$s"', esc_attr( $s['tab_login'] ), esc_attr( $s['tab_register'] ) ) : '',
			esc_html( $s['welcome_title'] ),
			$html // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce output.
		);
	}

	private function art_image( array $s ): string {
		$id = (int) ( $s['art_image']['id'] ?? 0 );
		if ( ! $id ) {
			$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_lc_media_key', 'meta_value' => self::DEFAULT_ART, 'fields' => 'ids', 'posts_per_page' => 1, 'no_found_rows' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$id    = (int) ( $found[0] ?? 0 );
		}
		return $id ? (string) wp_get_attachment_image( $id, 'large', false, array( 'class' => 'lc-acc__art-img', 'alt' => '', 'loading' => 'eager' ) ) : '';
	}

	/** The page the widget sits on: WooCommerce links (menu, logout, lost password) keep the visitor here. */
	private function page_url(): string {
		$id = is_singular() ? (int) get_queried_object_id() : 0;
		return $id ? (string) get_permalink( $id ) : '';
	}
}
