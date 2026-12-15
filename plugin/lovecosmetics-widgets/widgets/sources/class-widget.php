<?php
/**
 * LC Источники: a numbered list of the sources an article relies on — title (link), publisher
 * and a note (e.g. date). The rel attribute is chosen for the whole list and can be overridden
 * per source; links opened in a new tab always get "noopener".
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Sources extends Widget_Base {

	/** Link kind => rel tokens (Google: nofollow / sponsored / ugc qualify outgoing links). */
	private const REL = array(
		'plain'     => array(),
		'nofollow'  => array( 'nofollow' ),
		'sponsored' => array( 'sponsored' ),
		'ugc'       => array( 'ugc' ),
	);

	protected function slug(): string {
		return 'sources';
	}

	public function get_title() {
		return esc_html__( 'LC Источники', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-editor-list-ol';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'источники', 'ссылки', 'литература', 'sources', 'references' ) );
	}

	private function rel_options( bool $with_inherit ): array {
		$options = array(
			'plain'     => esc_html__( 'Обычная ссылка', 'lovecosmetics-widgets' ),
			'nofollow'  => esc_html__( 'nofollow — не ручаемся за страницу', 'lovecosmetics-widgets' ),
			'sponsored' => esc_html__( 'sponsored — реклама или партнёрская', 'lovecosmetics-widgets' ),
			'ugc'       => esc_html__( 'ugc — пользовательский контент', 'lovecosmetics-widgets' ),
		);
		return $with_inherit ? array( '' => esc_html__( 'Как у всего списка', 'lovecosmetics-widgets' ) ) + $options : $options;
	}

	protected function register_controls() {
		$this->add_heading_controls( array( 'title' => 'Источники' ) );

		$this->start_controls_section( 'section_sources', array( 'label' => esc_html__( 'Источники', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		$r->add_control( 'title', array( 'label' => esc_html__( 'Название', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'url', array( 'label' => esc_html__( 'Ссылка', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — название без ссылки (книга, печатное издание).', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'options' => false ) );
		$r->add_control( 'publisher', array( 'label' => esc_html__( 'Кто опубликовал', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Производитель, журнал, организация.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'note', array( 'label' => esc_html__( 'Примечание', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Например, год или дата обращения.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'rel', array( 'label' => esc_html__( 'Тип ссылки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => $this->rel_options( true ) ) );
		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Список', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array(),
			)
		);
		$this->add_control( 'rel', array( 'label' => esc_html__( 'Тип ссылок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'plain', 'options' => $this->rel_options( false ), 'separator' => 'before' ) );
		$this->add_control( 'new_tab', array( 'label' => esc_html__( 'Открывать в новой вкладке', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();

		$this->add_heading_style_controls();
		$this->start_controls_section( 'style_list', array( 'label' => esc_html__( 'Список', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'link_color', array( 'label' => esc_html__( 'Цвет ссылок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-sources__title' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'meta_color', array( 'label' => esc_html__( 'Цвет подписи', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-sources__meta' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'list_typo', 'selector' => '{{WRAPPER}} .lc-sources__list' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = array_filter( (array) $s['items'], static fn( $i ) => '' !== trim( (string) ( $i['title'] ?? '' ) ) );

		if ( ! $items ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Источники: добавьте источники.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		echo '<section class="lc lc-sources">';
		$this->render_heading();
		echo '<ol class="lc-sources__list">';
		foreach ( $items as $item ) {
			echo '<li class="lc-sources__item elementor-repeater-item-' . esc_attr( $item['_id'] ?? '' ) . '">';
			echo $this->title_html( $item, $s ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
			$meta = array_filter( array( trim( (string) ( $item['publisher'] ?? '' ) ), trim( (string) ( $item['note'] ?? '' ) ) ) );
			if ( $meta ) {
				echo '<span class="lc-sources__meta">' . esc_html( implode( ' · ', $meta ) ) . '</span>';
			}
			echo '</li>';
		}
		echo '</ol></section>';
	}

	private function title_html( array $item, array $s ): string {
		$title = esc_html( trim( (string) $item['title'] ) );
		$url   = esc_url( (string) ( $item['url']['url'] ?? '' ) );
		if ( '' === $url ) {
			return '<span class="lc-sources__title">' . $title . '</span>';
		}
		$new_tab = 'yes' === $s['new_tab'];
		$rel     = $this->rel( (string) ( $item['rel'] ?? '' ), (string) $s['rel'], $new_tab );
		return sprintf(
			'<a class="lc-sources__title" href="%1$s"%2$s%3$s>%4$s</a>',
			$url,
			$rel ? ' rel="' . esc_attr( $rel ) . '"' : '',
			$new_tab ? ' target="_blank"' : '',
			$title
		);
	}

	/** rel value: the row's kind, else the list's kind, plus "noopener" for a new tab. */
	public function rel( string $row_kind, string $list_kind, bool $new_tab ): string {
		$kind   = isset( self::REL[ $row_kind ] ) ? $row_kind : $list_kind;
		$tokens = self::REL[ $kind ] ?? array();
		if ( $new_tab ) {
			$tokens[] = 'noopener';
		}
		return implode( ' ', $tokens );
	}
}
