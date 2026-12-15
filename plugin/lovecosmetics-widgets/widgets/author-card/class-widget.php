<?php
/**
 * LC Автор: a card about the author taken from the WordPress user profile — avatar, display
 * name, "Biographical Info", website and a link to the author's articles. The widget has no
 * fields for credentials: what the card says is exactly what the real profile says.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Content\Author_Profile;

defined( 'ABSPATH' ) || exit;

class Author_Card extends Widget_Base {

	private const NAME_TAGS = array( 'p', 'h2', 'h3' );

	private const AVATAR_SIZE = 96;

	protected function slug(): string {
		return 'author-card';
	}

	public function get_title() {
		return esc_html__( 'LC Автор', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'автор', 'эксперт', 'author', 'bio', 'eeat' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_author', array( 'label' => esc_html__( 'Автор', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'source',
			array(
				'label'       => esc_html__( 'Чей профиль', 'lovecosmetics-widgets' ),
				'description' => esc_html__( 'Данные берутся из профиля пользователя WordPress: имя, «Биографические данные», сайт. Заполните их в Пользователи → Профиль.', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'post',
				'options'     => array(
					'post' => esc_html__( 'Автор открытой записи или страницы', 'lovecosmetics-widgets' ),
					'user' => esc_html__( 'Выбрать пользователя', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'user', array( 'label' => esc_html__( 'Пользователь', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => Author_Profile::choices(), 'condition' => array( 'source' => 'user' ) ) );
		$this->add_control( 'label', array( 'label' => esc_html__( 'Подпись над именем', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Автор статьи', 'lovecosmetics-widgets' ), 'separator' => 'before' ) );
		$this->add_control( 'name_tag', array( 'label' => esc_html__( 'Тег имени', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'p', 'options' => array( 'p' => 'p', 'h2' => 'H2', 'h3' => 'H3' ) ) );
		$this->add_control( 'show_avatar', array( 'label' => esc_html__( 'Фото (аватар профиля)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_bio', array( 'label' => esc_html__( 'Биографические данные', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_website', array( 'label' => esc_html__( 'Сайт из профиля', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ) );
		$this->add_control( 'posts_text', array( 'label' => esc_html__( 'Ссылка на статьи автора', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — не показывать. Ссылка появляется, только если у автора есть опубликованные статьи.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Все статьи автора', 'lovecosmetics-widgets' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_card', array( 'label' => esc_html__( 'Карточка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'card_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-author' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'name_color', array( 'label' => esc_html__( 'Цвет имени', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-author__name' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'name_typo', 'label' => esc_html__( 'Имя', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-author__name' ) );
		$this->add_control( 'bio_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-author__bio' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'bio_typo', 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-author__bio' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s       = $this->get_settings_for_display();
		$profile = Author_Profile::get( Author_Profile::resolve( (string) $s['source'], (int) $s['user'] ) );

		if ( ! $profile ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Автор: выберите пользователя.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$tag = in_array( $s['name_tag'], self::NAME_TAGS, true ) ? $s['name_tag'] : 'p';

		echo '<div class="lc lc-author">';
		if ( $this->is_on( 'show_avatar' ) ) {
			echo get_avatar( $profile['id'], self::AVATAR_SIZE, '', '', array( 'class' => 'lc-author__avatar', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- core markup.
		}
		echo '<div class="lc-author__body">';
		if ( '' !== trim( (string) $s['label'] ) ) {
			echo '<p class="lc-author__label">' . esc_html( $s['label'] ) . '</p>';
		}
		printf( '<%1$s class="lc-author__name">%2$s</%1$s>', tag_escape( $tag ), esc_html( $profile['name'] ) );
		if ( $this->is_on( 'show_bio' ) && '' !== $profile['bio'] ) {
			echo '<div class="lc-author__bio">' . wp_kses_post( wpautop( $profile['bio'] ) ) . '</div>';
		}
		$this->render_links( $profile, $s );
		echo '</div></div>';
	}

	private function render_links( array $profile, array $s ): void {
		$links = array();
		if ( '' !== trim( (string) $s['posts_text'] ) && '' !== $profile['posts_url'] ) {
			$links[] = sprintf( '<a href="%1$s" rel="author">%2$s</a>', esc_url( $profile['posts_url'] ), esc_html( $s['posts_text'] ) );
		}
		if ( $this->is_on( 'show_website' ) && '' !== $profile['website'] ) {
			$links[] = sprintf( '<a href="%1$s" rel="noopener" target="_blank">%2$s</a>', esc_url( $profile['website'] ), esc_html( (string) wp_parse_url( $profile['website'], PHP_URL_HOST ) ) );
		}
		if ( $links ) {
			echo '<p class="lc-author__links">' . implode( '', $links ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		}
	}
}
