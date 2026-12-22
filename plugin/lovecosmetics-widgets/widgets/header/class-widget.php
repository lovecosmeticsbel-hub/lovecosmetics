<?php
/**
 * LC Хедер — announcement bar, logo, the «Каталог» button with the catalog dropdown (desktop),
 * WordPress menu, search, account, wishlist and the cart button with WooCommerce's mini cart in a
 * side drawer; burger menu on tablets and phones.
 * Cart count and mini cart are refreshed by WooCommerce's own cart fragments.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Cart_Count;
use LoveCosmetics\Widgets\Components\Catalog_Menu;
use LoveCosmetics\Widgets\Components\Category_Tree;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Mega_Menu;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Cart\Free_Shipping_Note;
use LoveCosmetics\Widgets\Catalog\Search_Target;
use LoveCosmetics\Widgets\Gift_Cards\Catalog as Gift_Catalog;
use LoveCosmetics\Widgets\Wishlist\Wishlist;

defined( 'ABSPATH' ) || exit;

class Header extends Widget_Base {

	protected function slug(): string {
		return 'header';
	}

	public function get_title() {
		return esc_html__( 'LC Хедер', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-header';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'хедер', 'шапка', 'меню', 'корзина', 'header', 'menu', 'cart' ) );
	}

	protected function extra_scripts(): array {
		return array( 'wc-cart-fragments', Assets::MEGA_HANDLE );
	}

	/** The mini cart shows prices and sale badges like the product cards. */
	protected function extra_styles(): array {
		return array( Assets::CARD_HANDLE );
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_menu_controls();
		$this->register_texts_controls();
		$this->register_style_controls();
	}

	private function register_content_controls(): void {
		$this->start_controls_section( 'section_brand', array( 'label' => esc_html__( 'Логотип и объявление', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'ann_text', array( 'label' => esc_html__( 'Строка объявления (пусто — скрыть)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Бесплатная доставка от 100 Br', 'label_block' => true ) );
		$this->add_control( 'ann_tail', array( 'label' => esc_html__( 'Объявление: окончание (после текста или остатка до бесплатной доставки)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Подарок к каждому заказу', 'label_block' => true, 'condition' => array( 'ann_text!' => '' ) ) );
		$this->add_control( 'ann_ship', array( 'label' => esc_html__( 'Показывать остаток до бесплатной доставки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'ann_text!' => '' ) ) );
		$this->add_control( 'ann_link', array( 'label' => esc_html__( 'Ссылка объявления', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'condition' => array( 'ann_text!' => '' ) ) );
		$this->add_control( 'logo_source', array( 'label' => esc_html__( 'Логотип', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'site', 'separator' => 'before', 'options' => array( 'site' => esc_html__( 'Логотип сайта (Внешний вид → Настроить)', 'lovecosmetics-widgets' ), 'image' => esc_html__( 'Картинка', 'lovecosmetics-widgets' ), 'mark' => esc_html__( 'Знак Lc и текст', 'lovecosmetics-widgets' ), 'text' => esc_html__( 'Только текст', 'lovecosmetics-widgets' ) ) ) );
		$this->add_control( 'logo_image', array( 'label' => esc_html__( 'Картинка логотипа', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'condition' => array( 'logo_source' => 'image' ) ) );
		$this->add_control( 'logo_text', array( 'label' => esc_html__( 'Текст логотипа (пусто — название сайта)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'lovecosmetics' ) );
		$this->add_responsive_control( 'logo_height', array( 'label' => esc_html__( 'Высота логотипа', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 16, 'max' => 120 ) ), 'selectors' => array( '{{WRAPPER}} .lc-hdr__logo img' => 'height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'sticky', array( 'label' => esc_html__( 'Закреплять при прокрутке', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ) );
		$this->end_controls_section();
	}

	private function register_menu_controls(): void {
		$this->start_controls_section( 'section_menu', array( 'label' => esc_html__( 'Меню и кнопки', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'menu', array( 'label' => esc_html__( 'Меню', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Меню WordPress (Внешний вид → Меню). Подпункты показываются в выпадающем списке и в мобильном меню.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'options' => self::menu_options(), 'default' => '' ) );
		$this->add_control( 'mobile_menu', array( 'label' => esc_html__( 'Меню для телефона (пусто — то же)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'options' => self::menu_options(), 'default' => '' ) );
		$this->add_control( 'catalog_menu', array( 'label' => esc_html__( 'Каталог категорий в мобильном меню', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пункт «Каталог» вверху мобильного меню: категории и подкатегории товаров по уровням, в порядке из Товары → Категории.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'catalog_link', array( 'label' => esc_html__( 'Ссылка «Весь каталог» (пусто — не показывать)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'options' => false, 'condition' => array( 'catalog_menu' => 'yes' ) ) );
		$this->add_control( 'mega_menu', array( 'label' => esc_html__( 'Кнопка «Каталог» с выпадающим меню (компьютер)', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Слева бренды и категории из Товары → Категории, справа бренды с поиском и подкатегории.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'mega_brands', array( 'label' => esc_html__( 'Бренды в выпадающем каталоге', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'mega_menu' => 'yes' ) ) );
		$this->add_control( 'brands_link', array( 'label' => esc_html__( 'Страница брендов', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Первый пункт каталога на компьютере и в мобильном меню.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'options' => false ) );
		$this->add_control( 'gift_link', array( 'label' => esc_html__( 'Страница подарочных сертификатов (пусто — не показывать)', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Последний пункт каталога на компьютере и в мобильном меню.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'options' => false ) );
		$this->add_control( 'catalog_hide_empty', array( 'label' => esc_html__( 'Скрывать категории без товаров', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ) );
		$this->add_control( 'mobile_legal', array( 'label' => esc_html__( 'Реквизиты внизу мобильного меню (над контактами)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'default' => "ООО «ЛАВКОСМЕТИКС»\nУНП 591058276" ) );
		$this->add_control( 'mobile_info', array( 'label' => esc_html__( 'Контакты внизу мобильного меню', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'default' => "+375 (33) 304-10-05\nНайдуса, 1, пом. 208, Гродно" ) );
		foreach ( array( 'search' => 'Поиск', 'account' => 'Личный кабинет', 'wishlist' => 'Избранное', 'cart' => 'Корзина' ) as $key => $label ) {
			$this->add_control( 'show_' . $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'search' === $key ? 'before' : 'none' ) );
		}
		$this->add_control( 'wishlist_link', array( 'label' => esc_html__( 'Ссылка «Избранное»', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'condition' => array( 'show_wishlist' => 'yes' ) ) );
		$this->add_control( 'search_hints', array( 'label' => esc_html__( 'Подсказки поиска, через запятую', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'PDRN, ниацинамид, SPF, Anua', 'label_block' => true, 'condition' => array( 'show_search' => 'yes' ) ) );
		$this->add_control( 'search_page', array( 'label' => esc_html__( 'Страница результатов поиска (необязательно)', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Страница с виджетом «LC Каталог»: запрос уходит в неё как ?q=. Пусто — обычный поиск товаров WooCommerce.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'options' => false, 'condition' => array( 'show_search' => 'yes' ) ) );
		$this->add_control( 'cart_mode', array( 'label' => esc_html__( 'Кнопка корзины', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'drawer', 'options' => array( 'drawer' => esc_html__( 'Открывает мини-корзину сбоку', 'lovecosmetics-widgets' ), 'link' => esc_html__( 'Ведёт на страницу корзины', 'lovecosmetics-widgets' ) ), 'condition' => array( 'show_cart' => 'yes' ) ) );
		$this->add_control( 'cart_link', array( 'label' => esc_html__( 'Страница корзины (пусто — корзина WooCommerce)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'condition' => array( 'show_cart' => 'yes' ) ) );
		$this->add_control( 'open_on_add', array( 'label' => esc_html__( 'Открывать мини-корзину после «В корзину»', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'show_cart' => 'yes', 'cart_mode' => 'drawer' ) ) );
		$this->end_controls_section();
	}

	private function register_texts_controls(): void {
		$this->start_controls_section( 'section_texts', array( 'label' => esc_html__( 'Тексты', 'lovecosmetics-widgets' ) ) );
		$texts = array(
			'cart_text'        => array( 'Кнопка корзины', 'Корзина' ),
			'drawer_title'     => array( 'Заголовок мини-корзины', 'Корзина' ),
			'search_text'      => array( 'Подсказка в поле поиска', 'Сыворотка, тонер, Anua…' ),
			'search_btn'       => array( 'Кнопка поиска', 'Найти' ),
			'hints_text'       => array( 'Перед подсказками', 'Часто ищут:' ),
			'menu_label'       => array( 'Кнопка меню (для экранных дикторов)', 'Меню' ),
			'account_label'    => array( 'Личный кабинет (для экранных дикторов)', 'Личный кабинет' ),
			'wishlist_label'   => array( 'Избранное (для экранных дикторов)', 'Избранное' ),
			'search_label'     => array( 'Поиск (для экранных дикторов)', 'Поиск' ),
			'nav_label'        => array( 'Название меню (для экранных дикторов)', 'Основная навигация' ),
			'close_label'      => array( 'Закрыть (для экранных дикторов)', 'Закрыть' ),
			'catalog_title'    => array( 'Каталог в мобильном меню', 'Каталог' ),
			'catalog_all'      => array( 'Ссылка на весь каталог', 'Весь каталог' ),
			'catalog_see_all'  => array( 'Ссылка на всю категорию', 'Смотреть все' ),
			'back_label'       => array( 'Назад (для экранных дикторов)', 'Назад' ),
			'catalog_btn'      => array( 'Кнопка каталога (компьютер)', 'Каталог' ),
			'brands_title'     => array( 'Бренды в каталоге', 'Бренды' ),
			'brands_search'    => array( 'Поиск бренда', 'Найти бренд' ),
			'brands_empty'     => array( 'Бренд не найден', 'Таких брендов нет' ),
			'gift_title'       => array( 'Подарочные сертификаты в каталоге', 'Подарочные сертификаты' ),
			'gift_ecert'       => array( 'Сертификаты: электронный', 'Электронный сертификат' ),
			'gift_card'        => array( 'Сертификаты: карта', 'Пластиковая карта' ),
			'brands_az'        => array( 'Алфавит брендов (для экранных дикторов)', 'Бренды по алфавиту' ),
		);
		foreach ( $texts as $key => [ $label, $default ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ) );
		}
		$this->end_controls_section();
	}

	private function register_style_controls(): void {
		$this->start_controls_section( 'style_header', array( 'label' => esc_html__( 'Хедер', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$colors = array(
			'ann_bg'     => array( 'Фон объявления', '{{WRAPPER}} .lc-hdr__ann', 'background-color' ),
			'ann_color'  => array( 'Текст объявления', '{{WRAPPER}} .lc-hdr__ann', 'color' ),
			'bar_bg'     => array( 'Фон хедера', '{{WRAPPER}} .lc-hdr', '--lc-hdr-bg' ),
			'link_color' => array( 'Цвет пунктов меню', '{{WRAPPER}} .lc-hdr__nav a', 'color' ),
			'link_hover' => array( 'Цвет активного пункта', '{{WRAPPER}} .lc-hdr', '--lc-hdr-active' ),
			'cart_bg'    => array( 'Фон кнопки корзины', '{{WRAPPER}} .lc-hdr__cart', 'background-color' ),
			'cart_color' => array( 'Текст кнопки корзины', '{{WRAPPER}} .lc-hdr__cart', 'color' ),
		);
		foreach ( $colors as $key => [ $label, $selector, $prop ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $selector => $prop . ': {{VALUE}};' ) ) );
		}
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'nav_typo', 'label' => esc_html__( 'Шрифт меню', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-hdr__nav > ul > li > a' ) );
		$this->add_responsive_control( 'inner_width', array( 'label' => esc_html__( 'Ширина содержимого', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Фон хедера идёт на всю ширину экрана, меню и кнопки — по ширине сайта.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px', '%' ), 'range' => array( 'px' => array( 'min' => 960, 'max' => 1920 ) ), 'selectors' => array( '{{WRAPPER}} .lc-hdr' => '--lc-hdr-max: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'inner_pad', array( 'label' => esc_html__( 'Отступ по бокам', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ), 'selectors' => array( '{{WRAPPER}} .lc-hdr' => '--lc-hdr-pad: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'bar_height', array( 'label' => esc_html__( 'Высота', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 48, 'max' => 120 ) ), 'selectors' => array( '{{WRAPPER}} .lc-hdr__bar .lc-hdr__in' => 'min-height: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_section();
	}

	private static function menu_options(): array {
		$out = array( '' => esc_html__( '— Не выводить —', 'lovecosmetics-widgets' ) );
		foreach ( wp_get_nav_menus() as $menu ) {
			$out[ (string) $menu->term_id ] = $menu->name;
		}
		return $out;
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s     = $this->get_settings_for_display();
		$id    = 'lc-hdr-' . $this->get_id();
		$nodes = 'yes' === ( $s['catalog_menu'] ?? '' ) || 'yes' === ( $s['mega_menu'] ?? '' ) ? $this->category_nodes( $s ) : array();
		$mega  = 'yes' === ( $s['mega_menu'] ?? '' ) ? $this->mega_menu( $s, $id, $nodes ) : '';
		printf( '<div class="lc lc-hdr%1$s" id="%2$s" data-lc-header%3$s>', 'yes' === $s['sticky'] ? ' lc-hdr--sticky' : '', esc_attr( $id ), 'yes' === ( $s['open_on_add'] ?? '' ) && 'drawer' === $s['cart_mode'] ? ' data-lc-open-on-add' : '' );
		$this->render_announcement( $s );
		echo '<header class="lc-hdr__bar"><div class="lc-hdr__in">';
		printf( '<button type="button" class="lc-hdr__icon lc-hdr__burger" aria-label="%1$s" aria-controls="%2$s-menu" aria-expanded="false" data-lc-open="%2$s-menu">%3$s</button>', esc_attr( $s['menu_label'] ), esc_attr( $id ), Icons::svg( 'menu' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- svg is static.
		$this->render_logo( $s );
		if ( '' !== $mega ) {
			printf( '<button type="button" class="lc-hdr__catbtn" aria-expanded="false" aria-controls="%1$s-mega" data-lc-mega-toggle>%2$s%3$s<span>%4$s</span></button>', esc_attr( $id ), Icons::svg( 'menu', 'lc-ico lc-hdr__catbtn-open' ), Icons::svg( 'close', 'lc-ico lc-hdr__catbtn-close' ), esc_html( $s['catalog_btn'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- svg is static.
		}
		$this->render_nav( (string) $s['menu'], 'lc-hdr__nav', (string) $s['nav_label'], 2 );
		$this->render_actions( $s, $id );
		echo '</div></header>';
		echo $mega; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in Mega_Menu.
		if ( 'yes' === $s['show_search'] ) {
			$this->render_search( $s, $id );
		}
		$this->render_menu_drawer( $s, $id, $nodes );
		if ( 'yes' === $s['show_cart'] && 'drawer' === $s['cart_mode'] ) {
			$this->render_cart_drawer( $s, $id );
		}
		echo '</div>';
	}

	private function render_announcement( array $s ): void {
		$text = trim( (string) $s['ann_text'] );
		if ( '' === $text ) {
			return;
		}
		$url   = (string) ( $s['ann_link']['url'] ?? '' );
		$tail  = trim( (string) ( $s['ann_tail'] ?? '' ) );
		$inner = ( 'yes' === ( $s['ann_ship'] ?? '' ) ? Free_Shipping_Note::html() : '' )
			. '<span class="lc-hdr__ann-text">' . esc_html( $text ) . '</span>'
			. ( '' !== $tail ? '<span class="lc-hdr__ann-tail"> · ' . esc_html( $tail ) . '</span>' : '' );
		echo '<p class="lc-hdr__ann">' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '">' . $inner . '</a>' : $inner ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}

	/** The round «Lc» mark of the design; drawn in the heading font, coloured like the logo text. */
	private const LOGO_MARK = '<svg class="lc-hdr__mark" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><circle cx="20" cy="20" r="19" fill="none" stroke="currentColor" stroke-width="1.2"/><text x="20" y="25.5" text-anchor="middle" font-size="14" font-style="italic" fill="currentColor">Lc</text></svg>';

	private function render_logo( array $s ): void {
		$name = '' !== trim( (string) $s['logo_text'] ) ? (string) $s['logo_text'] : get_bloginfo( 'name' );
		$img  = $this->logo_image( $s );
		printf(
			'<a class="lc-hdr__logo" href="%1$s" aria-label="%2$s">%3$s<span%4$s>%5$s</span></a>',
			esc_url( home_url( '/' ) ),
			/* translators: %s: site name */
			esc_attr( sprintf( __( '%s — на главную', 'lovecosmetics-widgets' ), get_bloginfo( 'name' ) ) ),
			$img, // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup or the static mark.
			'' !== $img && 'mark' !== $s['logo_source'] ? ' class="lc-visually-hidden"' : '',
			esc_html( $name )
		);
	}

	/** Markup shown before the logo text: an uploaded or site logo, the design's mark, or nothing. */
	private function logo_image( array $s ): string {
		if ( 'mark' === $s['logo_source'] ) {
			return self::LOGO_MARK;
		}
		if ( 'image' === $s['logo_source'] && ! empty( $s['logo_image']['id'] ) ) {
			return (string) wp_get_attachment_image( (int) $s['logo_image']['id'], 'medium', false, array( 'alt' => '', 'loading' => 'eager' ) );
		}
		if ( 'site' === $s['logo_source'] && has_custom_logo() ) {
			return (string) wp_get_attachment_image( (int) get_theme_mod( 'custom_logo' ), 'medium', false, array( 'alt' => '', 'loading' => 'eager' ) );
		}
		return '';
	}

	/** A WordPress menu without item ids (the same menu may be printed twice: bar and drawer). */
	private function render_nav( string $menu, string $class, string $label, int $depth ): void {
		if ( '' === $menu || ! wp_get_nav_menu_object( (int) $menu ) ) {
			return;
		}
		add_filter( 'nav_menu_item_id', '__return_empty_string' );
		$html = wp_nav_menu(
			array(
				'menu'        => (int) $menu,
				'container'   => false,
				'menu_class'  => '',
				'items_wrap'  => '<ul>%3$s</ul>',
				'depth'       => $depth,
				'fallback_cb' => false,
				'echo'        => false,
			)
		);
		remove_filter( 'nav_menu_item_id', '__return_empty_string' );
		if ( $html ) {
			printf( '<nav class="%1$s" aria-label="%2$s">%3$s</nav>', esc_attr( $class ), esc_attr( $label ), $html ); // phpcs:ignore WordPress.Security.EscapeOutput -- core menu markup.
		}
	}

	private function render_actions( array $s, string $id ): void {
		echo '<div class="lc-hdr__actions">';
		if ( 'yes' === $s['show_search'] ) {
			printf( '<button type="button" class="lc-hdr__icon" aria-label="%1$s" aria-controls="%2$s-search" aria-expanded="false" data-lc-search-toggle>%3$s</button>', esc_attr( $s['search_label'] ), esc_attr( $id ), Icons::svg( 'search' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( 'yes' === $s['show_account'] ) {
			printf( '<a class="lc-hdr__icon lc-hdr__hide-sm" href="%1$s" aria-label="%2$s">%3$s</a>', esc_url( wc_get_page_permalink( 'myaccount' ) ), esc_attr( $s['account_label'] ), Icons::svg( 'user' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		$wish = (string) ( $s['wishlist_link']['url'] ?? '' );
		if ( 'yes' === $s['show_wishlist'] && '' !== $wish ) {
			$badge = class_exists( Wishlist::class ) && apply_filters( 'lcw/header/wishlist_count', true ) ? Wishlist::count_badge() : '';
			printf( '<a class="lc-hdr__icon lc-hdr__hide-xs" href="%1$s" aria-label="%2$s">%3$s%4$s</a>', esc_url( $wish ), esc_attr( $s['wishlist_label'] ), Icons::svg( 'heart' ), $badge ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( 'yes' === $s['show_cart'] ) {
			$this->render_cart_button( $s, $id );
		}
		echo '</div>';
	}

	private function render_cart_button( array $s, string $id ): void {
		$label = '<span class="lc-hdr__cart-label">' . esc_html( $s['cart_text'] ) . ' · </span>' . Cart_Count::html();
		$url   = (string) ( $s['cart_link']['url'] ?? '' );
		$url   = '' !== $url ? $url : wc_get_cart_url();
		if ( 'drawer' === $s['cart_mode'] ) {
			printf( '<a class="lc-hdr__cart" href="%1$s" role="button" aria-controls="%2$s-cart" aria-expanded="false" data-lc-open="%2$s-cart">%3$s%4$s</a>', esc_url( $url ), esc_attr( $id ), Icons::svg( 'bag', 'lc-ico lc-hdr__cart-ico' ), $label ); // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			printf( '<a class="lc-hdr__cart" href="%1$s">%2$s%3$s</a>', esc_url( $url ), Icons::svg( 'bag', 'lc-ico lc-hdr__cart-ico' ), $label ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	private function render_search( array $s, string $id ): void {
		$hints  = array_filter( array_map( 'trim', explode( ',', (string) $s['search_hints'] ) ) );
		$target = Search_Target::for_page( (string) ( $s['search_page']['url'] ?? '' ) );
		printf( '<div class="lc-hdr__search" id="%1$s-search" hidden><div class="lc-hdr__in"><form role="search" method="get" action="%2$s">', esc_attr( $id ), esc_url( $target->action ) );
		printf(
			'<label class="lc-visually-hidden" for="%1$s-q">%2$s</label><input id="%1$s-q" type="search" name="%5$s" placeholder="%3$s" autocomplete="off">%6$s<button type="submit" class="lc-btn lc-btn--primary">%4$s</button></form>',
			esc_attr( $id ),
			esc_html( $s['search_label'] ),
			esc_attr( $s['search_text'] ),
			esc_html( $s['search_btn'] ),
			esc_attr( $target->field ),
			$target->hidden_inputs() // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		);
		if ( $hints ) {
			echo '<p class="lc-hdr__hints"><span>' . esc_html( $s['hints_text'] ) . '</span>';
			foreach ( $hints as $hint ) {
				printf( '<a class="lc-chip" href="%1$s">%2$s</a>', esc_url( $target->url( $hint ) ), esc_html( $hint ) );
			}
			echo '</p>';
		}
		echo '</div></div>';
	}

	private function render_menu_drawer( array $s, string $id, array $nodes ): void {
		printf( '<div class="lc-hdr__drawer lc-hdr__drawer--left" id="%1$s-menu" role="dialog" aria-modal="true" aria-label="%2$s" hidden data-lc-drawer>', esc_attr( $id ), esc_attr( $s['menu_label'] ) );
		echo '<div class="lc-hdr__scrim" data-lc-close></div><div class="lc-hdr__panel">';
		printf( '<div class="lc-hdr__panel-head"><span class="lc-hdr__panel-title">%1$s</span><button type="button" class="lc-hdr__icon" aria-label="%2$s" data-lc-close>%3$s</button></div>', esc_html( '' !== trim( (string) $s['logo_text'] ) ? $s['logo_text'] : get_bloginfo( 'name' ) ), esc_attr( $s['close_label'] ), Icons::svg( 'close' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		$catalog = 'yes' === ( $s['catalog_menu'] ?? '' ) ? $this->catalog_screens( $s, $id, $nodes ) : '';
		echo '<div class="lc-hdr__screens"><div class="lc-hdr__screen is-root" data-lc-screen>';
		if ( '' !== $catalog ) {
			echo Catalog_Menu::opener( $id, (string) $s['catalog_title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
		$this->render_nav( '' !== (string) $s['mobile_menu'] ? (string) $s['mobile_menu'] : (string) $s['menu'], 'lc-hdr__mnav', (string) $s['nav_label'], 3 );
		if ( 'yes' === $s['show_account'] ) {
			printf( '<a class="lc-hdr__mlink" href="%1$s">%2$s%3$s</a>', esc_url( wc_get_page_permalink( 'myaccount' ) ), esc_html( $s['account_label'] ), Icons::svg( 'user' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		$wish = (string) ( $s['wishlist_link']['url'] ?? '' );
		if ( 'yes' === $s['show_wishlist'] && '' !== $wish ) {
			printf( '<a class="lc-hdr__mlink" href="%1$s">%2$s%3$s</a>', esc_url( $wish ), esc_html( $s['wishlist_label'] ), Icons::svg( 'heart' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( '' !== trim( (string) ( $s['mobile_legal'] ?? '' ) ) ) {
			echo '<p class="lc-hdr__mlegal">' . nl2br( esc_html( trim( (string) $s['mobile_legal'] ) ) ) . '</p>';
		}
		if ( '' !== trim( (string) $s['mobile_info'] ) ) {
			echo '<p class="lc-hdr__minfo">' . nl2br( esc_html( $s['mobile_info'] ) ) . '</p>';
		}
		echo '</div>' . $catalog . '</div></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in Catalog_Menu.
	}

	/** Category tree for the catalog; the gift category is left out when the gift page item stands for it. */
	private function category_nodes( array $s ): array {
		$nodes = Category_Tree::nodes( 'yes' === ( $s['catalog_hide_empty'] ?? '' ) );
		$gift  = null === $this->gift_node( $s ) ? 0 : Gift_Catalog::category_id();
		return $gift ? array_values( array_filter( $nodes, static fn( array $node ): bool => $gift !== $node['id'] ) ) : $nodes;
	}

	/** Catalog item of the gift page in the Category_Tree::nodes() format; null without a link. */
	private function gift_node( array $s ): ?array {
		$url = (string) ( $s['gift_link']['url'] ?? '' );
		if ( '' === $url ) {
			return null;
		}
		$kind = static fn( string $key, string $name ): array => array( 'id' => 'gift-' . $key, 'name' => $name, 'url' => add_query_arg( 'lc-kind', $key, $url ) . '#lc-gift', 'children' => array() );
		return array(
			'id'       => 'gift',
			'name'     => (string) $s['gift_title'],
			'url'      => $url,
			'icon'     => 'gift',
			'children' => array( $kind( Gift_Catalog::ECERT, (string) $s['gift_ecert'] ), $kind( Gift_Catalog::CARD, (string) $s['gift_card'] ) ),
		);
	}

	/** Phone catalog: brands page first, categories, gift page last (plain links, no screens of their own). */
	private function phone_nodes( array $s, array $nodes ): array {
		$brands = (string) ( $s['brands_link']['url'] ?? '' );
		$gift   = $this->gift_node( $s );
		return array_merge(
			'' !== $brands ? array( array( 'id' => 'brands', 'name' => (string) $s['brands_title'], 'url' => $brands, 'children' => array() ) ) : array(),
			$nodes,
			$gift ? array( array( 'children' => array() ) + $gift ) : array()
		);
	}

	private function catalog_screens( array $s, string $id, array $nodes ): string {
		return Catalog_Menu::html(
			$id,
			$this->phone_nodes( $s, $nodes ),
			array(
				'title'   => (string) $s['catalog_title'],
				'all'     => (string) $s['catalog_all'],
				'all_url' => (string) ( $s['catalog_link']['url'] ?? '' ),
				'see_all' => (string) $s['catalog_see_all'],
				'back'    => (string) $s['back_label'],
			)
		);
	}

	private function mega_menu( array $s, string $id, array $nodes ): string {
		$brands = 'yes' === ( $s['mega_brands'] ?? '' ) ? Term_Query::terms( 'product_brand', array( 'orderby' => 'name', 'hide_empty' => true ) ) : array();
		$gift   = $this->gift_node( $s );
		return Mega_Menu::html(
			$id,
			$gift ? array_merge( $nodes, array( $gift ) ) : $nodes,
			$brands,
			array(
				'label'      => (string) $s['catalog_btn'],
				'see_all'    => (string) $s['catalog_see_all'],
				'brands'     => (string) $s['brands_title'],
				'brands_url' => (string) ( $s['brands_link']['url'] ?? '' ),
				'search'     => (string) $s['brands_search'],
				'empty'      => (string) $s['brands_empty'],
				'az'         => (string) $s['brands_az'],
			)
		);
	}

	/** WooCommerce mini cart: div.widget_shopping_cart_content is refreshed by cart fragments. */
	private function render_cart_drawer( array $s, string $id ): void {
		printf( '<div class="lc-hdr__drawer lc-hdr__drawer--right" id="%1$s-cart" role="dialog" aria-modal="true" aria-labelledby="%1$s-cart-title" hidden data-lc-drawer data-lc-cart-drawer>', esc_attr( $id ) );
		echo '<div class="lc-hdr__scrim" data-lc-close></div><div class="lc-hdr__panel">';
		printf( '<div class="lc-hdr__panel-head"><h2 class="lc-hdr__panel-title" id="%1$s-cart-title">%2$s</h2><button type="button" class="lc-hdr__icon" aria-label="%3$s" data-lc-close>%4$s</button></div>', esc_attr( $id ), esc_html( $s['drawer_title'] ), esc_attr( $s['close_label'] ), Icons::svg( 'close' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="lc-hdr__mini" aria-live="polite"><div class="widget_shopping_cart_content">';
		if ( function_exists( 'woocommerce_mini_cart' ) && WC()->cart ) {
			woocommerce_mini_cart();
		}
		echo '</div></div></div></div>';
	}
}
