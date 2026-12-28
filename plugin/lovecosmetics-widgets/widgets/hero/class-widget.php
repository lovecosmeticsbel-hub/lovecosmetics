<?php
/**
 * LC Hero — first screen as a bento grid: a main block (one slide or a slider) plus side tiles
 * (photo with glass caption, promo number with code, product of the week, plain image banner, brand list).
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Brands\Brand_Profile;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Brand_Cards;
use LoveCosmetics\Widgets\Components\Card_Data;
use LoveCosmetics\Widgets\Components\Chip;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Link_Target;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Components\Term_Context;
use LoveCosmetics\Widgets\Components\Term_Lead;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

class Hero extends Widget_Base {

	/** Tile type → render method. */
	private const TILE_RENDERERS = array(
		'photo'   => 'render_photo_tile',
		'promo'   => 'render_promo_tile',
		'product' => 'render_product_tile',
		'image'   => 'render_image_tile',
		'brands'  => 'render_brands_tile',
	);

	protected function slug(): string {
		return 'hero';
	}

	public function get_title() {
		return esc_html__( 'LC Первый экран (Hero)', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-slider-push';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'hero', 'баннер', 'слайдер', 'slider', 'bento', 'первый экран' ) );
	}

	protected function extra_scripts(): array {
		return array( Assets::CAROUSEL_HANDLE, Assets::COPY_HANDLE );
	}

	protected function register_controls() {
		$this->register_slides_controls();
		$this->register_term_controls();
		$this->register_tiles_controls();
		$this->register_brands_controls();
		$this->register_layout_controls();

		$this->register_main_style_controls();
		$this->register_tile_style_controls();
		$this->add_button_style_controls( 'hero_btn', '{{WRAPPER}} .lc-hero__btn', esc_html__( 'Кнопка главного блока', 'lovecosmetics-widgets' ) );
	}

	/* ── Content ────────────────────────────────────────────────────── */

	private function register_slides_controls(): void {
		$this->start_controls_section( 'section_slides', array( 'label' => esc_html__( 'Главный блок', 'lovecosmetics-widgets' ) ) );

		$r = new Repeater();
		$r->start_controls_tabs( 'slide_tabs' );
		$r->start_controls_tab( 'slide_tab_text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ) ) );
		$r->add_control( 'chip', array( 'label' => esc_html__( 'Метка над заголовком', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT ) );
		$r->add_control( 'chip_icon', array( 'label' => esc_html__( 'Значок метки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => Chip::options() ) );
		$r->add_control( 'title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Перенос строки = перенос в заголовке.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3, 'dynamic' => array( 'active' => true ) ) );
		$r->add_control( 'text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ) );
		$r->add_control( 'btn_text', array( 'label' => esc_html__( 'Кнопка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'separator' => 'before' ) );
		$r->add_control( 'btn_style', array( 'label' => esc_html__( 'Вид кнопки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'light', 'options' => $this->button_variants() ) );
		Link_Target::add_controls( $r, 'btn_', array(), esc_html__( 'Кнопка ведёт', 'lovecosmetics-widgets' ) );
		$r->add_control( 'disc_text', array( 'label' => esc_html__( 'Круглая метка', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Например «новинка PDRN». Пусто — не показывать.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'separator' => 'before' ) );
		Link_Target::add_controls( $r, 'disc_', array(), esc_html__( 'Метка ведёт', 'lovecosmetics-widgets' ) );
		$r->end_controls_tab();

		$r->start_controls_tab( 'slide_tab_look', array( 'label' => esc_html__( 'Вид', 'lovecosmetics-widgets' ) ) );
		$r->add_control( 'image', array( 'label' => esc_html__( 'Изображение товара', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'PNG без фона лучше всего.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$r->add_control( 'image_mobile', array( 'label' => esc_html__( 'Изображение для телефона', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$r->add_control( 'bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => 'background-color: {{VALUE}};' ) ) );
		$r->add_control( 'color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => 'color: {{VALUE}};' ) ) );
		$r->end_controls_tab();
		$r->end_controls_tabs();

		$this->add_control(
			'slides',
			array(
				'label'       => esc_html__( 'Слайды (больше одного — слайдер)', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array(
						'chip'      => 'Korean skincare',
						'chip_icon' => 'korea',
						'title'     => "Сияние\nкожи без\nфильтров",
						'text'      => 'Сыворотки, тонеры и маски из Кореи — подбираем уход под ваш тип кожи.',
						'btn_text'  => 'Смотреть каталог',
						'btn_style' => 'light',
						'disc_text' => "новинка\nPDRN",
					),
				),
			)
		);
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег заголовка первого слайда', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Один H1 на страницу. Остальные слайды получают H2.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h1', 'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'p' => 'p' ) ) );
		$this->add_control( 'autoplay', array( 'label' => esc_html__( 'Автопрокрутка слайдов', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'autoplay_speed', array( 'label' => esc_html__( 'Интервал, мс', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 2000, 'step' => 500, 'default' => 6000, 'condition' => array( 'autoplay' => 'yes' ) ) );
		$this->end_controls_section();
	}

	private function register_term_controls(): void {
		$this->start_controls_section( 'section_term', array( 'label' => esc_html__( 'Данные бренда или категории', 'lovecosmetics-widgets' ) ) );
		Term_Context::add_controls( $this, 'term_', 'none', esc_html__( 'Не использовать', 'lovecosmetics-widgets' ) );
		$this->add_control( 'term_note', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Пустые поля первого слайда заполнятся из бренда или категории: метка — подписью бренда, заголовок — названием, текст — описанием, изображение — фото самого популярного товара (иначе миниатюрой). В тексте кнопки {count} заменится числом товаров.', 'lovecosmetics-widgets' ), 'content_classes' => 'elementor-descriptor', 'condition' => array( 'term_source!' => 'none' ) ) );
		$this->add_control( 'count_forms', array( 'label' => esc_html__( 'Слово после {count} для 1, 2, 5', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'средство, средства, средств', 'condition' => array( 'term_source!' => 'none' ) ) );
		$this->end_controls_section();
	}

	private function register_tiles_controls(): void {
		$this->start_controls_section( 'section_tiles', array( 'label' => esc_html__( 'Плитки справа', 'lovecosmetics-widgets' ) ) );

		$r = new Repeater();
		$r->add_control(
			'type',
			array(
				'label'   => esc_html__( 'Тип плитки', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'photo',
				'options' => array(
					'photo'   => esc_html__( 'Фото с подписью', 'lovecosmetics-widgets' ),
					'promo'   => esc_html__( 'Акция (крупная цифра, промокод)', 'lovecosmetics-widgets' ),
					'product' => esc_html__( 'Товар недели', 'lovecosmetics-widgets' ),
					'image'   => esc_html__( 'Картинка-баннер', 'lovecosmetics-widgets' ),
					'brands'  => esc_html__( 'Бренды (список — в разделе «Плитка „Бренды“»)', 'lovecosmetics-widgets' ),
				),
			)
		);
		$r->add_control( 'label', array( 'label' => esc_html__( 'Подпись', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'condition' => array( 'type' => array( 'photo', 'product', 'image', 'brands' ) ) ) );
		$r->add_control( 'sublabel', array( 'label' => esc_html__( 'Вторая строка подписи', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'condition' => array( 'type' => array( 'photo', 'brands' ) ) ) );
		$r->add_control( 'brand_label', array( 'label' => esc_html__( 'Бренд над подписью', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Бренд или фото упаковки превращают плитку в рекламную: внизу панель с товаром и текстом.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'condition' => array( 'type' => 'photo' ) ) );
		$r->add_control( 'product_image', array( 'label' => esc_html__( 'Фото упаковки', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'PNG или WebP с прозрачным фоном, вертикальное.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ), 'condition' => array( 'type' => 'photo' ) ) );
		$r->add_control( 'number', array( 'label' => esc_html__( 'Крупный текст', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — скидка выбранного товара, например «−59%».', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'condition' => array( 'type' => 'promo' ) ) );
		$r->add_control( 'text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'condition' => array( 'type' => 'promo' ) ) );
		$r->add_control( 'code', array( 'label' => esc_html__( 'Промокод', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'condition' => array( 'type' => 'promo' ) ) );
		$r->add_control( 'cta', array( 'label' => esc_html__( 'Текст кнопки', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Показывается, когда у плитки есть ссылка и нет промокода.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Все акции', 'lovecosmetics-widgets' ), 'condition' => array( 'type' => 'promo' ) ) );
		$r->add_control( 'product', array( 'label' => esc_html__( 'Товар', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Фото, название и цена берутся из WooCommerce. Для акции — фото и скидка.', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product', 'multiple' => false, 'label_block' => true, 'condition' => array( 'type' => array( 'product', 'promo' ) ) ) );
		$r->add_control( 'image', array( 'label' => esc_html__( 'Изображение', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Для товара и акции — необязательно: заменит фото товара.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ), 'condition' => array( 'type!' => 'brands' ) ) );
		$r->add_control( 'image_alt', array( 'label' => esc_html__( 'Alt изображения', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'condition' => array( 'type' => array( 'photo', 'image' ) ) ) );
		Link_Target::add_controls( $r, '', array( 'type' => array( 'photo', 'image', 'promo' ) ) );
		$r->add_control( 'rows', array( 'label' => esc_html__( 'Высота', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => '1', 'options' => array( '1' => esc_html__( '1 ряд', 'lovecosmetics-widgets' ), '2' => esc_html__( '2 ряда', 'lovecosmetics-widgets' ) ), 'separator' => 'before' ) );
		$r->add_control( 'bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => 'background-color: {{VALUE}};' ) ) );
		$r->add_control( 'color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => 'color: {{VALUE}};' ) ) );

		$this->add_control(
			'tiles',
			array(
				'label'       => esc_html__( 'Плитки', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ label || number || type }}}',
				'default'     => array(
					array( 'type' => 'photo', 'label' => 'Ритуал очищения', 'sublabel' => 'Энзимная пудра с рисом', 'rows' => '2' ),
					array( 'type' => 'promo', 'number' => '−20%', 'text' => "на второе средство\nиз серии Anua Peach", 'code' => 'PEACH20', 'rows' => '1' ),
					array( 'type' => 'product', 'label' => 'Маска недели', 'rows' => '1' ),
				),
			)
		);
		$this->end_controls_section();
	}

	/** Brands of the «Бренды» tile: Elementor has no repeater inside a repeater, so the list is a section of its own. */
	private function register_brands_controls(): void {
		$this->start_controls_section( 'section_brands', array( 'label' => esc_html__( 'Плитка «Бренды»', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		$r->add_control( 'brand', array( 'label' => esc_html__( 'Бренд', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Полоса ведёт на страницу этого бренда.', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => Brand_Cards::TAXONOMY, 'multiple' => false, 'label_block' => true ) );
		$r->add_control( 'title', array( 'label' => esc_html__( 'Название', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — название бренда из WooCommerce.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'desc', array( 'label' => esc_html__( 'Короткое описание', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2 ) );
		$r->add_control( 'image', array( 'label' => esc_html__( 'Фото', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Горизонтальное 3:2, товары справа: текст слева. Пусто — фото самого продаваемого товара бренда.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$r->add_control( 'bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'В цвет левого края фото: фото плавно переходит в фон.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lc-hero__brand' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control(
			'brands',
			array(
				'label'       => esc_html__( 'Бренды', 'lovecosmetics-widgets' ),
				'description' => esc_html__( 'Показываются в плитке с типом «Бренды». Лучше всего смотрятся три; порядок меняется перетаскиванием.', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ title || "' . esc_html__( 'Бренд', 'lovecosmetics-widgets' ) . '" }}}',
			)
		);
		$this->end_controls_section();
	}

	private function register_layout_controls(): void {
		$this->start_controls_section( 'section_layout', array( 'label' => esc_html__( 'Сетка', 'lovecosmetics-widgets' ) ) );
		$this->add_responsive_control(
			'grid_cols',
			array(
				'label'          => esc_html__( 'Ширины колонок', 'lovecosmetics-widgets' ),
				'description'    => esc_html__( 'Первая колонка — главный блок. Например «1.25fr 1fr .8fr».', 'lovecosmetics-widgets' ),
				'type'           => Controls_Manager::TEXT,
				'default'        => '1.25fr 1fr .8fr',
				'tablet_default' => '1fr 1fr',
				'mobile_default' => '1fr',
				'selectors'      => array( '{{WRAPPER}} .lc-hero' => 'grid-template-columns: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control( 'row_h', array( 'label' => esc_html__( 'Высота ряда', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 160, 'max' => 600 ) ), 'selectors' => array( '{{WRAPPER}} .lc-hero' => '--lc-hero-row: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'grid_gap', array( 'label' => esc_html__( 'Расстояние между блоками', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 48 ) ), 'selectors' => array( '{{WRAPPER}} .lc-hero' => 'gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'aria_label', array( 'label' => esc_html__( 'Название области для скринридеров', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Главное', 'lovecosmetics-widgets' ) ) );
		$this->end_controls_section();
	}

	/* ── Style ──────────────────────────────────────────────────────── */

	private function register_main_style_controls(): void {
		$this->start_controls_section( 'style_main', array( 'label' => esc_html__( 'Главный блок', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'main_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-hero__slide' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'main_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-hero__slide' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'main_img_size', array( 'label' => esc_html__( 'Размер изображения товара', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 120, 'max' => 600 ) ), 'selectors' => array( '{{WRAPPER}} .lc-hero__img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'main_padding', array( 'label' => esc_html__( 'Внутренние отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-hero__slide' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'main_min_h', array( 'label' => esc_html__( 'Мин. высота', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 200, 'max' => 900 ) ), 'selectors' => array( '{{WRAPPER}} .lc-hero__main' => 'min-height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'radius', array( 'label' => esc_html__( 'Скругление блоков', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-hero' => '--lc-hero-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-hero__title', 'separator' => 'before' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'text_typo', 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-hero__text' ) );
		$this->add_control( 'text_color', array( 'label' => esc_html__( 'Цвет текста под заголовком', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-hero__text' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'img_size', array( 'label' => esc_html__( 'Размер изображения', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 120, 'max' => 600 ) ), 'selectors' => array( '{{WRAPPER}} .lc-hero__img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ), 'separator' => 'before' ) );
		$this->add_control( 'disc_bg', array( 'label' => esc_html__( 'Круглая метка: фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-hero__disc' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'disc_color', array( 'label' => esc_html__( 'Круглая метка: текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-hero__disc' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	private function register_tile_style_controls(): void {
		$this->start_controls_section( 'style_tiles', array( 'label' => esc_html__( 'Плитки', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'num_typo', 'label' => esc_html__( 'Крупный текст акции', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-hero__num' ) );
		$this->add_control( 'num_color', array( 'label' => esc_html__( 'Цвет крупного текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-hero__num' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'glass_bg', array( 'label' => esc_html__( 'Подпись на фото: фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-hero__glass' => 'background-color: {{VALUE}};' ), 'separator' => 'before' ) );
		$this->add_control( 'go_bg', array( 'label' => esc_html__( 'Кнопка-стрелка: фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-hero__go' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'photo_filter', array( 'label' => esc_html__( 'Тёплый фильтр на фото', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'lc-hero-warm-' ) );
		$this->end_controls_section();
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s      = $this->get_settings_for_display();
		$slides = array_values( (array) $s['slides'] );
		$tiles  = array_values( (array) $s['tiles'] );
		$term   = Term_Context::resolve( $s );
		if ( $term && $slides ) {
			$slides[0] = $this->with_term( $slides[0], $term, $s );
		}

		if ( ! $slides && ! $tiles ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Hero: добавьте слайд или плитку.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}

		printf( '<section class="lc lc-hero" aria-label="%s">', esc_attr( $s['aria_label'] ?: __( 'Главное', 'lovecosmetics-widgets' ) ) );
		if ( $slides ) {
			$this->render_main( $slides, $s );
		}
		foreach ( $tiles as $index => $tile ) {
			$method = self::TILE_RENDERERS[ $tile['type'] ?? '' ] ?? null;
			if ( $method ) {
				$this->$method( $tile, (int) $index );
			}
		}
		echo '</section>';
	}

	/** Fills the empty fields of a slide from the bound category or brand. */
	private function with_term( array $slide, \WP_Term $term, array $s ): array {
		if ( '' === trim( (string) $slide['title'] ) ) {
			$slide['title'] = $term->name;
		}
		if ( '' === trim( (string) $slide['text'] ) ) {
			$slide['text'] = Term_Lead::first_paragraph( $term->description );
		}
		if ( '' === trim( (string) ( $slide['chip'] ?? '' ) ) ) {
			$slide['chip'] = Brand_Profile::tagline( $term );
		}
		if ( empty( $slide['image']['id'] ) ) {
			$thumb          = Term_Query::product_image_id( $term ) ?: Term_Query::image_id( $term );
			$slide['image'] = $thumb ? array( 'id' => $thumb, 'url' => '' ) : $slide['image'];
		}
		if ( str_contains( (string) $slide['btn_text'], '{count}' ) ) {
			$count             = Term_Query::count_label( Term_Context::product_count( $term ), Term_Context::forms( (string) $s['count_forms'] ) );
			$slide['btn_text'] = str_replace( '{count}', $count, $slide['btn_text'] );
		}
		return $slide;
	}

	private function render_main( array $slides, array $s ): void {
		if ( 1 === count( $slides ) ) {
			echo '<div class="lc-hero__main">';
			$this->render_slide( $slides[0], 0, $s, 'div' );
			echo '</div>';
			return;
		}
		$track_id = 'lc-hero-' . $this->get_id();
		$opts     = array( 'autoplay' => 'yes' === $s['autoplay'] ? max( 2000, (int) $s['autoplay_speed'] ) : 0, 'loop' => true );
		printf( '<div class="lc-hero__main lc-hero__main--slider" data-lc-carousel="%s" data-lc-dot-label="%s">', esc_attr( wp_json_encode( $opts ) ), esc_attr__( 'Слайд', 'lovecosmetics-widgets' ) );
		printf( '<ul class="lc-track lc-track--carousel lc-hero__track" id="%s" tabindex="0" aria-roledescription="carousel" aria-label="%s">', esc_attr( $track_id ), esc_attr( $s['aria_label'] ?: __( 'Главное', 'lovecosmetics-widgets' ) ) );
		foreach ( $slides as $index => $slide ) {
			$this->render_slide( $slide, (int) $index, $s, 'li' );
		}
		echo '</ul><div class="lc-nav lc-hero__nav"><div class="lc-dots"></div></div></div>';
	}

	private function render_slide( array $slide, int $index, array $s, string $tag ): void {
		$title_tag = 0 === $index ? ( in_array( $s['title_tag'], array( 'h1', 'h2', 'p' ), true ) ? $s['title_tag'] : 'h1' ) : 'h2';
		printf( '<%1$s class="lc-hero__slide elementor-repeater-item-%2$s">', tag_escape( $tag ), esc_attr( $slide['_id'] ) );
		if ( '' !== trim( (string) $slide['chip'] ) ) {
			echo Chip::render( (string) $slide['chip'], (string) ( $slide['chip_icon'] ?? '' ), 'lc-hero__chip' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
		if ( '' !== trim( (string) $slide['title'] ) ) {
			printf( '<%1$s class="lc-h1 lc-hero__title">%2$s</%1$s>', tag_escape( $title_tag ), nl2br( esc_html( $slide['title'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped before nl2br.
		}
		if ( '' !== trim( (string) $slide['text'] ) ) {
			echo '<p class="lc-hero__text">' . esc_html( $slide['text'] ) . '</p>';
		}
		$btn = Link_Target::resolve( $slide, 'btn_' );
		if ( '' !== trim( (string) $slide['btn_text'] ) && ! empty( $btn['url'] ) ) {
			$variant = array_key_exists( $slide['btn_style'], $this->button_variants() ) ? $slide['btn_style'] : 'light';
			echo $this->link_open( 'hero_btn_' . $index, $btn, 'lc-btn lc-btn--' . $variant . ' lc-hero__btn' ) . esc_html( $slide['btn_text'] ) . ( 'link' !== $variant ? Icons::svg( 'arrow' ) : '' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- link_open escapes.
		}
		$this->render_disc( $slide, $index );
		echo $this->picture( $slide, 'lc-hero__img', 'woocommerce_single', 0 === $index ); // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
		printf( '</%s>', tag_escape( $tag ) );
	}

	private function render_disc( array $slide, int $index ): void {
		$text = trim( (string) $slide['disc_text'] );
		if ( '' === $text ) {
			return;
		}
		$link    = Link_Target::resolve( $slide, 'disc_' );
		$content = nl2br( esc_html( $text ) );
		if ( empty( $link['url'] ) ) {
			echo '<span class="lc-hero__disc">' . $content . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped before nl2br.
			return;
		}
		echo $this->link_open( 'hero_disc_' . $index, $link, 'lc-hero__disc' ) . $content . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
	}

	/* ── Tiles ──────────────────────────────────────────────────────── */

	/** Opening tag of a tile: a link when it leads somewhere, a div otherwise. */
	private function tile_open( array $tile, int $index, string $type, array $link ): string {
		$classes = sprintf( 'lc-hero__tile lc-hero__tile--%s lc-hero__tile--rows-%d elementor-repeater-item-%s', $type, '2' === ( $tile['rows'] ?? '1' ) ? 2 : 1, $tile['_id'] );
		return empty( $link['url'] ) ? '<div class="' . esc_attr( $classes ) . '">' : $this->link_open( 'hero_tile_' . $index, $link, $classes );
	}

	private function tile_close( array $link ): string {
		return empty( $link['url'] ) ? '</div>' : '</a>';
	}

	private function render_photo_tile( array $tile, int $index ): void {
		$link = Link_Target::resolve( $tile );
		if ( '' !== trim( (string) ( $tile['brand_label'] ?? '' ) ) || ! empty( $tile['product_image']['id'] ) ) {
			$this->render_campaign_tile( $tile, $index, $link );
			return;
		}
		echo $this->tile_open( $tile, $index, 'photo', $link ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
		echo $this->tile_image( $tile, 'large', (string) $tile['image_alt'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( '' !== trim( $tile['label'] . $tile['sublabel'] ) ) {
			printf(
				'<span class="lc-hero__glass"><span><b>%1$s</b>%2$s</span>%3$s</span>',
				esc_html( $tile['label'] ),
				esc_html( $tile['sublabel'] ),
				empty( $link['url'] ) ? '' : '<span class="lc-hero__go">' . Icons::svg( 'arrow-ur' ) . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput
			);
		}
		echo $this->tile_close( $link ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/** Photo tile as a small ad: the photo above, a panel with the packshot, brand, title and text below. */
	private function render_campaign_tile( array $tile, int $index, array $link ): void {
		$pack_id = (int) ( $tile['product_image']['id'] ?? 0 );
		$pack    = $pack_id ? wp_get_attachment_image( $pack_id, 'large', false, array( 'class' => 'lc-hero__ad-pack', 'alt' => '', 'sizes' => '130px' ) ) : '';
		$line    = static fn( string $tag, string $class, $text ) => '' !== trim( (string) $text ) ? sprintf( '<%1$s class="%2$s">%3$s</%1$s>', $tag, $class, esc_html( $text ) ) : '';

		echo $this->tile_open( $tile, $index, 'photo lc-hero__tile--ad', $link ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
		echo $this->tile_image( $tile, 'large', (string) $tile['image_alt'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		printf(
			'<span class="lc-hero__ad%1$s">%2$s<span class="lc-hero__ad-text">%3$s%4$s%5$s</span>%6$s</span>',
			$pack ? ' lc-hero__ad--pack' : '',
			$pack, // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
			$line( 'span', 'lc-hero__ad-brand', $tile['brand_label'] ?? '' ), // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in $line.
			$line( 'b', 'lc-hero__ad-title', $tile['label'] ?? '' ), // phpcs:ignore WordPress.Security.EscapeOutput
			$line( 'span', 'lc-hero__ad-desc', $tile['sublabel'] ?? '' ), // phpcs:ignore WordPress.Security.EscapeOutput
			empty( $link['url'] ) ? '' : '<span class="lc-hero__go">' . Icons::svg( 'arrow-ur' ) . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput
		);
		echo $this->tile_close( $link ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	private function render_promo_tile( array $tile, int $index ): void {
		$product = $this->tile_product( $tile );
		$code    = trim( (string) $tile['code'] );
		$link    = Link_Target::resolve( $tile );
		$link    = empty( $link['url'] ) && $product ? array( 'url' => $product->get_permalink() ) : $link;
		// A promo code button cannot live inside a link, so a tile with a code is never a link.
		$link = '' !== $code ? array( 'url' => '' ) : $link;
		echo $this->tile_open( $tile, $index, 'promo', $link ); // phpcs:ignore WordPress.Security.EscapeOutput
		$image = $this->product_image( $tile, $product, 'woocommerce_single', 'lc-hero__promo-img' );
		echo $image; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
		echo '<span class="lc-hero__promo-body' . ( '' !== $image ? ' lc-hero__promo-body--img' : '' ) . '">';
		$number = $this->promo_number( $tile, $product );
		if ( '' !== $number ) {
			echo '<span class="lc-hero__num">' . esc_html( $number ) . '</span>';
		}
		if ( '' !== trim( (string) $tile['text'] ) ) {
			echo '<span class="lc-hero__promo-text">' . nl2br( esc_html( $tile['text'] ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped before nl2br.
		}
		echo '</span>';
		if ( '' !== $code ) {
			echo $this->promo_code_html( $code, 'lc-hero__code' ); // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( ! empty( $link['url'] ) && '' !== trim( (string) ( $tile['cta'] ?? '' ) ) ) {
			printf( '<span class="lc-hero__cta">%s<span class="lc-hero__go">%s</span></span>', esc_html( $tile['cta'] ), Icons::svg( 'arrow-ur' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- icon markup.
		}
		echo $this->tile_close( $link ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/** The big text: as typed, else the picked product's discount ("−59%"), else nothing. */
	private function promo_number( array $tile, ?\WC_Product $product ): string {
		$typed = trim( (string) $tile['number'] );
		if ( '' !== $typed || ! $product ) {
			return $typed;
		}
		$discount = Card_Data::discount( $product );
		return $discount > 0 ? '−' . $discount . '%' : '';
	}

	private function render_product_tile( array $tile, int $index ): void {
		$product = $this->tile_product( $tile );
		$link    = array( 'url' => $product ? $product->get_permalink() : '' );
		echo $this->tile_open( $tile, $index, 'product', $link ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( '' !== trim( (string) $tile['label'] ) ) {
			echo '<span class="lc-hero__label">' . esc_html( $tile['label'] ) . '</span>';
		}
		echo $this->product_image( $tile, $product, 'woocommerce_single', 'lc-hero__tile-img' ); // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
		if ( $product ) {
			$price = Card_Data::price( $product, true );
			printf(
				'<span class="lc-hero__glass lc-hero__pinfo"><span><span class="lc-hero__pname">%1$s</span><span class="lc-hero__price">%2$s%3$s</span></span><span class="lc-hero__go">%4$s</span></span>',
				esc_html( $product->get_name() ),
				wp_kses_post( $price['current'] ),
				'' !== $price['regular'] ? '<s>' . wp_kses_post( $price['regular'] ) . '</s>' : '',
				Icons::svg( 'arrow-ur' ) // phpcs:ignore WordPress.Security.EscapeOutput -- icon markup.
			);
		}
		echo $this->tile_close( $link ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/** The tile's product when it is visible in the shop, else null. */
	private function tile_product( array $tile ): ?\WC_Product {
		$id      = Term_Query::ids( $tile['product'] ?? '' )[0] ?? 0;
		$product = $id ? wc_get_product( $id ) : null;
		return $product && $product->is_visible() ? $product : null;
	}

	/** The tile's own image, else the product photo. */
	private function product_image( array $tile, ?\WC_Product $product, string $size, string $class ): string {
		$image_id = (int) ( $tile['image']['id'] ?? 0 ) ?: ( $product ? (int) $product->get_image_id() : 0 );
		if ( ! $image_id ) {
			return '';
		}
		return (string) wp_get_attachment_image( $image_id, $size, false, array( 'class' => $class, 'alt' => $product ? $product->get_name() : '', 'loading' => 'lazy' ) );
	}

	private function render_image_tile( array $tile, int $index ): void {
		$link = Link_Target::resolve( $tile );
		echo $this->tile_open( $tile, $index, 'image', $link ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo $this->tile_image( $tile, 'large', (string) ( $tile['image_alt'] ?: $tile['label'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( '' !== trim( (string) $tile['label'] ) ) {
			echo '<span class="lc-hero__label">' . esc_html( $tile['label'] ) . '</span>';
		}
		echo $this->tile_close( $link ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/** Brands one under another, each strip leads to its brand page. */
	private function render_brands_tile( array $tile, int $index ): void {
		$cards = Brand_Cards::resolve( (array) $this->get_settings_for_display( 'brands' ) );
		if ( ! $cards ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc-empty">' . esc_html__( 'Выберите бренды в разделе «Плитка „Бренды“».', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$title = trim( (string) ( $tile['label'] ?? '' ) );
		$text  = trim( (string) ( $tile['sublabel'] ?? '' ) );

		echo $this->tile_open( $tile, $index, 'brands', array() ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
		if ( '' !== $title . $text ) {
			printf(
				'<div class="lc-hero__brands-head">%1$s%2$s</div>',
				'' !== $title ? '<h2 class="lc-hero__brands-title">' . esc_html( $title ) . '</h2>' : '', // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
				'' !== $text ? '<p class="lc-hero__brands-text">' . esc_html( $text ) . '</p>' : '' // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
			);
		}
		echo '<ul class="lc-hero__brands">';
		foreach ( $cards as $card ) {
			$desc     = trim( (string) ( $card['item']['desc'] ?? '' ) );
			$image_id = (int) ( $card['item']['image']['id'] ?? 0 ) ?: Term_Query::product_image_id( $card['term'] );
			printf(
				'<li class="elementor-repeater-item-%1$s"><a class="lc-hero__brand" href="%2$s">%3$s<span class="lc-hero__brand-text"><b class="lc-hero__brand-name">%4$s</b>%5$s</span><span class="lc-hero__go" aria-hidden="true">%6$s</span></a></li>',
				esc_attr( $card['item']['_id'] ?? '' ),
				esc_url( $card['url'] ),
				$image_id ? wp_get_attachment_image( $image_id, 'large', false, array( 'class' => 'lc-hero__brand-img', 'alt' => '', 'loading' => 'eager', 'sizes' => '340px' ) ) : '', // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
				esc_html( $card['name'] ),
				esc_html( $desc ),
				Icons::svg( 'arrow-ur' ) // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
			);
		}
		echo '</ul>' . $this->tile_close( array() ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/* ── Helpers ────────────────────────────────────────────────────── */

	private function tile_image( array $tile, string $size, string $alt ): string {
		$id = (int) ( $tile['image']['id'] ?? 0 );
		return $id ? wp_get_attachment_image( $id, $size, false, array( 'class' => 'lc-hero__tile-img', 'alt' => $alt, 'fetchpriority' => 'high', 'loading' => 'eager' ) ) : '';
	}

	/** Slide image with optional phone source. The first slide is the LCP candidate: no lazy-loading. */
	private function picture( array $slide, string $class, string $size, bool $priority ): string {
		$id = (int) ( $slide['image']['id'] ?? 0 );
		if ( ! $id ) {
			return '';
		}
		$attrs  = array( 'class' => $class, 'alt' => '' ) + ( $priority ? array( 'fetchpriority' => 'high', 'loading' => 'eager' ) : array( 'loading' => 'lazy' ) );
		$img    = wp_get_attachment_image( $id, $size, false, $attrs );
		$mobile = (int) ( $slide['image_mobile']['id'] ?? 0 );
		$source = $mobile ? sprintf( '<source media="(max-width:767px)" srcset="%s">', esc_attr( (string) wp_get_attachment_image_url( $mobile, $size ) ) ) : '';
		return '<picture class="lc-hero__pic">' . $source . $img . '</picture>';
	}

	/** "<a …>" with Elementor link attributes (target, nofollow, custom attributes). */
	private function link_open( string $key, array $link, string $class ): string {
		$this->add_link_attributes( $key, $link );
		$this->add_render_attribute( $key, 'class', $class );
		return '<a ' . $this->get_render_attribute_string( $key ) . '>';
	}
}
