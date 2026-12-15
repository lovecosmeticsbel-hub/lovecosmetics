<?php
/**
 * LC Статья — the blog post being viewed, laid out like the design: category chip, H1, byline,
 * date and reading time, cover photo, table of contents from the <h2> headings, the text,
 * «Поделиться» and the products of the article («Средства из статьи»).
 * Put it on the page chosen for blog posts in «Шаблоны страниц»; in the editor it shows the latest post.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Blog\Article_Meta;
use LoveCosmetics\Widgets\Blog\Reading_Time;
use LoveCosmetics\Widgets\Blog\Toc;
use LoveCosmetics\Widgets\Components\Product_Card;

defined( 'ABSPATH' ) || exit;

class Article extends Widget_Base {

	/** Card parts shown in the narrow «Средства из статьи» column. */
	private const CARD_SHOW = array(
		'hover_image' => false,
		'category'    => false,
		'subtitle'    => false,
		'rating'      => false,
		'chips'       => false,
	);

	/** Texts: control => [label, default]. */
	private const TEXTS = array(
		'author_prefix'  => array( 'Перед автором', 'Автор:' ),
		'author_default' => array( 'Автор, если в статье не указан (пусто — скрыть)', 'Редакция LoveCosmetics' ),
		'read_suffix'    => array( 'После минут чтения', 'чтения' ),
		'toc_title'      => array( 'Заголовок содержания', 'Содержание' ),
		'products_title' => array( 'Заголовок товаров', 'Средства из статьи' ),
		'share_label'    => array( 'Перед кнопками «Поделиться»', 'Поделиться:' ),
		'copy_text'      => array( 'Кнопка копирования ссылки', 'Копировать ссылку' ),
		'copied_text'    => array( 'После копирования', 'Ссылка скопирована' ),
	);

	protected function slug(): string {
		return 'article';
	}

	public function get_title() {
		return esc_html__( 'LC Статья (запись блога)', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-post-content';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'статья', 'блог', 'запись', 'журнал', 'article', 'post' ) );
	}

	protected function extra_styles(): array {
		return array( Assets::CARD_HANDLE, Assets::widget_handle( 'text' ) );
	}

	protected function extra_scripts(): array {
		return array( Assets::CART_HANDLE, Assets::COPY_HANDLE );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_article', array( 'label' => esc_html__( 'Статья', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Показывает открытую статью блога. В редакторе — последнюю опубликованную. Автор и товары статьи задаются в записи, в блоке «Статья LoveCosmetics».', 'lovecosmetics-widgets' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		foreach ( array( 'chip' => 'Рубрика над заголовком', 'meta' => 'Автор, дата, время чтения', 'hero' => 'Обложка', 'toc' => 'Содержание', 'products' => 'Средства из статьи', 'share' => 'Поделиться' ) as $key => $label ) {
			$this->add_control( 'show_' . $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		}
		foreach ( self::TEXTS as $key => [ $label, $default ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ) );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'style_article', array( 'label' => esc_html__( 'Статья', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'title_color', array( 'label' => esc_html__( 'Заголовок: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-art__title' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'hero_ratio', array( 'label' => esc_html__( 'Обложка: пропорции', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '21/9', 'tablet_default' => '16/9', 'mobile_default' => '4/3', 'selectors' => array( '{{WRAPPER}} .lc-art__hero' => 'aspect-ratio: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$post = $this->article();
		if ( ! $post ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Статья: опубликованных записей нет.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$s        = $this->get_settings_for_display();
		$toc      = Toc::build( $this->content_html( $post ) );
		$products = $this->is_on( 'show_products' ) ? $this->products( $post ) : array();
		$has_toc  = $this->is_on( 'show_toc' ) && count( $toc['items'] ) > 1;

		echo '<article class="lc lc-art">';
		$this->render_head( $post, $s );
		if ( $this->is_on( 'show_hero' ) && has_post_thumbnail( $post ) ) {
			echo '<div class="lc-art__hero">' . get_the_post_thumbnail( $post, 'full', array( 'alt' => '', 'fetchpriority' => 'high', 'loading' => 'eager' ) ) . '</div>';
		}
		printf( '<div class="lc-art__body%1$s%2$s">', $has_toc ? ' has-toc' : '', $products ? ' has-aside' : '' );
		if ( $has_toc ) {
			$this->render_toc( $toc['items'], $s );
		}
		echo '<div class="lc-art__main"><div class="lc-prose lc-art__text">' . $toc['html'] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- post content filtered like the_content.
		if ( $this->is_on( 'show_share' ) ) {
			$this->render_share( $post, $s );
		}
		echo '</div>';
		if ( $products ) {
			$this->render_products( $products, $s );
		}
		echo '</div>';
		$this->render_schema( $post, $s );
		echo '</article>';
	}

	/** The post being viewed; in the editor (a template page) the latest published post. */
	private function article(): ?\WP_Post {
		$post = get_queried_object();
		if ( $post instanceof \WP_Post && 'post' === $post->post_type ) {
			return $post;
		}
		$latest = get_posts( array( 'numberposts' => 1, 'post_status' => 'publish' ) );
		return $latest[0] ?? null;
	}

	/**
	 * The text with the same core filters as the_content, without the_content itself: Elementor hooks
	 * it to replace the text of a page built with Elementor (the template page around this widget).
	 */
	private function content_html( \WP_Post $post ): string {
		$html = do_blocks( $post->post_content );
		$html = wptexturize( $html );
		$html = wpautop( $html );
		$html = shortcode_unautop( $html );
		$html = do_shortcode( $html );
		return wp_filter_content_tags( $html, 'the_content' );
	}

	private function render_head( \WP_Post $post, array $s ): void {
		echo '<header class="lc-art__head">';
		$cats = get_the_category( $post->ID );
		if ( $this->is_on( 'show_chip' ) && $cats ) {
			printf( '<a class="lc-chip lc-chip--soft lc-art__chip" href="%1$s">%2$s</a>', esc_url( (string) get_category_link( $cats[0] ) ), esc_html( $cats[0]->name ) );
		}
		printf( '<h1 class="lc-h1 lc-art__title">%s</h1>', esc_html( get_the_title( $post ) ) );
		if ( $this->is_on( 'show_meta' ) ) {
			$meta   = array();
			$author = Article_Meta::byline( $post->ID ) ?: trim( (string) $s['author_default'] );
			if ( '' !== $author ) {
				$meta[] = '<span>' . esc_html( trim( $s['author_prefix'] . ' ' . $author ) ) . '</span>';
			}
			$meta[] = sprintf( '<time datetime="%1$s">%2$s</time>', esc_attr( get_the_date( 'Y-m-d', $post ) ), esc_html( get_the_date( 'j F Y', $post ) ) );
			/* translators: %d: minutes. */
			$meta[] = '<span>' . esc_html( trim( sprintf( __( '%d мин', 'lovecosmetics-widgets' ), Reading_Time::minutes( $post ) ) . ' ' . $s['read_suffix'] ) ) . '</span>';
			echo '<div class="lc-art__meta">' . implode( '', $meta ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		}
		echo '</header>';
	}

	private function render_toc( array $items, array $s ): void {
		printf( '<nav class="lc-art__toc" aria-label="%1$s"><b>%2$s</b>', esc_attr( $s['toc_title'] ), esc_html( $s['toc_title'] ) );
		foreach ( $items as $item ) {
			printf( '<a href="#%1$s">%2$s</a>', esc_attr( $item['id'] ), esc_html( $item['title'] ) );
		}
		echo '</nav>';
	}

	private function render_share( \WP_Post $post, array $s ): void {
		$url = (string) get_permalink( $post );
		echo '<div class="lc-art__share">';
		if ( '' !== trim( (string) $s['share_label'] ) ) {
			echo '<span class="lc-art__share-label">' . esc_html( $s['share_label'] ) . '</span>';
		}
		printf(
			'<a class="lc-chip lc-chip--soft" href="%1$s" target="_blank" rel="noopener">Telegram</a>',
			esc_url( add_query_arg( array( 'url' => rawurlencode( $url ), 'text' => rawurlencode( get_the_title( $post ) ) ), 'https://t.me/share/url' ) )
		);
		printf(
			'<button class="lc-chip lc-chip--soft lc-art__copy" type="button" data-lc-copy="%1$s" data-lc-done="%2$s">%3$s</button><span class="lc-code__status lc-visually-hidden" role="status"></span>',
			esc_attr( $url ),
			esc_attr( $s['copied_text'] ),
			esc_html( $s['copy_text'] )
		);
		echo '</div>';
	}

	/** @return \WC_Product[] */
	private function products( \WP_Post $post ): array {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return array();
		}
		return array_values( array_filter( array_map( 'wc_get_product', Article_Meta::products( $post->ID ) ) ) );
	}

	private function render_products( array $products, array $s ): void {
		printf( '<aside class="lc-art__aside" aria-label="%1$s"><b>%2$s</b><div class="lc-art__cards">', esc_attr( $s['products_title'] ), esc_html( $s['products_title'] ) );
		foreach ( $products as $product ) {
			echo Product_Card::render( $product, self::CARD_SHOW, array( 'heading_tag' => 'p', 'list_name' => __( 'Средства из статьи', 'lovecosmetics-widgets' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card template.
		}
		echo '</div></aside>';
	}

	/** schema.org Article for search engines. */
	private function render_schema( \WP_Post $post, array $s ): void {
		if ( \LoveCosmetics\Widgets\Seo\Yoast::active() ) {
			return; // Yoast's graph has the Article; Seo\Yoast_Schema gives it this author.
		}
		$data  = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'Article',
			'headline'      => get_the_title( $post ),
			'datePublished' => get_the_date( 'c', $post ),
			'dateModified'  => get_the_modified_date( 'c', $post ),
			'mainEntityOfPage' => get_permalink( $post ),
		);
		$image = get_the_post_thumbnail_url( $post, 'full' );
		if ( $image ) {
			$data['image'] = $image;
		}
		$author = Article_Meta::byline( $post->ID ) ?: trim( (string) $s['author_default'] );
		if ( '' !== $author ) {
			$data['author'] = array( '@type' => Article_Meta::byline( $post->ID ) ? 'Person' : 'Organization', 'name' => $author );
		}
		// Slashes stay escaped («<\/script>»), so the text cannot close the tag.
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE ) . '</script>';
	}
}
