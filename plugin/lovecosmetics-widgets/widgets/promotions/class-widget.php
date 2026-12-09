<?php
/**
 * LC Promotions — promo tiles from a repeater: eyebrow, title, text, image (+ mobile image),
 * colour theme or custom background/gradient, a promo code or a link to a URL/product/category/brand.
 * Views: grid, bento, banner, carousel. Purely presentational: it never changes prices.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Link_Target;
use LoveCosmetics\Widgets\Components\Track_Layout;

defined( 'ABSPATH' ) || exit;

class Promotions extends Widget_Base {

	use Track_Layout;

	private const THEMES = array( 'marsala', 'white', 'rose', 'custom' );

	protected function slug(): string {
		return 'promotions';
	}

	public function get_title() {
		return esc_html__( 'LC Акции и баннеры', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-banner';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'акции', 'promo', 'баннер', 'banner', 'промокод', 'bento' ) );
	}

	protected function extra_scripts(): array {
		return array( Assets::CAROUSEL_HANDLE, Assets::COPY_HANDLE );
	}

	protected function register_controls() {
		$this->add_heading_controls( array( 'title' => esc_html__( 'Акции', 'lovecosmetics-widgets' ), 'more' => esc_html__( 'Все акции', 'lovecosmetics-widgets' ) ) );
		$this->register_items_controls();
		$this->add_track_layout_controls(
			array(
				'layout'  => 'grid',
				'layouts' => array(
					'bento'  => esc_html__( 'Bento (первая плитка крупная)', 'lovecosmetics-widgets' ),
					'banner' => esc_html__( 'Баннеры друг под другом', 'lovecosmetics-widgets' ),
				),
				'cols'    => array( 3, 2, 1 ),
			)
		);
		$this->register_grid_template_control();

		$this->add_heading_style_controls();
		$this->register_tile_style_controls();
		$this->register_text_style_controls();
		$this->add_track_nav_style_controls();
	}

	/* ── Content ────────────────────────────────────────────────────── */

	private function register_items_controls(): void {
		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Акции', 'lovecosmetics-widgets' ) ) );

		$r = new Repeater();
		$r->start_controls_tabs( 'item_tabs' );
		$r->start_controls_tab( 'item_tab_content', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ) ) );
		$r->add_control( 'eyebrow', array( 'label' => esc_html__( 'Надпись сверху (срок, условие)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'dynamic' => array( 'active' => true ) ) );
		$r->add_control( 'text', array( 'label' => esc_html__( 'Описание', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ) );
		$r->add_control( 'badge', array( 'label' => esc_html__( 'Бейдж', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT ) );
		$r->add_control(
			'action',
			array(
				'label'     => esc_html__( 'Действие', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'link',
				'options'   => array(
					'link' => esc_html__( 'Ссылка', 'lovecosmetics-widgets' ),
					'code' => esc_html__( 'Промокод', 'lovecosmetics-widgets' ),
					'none' => esc_html__( 'Нет', 'lovecosmetics-widgets' ),
				),
				'separator' => 'before',
			)
		);
		$r->add_control( 'code', array( 'label' => esc_html__( 'Промокод', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Купон создаётся в WooCommerce → Маркетинг → Купоны; здесь только показ.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'condition' => array( 'action' => 'code' ) ) );
		$r->add_control( 'button_text', array( 'label' => esc_html__( 'Текст ссылки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Подробнее', 'lovecosmetics-widgets' ), 'condition' => array( 'action' => 'link' ) ) );
		Link_Target::add_controls( $r, '', array( 'action' => 'link' ) );
		$r->end_controls_tab();

		$r->start_controls_tab( 'item_tab_look', array( 'label' => esc_html__( 'Вид', 'lovecosmetics-widgets' ) ) );
		$r->add_control( 'image', array( 'label' => esc_html__( 'Изображение', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$r->add_control( 'image_mobile', array( 'label' => esc_html__( 'Изображение для телефона', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$r->add_control( 'image_mode', array( 'label' => esc_html__( 'Изображение', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'corner', 'options' => array( 'corner' => esc_html__( 'Товар в углу', 'lovecosmetics-widgets' ), 'cover' => esc_html__( 'Фото на весь фон', 'lovecosmetics-widgets' ) ) ) );
		$r->add_control(
			'theme',
			array(
				'label'     => esc_html__( 'Цветовая схема', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'white',
				'options'   => array(
					'marsala' => esc_html__( 'Марсала', 'lovecosmetics-widgets' ),
					'white'   => esc_html__( 'Белая', 'lovecosmetics-widgets' ),
					'rose'    => esc_html__( 'Розовая', 'lovecosmetics-widgets' ),
					'custom'  => esc_html__( 'Свой фон', 'lovecosmetics-widgets' ),
				),
				'separator' => 'before',
			)
		);
		$custom = array( 'theme' => 'custom' );
		$r->add_control( 'bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lc-promo' => '--lc-promo-bg: {{VALUE}};' ), 'condition' => $custom ) );
		$r->add_control( 'bg2', array( 'label' => esc_html__( 'Второй цвет градиента', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lc-promo' => '--lc-promo-bg2: {{VALUE}};' ), 'condition' => $custom ) );
		$r->add_control( 'bg_angle', array( 'label' => esc_html__( 'Угол градиента', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'deg' ), 'range' => array( 'deg' => array( 'min' => 0, 'max' => 360 ) ), 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lc-promo' => '--lc-promo-angle: {{SIZE}}deg;' ), 'condition' => $custom ) );
		$r->add_control( 'color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lc-promo' => 'color: {{VALUE}};' ) ) );
		$r->add_control( 'position', array( 'label' => esc_html__( 'Положение текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'top', 'options' => array( 'top' => esc_html__( 'Сверху', 'lovecosmetics-widgets' ), 'center' => esc_html__( 'По центру', 'lovecosmetics-widgets' ), 'bottom' => esc_html__( 'Снизу', 'lovecosmetics-widgets' ) ) ) );
		$r->add_responsive_control( 'span', array( 'label' => esc_html__( 'Ширина в сетке', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => esc_html__( 'По умолчанию', 'lovecosmetics-widgets' ), 'auto' => esc_html__( '1 колонка', 'lovecosmetics-widgets' ), 'span 2' => esc_html__( '2 колонки', 'lovecosmetics-widgets' ), 'span 3' => esc_html__( '3 колонки', 'lovecosmetics-widgets' ), '1 / -1' => esc_html__( 'Во всю ширину', 'lovecosmetics-widgets' ) ), 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => 'grid-column: {{VALUE}};' ) ) );
		$r->end_controls_tab();
		$r->end_controls_tabs();

		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Плитки', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => $this->default_items(),
			)
		);
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'HTML-тег заголовков плиток', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p' ) ) );
		$this->end_controls_section();
	}

	/** Defaults mirror the "Акции" block of the home page design. */
	private function default_items(): array {
		return array(
			array( 'eyebrow' => 'до 31 декабря', 'title' => '−20% на серию Peach', 'text' => 'На второе средство линейки Anua Peach', 'action' => 'code', 'code' => 'PEACH20', 'theme' => 'marsala', 'span_tablet' => '1 / -1' ),
			array( 'eyebrow' => 'каждую пятницу', 'title' => '1+1 на тканевые маски', 'text' => 'Вторая маска — в подарок, можно разные', 'action' => 'link', 'button_text' => 'Подробнее', 'theme' => 'white' ),
			array( 'eyebrow' => 'при заказе от 80 Br', 'title' => 'Мини-набор в подарок', 'text' => '4 миниатюры для знакомства с брендами', 'action' => 'link', 'button_text' => 'Подробнее', 'theme' => 'rose' ),
		);
	}

	private function register_grid_template_control(): void {
		$this->start_controls_section( 'section_grid_template', array( 'label' => esc_html__( 'Пропорции сетки', 'lovecosmetics-widgets' ), 'condition' => array( 'layout' => 'grid' ) ) );
		$this->add_responsive_control(
			'grid_template',
			array(
				'label'          => esc_html__( 'Ширины колонок', 'lovecosmetics-widgets' ),
				'description'    => esc_html__( 'Например «1.25fr 1fr 1fr». Пусто — равные колонки по числу из «Отображения».', 'lovecosmetics-widgets' ),
				'type'           => Controls_Manager::TEXT,
				'default'        => '1.25fr 1fr 1fr',
				'tablet_default' => '1fr 1fr',
				'mobile_default' => '1fr',
				'selectors'      => array( '{{WRAPPER}} .lc-track--grid' => 'grid-template-columns: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/* ── Style ──────────────────────────────────────────────────────── */

	private function register_tile_style_controls(): void {
		$this->start_controls_section( 'style_tile', array( 'label' => esc_html__( 'Плитка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'tile_min_h', array( 'label' => esc_html__( 'Мин. высота', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 120, 'max' => 700 ) ), 'selectors' => array( '{{WRAPPER}} .lc-promo' => 'min-height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'tile_padding', array( 'label' => esc_html__( 'Внутренние отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-promo' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'tile_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-promo' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'img_size', array( 'label' => esc_html__( 'Размер товара в углу', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 80, 'max' => 400 ) ), 'selectors' => array( '{{WRAPPER}} .lc-promo__img--corner' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'theme_marsala_bg', array( 'label' => esc_html__( 'Схема «Марсала»: фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-promo--marsala' => '--lc-promo-bg: {{VALUE}};' ) ) );
		$this->add_control( 'theme_white_bg', array( 'label' => esc_html__( 'Схема «Белая»: фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-promo--white' => '--lc-promo-bg: {{VALUE}};' ) ) );
		$this->add_control( 'theme_rose_bg', array( 'label' => esc_html__( 'Схема «Розовая»: фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-promo--rose' => '--lc-promo-bg: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	private function register_text_style_controls(): void {
		$this->start_controls_section( 'style_text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'eyebrow_typo', 'label' => esc_html__( 'Надпись сверху', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-promo__eyebrow' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-promo__title' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'text_typo', 'label' => esc_html__( 'Описание', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-promo__text' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'link_typo', 'label' => esc_html__( 'Ссылка', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-promo__link' ) );
		$this->add_responsive_control( 'text_width', array( 'label' => esc_html__( 'Ширина текста, %', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( '%' ), 'range' => array( '%' => array( 'min' => 30, 'max' => 100 ) ), 'selectors' => array( '{{WRAPPER}} .lc-promo' => '--lc-promo-text-w: {{SIZE}}%;' ) ) );
		$this->end_controls_section();
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = array_filter( (array) $s['items'], static fn( $i ) => '' !== trim( ( $i['title'] ?? '' ) . ( $i['text'] ?? '' ) . ( $i['image']['url'] ?? '' ) ) );

		if ( ! $items ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Акции: добавьте хотя бы одну плитку.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}

		$track_id = 'lc-track-' . $this->get_id();
		$wrapper  = 'yes' === $s['show_heading'] && '' !== trim( (string) $s['heading_title'] ) ? 'section' : 'div';
		$layout   = in_array( $s['layout'], array( 'grid', 'carousel', 'bento', 'banner' ), true ) ? $s['layout'] : 'grid';

		printf( '<%1$s class="lc lc-promos lc-promos--%2$s">', esc_attr( $wrapper ), esc_attr( $layout ) );
		$this->render_heading();
		echo '<div class="lc-promos__body"' . $this->carousel_attr( $s ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
		echo $this->track_open( $s, $track_id, $s['heading_title'] ?: __( 'Акции', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
		foreach ( $items as $index => $item ) {
			$this->render_item( $item, (int) $index, $s );
		}
		echo '</ul>';
		$this->render_track_nav( $s, $track_id );
		echo '</div>';
		printf( '</%s>', esc_attr( $wrapper ) );
	}

	private function render_item( array $item, int $index, array $s ): void {
		$theme = in_array( $item['theme'] ?? '', self::THEMES, true ) ? $item['theme'] : 'white';
		$pos   = in_array( $item['position'] ?? '', array( 'top', 'center', 'bottom' ), true ) ? $item['position'] : 'top';
		$mode  = 'cover' === ( $item['image_mode'] ?? '' ) ? 'cover' : 'corner';
		$tag   = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'p' ), true ) ? $s['title_tag'] : 'h3';

		printf( '<li class="lc-track__item elementor-repeater-item-%s">', esc_attr( $item['_id'] ) );
		printf( '<article class="lc-promo lc-promo--%1$s lc-promo--%2$s lc-promo--img-%3$s">', esc_attr( $theme ), esc_attr( $pos ), esc_attr( $mode ) );
		echo $this->picture( $item, $mode ); // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
		if ( '' !== trim( (string) $item['badge'] ) ) {
			echo '<span class="lc-tag lc-tag--sale lc-promo__badge">' . esc_html( $item['badge'] ) . '</span>';
		}
		echo '<div class="lc-promo__content">';
		if ( '' !== trim( (string) $item['eyebrow'] ) ) {
			echo '<p class="lc-promo__eyebrow">' . esc_html( $item['eyebrow'] ) . '</p>';
		}
		if ( '' !== trim( (string) $item['title'] ) ) {
			printf( '<%1$s class="lc-promo__title">%2$s</%1$s>', tag_escape( $tag ), esc_html( $item['title'] ) );
		}
		if ( '' !== trim( (string) $item['text'] ) ) {
			echo '<p class="lc-promo__text">' . esc_html( $item['text'] ) . '</p>';
		}
		echo '</div>';
		$this->render_action( $item, $index );
		echo '</article></li>';
	}

	private function render_action( array $item, int $index ): void {
		if ( 'code' === $item['action'] ) {
			echo $this->promo_code_html( (string) $item['code'], 'lc-promo__action' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapes inside.
			return;
		}
		$link = Link_Target::resolve( $item );
		if ( 'link' !== $item['action'] || empty( $link['url'] ) ) {
			return;
		}
		$key = 'promo_link_' . $index;
		$this->add_link_attributes( $key, $link );
		$this->add_render_attribute( $key, 'class', 'lc-promo__link lc-promo__action' );
		printf(
			'<a %1$s>%2$s%3$s</a>',
			$this->get_render_attribute_string( $key ), // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor escapes.
			esc_html( $item['button_text'] ?: __( 'Подробнее', 'lovecosmetics-widgets' ) ),
			Icons::svg( 'arrow' ) // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}

	/** <picture> with an optional phone-only source; decorative (the tile text carries the meaning). */
	private function picture( array $item, string $mode ): string {
		$id = (int) ( $item['image']['id'] ?? 0 );
		if ( ! $id ) {
			return '';
		}
		$size   = 'cover' === $mode ? 'large' : 'woocommerce_single';
		$img    = wp_get_attachment_image( $id, $size, false, array( 'class' => 'lc-promo__img lc-promo__img--' . $mode, 'alt' => '', 'loading' => 'lazy' ) );
		$mobile = (int) ( $item['image_mobile']['id'] ?? 0 );
		$source = $mobile ? sprintf( '<source media="(max-width:767px)" srcset="%s">', esc_attr( (string) wp_get_attachment_image_url( $mobile, $size ) ) ) : '';
		return '<picture class="lc-promo__pic lc-promo__pic--' . esc_attr( $mode ) . '">' . $source . $img . '</picture>';
	}
}
