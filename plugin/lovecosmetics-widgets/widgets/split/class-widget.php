<?php
/**
 * LC Фото + текст: a photo card next to a text panel (title, text, optional chips and button)
 * for content pages ("about us", returns, gift certificates). White or blush panel,
 * photo on either side; stacks on mobile.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Link_Target;

defined( 'ABSPATH' ) || exit;

class Split extends Widget_Base {

	private const PANELS = array( 'white', 'blush' );

	protected function slug(): string {
		return 'split';
	}

	public function get_title() {
		return esc_html__( 'LC Фото + текст', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-image-box';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'фото', 'текст', 'о нас', 'возврат', 'split', 'image', 'panel' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_photo', array( 'label' => esc_html__( 'Фото', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'image', array( 'label' => esc_html__( 'Изображение', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$this->add_control( 'image_alt', array( 'label' => esc_html__( 'Описание фото (alt)', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — фото декоративное.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => '' ) );
		$this->add_control(
			'photo_side',
			array(
				'label'   => esc_html__( 'Фото', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'left',
				'options' => array(
					'left'  => array( 'title' => esc_html__( 'Слева', 'lovecosmetics-widgets' ), 'icon' => 'eicon-h-align-left' ),
					'right' => array( 'title' => esc_html__( 'Справа', 'lovecosmetics-widgets' ), 'icon' => 'eicon-h-align-right' ),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_panel', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'panel',
			array(
				'label'   => esc_html__( 'Фон блока', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'white',
				'options' => array(
					'white' => esc_html__( 'Белый', 'lovecosmetics-widgets' ),
					'blush' => esc_html__( 'Розовый', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => 'С 2019 года привозим корейский уход в Беларусь' ) );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'p' => 'p' ) ) );
		$this->add_control( 'text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::WYSIWYG, 'default' => '<p>LoveCosmetics начался с маленького Instagram-магазина и любви к корейскому уходу.</p>' ) );

		$chips = new Repeater();
		$chips->add_control( 'text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT ) );
		$chips->add_control( 'active', array( 'label' => esc_html__( 'Выделен', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ) );
		Link_Target::add_controls( $chips );
		$this->add_control(
			'chips',
			array(
				'label'       => esc_html__( 'Метки-ссылки', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $chips->get_controls(),
				'title_field' => '{{{ text }}}',
				'default'     => array(),
				'separator'   => 'before',
			)
		);

		$this->add_control( 'btn_text', array( 'label' => esc_html__( 'Кнопка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'separator' => 'before' ) );
		$this->add_control( 'btn_style', array( 'label' => esc_html__( 'Вид кнопки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'outline', 'options' => $this->button_variants() ) );
		Link_Target::add_controls( $this, 'btn_', array(), esc_html__( 'Кнопка ведёт', 'lovecosmetics-widgets' ) );
		$this->end_controls_section();

		$this->register_style_controls();
		$this->add_button_style_controls( 'btn', '{{WRAPPER}} .lc-split__btn', esc_html__( 'Кнопка', 'lovecosmetics-widgets' ) );
	}

	private function register_style_controls(): void {
		$this->start_controls_section( 'style_split', array( 'label' => esc_html__( 'Блок', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'ratio', array( 'label' => esc_html__( 'Доля фото, %', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( '%' ), 'range' => array( '%' => array( 'min' => 25, 'max' => 75 ) ), 'selectors' => array( '{{WRAPPER}} .lc-split' => '--lc-split-photo: calc({{SIZE}}% - var(--lc-split-gap) / 2);' ) ) );
		$this->add_responsive_control( 'photo_height', array( 'label' => esc_html__( 'Мин. высота фото', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 160, 'max' => 800 ) ), 'selectors' => array( '{{WRAPPER}} .lc-split__photo' => 'min-height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} :is(.lc-split__photo,.lc-split__panel)' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'panel_bg', array( 'label' => esc_html__( 'Свой фон текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-split__panel' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'panel_padding', array( 'label' => esc_html__( 'Отступы текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'selectors' => array( '{{WRAPPER}} .lc-split__panel' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_control( 'title_color', array( 'label' => esc_html__( 'Цвет заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-split__title' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-split__title' ) );
		$this->add_control( 'text_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-split__text' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'text_typo', 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-split__text' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$photo = $this->photo( $s );
		$title = trim( (string) $s['title'] );
		$text  = trim( (string) $s['text'] );

		if ( '' === $photo && '' === $title && '' === wp_strip_all_tags( $text ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Фото + текст: добавьте фото или текст.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$panel = in_array( $s['panel'], self::PANELS, true ) ? $s['panel'] : 'white';
		$side  = 'right' === $s['photo_side'] ? 'right' : 'left';
		$tag   = in_array( $s['title_tag'], array( 'h2', 'h3', 'p' ), true ) ? $s['title_tag'] : 'h2';

		printf( '<section class="lc lc-split lc-split--photo-%s%s">', esc_attr( $side ), '' === $photo ? ' lc-split--no-photo' : '' );
		echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
		printf( '<div class="lc-split__panel lc-split__panel--%s">', esc_attr( $panel ) );
		if ( '' !== $title ) {
			printf( '<%1$s class="lc-h2 lc-split__title">%2$s</%1$s>', tag_escape( $tag ), esc_html( $title ) );
		}
		if ( '' !== wp_strip_all_tags( $text ) ) {
			echo '<div class="lc-split__text">' . wp_kses_post( wpautop( $text ) ) . '</div>';
		}
		$this->render_chips( (array) $s['chips'] );
		$link = Link_Target::resolve( $s, 'btn_' );
		if ( '' !== trim( (string) $s['btn_text'] ) && ! empty( $link['url'] ) ) {
			$variant = array_key_exists( $s['btn_style'], $this->button_variants() ) ? $s['btn_style'] : 'outline';
			$this->add_link_attributes( 'split_btn', $link );
			$this->add_render_attribute( 'split_btn', 'class', 'lc-btn lc-btn--' . $variant . ' lc-split__btn' );
			printf( '<a %1$s>%2$s</a>', $this->get_render_attribute_string( 'split_btn' ), esc_html( $s['btn_text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor escapes.
		}
		echo '</div></section>';
	}

	private function photo( array $s ): string {
		$id = (int) ( $s['image']['id'] ?? 0 );
		$img = $id
			? wp_get_attachment_image( $id, 'large', false, array( 'class' => 'lc-split__img', 'alt' => (string) $s['image_alt'], 'sizes' => '(max-width: 767px) 100vw, 50vw' ) )
			: '';
		if ( '' === $img && ! empty( $s['image']['url'] ) ) {
			$img = sprintf( '<img class="lc-split__img" src="%1$s" alt="%2$s" loading="lazy">', esc_url( $s['image']['url'] ), esc_attr( $s['image_alt'] ) );
		}
		return '' === $img ? '' : '<div class="lc-split__photo">' . $img . '</div>';
	}

	private function render_chips( array $chips ): void {
		$chips = array_filter( $chips, static fn( $c ) => '' !== trim( (string) ( $c['text'] ?? '' ) ) );
		if ( ! $chips ) {
			return;
		}
		echo '<ul class="lc-split__chips">';
		foreach ( array_values( $chips ) as $i => $chip ) {
			$class = 'lc-chip lc-chip--soft' . ( 'yes' === ( $chip['active'] ?? '' ) ? ' is-active' : '' );
			$link  = Link_Target::resolve( $chip );
			if ( empty( $link['url'] ) ) {
				printf( '<li><span class="%1$s">%2$s</span></li>', esc_attr( $class ), esc_html( $chip['text'] ) );
				continue;
			}
			$key = 'chip_' . $i;
			$this->add_link_attributes( $key, $link );
			$this->add_render_attribute( $key, 'class', $class );
			printf( '<li><a %1$s>%2$s</a></li>', $this->get_render_attribute_string( $key ), esc_html( $chip['text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor escapes.
		}
		echo '</ul>';
	}
}
