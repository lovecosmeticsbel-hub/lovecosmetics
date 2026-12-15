<?php
/**
 * Integration tests: the blog — journal page, blog category and article templates, the
 * «LC Статья» widget, table of contents, reading time, article data (byline, products) and its
 * admin box. Local site, after building pages/blog.json, pages/blog-category-template.json,
 * pages/article-template.json and running tools/import/blog-posts.php:
 *   tools/wp.sh eval-file /tools/tests/blog.php
 * Restores everything it changes. Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$blog = 'LoveCosmetics\Widgets\Blog\\';
foreach ( array( 'Toc', 'Reading_Time', 'Article_Meta', 'Article_Box' ) as $class ) {
	$check( "class {$class} exists", class_exists( $blog . $class ) );
}
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
$toc_class = $blog . 'Toc';
$meta      = $blog . 'Article_Meta';
$box       = $blog . 'Article_Box';

WP_CLI::log( 'Table of contents' );
$toc = $toc_class::build( '<p>a</p><h2>Шаг 1</h2><p>b</p><h2 id="own" class="x">Своё</h2><h2>SPF 50</h2><h2>SPF 50</h2><h2> </h2><h3>не в списке</h3>' );
$ids = array_column( $toc['items'], 'id' );
$check( 'one item per non-empty h2', 4 === count( $toc['items'] ), wp_json_encode( $toc['items'], JSON_UNESCAPED_UNICODE ) );
$check( 'Cyrillic title → numbered anchor, own id kept, Latin title → slug, repeats made unique', array( 'section-1', 'own', 'spf-50', 'spf-50-2' ) === $ids, implode( ',', $ids ) );
$check( 'anchors added to the headings', str_contains( $toc['html'], '<h2 id="section-1">Шаг 1</h2>' ) && str_contains( $toc['html'], '<h2 id="own" class="x">' ) && str_contains( $toc['html'], '<h2 id="spf-50-2">' ) );
$check( 'title with markup: text only in the list', 'B' === $toc_class::build( '<h2><b>B</b></h2>' )['items'][0]['title'] );

WP_CLI::log( 'Reading time' );
$post_obj = new WP_Post( (object) array( 'post_content' => str_repeat( 'слово ', 361 ) ) );
$check( '361 words at 180 a minute → 3 min', 3 === LoveCosmetics\Widgets\Blog\Reading_Time::minutes( $post_obj ) );
$check( 'empty text → 1 min', 1 === LoveCosmetics\Widgets\Blog\Reading_Time::minutes( new WP_Post( (object) array( 'post_content' => '' ) ) ) );

WP_CLI::log( 'Article data' );
$check( 'byline: tags stripped, length capped', 'Анна' === $meta::sanitize_byline( ' <b>Анна</b> ' ) && $meta::MAX_BYLINE === mb_strlen( $meta::sanitize_byline( str_repeat( 'ж', 200 ) ) ) );
$check( 'products: unique positive ids, at most 6', array( 3, 5, 1, 2, 4, 6 ) === $meta::sanitize_products( array( '3', 5, 3, -1, 'x', 1, 2, 4, 6, 7 ) ) );

$post_id    = (int) ( get_posts( array( 'name' => 'morning-routine', 'post_type' => 'post', 'numberposts' => 1, 'fields' => 'ids' ) )[0] ?? 0 );
$check( 'article morning-routine exists', $post_id > 0 );
if ( ! $post_id ) {
	WP_CLI::halt( 1 );
}
$saved_byline   = $meta::byline( $post_id );
$saved_products = get_post_meta( $post_id, $meta::PRODUCTS, true );
$draft_product  = wp_insert_post( array( 'post_type' => 'product', 'post_title' => 'lc test draft product', 'post_status' => 'draft' ) );
$live_product   = (int) wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'return' => 'ids' ) )[0];
$meta::save( $post_id, 'Тест', array( $live_product, $draft_product ) );
$check( 'saved byline read back', 'Тест' === $meta::byline( $post_id ) );
$check( 'unpublished products are not shown', array( $live_product ) === $meta::products( $post_id ) );
$meta::save( $post_id, '', array() );
$check( 'empty values delete the meta', '' === get_post_meta( $post_id, $meta::BYLINE, true ) && '' === get_post_meta( $post_id, $meta::PRODUCTS, true ) );

WP_CLI::log( 'Admin box' );
$prev_user = get_current_user_id();
wp_set_current_user( 1 );
$_POST = array( $meta::BYLINE => 'Без нонса' );
$box::save( $post_id );
$check( 'save without nonce is ignored', '' === $meta::byline( $post_id ) );
$_POST = array( $meta::BYLINE => 'С нонсом', $meta::PRODUCTS => array( (string) $live_product ), 'lcw_article_box_nonce' => wp_create_nonce( 'lcw_article_box' ) );
$box::save( $post_id );
$check( 'save with nonce by an editor', 'С нонсом' === $meta::byline( $post_id ) && array( $live_product ) === $meta::products( $post_id ) );
wp_set_current_user( 0 );
$_POST['lcw_byline'] = 'Гость';
$box::save( $post_id );
$check( 'guest cannot save', 'С нонсом' === $meta::byline( $post_id ) );
$_POST = array();
wp_set_current_user( $prev_user );
ob_start();
$box::render( get_post( $post_id ) );
$form = ob_get_clean();
$check( 'box shows byline, WooCommerce product search and nonce', str_contains( $form, 'value="С нонсом"' ) && str_contains( $form, 'wc-product-search' ) && str_contains( $form, 'lcw_article_box_nonce' ) );
$check( 'box hooked on posts', false !== has_action( 'save_post_post', array( $box, 'save' ) ) );

WP_CLI::log( 'Imported articles' );
$posts = get_posts( array( 'post_type' => 'post', 'numberposts' => -1, 'meta_key' => '_lc_blog_key' ) );
$check( 'six articles imported', 6 === count( $posts ) );
$weak = array();
foreach ( $posts as $p ) {
	if ( ! has_post_thumbnail( $p ) || ! $meta::products( $p->ID ) || '' === $p->post_excerpt || substr_count( $p->post_content, '<h2' ) < 3 || str_contains( $p->post_content, 'полной версии статьи' ) ) {
		$weak[] = $p->post_name;
	}
}
$check( 'each has cover, lead, products and at least 3 sections', ! $weak, implode( ', ', $weak ) );
$check( 'Latin slugs', ! array_filter( $posts, static fn( $p ) => ! preg_match( '~^[a-z0-9-]+$~', $p->post_name ) ) );

WP_CLI::log( 'Pages' );
$settings = 'LoveCosmetics\Widgets\Archive_Pages\Settings';
$router   = 'LoveCosmetics\Widgets\Archive_Pages\Router';
$types    = 'LoveCosmetics\Widgets\Archive_Pages\Types';
$check( 'article template assigned', $settings::page_for( 'post' ) === (int) get_page_by_path( 'lc-article-template' )?->ID );
$check( 'blog category template assigned', $settings::page_for( 'category' ) === (int) get_page_by_path( 'lc-blog-category-template' )?->ID );
$blog_page = get_page_by_path( 'blog' );
$check( 'journal page at /blog/', $blog_page instanceof WP_Post && 'publish' === $blog_page->post_status );

$original = $GLOBALS['wp_query'];
$go       = static function ( array $query ) {
	$GLOBALS['wp_the_query'] = new WP_Query( $query );
	$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
	$GLOBALS['post']         = $GLOBALS['wp_query']->post;
};

$meta::save( $post_id, '', array( $live_product ) );
$go( array( 'p' => $post_id ) );
$check( 'article detected', 'post' === $types::current() );
$html = $router::html();
$check( 'article: H1 is the post title', (bool) preg_match( '~<h1[^>]*lc-art__title[^>]*>' . preg_quote( esc_html( get_the_title( $post_id ) ), '~' ) . '</h1>~u', $html ) );
$check( 'article: only one H1 on the page', 1 === substr_count( $html, '<h1' ) );
$check( 'article: crumbs Главная → Блог → category → title', (bool) preg_match( '~Главная.*?Блог.*?Ритуалы.*?aria-current~su', $html ) );
$check( 'article: default byline, date, reading time', str_contains( $html, 'Автор: Редакция LoveCosmetics' ) && str_contains( $html, 'мин чтения' ) );
$check( 'article: table of contents links to the sections', str_contains( $html, 'lc-art__toc' ) && str_contains( $html, 'href="#section-1"' ) && str_contains( $html, 'id="section-1"' ) );
$check( 'article: products of the article', str_contains( $html, 'lc-art__aside' ) && str_contains( $html, 'lc-card' ) );
$check( 'article: share (Telegram, copy link)', str_contains( $html, 't.me/share/url' ) && str_contains( $html, 'data-lc-copy="' . esc_attr( get_permalink( $post_id ) ) . '"' ) );
if ( \LoveCosmetics\Widgets\Seo\Yoast::active() ) {
	$check( 'article: no own Article next to Yoast\'s graph', ! str_contains( $html, '"@type":"Article"' ) );
} else {
	$check( 'article: schema.org Article', str_contains( $html, '"@type":"Article"' ) );
}
$check( 'article: «Читайте также» without this post', str_contains( $html, 'Читайте также' ) && ! str_contains( $html, 'lc-post__link" href="' . esc_url( get_permalink( $post_id ) ) . '"' ) );

$cat = get_term_by( 'name', 'Ингредиенты', 'category' );
$go( array( 'cat' => $cat->term_id ) );
$check( 'blog category detected', 'category' === $types::current() );
$html   = $router::html();
$titles = array();
preg_match_all( '~lc-post__title">([^<]+)<~u', $html, $titles );
$in_cat = wp_list_pluck( get_posts( array( 'cat' => $cat->term_id, 'numberposts' => -1 ) ), 'post_title' );
$check( 'category: H1 and lead of the category', str_contains( $html, '>Ингредиенты</h1>' ) && str_contains( $html, esc_html( $cat->description ) ) );
$check( 'category: only its posts', $titles[1] && ! array_diff( array_map( 'html_entity_decode', $titles[1] ), $in_cat ), implode( ' | ', $titles[1] ) );
$check( 'category: its chip is active, «Все» leads to /blog/', (bool) preg_match( '~is-active" href="[^"]*' . preg_quote( esc_url( get_category_link( $cat ) ), '~' ) . '~i', $html ) && str_contains( $html, 'href="' . esc_url( get_permalink( $blog_page ) ) . '"' ) );

$GLOBALS['wp_query']     = $original;
$GLOBALS['wp_the_query'] = $original;
$html = LoveCosmetics\Widgets\Components\Page_Content::html( $blog_page->ID );
$check( 'journal: newest post large, the rest in the grid', str_contains( $html, 'lc-posts__featured' ) && substr_count( $html, 'lc-post__link' ) === min( 8, count( get_posts( array( 'numberposts' => -1 ) ) ) - 1 ) );

$meta::save( $post_id, (string) $saved_byline, (array) $saved_products );
wp_delete_post( $draft_product, true );
wp_reset_postdata();

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
