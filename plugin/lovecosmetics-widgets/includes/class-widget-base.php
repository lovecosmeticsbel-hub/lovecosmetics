<?php
/**
 * Base for all LoveCosmetics widgets: category, per-widget assets and shared control groups
 * (section heading, buttons) so every widget edits the same things the same way.
 */

namespace LoveCosmetics\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use LoveCosmetics\Widgets\Components\Icons;

defined( 'ABSPATH' ) || exit;

abstract class Widget_Base extends \Elementor\Widget_Base {

	/** Folder name in widgets/, also used for asset handles. */
	abstract protected function slug(): string;

	public function get_name() {
		return 'lc-' . $this->slug();
	}

	public function get_categories() {
		return array( Plugin::ELEMENTOR_CATEGORY );
	}

	public function get_keywords() {
		return array( 'lovecosmetics', 'lc' );
	}

	/** Extra shared style handles a widget needs besides core + its own. */
	protected function extra_styles(): array {
		return array();
	}

	protected function extra_scripts(): array {
		return array();
	}

	public function get_style_depends(): array {
		$handles = array_merge( array( Assets::CORE_HANDLE ), $this->extra_styles() );
		if ( wp_style_is( Assets::widget_handle( $this->slug() ), 'registered' ) ) {
			$handles[] = Assets::widget_handle( $this->slug() );
		}
		return $handles;
	}

