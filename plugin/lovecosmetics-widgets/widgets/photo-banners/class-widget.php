<?php
/**
 * LC Photo banners — tall image tiles with a vertical word and a button (the "triptych" of the home page).
 * Each tile links to a URL, product, category or brand. Grid, swipe row on phones, or carousel.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Link_Target;
use LoveCosmetics\Widgets\Components\Track_Layout;

defined( 'ABSPATH' ) || exit;

class Photo_Banners extends Widget_Base {

	use Track_Layout;

	protected function slug(): string {
		return 'photo-banners';
	}

	public function get_title() {
		return esc_html__( 'LC Фото-баннеры', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'баннер', 'фото', 'триптих', 'image', 'banner', 'категории' ) );
	}

	protected function extra_scripts(): array {
		return array( Assets::CAROUSEL_HANDLE );
	}

	protected function register_controls() {
		$this->add_heading_controls();
		$this->register_items_controls();
		$this->add_track_layout_controls( array( 'layout' => 'grid', 'cols' => array( 3, 3, 1.28 ), 'scroll_mobile' => 'yes' ) );

		$this->add_heading_style_controls();
		$this->register_tile_style_controls();
		$this->add_button_style_controls( 'tile_btn', '{{WRAPPER}} .lc-pban__btn', esc_html__( 'Кнопка на баннере', 'lovecosmetics-widgets' ) );
		$this->add_track_nav_style_controls();
	}

	private function register_items_controls(): void {
		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Баннеры', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		$r->add_control( 'image', array( 'label' => esc_html__( 'Изображение', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$r->add_control( 'image_mobile', array( 'label' => esc_html__( 'Изображение для телефона', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$r->add_control( 'alt', array( 'label' => esc_html__( 'Alt изображения', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — текст кнопки.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT ) );
		$r->add_control( 'fit', array( 'label' => esc_html__( 'Изображение', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'cover', 'options' => array( 'cover' => esc_html__( 'Фото на весь баннер', 'lovecosmetics-widgets' ), 'contain' => esc_html__( 'Товар на цветном фоне', 'lovecosmetics-widgets' ) ) ) );
		$r->add_control( 'bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lc-pban__tile' => 'background-color: {{VALUE}};' ), 'condition' => array( 'fit' => 'contain' ) ) );
		$r->add_control( 'word', array( 'label' => esc_html__( 'Вертикальное слово', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Декоративное, скринридеры его не читают.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'separator' => 'before' ) );
		$r->add_control( 'btn_text', array( 'label' => esc_html__( 'Текст кнопки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT ) );
		Link_Target::add_controls( $r );
		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Баннеры', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ btn_text || word }}}',
				'default'     => array(
					array( 'word' => 'лицо', 'btn_text' => 'Уход за лицом' ),
					array( 'word' => 'маски', 'btn_text' => 'Все маски', 'fit' => 'contain' ),
					array( 'word' => 'тело', 'btn_text' => 'Уход за телом' ),
				),
			)
		);
		$this->add_control( 'btn_style', array( 'label' => esc_html__( 'Вид кнопки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'white', 'options' => $this->button_variants() ) );
		$this->end_controls_section();
	}

	private function register_tile_style_controls(): void {
		$this->start_controls_section( 'style_tile', array( 'label' => esc_html__( 'Баннер', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'tile_h', array( 'label' => esc_html__( 'Высота', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 200, 'max' => 900 ) ), 'selectors' => array( '{{WRAPPER}} .lc-pban__tile' => 'height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'tile_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-pban__tile' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'overlay', array( 'label' => esc_html__( 'Затемнение сверху и снизу', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'lc-pban-shade-' ) );
		$this->add_control( 'warm', array( 'label' => esc_html__( 'Тёплый фильтр на фото', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'lc-pban-warm-' ) );
		$this->add_control( 'word_color', array( 'label' => esc_html__( 'Слово: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-pban__word' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'word_typo', 'label' => esc_html__( 'Слово: шрифт', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-pban__word' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = array_values( array_filter( (array) $s['items'], static fn( $i ) => ! empty( $i['image']['id'] ) || '' !== trim( (string) $i['btn_text'] ) ) );
		if ( ! $items ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Фото-баннеры: добавьте изображения.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$track_id = 'lc-track-' . $this->get_id();
		$wrapper  = 'yes' === $s['show_heading'] && '' !== trim( (string) $s['heading_title'] ) ? 'section' : 'div';

		printf( '<%s class="lc lc-pban">', esc_attr( $wrapper ) );
		$this->render_heading();
		echo '<div class="lc-pban__body"' . $this->carousel_attr( $s ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
		echo $this->track_open( $s, $track_id, $s['heading_title'] ?: __( 'Баннеры', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
		foreach ( $items as $index => $item ) {
			$this->render_item( $item, (int) $index, $s );
		}
		echo '</ul>';
		$this->render_track_nav( $s, $track_id );
		echo '</div>';
		printf( '</%s>', esc_attr( $wrapper ) );
	}

	private function render_item( array $item, int $index, array $s ): void {
		$link    = Link_Target::resolve( $item );
		$fit     = 'contain' === $item['fit'] ? 'contain' : 'cover';
		$classes = 'lc-pban__tile lc-pban__tile--' . $fit;
		$tag     = empty( $link['url'] ) ? 'div' : 'a';

		printf( '<li class="lc-track__item elementor-repeater-item-%s">', esc_attr( $item['_id'] ) );
		if ( 'a' === $tag ) {
			$key = 'pban_' . $index;
			$this->add_link_attributes( $key, $link );
			$this->add_render_attribute( $key, 'class', $classes );
			echo '<a ' . $this->get_render_attribute_string( $key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor escapes.
		} else {
			echo '<div class="' . esc_attr( $classes ) . '">';
		}
		echo $this->picture( $item ); // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
		if ( '' !== trim( (string) $item['word'] ) ) {
			echo '<span class="lc-pban__word" aria-hidden="true">' . esc_html( $item['word'] ) . '</span>';
		}
		if ( '' !== trim( (string) $item['btn_text'] ) ) {
			$variant = array_key_exists( $s['btn_style'], $this->button_variants() ) ? $s['btn_style'] : 'white';
			echo '<span class="lc-btn lc-btn--' . esc_attr( $variant ) . ' lc-pban__btn">' . esc_html( $item['btn_text'] ) . '</span>';
		}
		printf( '</%s></li>', esc_attr( $tag ) );
	}

	private function picture( array $item ): string {
		$id = (int) ( $item['image']['id'] ?? 0 );
		if ( ! $id ) {
			return '';
		}
		// The button text names the link; the image only needs alt when it carries extra meaning.
		$alt    = '' !== trim( (string) $item['alt'] ) ? $item['alt'] : '';
		$img    = wp_get_attachment_image( $id, 'large', false, array( 'class' => 'lc-pban__img', 'alt' => $alt, 'loading' => 'lazy' ) );
		$mobile = (int) ( $item['image_mobile']['id'] ?? 0 );
		$source = $mobile ? sprintf( '<source media="(max-width:767px)" srcset="%s">', esc_attr( (string) wp_get_attachment_image_url( $mobile, 'large' ) ) ) : '';
		return '<picture class="lc-pban__pic">' . $source . $img . '</picture>';
	}
}
