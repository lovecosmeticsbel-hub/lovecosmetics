<?php
/**
 * LC Posts — blog/journal cards from WordPress posts: latest, from categories, or hand-picked.
 * Meta line: category · date · reading time. Grid or carousel; on the journal page the first post
 * can be shown large, and on a blog category archive the widget lists that category («Авто»).
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Blog\Reading_Time;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Components\Track_Layout;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

class Posts extends Widget_Base {

	use Track_Layout;

	/** Query arg of the page number (own arg: works on static pages and does not clash with WordPress paging). */
	public const PAGE_ARG = 'lc_pg';

	private int $max_pages = 1;

	protected function slug(): string {
		return 'posts';
	}

	public function get_title() {
		return esc_html__( 'LC Журнал (записи блога)', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-posts-grid';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'блог', 'журнал', 'статьи', 'posts', 'blog' ) );
	}

	protected function extra_scripts(): array {
		return array( Assets::CAROUSEL_HANDLE );
	}

	protected function register_controls() {
		$this->add_heading_controls( array( 'title' => 'Журнал о уходе', 'more' => 'Все статьи' ) );
		$this->register_query_controls();
		$this->add_track_layout_controls( array( 'layout' => 'grid', 'cols' => array( 3, 2, 1 ) ) );
		$this->register_card_controls();

		$this->add_heading_style_controls();
		$this->register_card_style_controls();
		$this->add_track_nav_style_controls();
	}

	private function register_query_controls(): void {
		$this->start_controls_section( 'section_query', array( 'label' => esc_html__( 'Записи', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'source', array( 'label' => esc_html__( 'Источник', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'latest', 'options' => array( 'latest' => esc_html__( 'Последние записи', 'lovecosmetics-widgets' ), 'auto' => esc_html__( 'Авто: открытая рубрика, иначе последние', 'lovecosmetics-widgets' ), 'category' => esc_html__( 'Из рубрик', 'lovecosmetics-widgets' ), 'manual' => esc_html__( 'Выбрать вручную', 'lovecosmetics-widgets' ) ) ) );
		$this->add_control( 'categories', array( 'label' => esc_html__( 'Рубрики', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'category', 'label_block' => true, 'condition' => array( 'source' => 'category' ) ) );
		$this->add_control( 'posts', array( 'label' => esc_html__( 'Записи', 'lovecosmetics-widgets' ), 'type' => Search_Select_Control::TYPE, 'search_type' => 'post', 'label_block' => true, 'condition' => array( 'source' => 'manual' ) ) );
		$this->add_control( 'limit', array( 'label' => esc_html__( 'Количество', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 24, 'default' => 3, 'condition' => array( 'source!' => 'manual' ) ) );
		$this->add_control( 'skip_current', array( 'label' => esc_html__( 'Не показывать текущую запись', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_cats', array( 'label' => esc_html__( 'Рубрики над списком', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Чипсы со ссылками на архивы рубрик.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'separator' => 'before' ) );
		$this->add_control( 'cats_all', array( 'label' => esc_html__( 'Первый чипс (все статьи)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Все', 'lovecosmetics-widgets' ), 'condition' => array( 'show_cats' => 'yes' ) ) );
		$this->add_control( 'cats_all_link', array( 'label' => esc_html__( 'Ссылка первого чипса (пусто — эта страница)', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Страница журнала — нужна, когда виджет стоит на шаблоне рубрики.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'options' => false, 'condition' => array( 'show_cats' => 'yes' ) ) );
		$this->add_control( 'cats_label', array( 'label' => esc_html__( 'Название списка рубрик (для экранных дикторов)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Рубрики', 'lovecosmetics-widgets' ), 'condition' => array( 'show_cats' => 'yes' ) ) );
		$this->add_control( 'show_pagination', array( 'label' => esc_html__( 'Постраничная навигация', 'lovecosmetics-widgets' ), 'description' => esc_html__( '«Количество» — записей на странице.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'condition' => array( 'layout' => 'grid', 'source!' => 'manual' ) ) );
		$this->add_control( 'pagination_label', array( 'label' => esc_html__( 'Название навигации (для экранных дикторов)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Страницы', 'lovecosmetics-widgets' ), 'condition' => array( 'layout' => 'grid', 'source!' => 'manual', 'show_pagination' => 'yes' ) ) );
		$this->add_control( 'trim_tablet', array( 'label' => esc_html__( 'Скрывать неполный ряд на планшете', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Как в макете: из трёх статей на планшете видны две.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'layout' => 'grid' ) ) );
		$this->end_controls_section();
	}

	private function register_card_controls(): void {
		$this->start_controls_section( 'section_card', array( 'label' => esc_html__( 'Карточка', 'lovecosmetics-widgets' ) ) );
		foreach (
			array(
				'show_image'    => esc_html__( 'Изображение', 'lovecosmetics-widgets' ),
				'show_category' => esc_html__( 'Рубрика', 'lovecosmetics-widgets' ),
				'show_date'     => esc_html__( 'Дата', 'lovecosmetics-widgets' ),
				'show_read'     => esc_html__( 'Время чтения', 'lovecosmetics-widgets' ),
				'show_excerpt'  => esc_html__( 'Анонс', 'lovecosmetics-widgets' ),
			) as $key => $label
		) {
			$this->add_control( $key, array( 'label' => $label, 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		}
		$this->add_control( 'featured', array( 'label' => esc_html__( 'Первая статья крупно', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Только в сетке, на первой странице.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'separator' => 'before' ) );
		$this->add_control( 'featured_btn', array( 'label' => esc_html__( 'Кнопка крупной статьи', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Читать', 'lovecosmetics-widgets' ), 'condition' => array( 'featured' => 'yes' ) ) );
		$this->add_control( 'excerpt_words', array( 'label' => esc_html__( 'Слов в анонсе', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 5, 'max' => 60, 'default' => 18, 'condition' => array( 'show_excerpt' => 'yes' ) ) );
		$this->add_control( 'title_tag', array( 'label' => esc_html__( 'Тег заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p' ) ) );
		$this->add_control( 'ratio', array( 'label' => esc_html__( 'Пропорции фото', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => '16/11', 'options' => array( '16/11' => '16:11', '4/3' => '4:3', '1/1' => '1:1', '3/4' => '3:4' ), 'selectors' => array( '{{WRAPPER}} .lc-post__img' => 'aspect-ratio: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	private function register_card_style_controls(): void {
		$this->start_controls_section( 'style_card', array( 'label' => esc_html__( 'Карточка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'img_radius', array( 'label' => esc_html__( 'Скругление фото', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-post__img' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'meta_color', array( 'label' => esc_html__( 'Мета: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-post__meta' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'title_color', array( 'label' => esc_html__( 'Заголовок: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-post__title' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'title_hover', array( 'label' => esc_html__( 'Заголовок: при наведении', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-post__link:is(:hover,:focus-visible) .lc-post__title' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => esc_html__( 'Заголовок: шрифт', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-post__title' ) );
		$this->add_control( 'excerpt_color', array( 'label' => esc_html__( 'Анонс: цвет', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-post__excerpt' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	/** @return \WP_Post[] */
	private function posts( array $s ): array {
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'posts_per_page'      => max( 1, (int) $s['limit'] ),
		);
		if ( 'category' === $s['source'] ) {
			$args['category__in'] = Term_Query::ids( $s['categories'] ?? array() );
		}
		if ( 'auto' === $s['source'] && is_category() ) {
			$args['cat'] = (int) get_queried_object_id();
		}
		if ( 'manual' === $s['source'] ) {
			$ids = Term_Query::ids( $s['posts'] ?? array() );
			if ( ! $ids ) {
				return array();
			}
			$args = array_merge( $args, array( 'post__in' => $ids, 'orderby' => 'post__in', 'posts_per_page' => count( $ids ) ) );
		}
		if ( 'yes' === $s['skip_current'] && is_singular( 'post' ) ) {
			$args['post__not_in'] = array( get_queried_object_id() );
		}
		if ( $this->paginated( $s ) ) {
			$args['no_found_rows'] = false;
			$args['paged']         = self::current_page();
		}
		$query           = new \WP_Query( $args );
		$this->max_pages = max( 1, (int) $query->max_num_pages );
		return $query->posts;
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$posts = $this->posts( $s );
		if ( ! $posts ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Журнал: записей не найдено.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$track_id = 'lc-track-' . $this->get_id();
		$wrapper  = 'yes' === $s['show_heading'] && '' !== trim( (string) $s['heading_title'] ) ? 'section' : 'div';
		$classes  = 'lc lc-posts' . ( 'yes' === $s['trim_tablet'] && ! $this->is_carousel( $s ) ? ' lc-posts--trim' : '' );

		printf( '<%1$s class="%2$s">', esc_attr( $wrapper ), esc_attr( $classes ) );
		$this->render_heading();
		if ( 'yes' === ( $s['show_cats'] ?? '' ) ) {
			$this->render_cats( $s );
		}
		if ( $this->has_featured( $s ) ) {
			$this->render_featured( array_shift( $posts ), $s );
		}
		if ( $posts ) {
			$this->render_list( $posts, $s, $track_id );
		}
		if ( $this->paginated( $s ) ) {
			$this->render_pagination( $s );
		}
		printf( '</%s>', esc_attr( $wrapper ) );
	}

	private function render_list( array $posts, array $s, string $track_id ): void {
		echo '<div class="lc-posts__body"' . $this->carousel_attr( $s ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
		echo $this->track_open( $s, $track_id, $s['heading_title'] ?: __( 'Статьи', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
		foreach ( $posts as $post ) {
			$this->render_post( $post, $s );
		}
		echo '</ul>';
		$this->render_track_nav( $s, $track_id );
		echo '</div>';
	}

	/** Large first post (journal page): photo on the left, coloured card with the lead on the right. */
	private function has_featured( array $s ): bool {
		return 'yes' === ( $s['featured'] ?? '' ) && ! $this->is_carousel( $s ) && 1 === self::current_page();
	}

	private function render_featured( \WP_Post $post, array $s ): void {
		$url  = esc_url( (string) get_permalink( $post ) );
		$meta = array_filter( array( get_the_category( $post->ID )[0]->name ?? '', sprintf( /* translators: %d: minutes to read. */ __( '%d мин', 'lovecosmetics-widgets' ), Reading_Time::minutes( $post ) ) ) );
		$tag  = in_array( $s['title_tag'], array( 'h2', 'h3' ), true ) ? $s['title_tag'] : 'h2';
		echo '<article class="lc-posts__featured">';
		printf( '<a class="lc-posts__f-img" href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a>', $url, get_the_post_thumbnail( $post, 'full', array( 'alt' => '', 'fetchpriority' => 'high' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- core markup.
		printf( '<a class="lc-posts__f-card" href="%s">', $url ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		echo '<span class="lc-chip">' . esc_html( implode( ' · ', $meta ) ) . '</span>';
		printf( '<%1$s class="lc-h2 lc-posts__f-title">%2$s</%1$s>', tag_escape( $tag ), esc_html( get_the_title( $post ) ) );
		$lead = wp_strip_all_tags( get_the_excerpt( $post ) );
		if ( '' !== $lead ) {
			echo '<p class="lc-posts__f-lead">' . esc_html( $lead ) . '</p>';
		}
		echo '<span class="lc-btn lc-btn--light">' . esc_html( $s['featured_btn'] ) . Icons::svg( 'arrow' ) . '</span></a></article>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static svg.
	}

	private function paginated( array $s ): bool {
		return 'yes' === ( $s['show_pagination'] ?? '' ) && 'manual' !== $s['source'] && ! $this->is_carousel( $s );
	}

	private static function current_page(): int {
		return max( 1, absint( wp_unslash( $_GET[ self::PAGE_ARG ] ?? 1 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- read-only page number.
	}

	/** Category chips: "all" (this page) and category archive links. */
	private function render_cats( array $s ): void {
		$cats = get_categories( array( 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
		if ( ! $cats ) {
			return;
		}
		$here = is_category() ? (int) get_queried_object_id() : 0;
		printf( '<nav class="lc-posts__cats" aria-label="%s">', esc_attr( $s['cats_label'] ?? '' ) );
		if ( '' !== trim( (string) ( $s['cats_all'] ?? '' ) ) ) {
			$url = (string) ( $s['cats_all_link']['url'] ?? '' );
			$url = '' !== $url ? $url : ( is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/' ) );
			printf( '<a class="lc-chip lc-chip--soft%1$s" href="%2$s"%3$s>%4$s</a>', $here ? '' : ' is-active', esc_url( (string) $url ), $here ? '' : ' aria-current="page"', esc_html( $s['cats_all'] ) );
		}
		foreach ( $cats as $cat ) {
			$on = $here === (int) $cat->term_id;
			printf( '<a class="lc-chip lc-chip--soft%1$s" href="%2$s"%3$s>%4$s</a>', $on ? ' is-active' : '', esc_url( (string) get_category_link( $cat ) ), $on ? ' aria-current="page"' : '', esc_html( $cat->name ) );
		}
		echo '</nav>';
	}

	private function render_pagination( array $s ): void {
		if ( $this->max_pages < 2 ) {
			return;
		}
		$links = paginate_links(
			array(
				'base'      => str_replace( '999999999', '%#%', esc_url_raw( add_query_arg( self::PAGE_ARG, 999999999 ) ) ),
				'format'    => '',
				'current'   => self::current_page(),
				'total'     => $this->max_pages,
				'type'      => 'array',
				'prev_text' => Icons::svg( 'arrow-l' ) . '<span class="lc-visually-hidden">' . esc_html__( 'Предыдущая страница', 'lovecosmetics-widgets' ) . '</span>',
				'next_text' => Icons::svg( 'arrow' ) . '<span class="lc-visually-hidden">' . esc_html__( 'Следующая страница', 'lovecosmetics-widgets' ) . '</span>',
			)
		);
		if ( $links ) {
			printf( '<nav class="lc-pagination" aria-label="%1$s">%2$s</nav>', esc_attr( $s['pagination_label'] ?? '' ), implode( '', $links ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- core paginate_links markup.
		}
	}

	private function render_post( \WP_Post $post, array $s ): void {
		$tag = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'p' ), true ) ? $s['title_tag'] : 'h3';
		printf( '<li class="lc-track__item"><article class="lc-post"><a class="lc-post__link" href="%s">', esc_url( get_permalink( $post ) ) );
		if ( 'yes' === $s['show_image'] ) {
			echo '<div class="lc-post__img">' . get_the_post_thumbnail( $post, 'large', array( 'alt' => '', 'loading' => 'lazy' ) ) . '</div>';
		}
		$meta = $this->meta( $post, $s );
		if ( $meta ) {
			echo '<p class="lc-post__meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
		}
		printf( '<%1$s class="lc-post__title">%2$s</%1$s>', tag_escape( $tag ), esc_html( get_the_title( $post ) ) );
		if ( 'yes' === $s['show_excerpt'] ) {
			$excerpt = wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post ) ), max( 5, (int) $s['excerpt_words'] ) );
			if ( '' !== $excerpt ) {
				echo '<p class="lc-post__excerpt">' . esc_html( $excerpt ) . '</p>';
			}
		}
		echo '</a></article></li>';
	}

	/** @return string[] Category, date, reading time (each optional). */
	private function meta( \WP_Post $post, array $s ): array {
		$meta = array();
		if ( 'yes' === $s['show_category'] ) {
			$cats = get_the_category( $post->ID );
			if ( $cats ) {
				$meta[] = $cats[0]->name;
			}
		}
		if ( 'yes' === $s['show_date'] ) {
			$meta[] = get_the_date( 'j F Y', $post );
		}
		if ( 'yes' === $s['show_read'] ) {
			/* translators: %d: minutes to read. */
			$meta[] = sprintf( __( '%d мин', 'lovecosmetics-widgets' ), Reading_Time::minutes( $post ) );
		}
		return $meta;
	}
}