	public function get_script_depends(): array {
		$handles = $this->extra_scripts();
		if ( wp_script_is( Assets::widget_handle( $this->slug() ), 'registered' ) ) {
			$handles[] = Assets::widget_handle( $this->slug() );
		}
		return $handles;
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	protected function is_on( string $key ): bool {
		return 'yes' === $this->get_settings_for_display( $key );
	}

	/* ── Section heading ────────────────────────────────────────────── */

	protected function add_heading_controls( array $defaults = array() ): void {
		$this->start_controls_section( 'section_heading', array( 'label' => esc_html__( 'Заголовок секции', 'lovecosmetics-widgets' ) ) );

		$this->add_control( 'show_heading', array( 'label' => esc_html__( 'Показывать заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => $defaults['show'] ?? 'yes' ) );
		$this->add_control( 'heading_title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => $defaults['title'] ?? '', 'label_block' => true, 'dynamic' => array( 'active' => true ), 'condition' => array( 'show_heading' => 'yes' ) ) );
		$this->add_control( 'heading_alt', array( 'label' => esc_html__( 'Продолжение заголовка (приглушённым цветом)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => $defaults['alt'] ?? '', 'label_block' => true, 'condition' => array( 'show_heading' => 'yes' ) ) );
		$this->add_control( 'heading_tag', array( 'label' => esc_html__( 'HTML-тег', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'p' => 'p' ), 'condition' => array( 'show_heading' => 'yes' ) ) );
		$this->add_control( 'heading_subtitle', array( 'label' => esc_html__( 'Подзаголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'default' => $defaults['subtitle'] ?? '', 'rows' => 2, 'condition' => array( 'show_heading' => 'yes' ) ) );
		$this->add_control( 'heading_more_text', array( 'label' => esc_html__( 'Текст ссылки «Смотреть все»', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => $defaults['more'] ?? '', 'separator' => 'before', 'condition' => array( 'show_heading' => 'yes' ) ) );
		$this->add_control( 'heading_more_link', array( 'label' => esc_html__( 'Ссылка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'dynamic' => array( 'active' => true ), 'condition' => array( 'show_heading' => 'yes' ) ) );
		$this->add_control(
			'heading_more_style',
			array(
				'label'     => esc_html__( 'Вид ссылки', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'link',
				'options'   => $this->button_variants(),
				'condition' => array( 'show_heading' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	protected function add_heading_style_controls(): void {
		$this->start_controls_section( 'style_heading', array( 'label' => esc_html__( 'Заголовок секции', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'show_heading' => 'yes' ) ) );
		$this->add_control( 'heading_color', array( 'label' => esc_html__( 'Цвет заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-sec-head .lc-h2' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'heading_alt_color', array( 'label' => esc_html__( 'Цвет продолжения', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-sec-head .lc-alt' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'heading_typo', 'selector' => '{{WRAPPER}} .lc-sec-head .lc-h2' ) );
		$this->add_control( 'subtitle_color', array( 'label' => esc_html__( 'Цвет подзаголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-sec-head__sub' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'subtitle_typo', 'selector' => '{{WRAPPER}} .lc-sec-head__sub' ) );
		$this->add_responsive_control(
			'heading_align',
			array(
				'label'     => esc_html__( 'Выравнивание', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => esc_html__( 'Слева', 'lovecosmetics-widgets' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => esc_html__( 'По центру', 'lovecosmetics-widgets' ), 'icon' => 'eicon-text-align-center' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .lc-sec-head'       => 'justify-content: {{VALUE}}; text-align: {{VALUE}};',
					'{{WRAPPER}} .lc-sec-head__text' => 'align-items: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'heading_spacing',
			array(
				'label'      => esc_html__( 'Отступ снизу', 'lovecosmetics-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .lc-sec-head' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/** @param array<string,string> $vars Placeholders to fill in the title and subtitle, e.g. ['{term}' => 'Anua']. */
	protected function render_heading( array $vars = array() ): void {
		$s = $this->get_settings_for_display();
		foreach ( array( 'heading_title', 'heading_subtitle' ) as $key ) {
			$s[ $key ] = strtr( (string) ( $s[ $key ] ?? '' ), $vars );
		}
		if ( 'yes' !== ( $s['show_heading'] ?? '' ) || ( '' === trim( (string) $s['heading_title'] ) && '' === trim( (string) $s['heading_more_text'] ) ) ) {
			return;
		}
		$tag = in_array( $s['heading_tag'], array( 'h1', 'h2', 'h3', 'p' ), true ) ? $s['heading_tag'] : 'h2';
		echo '<div class="lc-sec-head"><div class="lc-sec-head__text">';
		if ( '' !== trim( (string) $s['heading_title'] ) ) {
			printf(
				'<%1$s class="lc-h2">%2$s%3$s</%1$s>',
				tag_escape( $tag ),
				esc_html( $s['heading_title'] ),
				$s['heading_alt'] ? ' <span class="lc-alt">' . esc_html( $s['heading_alt'] ) . '</span>' : ''
			);
		}
		if ( ! empty( $s['heading_subtitle'] ) ) {
			echo '<p class="lc-sec-head__sub">' . esc_html( $s['heading_subtitle'] ) . '</p>';
		}
		echo '</div>';
		if ( ! empty( $s['heading_more_text'] ) && ! empty( $s['heading_more_link']['url'] ) ) {
			$this->render_button( 'heading_more_link', $s['heading_more_text'], $s['heading_more_style'], 'lc-sec-head__more' );
		}
		echo '</div>';
	}

	/* ── Buttons ────────────────────────────────────────────────────── */

	protected function button_variants(): array {
		return array(
			'primary'   => esc_html__( 'Основная', 'lovecosmetics-widgets' ),
			'secondary' => esc_html__( 'Вторичная', 'lovecosmetics-widgets' ),
			'outline'   => esc_html__( 'Контурная', 'lovecosmetics-widgets' ),
			'light'     => esc_html__( 'Светлая (на тёмном фоне)', 'lovecosmetics-widgets' ),
			'white'     => esc_html__( 'Белая (на фото)', 'lovecosmetics-widgets' ),
			'link'      => esc_html__( 'Ссылка', 'lovecosmetics-widgets' ),
		);
	}

	/** Link-as-button using an Elementor URL control (keeps target/nofollow/custom attributes). */
	protected function render_button( string $link_key, string $text, string $variant, string $extra_class = '', bool $arrow = true ): void {
		$variant = array_key_exists( $variant, $this->button_variants() ) ? $variant : 'primary';
		$attr    = 'lc_btn_' . $link_key . '_' . wp_rand();
		$this->add_link_attributes( $attr, $this->get_settings_for_display( $link_key ) );
		$this->add_render_attribute( $attr, 'class', trim( 'lc-btn lc-btn--' . $variant . ' ' . $extra_class ) );
		printf(
			'<a %1$s>%2$s%3$s</a>',
			$this->get_render_attribute_string( $attr ), // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor escapes.
			esc_html( $text ),
			$arrow && 'link' !== $variant ? Icons::svg( 'arrow' ) : '' // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}

	/** Style controls for a button class: typography, colors normal/hover/focus, border, radius, padding, shadow. */
	protected function add_button_style_controls( string $id, string $selector, string $label ): void {
		$this->start_controls_section( 'style_' . $id, array( 'label' => $label, 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => $id . '_typo', 'selector' => $selector ) );
		$this->start_controls_tabs( $id . '_tabs' );
		foreach ( array( 'normal' => esc_html__( 'Обычное', 'lovecosmetics-widgets' ), 'hover' => esc_html__( 'Наведение и фокус', 'lovecosmetics-widgets' ) ) as $state => $state_label ) {
			$sel = 'normal' === $state ? $selector : $selector . ':hover, ' . $selector . ':focus-visible';
			$this->start_controls_tab( $id . '_tab_' . $state, array( 'label' => $state_label ) );
			$this->add_control( $id . '_color_' . $state, array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $sel => 'color: {{VALUE}};' ) ) );
			$this->add_control( $id . '_bg_' . $state, array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $sel => 'background-color: {{VALUE}};' ) ) );
			$this->add_control( $id . '_border_color_' . $state, array( 'label' => esc_html__( 'Цвет границы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $sel => 'border-color: {{VALUE}};' ) ) );
			$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => $id . '_shadow_' . $state, 'selector' => $sel ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->add_group_control( Group_Control_Border::get_type(), array( 'name' => $id . '_border', 'selector' => $selector, 'separator' => 'before', 'exclude' => array( 'color' ) ) );
		$this->add_responsive_control( $id . '_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'selectors' => array( $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( $id . '_padding', array( 'label' => esc_html__( 'Внутренние отступы', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em' ), 'selectors' => array( $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->end_controls_section();
	}

	/* ── Promo code ─────────────────────────────────────────────────── */

	/** Copy-to-clipboard promo code button (needs Assets::COPY_HANDLE) plus a polite live region. */
	protected function promo_code_html( string $code, string $extra_class = '' ): string {
		$code = trim( $code );
		if ( '' === $code ) {
			return '';
		}
		return sprintf(
			'<span class="lc-code-wrap %5$s"><button type="button" class="lc-code" data-lc-copy="%1$s" data-lc-done="%2$s" aria-label="%3$s">%4$s</button><span class="lc-visually-hidden lc-code__status" role="status" aria-live="polite"></span></span>',
			esc_attr( $code ),
			esc_attr__( 'Скопировано', 'lovecosmetics-widgets' ),
			/* translators: %s: promo code. */
			esc_attr( sprintf( __( 'Скопировать промокод %s', 'lovecosmetics-widgets' ), $code ) ),
			esc_html( $code ),
			esc_attr( $extra_class )
		);
	}
}
