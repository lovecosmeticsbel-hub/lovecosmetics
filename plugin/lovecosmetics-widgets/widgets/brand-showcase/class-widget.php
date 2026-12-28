<?php
/**
 * LC Brand showcase — a few brands as large photo cards: full-bleed photo, brand name (or logo) and an arrow.
 * Cards lead to the existing WooCommerce brand (product_brand) archives; order and photos are set in the repeater.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

class Brand_Showcase extends Widget_Base {

	private const TAXONOMY = 'product_brand';

	/** Rendered size of a square source photo: it covers a 4:5 card, so it is as wide as the card is tall. */
	private const SIZES = '(max-width:767px) 100vw, (max-width:1200px) 42vw, 560px';

	protected function slug(): string {
		return 'brand-showcase';
	}

	public function get_title() {
		return esc_html__( 'LC Любимые бренды', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-image-box';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'бренды', 'brands', 'фото', 'витрина', 'woocommerce' ) );
	}

	protected function register_controls() {
		$this->add_heading_controls(
			array(
				'title'    => esc_html__( 'Любимые бренды', 'lovecosmetics-widgets' ),
				'subtitle' => esc_html__( 'Бренды, которым доверяют свою красоту', 'lovecosmetics-widgets' ),
			)
		);
		$this->register_items_controls();

		$this->add_heading_style_controls();
		$this->register_card_style_controls();
	}

	private function register_items_controls(): void {
		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Бренды', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		$r->add_control( 'brand', array( 'label' => esc_html__( 'Бренд', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Карточка ведёт на страницу этого бренда.', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => self::TAXONOMY, 'multiple' => false, 'label_block' => true ) );
		$r->add_control( 'title', array( 'label' => esc_html__( 'Название на карточке', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — название бренда из WooCommerce.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'image', array( 'label' => esc_html__( 'Фото', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'От 1000 px по короткой стороне. Пусто — фото самого продаваемого товара бренда.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$r->add_responsive_control(
			'focus',
			array(
				'label'     => esc_html__( 'Какую часть фото показывать', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''              => esc_html__( 'Центр', 'lovecosmetics-widgets' ),
					'center top'    => esc_html__( 'Верх', 'lovecosmetics-widgets' ),
					'center 25%'    => esc_html__( 'Выше центра', 'lovecosmetics-widgets' ),
					'center 75%'    => esc_html__( 'Ниже центра', 'lovecosmetics-widgets' ),
					'center bottom' => esc_html__( 'Низ', 'lovecosmetics-widgets' ),
					'left center'   => esc_html__( 'Слева', 'lovecosmetics-widgets' ),
					'right center'  => esc_html__( 'Справа', 'lovecosmetics-widgets' ),
				),
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lc-bshow__img' => 'object-position: {{VALUE}};' ),
			)
		);
		$r->add_control( 'logo', array( 'label' => esc_html__( 'Логотип вместо названия', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Необязательно. Светлый логотип на прозрачном фоне.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Карточки', 'lovecosmetics-widgets' ),
				'description' => esc_html__( 'Порядок меняется перетаскиванием. Лучше всего смотрятся три бренда.', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ title || "' . esc_html__( 'Бренд', 'lovecosmetics-widgets' ) . '" }}}',
			)
		);
		$this->end_controls_section();
	}

	private function register_card_style_controls(): void {
		$this->start_controls_section( 'style_card', array( 'label' => esc_html__( 'Карточка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'card_h', array( 'label' => esc_html__( 'Высота', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пусто — по пропорциям макета.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 160, 'max' => 800 ) ), 'selectors' => array( '{{WRAPPER}} .lc-bshow__card' => 'height: {{SIZE}}{{UNIT}}; aspect-ratio: auto;' ) ) );
		$this->add_responsive_control( 'card_gap', array( 'label' => esc_html__( 'Расстояние между карточками', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-bshow__list' => 'gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'card_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-bshow__card' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'name_color', array( 'label' => esc_html__( 'Название и стрелка: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-bshow__card' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'name_typo', 'label' => esc_html__( 'Название: шрифт', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-bshow__name' ) );
		$this->end_controls_section();
	}

	/** @return array<int,array{item:array,term:\WP_Term,url:string}> Cards whose brand exists. */
	private function cards( array $items ): array {
		$cards = array();
		foreach ( $items as $item ) {
			$id   = Term_Query::ids( $item['brand'] ?? '' )[0] ?? 0;
			$term = $id ? get_term( $id, self::TAXONOMY ) : null;
			$url  = $term instanceof \WP_Term ? get_term_link( $term ) : '';
			if ( is_string( $url ) && '' !== $url ) {
				$cards[] = array( 'item' => $item, 'term' => $term, 'url' => $url );
			}
		}
		return $cards;
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$cards = $this->cards( (array) ( $s['items'] ?? array() ) );
		if ( ! $cards ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Любимые бренды: добавьте карточки и выберите бренды.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$wrapper = 'yes' === $s['show_heading'] && '' !== trim( (string) $s['heading_title'] ) ? 'section' : 'div';

		printf( '<%s class="lc lc-bshow">', esc_attr( $wrapper ) );
		$this->render_heading();
		echo '<ul class="lc-bshow__list">';
		foreach ( $cards as $card ) {
			printf(
				'<li class="lc-bshow__item elementor-repeater-item-%1$s"><a class="lc-bshow__card" href="%2$s">%3$s<span class="lc-bshow__foot">%4$s<span class="lc-bshow__go" aria-hidden="true">%5$s</span></span></a></li>',
				esc_attr( $card['item']['_id'] ?? '' ),
				esc_url( $card['url'] ),
				$this->photo( $card['item'], $card['term'] ), // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
				$this->face( $card['item'], $card['term'] ), // phpcs:ignore WordPress.Security.EscapeOutput -- escapes inside.
				Icons::svg( 'arrow-ur' ) // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
			);
		}
		echo '</ul>';
		printf( '</%s>', esc_attr( $wrapper ) );
	}

	/** Decorative photo: the brand name in the card already names the link. */
	private function photo( array $item, \WP_Term $term ): string {
		$id = (int) ( $item['image']['id'] ?? 0 ) ?: Term_Query::product_image_id( $term );
		return $id ? wp_get_attachment_image( $id, 'large', false, array( 'class' => 'lc-bshow__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => self::SIZES ) ) : '';
	}

	/** Logo with the brand name as alt, or the name itself. */
	private function face( array $item, \WP_Term $term ): string {
		$name = trim( (string) ( $item['title'] ?? '' ) );
		$name = '' !== $name ? $name : $term->name;
		$logo = (int) ( $item['logo']['id'] ?? 0 );
		$html = $logo ? wp_get_attachment_image( $logo, 'medium', false, array( 'class' => 'lc-bshow__logo', 'alt' => $name, 'loading' => 'lazy' ) ) : '';
		return $html ? $html : '<span class="lc-bshow__name">' . esc_html( $name ) . '</span>';
	}
}
