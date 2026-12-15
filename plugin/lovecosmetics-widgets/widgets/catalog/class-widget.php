<?php
/**
 * LC Каталог: product listing with filters, sorting and pagination. Works on any page
 * (scope: all products, a category, a brand or sale) and on WooCommerce archives, where
 * "auto" scope follows the category or brand being viewed. Also lists product search
 * results for the query in ?q= (see Catalog_Request::SEARCH_VAR).
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Catalog\Catalog_Facets;
use LoveCosmetics\Widgets\Catalog\Catalog_Query;
use LoveCosmetics\Widgets\Catalog\Catalog_Request;
use LoveCosmetics\Widgets\Catalog\Filters_View;
use LoveCosmetics\Widgets\Components\Card_Controls;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Product_Card;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Components\Term_Context;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

class Catalog extends Widget_Base {

	use Card_Controls;

	/** Sorting keys with their default labels; an empty label hides the option. */
	private const SORT_DEFAULTS = array(
		'popularity' => 'По популярности',
		'date'       => 'Сначала новые',
		'price'      => 'Сначала дешевле',
		'price-desc' => 'Сначала дороже',
		'rating'     => 'По рейтингу',
		'menu_order' => '',
	);

	protected function slug(): string {
		return 'catalog';
	}

	public function get_title() {
		return esc_html__( 'LC Каталог', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-products-archive';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'каталог', 'фильтры', 'сортировка', 'catalog', 'shop', 'archive', 'woocommerce' ) );
	}

	protected function extra_styles(): array {
		return array( Assets::CARD_HANDLE );
	}

	protected function extra_scripts(): array {
		return array( Assets::CART_HANDLE );
	}

	protected function register_controls() {
		$this->add_heading_controls( array( 'show' => '', 'title' => esc_html__( 'Средства {term}', 'lovecosmetics-widgets' ), 'subtitle' => '' ) );
		$this->register_scope_controls();
		$this->register_filter_controls();
		$this->register_toolbar_controls();
		$this->register_search_controls();
		$this->register_card_controls();
		$this->register_texts_controls();

		$this->add_heading_style_controls();
		$this->register_layout_style_controls();
		$this->register_filters_style_controls();
		$this->register_card_style_controls();
		$this->register_price_style_controls();
		$this->register_badge_style_controls();
		$this->register_pagination_style_controls();
	}

	/* ── Content controls ───────────────────────────────────────────── */

	private function register_scope_controls(): void {
		$this->start_controls_section( 'section_scope', array( 'label' => esc_html__( 'Товары', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'scope',
			array(
				'label'   => esc_html__( 'Какие товары', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'     => esc_html__( 'Авто: категория или бренд страницы, иначе все', 'lovecosmetics-widgets' ),
					'all'      => esc_html__( 'Все товары', 'lovecosmetics-widgets' ),
					'category' => esc_html__( 'Категории', 'lovecosmetics-widgets' ),
					'brand'    => esc_html__( 'Бренды', 'lovecosmetics-widgets' ),
					'sale'     => esc_html__( 'Товары со скидкой', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'category_ids', array( 'label' => esc_html__( 'Категории', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product_cat', 'label_block' => true, 'condition' => array( 'scope' => 'category' ) ) );
		$this->add_control( 'brand_ids', array( 'label' => esc_html__( 'Бренды', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'product_brand', 'label_block' => true, 'condition' => array( 'scope' => 'brand' ) ) );
		$this->add_control( 'per_page', array( 'label' => esc_html__( 'Товаров на странице', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 96, 'default' => 12, 'separator' => 'before' ) );
		$this->add_control( 'hide_out_of_stock', array( 'label' => esc_html__( 'Скрыть отсутствующие', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'description' => esc_html__( 'Если в WooCommerce включено скрытие отсутствующих товаров, они скрываются всегда.', 'lovecosmetics-widgets' ) ) );
		$this->add_responsive_control(
			'columns',
			array(
				'label'           => esc_html__( 'Колонки (не больше)', 'lovecosmetics-widgets' ),
				'description'     => esc_html__( 'На узком экране колонок меньше: карточка не уже 230 px.', 'lovecosmetics-widgets' ),
				'type'            => Controls_Manager::NUMBER,
				'min'             => 1,
				'max'             => 6,
				'default'         => 5,
				'tablet_default'  => 3,
				'mobile_default'  => 2,
				'selectors'       => array( '{{WRAPPER}} .lc-cat__grid' => '--lc-cols: {{VALUE}};' ),
			)
		);
		$this->add_control( 'empty_text', array( 'label' => esc_html__( 'Текст, если ничего не нашлось', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => esc_html__( 'По выбранным фильтрам ничего не нашлось. Попробуйте убрать часть фильтров.', 'lovecosmetics-widgets' ), 'separator' => 'before' ) );
		$this->add_control( 'show_pagination', array( 'label' => esc_html__( 'Пагинация', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();
	}

	private function register_search_controls(): void {
		$this->start_controls_section( 'section_search', array( 'label' => esc_html__( 'Поиск', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'use_search', array( 'label' => esc_html__( 'Искать по запросу из адреса (?q=)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'description' => esc_html__( 'Страница результатов поиска: укажите её адрес в «LC Хедер» → «Страница результатов поиска». {query} в заголовке и текстах — запрос посетителя.', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'show_search_form', array( 'label' => esc_html__( 'Поле поиска над товарами', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'condition' => array( 'use_search' => 'yes' ) ) );
		$texts = array(
			'search_label'       => array( 'Поле поиска (для экранных дикторов)', 'Поиск по каталогу', array( 'show_search_form' => 'yes' ) ),
			'search_placeholder' => array( 'Подсказка в поле', 'Что ищем?', array( 'show_search_form' => 'yes' ) ),
			'search_btn'         => array( 'Кнопка', 'Найти', array( 'show_search_form' => 'yes' ) ),
			'search_found_text'  => array( '«Найдено» при поиске ({count}, {query})', 'Нашли {count} по запросу «{query}»', array() ),
			'search_empty_title' => array( 'Ничего не нашлось: заголовок', 'Ничего не нашли по «{query}»', array() ),
			'search_empty_text'  => array( 'Ничего не нашлось: текст', 'Проверьте написание или посмотрите популярные запросы.', array() ),
			'search_hints'       => array( 'Популярные запросы, через запятую', 'PDRN, ниацинамид, SPF', array() ),
		);
		foreach ( $texts as $key => [ $label, $default, $condition ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true, 'condition' => array( 'use_search' => 'yes' ) + $condition ) );
		}
		$this->end_controls_section();
	}

	private function register_filter_controls(): void {
		$this->start_controls_section( 'section_filters', array( 'label' => esc_html__( 'Фильтры', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'show_filters', array( 'label' => esc_html__( 'Показывать фильтры', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );

		$rep = new Repeater();
		$rep->add_control(
			'type',
			array(
				'label'   => esc_html__( 'Фильтр', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'category',
				'options' => array(
					'category'  => esc_html__( 'Категория', 'lovecosmetics-widgets' ),
					'price'     => esc_html__( 'Цена', 'lovecosmetics-widgets' ),
					'brand'     => esc_html__( 'Бренд', 'lovecosmetics-widgets' ),
					'attribute' => esc_html__( 'Атрибут товара', 'lovecosmetics-widgets' ),
					'status'    => esc_html__( 'Наличие и скидки', 'lovecosmetics-widgets' ),
				),
			)
		);
		$rep->add_control( 'attribute', array( 'label' => esc_html__( 'Атрибут', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'options' => $this->attribute_options(), 'default' => '', 'condition' => array( 'type' => 'attribute' ) ) );
		$rep->add_control( 'label', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Категория', 'lovecosmetics-widgets' ) ) );
		$rep->add_control( 'open', array( 'label' => esc_html__( 'Раскрыт по умолчанию', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$rep->add_control( 'limit', array( 'label' => esc_html__( 'Показывать вариантов до «Показать все» (0 — все)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 7, 'condition' => array( 'type' => array( 'category', 'brand', 'attribute' ) ) ) );

		$this->add_control(
			'filters',
			array(
				'label'       => esc_html__( 'Группы фильтров', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $rep->get_controls(),
				'title_field' => '{{{ label }}}',
				'condition'   => array( 'show_filters' => 'yes' ),
				'default'     => array(
					array( 'type' => 'category', 'label' => esc_html__( 'Категория', 'lovecosmetics-widgets' ), 'open' => 'yes' ),
					array( 'type' => 'price', 'label' => esc_html__( 'Цена', 'lovecosmetics-widgets' ), 'open' => 'yes' ),
					array( 'type' => 'brand', 'label' => esc_html__( 'Бренд', 'lovecosmetics-widgets' ), 'open' => 'yes' ),
					array( 'type' => 'status', 'label' => esc_html__( 'Наличие', 'lovecosmetics-widgets' ), 'open' => '' ),
				),
			)
		);
		$this->add_control( 'show_counts', array( 'label' => esc_html__( 'Количество товаров у вариантов', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'show_filters' => 'yes' ) ) );
		$this->add_control( 'auto_apply', array( 'label' => esc_html__( 'Применять сразу при выборе', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'description' => esc_html__( 'На компьютере. В мобильной панели фильтры всегда применяются кнопкой.', 'lovecosmetics-widgets' ), 'condition' => array( 'show_filters' => 'yes' ) ) );
		$this->add_control(
			'attr_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Фильтровать можно по глобальным атрибутам WooCommerce (Товары → Атрибуты). Атрибуты, заданные только внутри товара, в фильтры не попадают.', 'lovecosmetics-widgets' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'show_filters' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	private function register_toolbar_controls(): void {
		$this->start_controls_section( 'section_toolbar', array( 'label' => esc_html__( 'Панель над товарами', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'show_found', array( 'label' => esc_html__( 'Количество найденных', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'found_text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Найдено {count}', 'lovecosmetics-widgets' ), 'description' => esc_html__( '{count} — число со словом «товар» в нужной форме.', 'lovecosmetics-widgets' ), 'condition' => array( 'show_found' => 'yes' ) ) );
		$this->add_control( 'count_forms', array( 'label' => esc_html__( 'Формы слова для 1, 2, 5', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'товар, товара, товаров', 'condition' => array( 'show_found' => 'yes' ) ) );
		$this->add_control( 'show_active', array( 'label' => esc_html__( 'Выбранные фильтры чипсами', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_sort', array( 'label' => esc_html__( 'Сортировка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ) );
		$this->add_control(
			'default_order',
			array(
				'label'   => esc_html__( 'Сортировка по умолчанию', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'popularity',
				'options' => array(
					'store'      => esc_html__( 'Как в настройках WooCommerce', 'lovecosmetics-widgets' ),
					'popularity' => esc_html__( 'По популярности', 'lovecosmetics-widgets' ),
					'date'       => esc_html__( 'Сначала новые', 'lovecosmetics-widgets' ),
					'price'      => esc_html__( 'Сначала дешевле', 'lovecosmetics-widgets' ),
					'price-desc' => esc_html__( 'Сначала дороже', 'lovecosmetics-widgets' ),
					'rating'     => esc_html__( 'По рейтингу', 'lovecosmetics-widgets' ),
					'menu_order' => esc_html__( 'Ручной порядок', 'lovecosmetics-widgets' ),
				),
			)
		);
		foreach ( self::SORT_DEFAULTS as $key => $label ) {
			$this->add_control(
				'sort_label_' . str_replace( '-', '_', $key ),
				array(
					'label'     => sprintf( /* translators: sorting key */ esc_html__( 'Пункт «%s» (пусто — скрыть)', 'lovecosmetics-widgets' ), $key ),
					'type'      => Controls_Manager::TEXT,
					'default'   => $label,
					'condition' => array( 'show_sort' => 'yes' ),
				)
			);
		}
		$this->end_controls_section();
	}

	private function register_texts_controls(): void {
		$this->start_controls_section( 'section_texts', array( 'label' => esc_html__( 'Тексты', 'lovecosmetics-widgets' ) ) );
		$texts = array(
			'filters_title' => array( esc_html__( 'Заголовок панели фильтров', 'lovecosmetics-widgets' ), 'Фильтры' ),
			'toggle_text'   => array( esc_html__( 'Кнопка фильтров на мобильном', 'lovecosmetics-widgets' ), 'Фильтры' ),
			'apply_text'    => array( esc_html__( 'Кнопка «Показать»', 'lovecosmetics-widgets' ), 'Показать товары' ),
			'reset_text'    => array( esc_html__( 'Кнопка «Сбросить»', 'lovecosmetics-widgets' ), 'Сбросить' ),
			'clear_text'    => array( esc_html__( 'Ссылка «Сбросить все» у чипсов', 'lovecosmetics-widgets' ), 'Сбросить все' ),
			'more_text'     => array( esc_html__( '«Показать все» ({count} — сколько вариантов)', 'lovecosmetics-widgets' ), 'Показать все ({count})' ),
			'from_text'     => array( esc_html__( 'Цена «от»', 'lovecosmetics-widgets' ), 'от' ),
			'to_text'       => array( esc_html__( 'Цена «до»', 'lovecosmetics-widgets' ), 'до' ),
			'stock_text'    => array( esc_html__( 'Вариант «В наличии» (пусто — скрыть)', 'lovecosmetics-widgets' ), 'В наличии' ),
			'sale_text'     => array( esc_html__( 'Вариант «Со скидкой» (пусто — скрыть)', 'lovecosmetics-widgets' ), 'Со скидкой' ),
			'sort_label'    => array( esc_html__( 'Подпись сортировки (для экранных дикторов)', 'lovecosmetics-widgets' ), 'Сортировка' ),
			'close_text'    => array( esc_html__( 'Кнопка закрытия панели (для экранных дикторов)', 'lovecosmetics-widgets' ), 'Закрыть фильтры' ),
			'remove_text'   => array( esc_html__( 'Подсказка у чипса (для экранных дикторов)', 'lovecosmetics-widgets' ), 'убрать фильтр' ),
		);
		foreach ( $texts as $key => [ $label, $default ] ) {
			$this->add_control( $key, array( 'label' => $label, 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ) );
		}
		$this->end_controls_section();
	}

	/* ── Style controls ─────────────────────────────────────────────── */

	private function register_layout_style_controls(): void {
		$this->start_controls_section( 'style_layout', array( 'label' => esc_html__( 'Сетка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'sidebar_width', array( 'label' => esc_html__( 'Ширина фильтров', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 200, 'max' => 400 ) ), 'selectors' => array( '{{WRAPPER}} .lc-cat' => '--lc-cat-side: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'layout_gap', array( 'label' => esc_html__( 'Отступ между фильтрами и товарами', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ), 'selectors' => array( '{{WRAPPER}} .lc-cat' => '--lc-cat-gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'grid_row_gap', array( 'label' => esc_html__( 'Отступ между рядами', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ), 'selectors' => array( '{{WRAPPER}} .lc-cat__grid' => 'row-gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'grid_col_gap', array( 'label' => esc_html__( 'Отступ между колонками', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-cat__grid' => 'column-gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'found_color', array( 'label' => esc_html__( 'Цвет «Найдено»', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-cat__found' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	private function register_filters_style_controls(): void {
		$this->start_controls_section( 'style_filters', array( 'label' => esc_html__( 'Фильтры', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'show_filters' => 'yes' ) ) );
		$this->add_control( 'filters_bg', array( 'label' => esc_html__( 'Фон панели', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cat__filters' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'filters_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 48 ) ), 'selectors' => array( '{{WRAPPER}} .lc-cat__filters' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'filters_padding', array( 'label' => esc_html__( 'Отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-cat__filters' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_control( 'filters_sticky', array( 'label' => esc_html__( 'Прилипать при прокрутке', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'lc-cat-sticky-' ) );
		$this->add_control( 'filters_top', array( 'label' => esc_html__( 'Отступ сверху при прилипании', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 200 ) ), 'selectors' => array( '{{WRAPPER}} .lc-cat' => '--lc-cat-top: {{SIZE}}{{UNIT}};' ), 'condition' => array( 'filters_sticky' => 'yes' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'fgroup_typo', 'label' => esc_html__( 'Заголовки групп', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-fgroup__head' ) );
		$this->add_control( 'check_color', array( 'label' => esc_html__( 'Цвет отмеченного флажка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cat' => '--lc-check: {{VALUE}};' ) ) );
		$this->add_control( 'divider_color', array( 'label' => esc_html__( 'Цвет разделителей', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-fgroup' => 'border-color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	private function register_pagination_style_controls(): void {
		$this->start_controls_section( 'style_pages', array( 'label' => esc_html__( 'Пагинация', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'show_pagination' => 'yes' ) ) );
		$this->add_control( 'pages_color', array( 'label' => esc_html__( 'Цвет номеров', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cat__pages .page-numbers' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'pages_border', array( 'label' => esc_html__( 'Граница', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cat__pages .page-numbers' => 'border-color: {{VALUE}};' ) ) );
		$this->add_control( 'pages_active_bg', array( 'label' => esc_html__( 'Фон текущей', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cat__pages .page-numbers.current' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ) ) );
		$this->add_control( 'pages_active_color', array( 'label' => esc_html__( 'Цвет текущей', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cat__pages .page-numbers.current' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	/** pa_* taxonomy => label, for the attribute filter. */
	private function attribute_options(): array {
		$out = array( '' => esc_html__( '— выберите —', 'lovecosmetics-widgets' ) );
		foreach ( wc_get_attribute_taxonomies() as $attr ) {
			$out[ wc_attribute_taxonomy_name( $attr->attribute_name ) ] = $attr->attribute_label;
		}
		return $out;
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s       = $this->get_settings_for_display();
		$base    = $this->scope( $s );
		$groups  = 'yes' === $s['show_filters'] ? $this->filter_groups( $s ) : array();
		$sorts   = $this->sort_options( $s );
		$request = Catalog_Request::from_globals( $this->group_taxonomies( $groups ), Catalog_Query::orders(), $this->default_order( $s ), 'yes' === ( $s['use_search'] ?? '' ) );
		$base    = array_merge( $base, array( 'search' => $request->search ) );
		$query   = Catalog_Query::run( $base, $request, (int) $s['per_page'] );
		if ( '' !== $request->search ) {
			do_action( 'lcw/catalog/search', $request->search, (int) $query->found_posts );
		}

		$id      = 'lc-cat-' . $this->get_id();
		$form_id = $id . '-form';
		$url     = $this->base_url();

		if ( 'yes' === $s['show_heading'] ) {
			echo '<div class="lc lc-cat-head">';
			$this->render_heading( array( '{term}' => $this->scope_term_name( $s ), '{query}' => $request->search ) );
			echo '</div>';
		}
		if ( 'yes' === ( $s['use_search'] ?? '' ) && 'yes' === ( $s['show_search_form'] ?? '' ) ) {
			$this->render_search_form( $s, $request, $url );
		}
		printf( '<div class="lc lc-cat%1$s" id="%2$s"%3$s>', $groups ? '' : ' lc-cat--no-filters', esc_attr( $id ), 'yes' === $s['auto_apply'] ? ' data-lc-auto' : '' );
		if ( $groups ) {
			echo Filters_View::render( // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
				$groups,
				new Catalog_Facets( $base ),
				$request,
				array(
					'title'    => $s['filters_title'],
					'close'    => $s['close_text'],
					'apply'    => $s['apply_text'],
					'reset'    => $s['reset_text'],
					'more'     => $s['more_text'],
					'from'     => $s['from_text'],
					'to'       => $s['to_text'],
					'in_stock' => (string) $s['stock_text'],
					'on_sale'  => (string) $s['sale_text'],
				),
				array(
					'panel_id'     => $id . '-filters',
					'form_id'      => $form_id,
					'action'       => $url,
					'reset_url'    => $this->search_url( $request, $url ),
					'counts'       => 'yes' === $s['show_counts'],
					'sort_in_form' => 'yes' === $s['show_sort'] && count( $sorts ) > 1,
				)
			);
			echo '<div class="lc-cat__backdrop" data-lc-filters-close hidden></div>';
		}

		echo '<div class="lc-cat__main">';
		$this->render_toolbar( $s, $request, $query, $sorts, $groups, $form_id, $url );
		$this->render_grid( $s, $query, $request, $url );
		if ( 'yes' === $s['show_pagination'] ) {
			$this->render_pagination( $request, $query, $url );
		}
		echo '</div></div>';
		wp_reset_postdata();
	}

	/** The product set the widget lists before any visitor filter. */
	private function scope( array $s ): array {
		$base = array(
			'category' => array(),
			'brand'    => array(),
			'sale'     => false,
			'hide_oos' => 'yes' === $s['hide_out_of_stock'] || 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ),
		);
		$scopes = array(
			'category' => static fn() => array( 'category' => Term_Query::ids( $s['category_ids'] ?? array() ) ),
			'brand'    => static fn() => array( 'brand' => Term_Query::ids( $s['brand_ids'] ?? array() ) ),
			'sale'     => static fn() => array( 'sale' => true ),
			'auto'     => array( $this, 'archive_scope' ),
		);
		$resolve = $scopes[ $s['scope'] ] ?? null;
		return $resolve ? array_merge( $base, $resolve() ) : $base;
	}

	/** Name of the single category or brand the widget lists, for {term} in the heading. */
	private function scope_term_name( array $s ): string {
		$picked = array(
			'category' => array( 'product_cat', Term_Query::ids( $s['category_ids'] ?? array() ) ),
			'brand'    => array( 'product_brand', Term_Query::ids( $s['brand_ids'] ?? array() ) ),
		);
		if ( isset( $picked[ $s['scope'] ] ) ) {
			[ $taxonomy, $ids ] = $picked[ $s['scope'] ];
			$term               = 1 === count( $ids ) ? get_term( $ids[0], $taxonomy ) : null;
			return $term instanceof \WP_Term ? $term->name : '';
		}
		$term = 'auto' === $s['scope'] ? Term_Context::viewed() : null;
		return $term ? $term->name : '';
	}

	/** On a category or brand archive, list that term's products. */
	public function archive_scope(): array {
		$term = get_queried_object();
		if ( ! $term instanceof \WP_Term ) {
			return array();
		}
		$keys = array( 'product_cat' => 'category', 'product_brand' => 'brand' );
		return isset( $keys[ $term->taxonomy ] ) ? array( $keys[ $term->taxonomy ] => array( $term->term_id ) ) : array();
	}

	/** URL the filter form submits to: the archive or page being viewed. */
	private function base_url(): string {
		$term = get_queried_object();
		if ( $term instanceof \WP_Term ) {
			$link = get_term_link( $term );
			return is_wp_error( $link ) ? home_url( '/' ) : $link;
		}
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return wc_get_page_permalink( 'shop' );
		}
		return get_permalink() ?: home_url( '/' );
	}

	private function filter_groups( array $s ): array {
		$taxonomies = array(
			'category'  => static fn( array $row ) => 'product_cat',
			'brand'     => static fn( array $row ) => 'product_brand',
			'attribute' => static fn( array $row ) => taxonomy_is_product_attribute( $row['attribute'] ?? '' ) ? $row['attribute'] : '',
		);
		$groups = array();
		foreach ( (array) $s['filters'] as $row ) {
			$type     = $row['type'] ?? '';
			$taxonomy = isset( $taxonomies[ $type ] ) ? $taxonomies[ $type ]( $row ) : '';
			if ( isset( $taxonomies[ $type ] ) && '' === $taxonomy ) {
				continue;
			}
			$groups[] = array(
				'type'     => '' === $taxonomy ? $type : 'taxonomy',
				'taxonomy' => $taxonomy,
				'label'    => (string) ( $row['label'] ?? '' ),
				'open'     => 'yes' === ( $row['open'] ?? '' ),
				'limit'    => (int) ( $row['limit'] ?? 0 ),
			);
		}
		return $groups;
	}

	/** @return string[] */
	private function group_taxonomies( array $groups ): array {
		return array_values( array_filter( array_column( $groups, 'taxonomy' ) ) );
	}

	private function default_order( array $s ): string {
		$order = $s['default_order'] ?? 'popularity';
		if ( 'store' === $order ) {
			$order = (string) get_option( 'woocommerce_default_catalog_orderby', 'menu_order' );
		}
		return in_array( $order, Catalog_Query::orders(), true ) ? $order : 'menu_order';
	}

	/** @return array<string,string> orderby => label, in the order shown. */
	private function sort_options( array $s ): array {
		$out = array();
		foreach ( array_keys( self::SORT_DEFAULTS ) as $key ) {
			$label = trim( (string) ( $s[ 'sort_label_' . str_replace( '-', '_', $key ) ] ?? '' ) );
			if ( '' !== $label ) {
				$out[ $key ] = $label;
			}
		}
		return $out;
	}

	private function render_toolbar( array $s, Catalog_Request $r, \WP_Query $q, array $sorts, array $groups, string $form_id, string $url ): void {
		echo '<div class="lc-cat__toolbar"><div class="lc-cat__tl">';
		if ( $groups ) {
			printf(
				'<button class="lc-btn lc-btn--outline lc-cat__toggle" type="button" data-lc-filters-open aria-controls="%1$s" aria-expanded="false"><svg class="lc-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>%2$s</button>',
				esc_attr( $this->get_id_attr( 'filters' ) ),
				esc_html( $s['toggle_text'] )
			);
		}
		if ( 'yes' === $s['show_found'] ) {
			$forms = array_map( 'trim', explode( ',', (string) $s['count_forms'] ) );
			$label = Term_Query::count_label( (int) $q->found_posts, array_slice( array_pad( $forms, 3, '' ), 0, 3 ) );
			$text  = '' !== $r->search && '' !== trim( (string) ( $s['search_found_text'] ?? '' ) ) ? (string) $s['search_found_text'] : (string) $s['found_text'];
			echo '<p class="lc-cat__found" role="status">' . esc_html( strtr( $text, array( '{count}' => $label, '{query}' => $r->search ) ) ) . '</p>';
		}
		if ( 'yes' === $s['show_active'] && $r->is_filtered() ) {
			$this->render_active( $s, $r, $url );
		}
		echo '</div>';

		if ( 'yes' === $s['show_sort'] && count( $sorts ) > 1 ) {
			$this->render_sort( $s, $r, $sorts, $groups ? $form_id : '', $url );
		}
		echo '</div>';
	}

	private function get_id_attr( string $suffix ): string {
		return 'lc-cat-' . $this->get_id() . '-' . $suffix;
	}

	/** Chosen filters as removable chips (plain links, so they work without JS). */
	private function render_active( array $s, Catalog_Request $r, string $url ): void {
		$chips = array();
		foreach ( $r->terms as $taxonomy => $slugs ) {
			foreach ( $slugs as $slug ) {
				$term = get_term_by( 'slug', $slug, $taxonomy );
				if ( $term ) {
					$chips[] = array( $term->name, $r->without_term( $taxonomy, $slug ) );
				}
			}
		}
		if ( null !== $r->min_price || null !== $r->max_price ) {
			$parts   = array_filter(
				array(
					null === $r->min_price ? '' : $s['from_text'] . ' ' . wc_format_localized_decimal( $r->min_price ),
					null === $r->max_price ? '' : $s['to_text'] . ' ' . wc_format_localized_decimal( $r->max_price ),
				)
			);
			$chips[] = array( implode( ' ', $parts ), $r->query_args( array( 'min_price' => null, 'max_price' => null ) ) );
		}
		if ( $r->in_stock ) {
			$chips[] = array( (string) $s['stock_text'], $r->query_args( array( Catalog_Request::STOCK_VAR => null ) ) );
		}
		if ( $r->on_sale ) {
			$chips[] = array( (string) $s['sale_text'], $r->query_args( array( Catalog_Request::SALE_VAR => null ) ) );
		}

		echo '<ul class="lc-cat__active">';
		foreach ( $chips as [ $label, $args ] ) {
			printf(
				'<li><a class="lc-fchip" href="%1$s">%2$s<span class="lc-visually-hidden">: %3$s</span><svg class="lc-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></a></li>',
				esc_url( add_query_arg( $args, $url ) ),
				esc_html( $label ),
				esc_html( $s['remove_text'] )
			);
		}
		if ( count( $chips ) > 1 && '' !== trim( (string) $s['clear_text'] ) ) {
			printf( '<li><a class="lc-fchip lc-fchip--clear" href="%1$s">%2$s</a></li>', esc_url( add_query_arg( array( 'orderby' => $r->orderby ), $this->search_url( $r, $url ) ) ), esc_html( $s['clear_text'] ) );
		}
		echo '</ul>';
	}

	/** Sort select; tied to the filter form, or to its own small form when there are no filters. */
	private function render_sort( array $s, Catalog_Request $r, array $sorts, string $form_id, string $url ): void {
		$own_form = '' === $form_id;
		if ( $own_form ) {
			$form_id = $this->get_id_attr( 'sort' );
			printf( '<form id="%1$s" method="get" action="%2$s">', esc_attr( $form_id ), esc_url( $url ) );
			foreach ( $r->form_args( array( 'orderby' => null ) ) as $name => $value ) {
				printf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( $name ), esc_attr( (string) $value ) );
			}
		}
		$select_id = $this->get_id_attr( 'orderby' );
		printf( '<label class="lc-visually-hidden" for="%1$s">%2$s</label>', esc_attr( $select_id ), esc_html( $s['sort_label'] ) );
		printf( '<select class="lc-select lc-cat__sort" id="%1$s" name="orderby" form="%2$s" data-lc-sort>', esc_attr( $select_id ), esc_attr( $form_id ) );
		foreach ( $sorts as $key => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $key ), selected( $r->orderby, $key, false ), esc_html( $label ) );
		}
		echo '</select>';
		if ( $own_form ) {
			echo '</form>';
		}
	}

	private function render_grid( array $s, \WP_Query $q, Catalog_Request $r, string $url ): void {
		if ( ! $q->have_posts() && '' !== $r->search && ! $r->is_filtered() ) {
			$this->render_search_empty( $s, $r, $url );
			return;
		}
		if ( ! $q->have_posts() ) {
			printf(
				'<div class="lc-cat__empty"><p>%1$s</p><a class="lc-btn lc-btn--outline" href="%2$s">%3$s</a></div>',
				esc_html( $s['empty_text'] ),
				esc_url( $this->search_url( $r, $url ) ),
				esc_html( $s['reset_text'] )
			);
			return;
		}
		[ $show, $opts ]   = $this->card_settings( $s );
		$opts['list_name'] = $this->list_name( $s, $r );
		echo '<ul class="lc-cat__grid">';
		foreach ( $q->posts as $post ) {
			$product = wc_get_product( $post );
			if ( $product ) {
				echo '<li class="lc-cat__item">' . Product_Card::render( $product, $show, $opts ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- template escapes.
			}
		}
		echo '</ul>';
	}

	/** Name of the listing for analytics: search results, the category / brand shown, or the catalog. */
	private function list_name( array $s, Catalog_Request $r ): string {
		if ( '' !== $r->search ) {
			return __( 'Поиск', 'lovecosmetics-widgets' );
		}
		$term = $this->scope_term_name( $s );
		return '' !== $term ? $term : __( 'Каталог', 'lovecosmetics-widgets' );
	}

	/** The listing URL that keeps the visitor's search query (and nothing else). */
	private function search_url( Catalog_Request $r, string $url ): string {
		return '' !== $r->search ? add_query_arg( Catalog_Request::SEARCH_VAR, rawurlencode( $r->search ), $url ) : $url;
	}

	private function render_search_form( array $s, Catalog_Request $r, string $url ): void {
		printf(
			'<form class="lc lc-cat-search" role="search" method="get" action="%1$s"><label class="lc-visually-hidden" for="%2$s">%3$s</label><input class="lc-input" id="%2$s" type="search" name="%4$s" value="%5$s" placeholder="%6$s" autocomplete="off"><input type="hidden" name="orderby" value="%7$s"><button class="lc-btn lc-btn--primary" type="submit">%8$s</button></form>',
			esc_url( $url ),
			esc_attr( $this->get_id_attr( 'q' ) ),
			esc_html( $s['search_label'] ),
			esc_attr( Catalog_Request::SEARCH_VAR ),
			esc_attr( $r->search ),
			esc_attr( $s['search_placeholder'] ),
			esc_attr( $r->orderby ),
			esc_html( $s['search_btn'] )
		);
	}

	/** Nothing found for the query: icon, message and popular queries as chips. */
	private function render_search_empty( array $s, Catalog_Request $r, string $url ): void {
		$vars  = array( '{query}' => $r->search );
		$hints = array_filter( array_map( 'trim', explode( ',', (string) ( $s['search_hints'] ?? '' ) ) ) );
		echo '<div class="lc-cat__empty-state">' . Icons::svg( 'search', 'lc-ico lc-cat__empty-ico' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static svg.
		echo '<h2 class="lc-h2 lc-cat__empty-title">' . esc_html( strtr( (string) $s['search_empty_title'], $vars ) ) . '</h2>';
		if ( '' !== trim( (string) $s['search_empty_text'] ) ) {
			echo '<p class="lc-cat__empty-text">' . esc_html( strtr( (string) $s['search_empty_text'], $vars ) ) . '</p>';
		}
		if ( $hints ) {
			echo '<p class="lc-cat__hints">';
			foreach ( $hints as $hint ) {
				printf( '<a class="lc-chip lc-chip--soft" href="%1$s">%2$s</a>', esc_url( add_query_arg( Catalog_Request::SEARCH_VAR, rawurlencode( $hint ), $url ) ), esc_html( $hint ) );
			}
			echo '</p>';
		}
		echo '</div>';
	}

	private function render_pagination( Catalog_Request $r, \WP_Query $q, string $url ): void {
		if ( $q->max_num_pages < 2 ) {
			return;
		}
		$arrow = '<svg class="lc-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$links = paginate_links(
			array(
				'base'      => add_query_arg( array_merge( $r->query_args(), array( Catalog_Request::PAGE_VAR => '%#%' ) ), $url ),
				'format'    => '',
				'current'   => $r->page,
				'total'     => (int) $q->max_num_pages,
				'mid_size'  => 2,
				'type'      => 'array',
				'prev_text' => '<span class="lc-cat__prev">' . $arrow . '</span><span class="lc-visually-hidden">' . esc_html__( 'Предыдущая страница', 'lovecosmetics-widgets' ) . '</span>',
				'next_text' => $arrow . '<span class="lc-visually-hidden">' . esc_html__( 'Следующая страница', 'lovecosmetics-widgets' ) . '</span>',
			)
		);
		if ( $links ) {
			printf( '<nav class="lc-cat__pages" aria-label="%1$s">%2$s</nav>', esc_attr__( 'Страницы каталога', 'lovecosmetics-widgets' ), implode( '', $links ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- core-generated links.
		}
	}
}
