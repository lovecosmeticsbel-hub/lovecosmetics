<?php
/**
 * LC Товар: отзывы — rating summary with bars, approved WooCommerce reviews with
 * "show more", and the native WordPress review form with WooCommerce's rating field.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Product\Product_Context;
use LoveCosmetics\Widgets\Product\Review_Form;

defined( 'ABSPATH' ) || exit;

class Product_Reviews extends Widget_Base {

	protected function slug(): string {
		return 'product-reviews';
	}

	public function get_title() {
		return esc_html__( 'LC Товар: отзывы', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-review';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'товар', 'отзывы', 'рейтинг', 'reviews', 'rating' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_product', array( 'label' => esc_html__( 'Товар', 'lovecosmetics-widgets' ) ) );
		Product_Context::add_controls( $this );
		$this->add_control( 'title', array( 'label' => esc_html__( 'Заголовок ({count} — число отзывов)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Отзывы {count}', 'label_block' => true ) );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => array( 'h2' => 'H2', 'h3' => 'H3' ) ) );
		$this->add_control( 'per_page', array( 'label' => esc_html__( 'Показывать сразу', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 50, 'default' => 3 ) );
		$this->add_control( 'limit', array( 'label' => esc_html__( 'Всего загружать', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 200, 'default' => 50 ) );
		$this->add_control( 'show_form', array( 'label' => esc_html__( 'Форма отзыва', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_texts', array( 'label' => esc_html__( 'Тексты', 'lovecosmetics-widgets' ) ) );
		$texts = array(
			'forms_text'    => array( 'Слово «отзыв» для 1, 2, 5', 'отзыв, отзыва, отзывов' ),
			'based_text'    => array( 'Под оценкой ({count} — «12 отзывов»)', 'на основе {count}' ),
			'empty_text'    => array( 'Нет отзывов', 'Отзывов пока нет — станьте первым.' ),
			'write_text'    => array( 'Кнопка «Написать отзыв»', 'Написать отзыв' ),
			'more_text'     => array( 'Кнопка «Показать ещё»', 'Показать ещё' ),
			'verified_text' => array( 'Метка покупателя', 'Покупка подтверждена' ),
			'only_buyers'   => array( 'Отзывы только от покупателей', 'Оставить отзыв могут только покупатели этого товара.' ),
			'rating_label'  => array( 'Поле оценки', 'Ваша оценка' ),
			'text_label'    => array( 'Поле текста', 'Ваш отзыв' ),
			'submit_text'   => array( 'Кнопка отправки', 'Отправить' ),
		);
		foreach ( $texts as $key => [ $label, $default ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ) );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'style_reviews', array( 'label' => esc_html__( 'Отзывы', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'cols', array( 'label' => esc_html__( 'Колонки: сводка / список', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '280px 1fr', 'tablet_default' => '240px 1fr', 'mobile_default' => '1fr', 'selectors' => array( '{{WRAPPER}} .lc-rev__grid' => 'grid-template-columns: {{VALUE}};' ) ) );
		$this->add_control( 'summary_bg', array( 'label' => esc_html__( 'Фон сводки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-rev__summary' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'accent', array( 'label' => esc_html__( 'Цвет звёзд, оценки и полос', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-rev' => '--lc-rev-accent: {{VALUE}};' ) ) );
		$this->end_controls_section();
		$this->add_button_style_controls( 'write_btn', '{{WRAPPER}} .lc-rev__write', esc_html__( 'Кнопка «Написать отзыв»', 'lovecosmetics-widgets' ) );
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s       = $this->get_settings_for_display();
		$product = Product_Context::resolve( $s );
		if ( ! $product ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Товар: отзывы — выберите товар в настройках или поставьте виджет на страницу товара.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		if ( ! wc_reviews_enabled() ) {
			return;
		}
		$forms   = array_map( 'trim', explode( ',', (string) $s['forms_text'] ) ) + array( '', '', '' );
		$count   = (int) $product->get_review_count();
		$reviews = get_comments(
			array(
				'post_id' => $product->get_id(),
				'status'  => 'approve',
				'type'    => 'review',
				'parent'  => 0,
				'number'  => max( 1, (int) $s['limit'] ),
			)
		);
		$tag   = 'h3' === $s['title_tag'] ? 'h3' : 'h2';
		$title = trim( str_replace( '{count}', $count > 0 ? (string) $count : '', (string) $s['title'] ) );
		$form  = 'yes' === $s['show_form'] ? Review_Form::render( $product, $s, 'lc-rev-form-' . $this->get_id() ) : '';

		echo '<section class="lc lc-rev" data-lc-reviews>';
		if ( '' !== $title ) {
			printf( '<%1$s class="lc-h2 lc-rev__title">%2$s</%1$s>', esc_attr( $tag ), esc_html( $title ) );
		}
		echo '<div class="lc-rev__grid">';
		$this->render_summary( $s, $product, $count, $forms, '' !== $form ? 'lc-rev-form-' . $this->get_id() : '' );
		echo '<div class="lc-rev__main">';
		echo $form; // phpcs:ignore WordPress.Security.EscapeOutput -- built by Review_Form with escaping.
		$this->render_list( $s, $reviews );
		echo '</div></div></section>';
	}

	private function render_summary( array $s, \WC_Product $product, int $count, array $forms, string $form_id ): void {
		echo '<div class="lc-rev__summary">';
		if ( $count > 0 ) {
			$avg = (float) $product->get_average_rating();
			printf(
				'<b class="lc-rev__avg">%1$s</b><span class="lc-stars" style="--lc-rating:%2$s" role="img" aria-label="%3$s"></span><p class="lc-rev__based">%4$s</p>',
				esc_html( number_format_i18n( $avg, 1 ) ),
				esc_attr( (string) $avg ),
				/* translators: %s: average rating */
				esc_attr( sprintf( __( 'Оценка %s из 5', 'lovecosmetics-widgets' ), number_format_i18n( $avg, 1 ) ) ),
				esc_html( str_replace( '{count}', Term_Query::count_label( $count, $forms ), (string) $s['based_text'] ) )
			);
			$this->render_bars( $product, $count );
		} else {
			echo '<p class="lc-rev__empty">' . esc_html( $s['empty_text'] ) . '</p>';
		}
		if ( '' !== $form_id ) {
			printf( '<a class="lc-btn lc-btn--outline lc-rev__write" href="#%1$s" aria-controls="%1$s" aria-expanded="false" data-lc-write>%2$s</a>', esc_attr( $form_id ), esc_html( $s['write_text'] ) );
		}
		echo '</div>';
	}

	private function render_bars( \WC_Product $product, int $count ): void {
		$counts = $product->get_rating_counts();
		echo '<ul class="lc-rev__bars">';
		for ( $star = 5; $star >= 1; $star-- ) {
			$n = (int) ( $counts[ $star ] ?? 0 );
			printf(
				'<li><span>%1$d</span><i style="--w:%2$s%%" aria-hidden="true"></i><span>%3$d</span><span class="lc-visually-hidden">%4$s</span></li>',
				$star,
				esc_attr( (string) round( $n / max( 1, $count ) * 100 ) ),
				$n,
				/* translators: 1: stars, 2: reviews */
				esc_html( sprintf( __( '%1$d звёзд: %2$d', 'lovecosmetics-widgets' ), $star, $n ) )
			);
		}
		echo '</ul>';
	}

	private function render_list( array $s, array $reviews ): void {
		if ( ! $reviews ) {
			return;
		}
		$per = max( 1, (int) $s['per_page'] );
		echo '<ol class="lc-rev__list">';
		foreach ( $reviews as $i => $review ) {
			$rating = (int) get_comment_meta( $review->comment_ID, 'rating', true );
			printf(
				'<li class="lc-rev__item" id="comment-%1$d"%2$s><header><b>%3$s</b><time datetime="%4$s">%5$s</time></header>%6$s%7$s<div class="lc-rev__text">%8$s</div></li>',
				(int) $review->comment_ID,
				$i >= $per ? ' hidden data-lc-more-item' : '',
				esc_html( get_comment_author( $review ) ),
				esc_attr( get_comment_date( 'c', $review ) ),
				esc_html( get_comment_date( '', $review ) ),
				$rating > 0 ? sprintf( '<span class="lc-stars" style="--lc-rating:%1$d" role="img" aria-label="%2$s"></span>', $rating, esc_attr( sprintf( /* translators: %d: rating */ __( 'Оценка %d из 5', 'lovecosmetics-widgets' ), $rating ) ) ) : '',
				wc_review_is_from_verified_owner( $review->comment_ID ) ? '<p class="lc-rev__verified">' . esc_html( $s['verified_text'] ) . '</p>' : '',
				wp_kses_post( wpautop( get_comment_text( $review ) ) )
			);
		}
		echo '</ol>';
		if ( count( $reviews ) > $per ) {
			printf( '<button type="button" class="lc-btn lc-btn--outline lc-rev__more" data-lc-more="%1$d">%2$s</button>', $per, esc_html( $s['more_text'] ) );
		}
	}
}
