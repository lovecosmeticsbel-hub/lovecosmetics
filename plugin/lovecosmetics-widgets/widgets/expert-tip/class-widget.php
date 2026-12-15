<?php
/**
 * LC Совет специалиста: a callout inside an article — tip, important note or remark — with an
 * optional signature of a real WordPress user (name and avatar from the profile, nothing typed in).
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Content\Author_Profile;

defined( 'ABSPATH' ) || exit;

class Expert_Tip extends Widget_Base {

	private const TITLE_TAGS = array( 'p', 'h3', 'h4' );

	protected function slug(): string {
		return 'expert-tip';
	}

	public function get_title() {
		return esc_html__( 'LC Совет специалиста', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-alert';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'совет', 'эксперт', 'важно', 'tip', 'callout', 'note' ) );
	}

	/** Variant => icon and the label used when the label field is empty. */
	private function variants(): array {
		return array(
			'tip'       => array( 'icon' => 'star', 'label' => __( 'Совет специалиста', 'lovecosmetics-widgets' ) ),
			'important' => array( 'icon' => 'shield', 'label' => __( 'Важно', 'lovecosmetics-widgets' ) ),
			'note'      => array( 'icon' => 'chat', 'label' => __( 'На заметку', 'lovecosmetics-widgets' ) ),
		);
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_tip', array( 'label' => esc_html__( 'Совет', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'variant', array( 'label' => esc_html__( 'Вид', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'tip', 'options' => array_map( static fn( $v ) => esc_html( $v['label'] ), $this->variants() ) ) );
		$this->add_control( 'label', array( 'label' => esc_html__( 'Подпись', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — по виду блока.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT ) );
		$this->add_control( 'title', array( 'label' => esc_html__( 'Заголовок (необязательно)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'p', 'options' => array( 'p' => 'p', 'h3' => 'H3', 'h4' => 'H4' ) ) );
		$this->add_control( 'text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::WYSIWYG ) );
		$this->add_control(
			'author_source',
			array(
				'label'       => esc_html__( 'Подпись автора', 'lovecosmetics-widgets' ),
				'description' => esc_html__( 'Имя и фото — из профиля пользователя WordPress.', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'separator'   => 'before',
				'options'     => array(
					''     => esc_html__( 'Без подписи', 'lovecosmetics-widgets' ),
					'post' => esc_html__( 'Автор открытой записи или страницы', 'lovecosmetics-widgets' ),
					'user' => esc_html__( 'Выбрать пользователя', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'author_user', array( 'label' => esc_html__( 'Пользователь', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => Author_Profile::choices(), 'condition' => array( 'author_source' => 'user' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_tip', array( 'label' => esc_html__( 'Блок', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-tip' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'accent', array( 'label' => esc_html__( 'Цвет акцента (полоса, иконка)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-tip' => '--lc-tip-accent: {{VALUE}};' ) ) );
		$this->add_control( 'text_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-tip__text' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'text_typo', 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-tip__text' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$text = trim( (string) $s['text'] );

		if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Совет специалиста: добавьте текст.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$variants = $this->variants();
		$key      = isset( $variants[ $s['variant'] ] ) ? $s['variant'] : 'tip';
		$label    = '' !== trim( (string) $s['label'] ) ? (string) $s['label'] : $variants[ $key ]['label'];
		$tag      = in_array( $s['title_tag'], self::TITLE_TAGS, true ) ? $s['title_tag'] : 'p';

		printf( '<aside class="lc lc-tip lc-tip--%1$s" aria-label="%2$s">', esc_attr( $key ), esc_attr( $label ) );
		echo '<p class="lc-tip__label">' . Icons::svg( $variants[ $key ]['icon'], 'lc-ico lc-tip__ico' ) . '<span>' . esc_html( $label ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
		if ( '' !== trim( (string) $s['title'] ) ) {
			printf( '<%1$s class="lc-tip__title">%2$s</%1$s>', tag_escape( $tag ), esc_html( $s['title'] ) );
		}
		echo '<div class="lc-tip__text">' . wp_kses_post( wpautop( $text ) ) . '</div>';
		$this->render_signature( $s );
		echo '</aside>';
	}

	private function render_signature( array $s ): void {
		$profile = Author_Profile::get( Author_Profile::resolve( (string) $s['author_source'], (int) $s['author_user'] ) );
		if ( ! $profile ) {
			return;
		}
		$name = '' !== $profile['posts_url']
			? sprintf( '<a href="%1$s" rel="author">%2$s</a>', esc_url( $profile['posts_url'] ), esc_html( $profile['name'] ) )
			: esc_html( $profile['name'] );
		printf(
			'<p class="lc-tip__author">%1$s<span>%2$s</span></p>',
			get_avatar( $profile['id'], 64, '', '', array( 'class' => 'lc-tip__avatar', 'loading' => 'lazy' ) ), // phpcs:ignore WordPress.Security.EscapeOutput -- core markup.
			$name // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		);
	}
}
