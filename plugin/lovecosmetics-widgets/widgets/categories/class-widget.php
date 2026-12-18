<?php
/**
 * LC Categories — WooCommerce product categories as tiles: all, top level, children of a parent,
 * or a hand-picked list with per-item name/image/tint overrides. Grid or carousel.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Components\Term_Context;
use LoveCosmetics\Widgets\Components\Track_Layout;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

class Categories extends Widget_Base {

	use Track_Layout;

	private const TAXONOMY = 'product_cat';

	/** Tile shape → modifier class. */
	private const SHAPES = array(
		'portrait' => 'lc-cats--portrait',
		'square'   => 'lc-cats--square',
		'circle'   => 'lc-cats--circle',
		'chips'    => 'lc-cats--chips',
		'card'     => 'lc-cats--card lc-cats--circle',
	);

	/** Cropped square by default; the card shows the whole pack, so it takes an uncropped size. */
	private const IMAGE_SIZES = array( 'card' => 'medium' );

	private const DEFAULT_IMAGE_SIZE = 'woocommerce_thumbnail';

	protected function slug(): string {
		return 'categories';
	}

	public function get_title() {
		return esc_html__( 'LC Категории', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-product-categories';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'категории', 'categories', 'каталог', 'woocommerce' ) );
	}

	protected function extra_scripts(): array {
		return array( Assets::CAROUSEL_HANDLE );
	}

	protected function register_controls() {
		$this->add_heading_controls( array( 'title' => esc_html__( 'Категории', 'lovecosmetics-widgets' ), 'more' => esc_html__( 'Весь каталог', 'lovecosmetics-widgets' ) ) );
		$this->register_source_controls();
		$this->add_track_layout_controls( array( 'layout' => 'grid', 'cols' => array( 8, 5, 3.2 ), 'scroll_mobile' => 'yes' ) );
		$this->register_tile_controls();

		$this->add_heading_style_controls();
		$this->register_tile_style_controls();
		$this->add_track_nav_style_controls();
	}

	/* ── Content ────────────────────────────────────────────────────── */

	private function register_source_controls(): void {
		$this->start_controls_section( 'section_source', array( 'label' => esc_html__( 'Категории', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => esc_html__( 'Источник', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'      => esc_html__( 'Категории верхнего уровня', 'lovecosmetics-widgets' ),
					'all'      => esc_html__( 'Все категории', 'lovecosmetics-widgets' ),
					'children' => esc_html__( 'Подкатегории выбранной', 'lovecosmetics-widgets' ),
					'current'  => esc_html__( 'Подкатегории открытой категории', 'lovecosmetics-widgets' ),
					'manual'   => esc_html__( 'Выбрать вручную', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'parent', array( 'label' => esc_html__( 'Родительская категория', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => self::TAXONOMY, 'multiple' => false, 'label_block' => true, 'condition' => array( 'source' => array( 'children', 'current' ) ), 'description' => esc_html__( 'Для «открытой категории» — какую показывать, если страница не категория (например, черновик в редакторе).', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'nested', array( 'label' => esc_html__( 'Включая вложенные уровни', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'condition' => array( 'source' => array( 'children', 'current' ) ) ) );

		$items = new Repeater();
		$items->add_control( 'term', array( 'label' => esc_html__( 'Категория', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => self::TAXONOMY, 'multiple' => false, 'label_block' => true ) );
		$items->add_control( 'name', array( 'label' => esc_html__( 'Своё название', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — название категории.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT ) );
		$items->add_control( 'image', array( 'label' => esc_html__( 'Своё изображение', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — миниатюра категории.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$items->add_control( 'tint', array( 'label' => esc_html__( 'Фон плитки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lc-cats__img' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Категории (порядок = порядок вывода)', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $items->get_controls(),
				'default'     => array(),
				'title_field' => '{{{ name || "' . esc_js( __( 'Категория', 'lovecosmetics-widgets' ) ) . '" }}}',
				'condition'   => array( 'source' => 'manual' ),
			)
		);

		$auto = array( 'source!' => 'manual' );
		$this->add_control( 'exclude', array( 'label' => esc_html__( 'Исключить категории', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => self::TAXONOMY, 'label_block' => true, 'separator' => 'before', 'condition' => $auto ) );
		$this->add_control(
			'orderby',
			array(
				'label'     => esc_html__( 'Сортировка', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'menu_order',
				'options'   => array(
					'menu_order' => esc_html__( 'Как в WooCommerce (ручной порядок)', 'lovecosmetics-widgets' ),
					'name'       => esc_html__( 'По названию', 'lovecosmetics-widgets' ),
					'count'      => esc_html__( 'По количеству товаров', 'lovecosmetics-widgets' ),
				),
				'condition' => $auto,
			)
		);
		$this->add_control( 'order', array( 'label' => esc_html__( 'Направление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'ASC', 'options' => array( 'ASC' => esc_html__( 'По возрастанию', 'lovecosmetics-widgets' ), 'DESC' => esc_html__( 'По убыванию', 'lovecosmetics-widgets' ) ), 'condition' => $auto ) );
		$this->add_control( 'limit', array( 'label' => esc_html__( 'Количество (0 — все)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 8, 'condition' => $auto ) );
		$this->add_control( 'hide_empty', array( 'label' => esc_html__( 'Скрывать пустые', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();
	}

	private function register_tile_controls(): void {
		$this->start_controls_section( 'section_tile', array( 'label' => esc_html__( 'Плитка', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'shape',
			array(
				'label'   => esc_html__( 'Форма изображения', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'portrait',
				'options' => array(
					'portrait' => esc_html__( 'Вертикальная 3:4', 'lovecosmetics-widgets' ),
					'square'   => esc_html__( 'Квадрат', 'lovecosmetics-widgets' ),
					'circle'   => esc_html__( 'Круг', 'lovecosmetics-widgets' ),
					'card'     => esc_html__( 'Карточка с круглой иконкой', 'lovecosmetics-widgets' ),
					'chips'    => esc_html__( 'Чипсы без изображений (навигация)', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'all_text', array( 'label' => esc_html__( 'Первый чипс «Все» (пусто — без него)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Все', 'lovecosmetics-widgets' ), 'condition' => array( 'shape' => 'chips' ) ) );
		$this->add_control( 'all_link', array( 'label' => esc_html__( 'Ссылка «Все» (пусто — страница магазина)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'dynamic' => array( 'active' => true ), 'condition' => array( 'shape' => 'chips' ) ) );
		$this->add_control( 'image_fit', array( 'label' => esc_html__( 'Вписывание изображения', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'contain', 'options' => array( 'contain' => esc_html__( 'Целиком (упаковка)', 'lovecosmetics-widgets' ), 'cover' => esc_html__( 'Заполнить (фото)', 'lovecosmetics-widgets' ) ), 'selectors' => array( '{{WRAPPER}} .lc-cats__img img' => 'object-fit: {{VALUE}};' ), 'condition' => array( 'shape!' => 'chips' ) ) );
		$this->add_control( 'show_image', array( 'label' => esc_html__( 'Изображение', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'shape!' => 'chips' ) ) );
		$this->add_control( 'image_fallback', array( 'label' => esc_html__( 'Нет миниатюры — фото популярного товара', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'show_image' => 'yes', 'shape!' => 'chips' ) ) );
		$this->add_control( 'show_count', array( 'label' => esc_html__( 'Количество товаров', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'hover_lift', array( 'label' => esc_html__( 'Подъём при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();
	}

	/* ── Style ──────────────────────────────────────────────────────── */

	private function register_tile_style_controls(): void {
		$this->start_controls_section( 'style_tile', array( 'label' => esc_html__( 'Плитка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'tile_bg', array( 'label' => esc_html__( 'Фон изображения', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cats' => '--lc-cats-tint: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'tile_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px', '%' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-cats__img' => 'border-radius: {{SIZE}}{{UNIT}};' ), 'condition' => array( 'shape!' => 'circle' ) ) );
		$this->add_responsive_control( 'image_size', array( 'label' => esc_html__( 'Размер изображения, %', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( '%' ), 'range' => array( '%' => array( 'min' => 40, 'max' => 100 ) ), 'selectors' => array( '{{WRAPPER}} .lc-cats__img img' => 'width: {{SIZE}}%; height: {{SIZE}}%;' ) ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'tile_shadow_hover', 'label' => esc_html__( 'Тень при наведении', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-cats__tile:hover .lc-cats__img, {{WRAPPER}} .lc-cats__tile:focus-visible .lc-cats__img' ) );
		$this->add_responsive_control( 'text_align', array( 'label' => esc_html__( 'Выравнивание текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::CHOOSE, 'options' => array( 'flex-start' => array( 'title' => esc_html__( 'Слева', 'lovecosmetics-widgets' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => esc_html__( 'По центру', 'lovecosmetics-widgets' ), 'icon' => 'eicon-text-align-center' ) ), 'selectors' => array( '{{WRAPPER}} .lc-cats__tile' => 'align-items: {{VALUE}}; text-align: {{VALUE}};' ), 'separator' => 'before' ) );
		$this->add_control( 'name_color', array( 'label' => esc_html__( 'Название: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cats__name' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'name_hover_color', array( 'label' => esc_html__( 'Название: цвет при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cats__tile:hover .lc-cats__name, {{WRAPPER}} .lc-cats__tile:focus-visible .lc-cats__name' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'name_typo', 'label' => esc_html__( 'Название: шрифт', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-cats__name' ) );
		$this->add_control( 'count_color', array( 'label' => esc_html__( 'Количество: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-cats__cnt' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'count_typo', 'label' => esc_html__( 'Количество: шрифт', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-cats__cnt' ) );
		$this->add_responsive_control( 'image_spacing', array( 'label' => esc_html__( 'Отступ под изображением', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 40 ) ), 'selectors' => array( '{{WRAPPER}} .lc-cats__img' => 'margin-bottom: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_section();
	}

	/* ── Data ───────────────────────────────────────────────────────── */

	/**
	 * Tiles to render: [term, name, image_html, item_id].
	 *
	 * @return array<int, array{term: \WP_Term, name: string, image: string, item: string}>
	 */
	private function tiles( array $s ): array {
		if ( 'manual' === $s['source'] ) {
			return $this->manual_tiles( $s );
		}
		$viewed = Term_Context::viewed();
		$parent = 'current' === $s['source'] && $viewed && self::TAXONOMY === $viewed->taxonomy ? $viewed->term_id : ( $s['parent'] ?? 0 );
		$terms  = Term_Query::terms(
			self::TAXONOMY,
			array(
				'source'     => 'current' === $s['source'] ? 'children' : $s['source'],
				'parent'     => $parent,
				'nested'     => 'yes' === ( $s['nested'] ?? '' ),
				'exclude'    => $s['exclude'] ?? array(),
				'orderby'    => $s['orderby'],
				'order'      => $s['order'],
				'limit'      => $s['limit'],
				'hide_empty' => 'yes' === $s['hide_empty'],
			)
		);
		return array_map( fn( \WP_Term $t ) => $this->tile( $t, '', 0, '', $s ), $terms );
	}

	private function manual_tiles( array $s ): array {
		$tiles = array();
		foreach ( (array) $s['items'] as $item ) {
			$id   = Term_Query::ids( $item['term'] ?? '' )[0] ?? 0;
			$term = $id ? get_term( $id, self::TAXONOMY ) : null;
			if ( ! $term instanceof \WP_Term || ( 'yes' === $s['hide_empty'] && 0 === Term_Query::count( $term ) ) ) {
				continue;
			}
			$tiles[] = $this->tile( $term, (string) $item['name'], (int) ( $item['image']['id'] ?? 0 ), 'elementor-repeater-item-' . $item['_id'], $s );
		}
		return $tiles;
	}

	private function tile( \WP_Term $term, string $name, int $image_id, string $item_class, array $s ): array {
		$image_id = $image_id ?: Term_Query::image_id( $term );
		if ( ! $image_id && 'yes' === $s['show_image'] && 'yes' === ( $s['image_fallback'] ?? '' ) ) {
			$image_id = Term_Query::product_image_id( $term );
		}
		$size = self::IMAGE_SIZES[ $s['shape'] ] ?? self::DEFAULT_IMAGE_SIZE;
		return array(
			'term'  => $term,
			'name'  => '' !== trim( $name ) ? $name : $term->name,
			'image' => $image_id ? wp_get_attachment_image( $image_id, $size, false, array( 'alt' => '', 'loading' => 'lazy' ) ) : '',
			'item'  => $item_class,
		);
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s     = $this->get_settings_for_display();
		$tiles = $this->tiles( $s );

		if ( ! $tiles ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Категории: нет категорий для показа. Выберите источник или добавьте категории.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}

		if ( 'chips' === $s['shape'] ) {
			$this->render_chips( $tiles, $s );
			return;
		}

		$track_id = 'lc-track-' . $this->get_id();
		$classes  = array( 'lc', 'lc-cats', self::SHAPES[ $s['shape'] ] ?? self::SHAPES['portrait'] );
		if ( 'yes' === $s['hover_lift'] ) {
			$classes[] = 'lc-cats--lift';
		}
		$wrapper = 'yes' === $s['show_heading'] && '' !== trim( (string) $s['heading_title'] ) ? 'section' : 'div';

		printf( '<%1$s class="%2$s">', esc_attr( $wrapper ), esc_attr( implode( ' ', $classes ) ) );
		$this->render_heading();
		echo '<div class="lc-cats__body"' . $this->carousel_attr( $s ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
		echo $this->track_open( $s, $track_id, $s['heading_title'] ?: __( 'Категории', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
		foreach ( $tiles as $tile ) {
			$this->render_tile( $tile, $s );
		}
		echo '</ul>';
		$this->render_track_nav( $s, $track_id );
		echo '</div>';
		printf( '</%s>', esc_attr( $wrapper ) );
	}

	private function render_tile( array $tile, array $s ): void {
		$link = get_term_link( $tile['term'] );
		if ( is_wp_error( $link ) ) {
			return;
		}
		printf( '<li class="lc-track__item %s"><a class="lc-cats__tile" href="%s">', esc_attr( $tile['item'] ), esc_url( $link ) );
		if ( 'yes' === $s['show_image'] ) {
			echo '<span class="lc-cats__img">' . $tile['image'] . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
		}
		echo '<span class="lc-cats__name">' . esc_html( $tile['name'] ) . '</span>';
		if ( 'yes' === $s['show_count'] ) {
			echo '<span class="lc-cats__cnt">' . esc_html( Term_Query::count_label( Term_Query::count( $tile['term'] ) ) ) . '</span>';
		}
		echo '</a></li>';
	}

	/** Text chips for category navigation; the category being viewed is marked current. */
	private function render_chips( array $tiles, array $s ): void {
		$current = get_queried_object();
		$current = $current instanceof \WP_Term && self::TAXONOMY === $current->taxonomy ? $current->term_id : 0;
		$items   = '';
		if ( '' !== trim( (string) $s['all_text'] ) ) {
			$all    = ! empty( $s['all_link']['url'] ) ? $s['all_link']['url'] : wc_get_page_permalink( 'shop' );
			$items .= $this->chip( $all, (string) $s['all_text'], 0 === $current, '' );
		}
		foreach ( $tiles as $tile ) {
			$link = get_term_link( $tile['term'] );
			if ( ! is_wp_error( $link ) ) {
				$count  = 'yes' === $s['show_count'] ? (string) Term_Query::count( $tile['term'] ) : '';
				$items .= $this->chip( $link, $tile['name'], $tile['term']->term_id === $current, $count, $tile['item'] );
			}
		}
		$label = '' !== trim( (string) $s['heading_title'] ) ? $s['heading_title'] : __( 'Категории', 'lovecosmetics-widgets' );
		echo '<div class="lc lc-cats lc-cats--chips">';
		$this->render_heading();
		printf( '<nav aria-label="%1$s"><ul class="lc-cats__chips">%2$s</ul></nav></div>', esc_attr( $label ), $items ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in chip().
	}

	private function chip( string $url, string $name, bool $active, string $count, string $item_class = '' ): string {
		return sprintf(
			'<li class="%1$s"><a class="lc-cats__chip%2$s" href="%3$s"%4$s>%5$s%6$s</a></li>',
			esc_attr( $item_class ),
			$active ? ' is-active' : '',
			esc_url( $url ),
			$active ? ' aria-current="page"' : '',
			esc_html( $name ),
			'' === $count ? '' : '<span class="lc-cats__chip-cnt">' . esc_html( $count ) . '</span>'
		);
	}
}
