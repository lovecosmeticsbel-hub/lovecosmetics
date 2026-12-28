<?php
/**
 * LC Товар: вкладки — description, specifications, composition and usage (product fields; while
 * a field was never filled, the section of the description under its bold label) and free text (delivery and payment). ARIA tabs; without
 * JavaScript every panel is shown one under another with its heading. Empty tabs are skipped.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Product\Description_Sections;
use LoveCosmetics\Widgets\Product\Product_Context;
use LoveCosmetics\Widgets\Product\Product_Specs;
use LoveCosmetics\Widgets\Product_Content\Product_Fields;

defined( 'ABSPATH' ) || exit;

class Product_Tabs extends Widget_Base {

	/** Tab type => method that returns the panel HTML ('' = nothing to show). */
	private const PANELS = array(
		'description' => 'panel_description',
		'attributes'  => 'panel_attributes',
		'section'     => 'panel_section',
		'custom'      => 'panel_custom',
	);

	protected function slug(): string {
		return 'product-tabs';
	}

	public function get_title() {
		return esc_html__( 'LC Товар: вкладки', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-product-tabs';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'товар', 'вкладки', 'описание', 'состав', 'характеристики', 'tabs' ) );
	}

	/** .lc-prose text styles come from the text block widget. */
	protected function extra_styles(): array {
		return array( Assets::widget_handle( 'text' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_product', array( 'label' => esc_html__( 'Товар', 'lovecosmetics-widgets' ) ) );
		Product_Context::add_controls( $this );
		$this->add_control( 'aria_label', array( 'label' => esc_html__( 'Название блока (для экранных дикторов)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Подробности о товаре', 'label_block' => true ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_tabs', array( 'label' => esc_html__( 'Вкладки', 'lovecosmetics-widgets' ) ) );
		$tab = new Repeater();
		$tab->add_control( 'title', array( 'label' => esc_html__( 'Название', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Вкладка' ) );
		$tab->add_control(
			'type',
			array(
				'label'   => esc_html__( 'Содержимое', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'custom',
				'options' => array(
					'description' => esc_html__( 'Описание товара (без разделов из других вкладок)', 'lovecosmetics-widgets' ),
					'attributes'  => esc_html__( 'Характеристики (атрибуты товара)', 'lovecosmetics-widgets' ),
					'section'     => esc_html__( 'Состав, применение или раздел описания по заголовку', 'lovecosmetics-widgets' ),
					'custom'      => esc_html__( 'Свой текст', 'lovecosmetics-widgets' ),
				),
			)
		);
		$tab->add_control( 'labels', array( 'label' => esc_html__( 'Заголовки раздела в описании, через запятую', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Жирный текст в начале абзаца описания, например «Состав:». Раздел идёт до следующего такого заголовка. «Состав» и «Применение» берутся из полей товара, а если поле ни разу не заполняли — из описания.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'condition' => array( 'type' => 'section' ) ) );
		$tab->add_control( 'style', array( 'label' => esc_html__( 'Вид', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'text', 'options' => array( 'text' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'steps' => esc_html__( 'Нумерованные шаги', 'lovecosmetics-widgets' ), 'inci' => esc_html__( 'Состав (мелкий текст)', 'lovecosmetics-widgets' ) ), 'condition' => array( 'type' => 'section' ) ) );
		$tab->add_control( 'brand_label', array( 'label' => esc_html__( 'Первая строка «Бренд» (пусто — без неё)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Бренд', 'condition' => array( 'type' => 'attributes' ) ) );
		$tab->add_control( 'content', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::WYSIWYG, 'condition' => array( 'type' => 'custom' ) ) );
		$this->add_control(
			'tabs',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $tab->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array( 'title' => 'Описание', 'type' => 'description' ),
					array( 'title' => 'Характеристики', 'type' => 'attributes', 'brand_label' => 'Бренд' ),
					array( 'title' => 'Состав', 'type' => 'section', 'labels' => 'Состав', 'style' => 'inci' ),
					array( 'title' => 'Применение', 'type' => 'section', 'labels' => 'Способ применения, Применение', 'style' => 'steps' ),
					array( 'title' => 'Доставка и оплата', 'type' => 'custom', 'content' => '<p>Курьером по Гродно — завтра. По Беларуси — Европочта и Белпочта, 2–4 дня. Оплата картой онлайн, через ЕРИП или при получении.</p>' ),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'style_tabs', array( 'label' => esc_html__( 'Вкладки', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'tab_color', array( 'label' => esc_html__( 'Цвет вкладки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-ptabs__tab' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'tab_active', array( 'label' => esc_html__( 'Цвет активной вкладки и линии', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-ptabs__tab[aria-selected="true"]' => 'color: {{VALUE}}; border-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'panel_width', array( 'label' => esc_html__( 'Ширина текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px', '%' ), 'range' => array( 'px' => array( 'min' => 320, 'max' => 1400 ) ), 'selectors' => array( '{{WRAPPER}} .lc-ptabs__panel' => 'max-width: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_section();
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s       = $this->get_settings_for_display();
		$product = Product_Context::resolve( $s );
		if ( ! $product ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Товар: вкладки — выберите товар в настройках или поставьте виджет на страницу товара.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$panels = $this->panels( (array) $s['tabs'], $product );
		if ( ! $panels ) {
			return;
		}
		$id = 'lc-ptabs-' . $this->get_id();
		printf( '<section class="lc lc-ptabs" data-lc-tabs aria-label="%s">', esc_attr( $s['aria_label'] ) );
		echo '<div class="lc-ptabs__list" role="tablist" hidden>';
		foreach ( $panels as $i => $panel ) {
			printf(
				'<button type="button" class="lc-ptabs__tab" role="tab" id="%1$s-t%2$d" aria-controls="%1$s-p%2$d" aria-selected="%3$s"%4$s>%5$s</button>',
				esc_attr( $id ),
				(int) $i,
				0 === $i ? 'true' : 'false',
				0 === $i ? '' : ' tabindex="-1"',
				esc_html( $panel['title'] )
			);
		}
		echo '</div>';
		foreach ( $panels as $i => $panel ) {
			printf(
				'<div class="lc-ptabs__panel" role="tabpanel" id="%1$s-p%2$d" aria-labelledby="%1$s-t%2$d" tabindex="0"><h2 class="lc-h3 lc-ptabs__heading">%3$s</h2>%4$s</div>',
				esc_attr( $id ),
				(int) $i,
				esc_html( $panel['title'] ),
				$panel['html'] // phpcs:ignore WordPress.Security.EscapeOutput -- built by the panel methods.
			);
		}
		echo '</section>';
	}

	/** @return array<int, array{title:string, html:string}> Tabs that have content. */
	private function panels( array $tabs, \WC_Product $product ): array {
		$claimed = array();
		foreach ( $tabs as $tab ) {
			if ( 'section' === ( $tab['type'] ?? '' ) ) {
				$claimed = array_merge( $claimed, self::labels( $tab ) );
			}
		}
		$chunks = Description_Sections::split( $product->get_description(), $claimed );
		$out    = array();
		foreach ( $tabs as $tab ) {
			$method = self::PANELS[ $tab['type'] ?? '' ] ?? null;
			$html   = $method ? $this->$method( $tab, $product, $chunks, $claimed ) : '';
			if ( '' !== trim( $html ) ) {
				$out[] = array( 'title' => (string) $tab['title'], 'html' => $html );
			}
		}
		return $out;
	}

	private static function labels( array $tab ): array {
		return array_filter( array_map( 'trim', explode( ',', (string) ( $tab['labels'] ?? '' ) ) ) );
	}

	private function panel_description( array $tab, \WC_Product $product, array $chunks, array $claimed ): string {
		$html = Description_Sections::without( $chunks, $claimed );
		return '' === trim( wp_strip_all_tags( $html ) ) ? '' : '<div class="lc-prose">' . wp_kses_post( do_shortcode( $html ) ) . '</div>';
	}

	private function panel_attributes( array $tab, \WC_Product $product ): string {
		$rows = Product_Specs::rows( $product, (string) ( $tab['brand_label'] ?? '' ) );
		if ( ! $rows ) {
			return '';
		}
		$html = '';
		foreach ( $rows as [ $label, $value ] ) {
			$html .= '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
		}
		return '<table class="lc-ptabs__spec">' . $html . '</table>';
	}

	private function panel_section( array $tab, \WC_Product $product, array $chunks ): string {
		$labels = self::labels( $tab );
		$field  = Product_Fields::field_for( $labels );
		$value  = $field ? Product_Fields::get( $product->get_id(), $field ) : null;
		// A field that was never filled falls back to the section of the description.
		$body = null === $value ? Description_Sections::bodies( $chunks, $labels ) : wpautop( $value );
		if ( '' === trim( wp_strip_all_tags( $body ) ) ) {
			return '';
		}
		if ( 'steps' === ( $tab['style'] ?? '' ) ) {
			$steps = Description_Sections::steps( $body );
			if ( count( $steps ) > 1 ) {
				return '<ol class="lc-ptabs__steps"><li>' . implode( '</li><li>', array_map( 'wp_kses_post', $steps ) ) . '</li></ol>';
			}
		}
		$class = 'inci' === ( $tab['style'] ?? '' ) ? 'lc-prose lc-ptabs__inci' : 'lc-prose';
		return '<div class="' . esc_attr( $class ) . '">' . wp_kses_post( $body ) . '</div>';
	}

	private function panel_custom( array $tab ): string {
		$html = (string) ( $tab['content'] ?? '' );
		return '' === trim( wp_strip_all_tags( $html ) ) ? '' : '<div class="lc-prose">' . wp_kses_post( wpautop( do_shortcode( $html ) ) ) . '</div>';
	}
}
