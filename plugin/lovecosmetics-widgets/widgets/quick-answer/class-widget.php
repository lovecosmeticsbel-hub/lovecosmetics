<?php
/**
 * LC Быстрый ответ: a question as an H2/H3 heading, a short standalone answer paragraph right
 * after it, then optional details and links to related pages or products. Everything is plain
 * visible HTML; no structured data is added (FAQPage belongs to «LC Вопросы и ответы»).
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Link_Target;

defined( 'ABSPATH' ) || exit;

class Quick_Answer extends Widget_Base {

	/** Visual variant => wrapper modifier class. */
	private const VARIANTS = array(
		'plain' => 'lc-qa--plain',
		'card'  => 'lc-qa--card',
	);

	private const TAGS = array( 'h2', 'h3' );

	/** Recommended length of the short answer, in words (editor hint only). */
	private const WORDS_MIN = 40;
	private const WORDS_MAX = 60;

	protected function slug(): string {
		return 'quick-answer';
	}

	public function get_title() {
		return esc_html__( 'LC Быстрый ответ', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-help-o';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'вопрос', 'ответ', 'быстрый ответ', 'question', 'answer', 'snippet' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_answer', array( 'label' => esc_html__( 'Вопрос и ответ', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'question', array( 'label' => esc_html__( 'Вопрос (заголовок)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'placeholder' => esc_html__( 'Вопрос так, как его задают покупатели', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'question_tag', array( 'label' => esc_html__( 'Уровень заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => array( 'h2' => 'H2', 'h3' => 'H3' ) ) );
		$this->add_control( 'anchor', array( 'label' => esc_html__( 'Якорь (id)', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Латиницей, для ссылок вида #yakor. Пусто — id задаётся автоматически.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT ) );
		$this->add_control(
			'answer',
			array(
				'label'       => esc_html__( 'Краткий ответ', 'lovecosmetics-widgets' ),
				/* translators: 1: min words, 2: max words. */
				'description' => sprintf( esc_html__( 'Один абзац, понятный без остального текста. Ориентир — %1$d–%2$d слов, если этого хватает для полного ответа.', 'lovecosmetics-widgets' ), self::WORDS_MIN, self::WORDS_MAX ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 5,
			)
		);
		$this->add_control( 'details', array( 'label' => esc_html__( 'Подробнее (необязательно)', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пояснение, списки, таблица — после краткого ответа.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::WYSIWYG, 'separator' => 'before' ) );
		$this->add_control( 'variant', array( 'label' => esc_html__( 'Вид', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'plain', 'separator' => 'before', 'options' => array( 'plain' => esc_html__( 'Без фона', 'lovecosmetics-widgets' ), 'card' => esc_html__( 'Карточка', 'lovecosmetics-widgets' ) ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_links', array( 'label' => esc_html__( 'Ссылки', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'links_label', array( 'label' => esc_html__( 'Подпись перед ссылками', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Смотрите также', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		$r->add_control( 'text', array( 'label' => esc_html__( 'Текст ссылки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		Link_Target::add_controls( $r );
		$this->add_control(
			'links',
			array(
				'label'       => esc_html__( 'Страницы и товары по теме', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ text }}}',
				'default'     => array(),
			)
		);
		$this->end_controls_section();

		$this->register_style_controls();
	}

	private function register_style_controls(): void {
		$this->start_controls_section( 'style_qa', array( 'label' => esc_html__( 'Вопрос и ответ', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'card_bg', array( 'label' => esc_html__( 'Фон карточки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'condition' => array( 'variant' => 'card' ), 'selectors' => array( '{{WRAPPER}} .lc-qa--card' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'q_color', array( 'label' => esc_html__( 'Цвет вопроса', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-qa__q' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'q_typo', 'label' => esc_html__( 'Вопрос', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-qa__q' ) );
		$this->add_control( 'a_color', array( 'label' => esc_html__( 'Цвет краткого ответа', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-qa__answer' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'a_typo', 'label' => esc_html__( 'Краткий ответ', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-qa__answer' ) );
		$this->add_control( 'd_color', array( 'label' => esc_html__( 'Цвет подробностей', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-qa__details' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'd_typo', 'label' => esc_html__( 'Подробности', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-qa__details' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$question = trim( (string) $s['question'] );
		$answer   = trim( (string) $s['answer'] );
		$editing  = \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( '' === $question || '' === $answer ) {
			if ( $editing ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Быстрый ответ: заполните вопрос и краткий ответ.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$tag     = in_array( $s['question_tag'], self::TAGS, true ) ? $s['question_tag'] : 'h2';
		$variant = self::VARIANTS[ $s['variant'] ] ?? self::VARIANTS['plain'];
		$id      = $this->anchor( $s );

		printf( '<section class="lc lc-qa %1$s" aria-labelledby="%2$s">', esc_attr( $variant ), esc_attr( $id ) );
		printf( '<%1$s class="lc-qa__q" id="%2$s">%3$s</%1$s>', tag_escape( $tag ), esc_attr( $id ), esc_html( $question ) );
		echo '<p class="lc-qa__answer">' . esc_html( $answer ) . '</p>';
		if ( $editing ) {
			$this->render_length_hint( $answer );
		}
		if ( '' !== trim( wp_strip_all_tags( (string) $s['details'] ) ) ) {
			echo '<div class="lc-qa__details">' . wp_kses_post( wpautop( (string) $s['details'] ) ) . '</div>';
		}
		$this->render_links( (array) $s['links'], (string) $s['links_label'] );
		echo '</section>';
	}

	private function render_links( array $rows, string $label ): void {
		$items = array();
		foreach ( $rows as $i => $row ) {
			$link = Link_Target::resolve( $row );
			$text = trim( (string) ( $row['text'] ?? '' ) );
			if ( '' === $text || empty( $link['url'] ) ) {
				continue;
			}
			$key = 'qa_link_' . $i;
			$this->add_link_attributes( $key, $link );
			$items[] = '<li><a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $text ) . '</a></li>';
		}
		if ( ! $items ) {
			return;
		}
		echo '<div class="lc-qa__links">';
		if ( '' !== trim( $label ) ) {
			echo '<p class="lc-qa__links-label">' . esc_html( $label ) . '</p>';
		}
		echo '<ul>' . implode( '', $items ) . '</ul></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above; attributes by Elementor.
	}

	/** Editor-only note: answer length against the recommended range. */
	private function render_length_hint( string $answer ): void {
		$words = count( preg_split( '/\s+/u', $answer, -1, PREG_SPLIT_NO_EMPTY ) );
		printf(
			'<p class="lc-qa__hint">%s</p>',
			/* translators: 1: words in the answer, 2: min, 3: max. Shown only in the editor. */
			esc_html( sprintf( __( 'Слов в кратком ответе: %1$d (ориентир %2$d–%3$d). Подсказка видна только в редакторе.', 'lovecosmetics-widgets' ), $words, self::WORDS_MIN, self::WORDS_MAX ) )
		);
	}

	private function anchor( array $s ): string {
		$custom = sanitize_html_class( strtolower( trim( (string) ( $s['anchor'] ?? '' ), " #\t\n" ) ) );
		return '' !== $custom ? $custom : 'lc-qa-' . $this->get_id();
	}
}
