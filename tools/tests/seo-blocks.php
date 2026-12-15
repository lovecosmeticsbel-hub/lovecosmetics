<?php
/**
 * Integration tests: blocks for answers in search — LC Быстрый ответ, LC Автор, LC Источники,
 * LC Совет специалиста, the comparison options of LC Таблица and the step-by-step layout of
 * LC Карточки; plus the draft built from pages/test-seo-blocks.json.
 *   tools/wp.sh eval-file /tools/tests/seo-blocks.php
 * Read-only: renders widgets in memory (the author bio comes from a filter), changes nothing.
 * Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Content\Author_Profile;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$elementor = \Elementor\Plugin::$instance;
$check( 'Elementor loaded', (bool) $elementor );
if ( ! $elementor ) {
	WP_CLI::halt( 1 );
}

WP_CLI::log( 'Widgets registered (new and reused)' );
$types = $elementor->widgets_manager->get_widget_types();
foreach ( array( 'lc-quick-answer', 'lc-author-card', 'lc-sources', 'lc-expert-tip', 'lc-faq', 'lc-table', 'lc-features', 'lc-posts', 'lc-product-collection' ) as $name ) {
	$check( $name, isset( $types[ $name ] ) );
}

/** Renders one widget with the given settings, as on the front end. */
$render = static function ( string $type, array $settings ) use ( $elementor ): string {
	$widget = $elementor->elements_manager->create_element_instance(
		array(
			'id'         => substr( md5( $type . wp_json_encode( $settings ) ), 0, 7 ),
			'elType'     => 'widget',
			'widgetType' => $type,
			'settings'   => $settings,
		)
	);
	if ( ! $widget ) {
		return '';
	}
	ob_start();
	$widget->render_content();
	return (string) ob_get_clean();
};
$xss = '<script>alert(1)</script>';

WP_CLI::log( 'LC Быстрый ответ' );
$answer = 'Короткий самостоятельный ответ на вопрос.';
$html   = $render( 'lc-quick-answer', array( 'question' => 'Вопрос?', 'answer' => $answer ) );
$check( 'question is an H2 by default', (bool) preg_match( '#<h2 class="lc-qa__q" id="lc-qa-[a-f0-9]+">Вопрос\?</h2>#u', $html ), $html );
$check( 'answer paragraph comes right after the heading', (bool) preg_match( '#</h2><p class="lc-qa__answer">' . preg_quote( $answer, '#' ) . '</p>#u', $html ), $html );
$check( 'section is labelled by the question', (bool) preg_match( '#<section class="lc lc-qa lc-qa--plain" aria-labelledby="(lc-qa-[a-f0-9]+)">.*id="\1"#us', $html ) );
$check( 'no structured data in the quick answer', ! str_contains( $html, 'ld+json' ) );
$html = $render( 'lc-quick-answer', array( 'question' => 'Q', 'answer' => 'A', 'question_tag' => 'h3', 'anchor' => '#SPF-Guide', 'variant' => 'card' ) );
$check( 'H3 option and custom anchor (lowercased, # dropped)', str_contains( $html, '<h3 class="lc-qa__q" id="spf-guide">' ), $html );
$check( 'card variant class', str_contains( $html, 'lc-qa--card' ) );
$html = $render( 'lc-quick-answer', array( 'question' => 'Q', 'answer' => 'A', 'question_tag' => 'h1', 'variant' => 'bogus', 'anchor' => 'Якорь' ) );
$check( 'unknown tag → H2, unknown variant → plain, non-latin anchor → automatic id', str_contains( $html, '<h2 class="lc-qa__q" id="lc-qa-' ) && str_contains( $html, 'lc-qa--plain' ), $html );
$check( 'nothing without an answer', '' === trim( $render( 'lc-quick-answer', array( 'question' => 'Q', 'answer' => ' ' ) ) ) );
$html = $render( 'lc-quick-answer', array( 'question' => 'Q ' . $xss, 'answer' => 'A ' . $xss, 'details' => '<p>D <b>bold</b></p>' . $xss ) );
$check( 'question, answer and details are escaped', ! str_contains( $html, '<script>' ) && str_contains( $html, '<b>bold</b>' ), $html );
$cat = get_term_by( 'slug', 'uhod-za-liczom', 'product_cat' );
if ( $cat ) {
	$html = $render(
		'lc-quick-answer',
		array(
			'question'    => 'Q',
			'answer'      => 'A',
			'links_label' => 'Смотрите также',
			'links'       => array(
				array( '_id' => 'l1', 'text' => 'Категория', 'link_type' => 'product_cat', 'link_product_cat' => (string) $cat->term_id ),
				array( '_id' => 'l2', 'text' => 'Пустая', 'link_type' => 'url', 'link' => array( 'url' => '' ) ),
			),
		)
	);
	$check( 'link to a category resolves, a link without URL is skipped', str_contains( $html, 'href="' . esc_url( get_term_link( $cat ) ) . '"' ) && 1 === substr_count( $html, '<li>' ), $html );
}

WP_CLI::log( 'LC Карточки: пошаговая инструкция' );
$steps = array(
	array( '_id' => 's1', 'media' => 'none', 'title' => 'Шаг 1', 'text' => "Строка\nвторая" ),
	array( '_id' => 's2', 'media' => 'none', 'title' => 'Шаг 2', 'text' => 'Текст' ),
);
$html = $render( 'lc-features', array( 'layout' => 'steps-list', 'items' => $steps, 'show_heading' => '' ) );
$check( 'steps-list is an ordered list with its modifier', str_contains( $html, 'lc-feat--steps-list' ) && str_contains( $html, '<ol class="lc-feat__list">' ) && 2 === substr_count( $html, 'lc-feat__item' ), $html );
$check( 'no HowTo markup', ! str_contains( $html, 'HowTo' ) && ! str_contains( $html, 'ld+json' ) );
$html = $render( 'lc-features', array( 'layout' => 'cards', 'items' => $steps, 'show_heading' => '' ) );
$check( 'other layouts keep <ul>', str_contains( $html, '<ul class="lc-feat__list">' ) );
$html = $render( 'lc-features', array( 'layout' => 'steps', 'items' => $steps, 'show_heading' => '' ) );
$check( 'old "steps" layout still an ordered list', str_contains( $html, '<ol class="lc-feat__list">' ) && str_contains( $html, 'lc-feat--steps"' ) );

WP_CLI::log( 'LC Таблица: сравнение' );
$legacy = $render( 'lc-table', array( 'show_heading' => '', 'cols' => '3', 'head_1' => 'A', 'head_2' => 'B', 'head_3' => 'C', 'rows' => array( array( '_id' => 'r1', 'col1' => '1', 'col2' => '2', 'col3' => '3' ) ) ) );
$check( 'saved tables render as before: no caption, no row headers', ! str_contains( $legacy, '<caption' ) && ! str_contains( $legacy, '<th scope="row"' ) && 3 === substr_count( $legacy, '<td class="lc-table__cell"' ), $legacy );
$row  = array( '_id' => 'r1' );
$head = array();
foreach ( range( 1, 6 ) as $c ) {
	$row[ 'col' . $c ]  = 'v' . $c;
	$head[ 'head_' . $c ] = 'H' . $c;
}
$html = $render( 'lc-table', array( 'show_heading' => '', 'cols' => '6', 'row_headers' => 'yes', 'caption' => 'Подпись ' . $xss, 'rows' => array( $row ) ) + $head );
$check( '6 columns', 6 === substr_count( $html, 'scope="col"' ), $html );
$check( 'first column as row header', str_contains( $html, '<th scope="row" class="lc-table__cell" data-label="H1"><b>v1</b></th>' ), $html );
$check( 'caption is escaped', str_contains( $html, '<caption class="lc-table__caption">Подпись &lt;script&gt;' ), $html );
$html = $render( 'lc-table', array( 'show_heading' => '', 'cols' => '9', 'rows' => array( $row ) ) + $head );
$check( 'column count is clamped to 6', 6 === substr_count( $html, 'scope="col"' ) );

WP_CLI::log( 'LC Источники' );
$items = array(
	array( '_id' => 'a', 'title' => 'Сайт', 'url' => array( 'url' => 'https://example.com/' ), 'publisher' => 'P', 'note' => '2026' ),
	array( '_id' => 'b', 'title' => 'Спонсор', 'url' => array( 'url' => 'https://example.org/' ), 'rel' => 'sponsored' ),
	array( '_id' => 'c', 'title' => 'Книга ' . $xss, 'publisher' => 'Изд.' ),
	array( '_id' => 'd', 'title' => 'Плохая ссылка', 'url' => array( 'url' => 'javascript:alert(1)' ) ),
	array( '_id' => 'e', 'title' => '' ),
);
$html = $render( 'lc-sources', array( 'heading_title' => 'Источники', 'rel' => 'nofollow', 'new_tab' => 'yes', 'items' => $items ) );
$check( 'ordered list, empty rows skipped', str_contains( $html, '<ol class="lc-sources__list">' ) && 4 === substr_count( $html, 'lc-sources__item ' ), $html );
$check( 'list rel + noopener for a new tab', str_contains( $html, 'href="https://example.com/" rel="nofollow noopener" target="_blank"' ), $html );
$check( 'row rel overrides the list', str_contains( $html, 'href="https://example.org/" rel="sponsored noopener"' ), $html );
$check( 'publisher and note joined', str_contains( $html, '<span class="lc-sources__meta">P · 2026</span>' ) );
$check( 'no URL → title without a link, escaped', str_contains( $html, '<span class="lc-sources__title">Книга &lt;script&gt;' ), $html );
$check( 'javascript: URL is not printed', ! str_contains( $html, 'javascript:' ) );
$html = $render( 'lc-sources', array( 'heading_title' => 'Источники', 'rel' => 'plain', 'new_tab' => '', 'items' => array_slice( $items, 0, 1 ) ) );
$check( 'plain link in the same tab has no rel and no target', str_contains( $html, '<a class="lc-sources__title" href="https://example.com/">' ), $html );

WP_CLI::log( 'LC Автор и подпись совета (данные из профиля WordPress)' );
$admins = get_users( array( 'capability' => 'edit_posts', 'number' => 1, 'fields' => 'ID' ) );
$uid    = (int) ( $admins[0] ?? 0 );
$check( 'a user who can write posts exists', $uid > 0 );
$bio    = static fn() => 'Био из профиля <a href="https://example.com/">ссылка</a>' . '<script>x()</script>';
add_filter( 'get_the_author_description', $bio );
$profile = Author_Profile::get( $uid );
$check( 'profile: display name from the user', $profile && get_userdata( $uid )->display_name === $profile['name'] );
$check( 'profile: missing user → null', null === Author_Profile::get( 999999999 ) );
$check( 'resolve: unknown source → 0', 0 === Author_Profile::resolve( 'bogus', $uid ) );
$check( 'choices list the user', isset( Author_Profile::choices()[ (string) $uid ] ) );
$html = $render( 'lc-author-card', array( 'source' => 'user', 'user' => (string) $uid, 'label' => 'Автор статьи', 'name_tag' => 'h9', 'show_avatar' => 'yes', 'show_bio' => 'yes', 'posts_text' => 'Все статьи автора' ) );
$check( 'card: name from the profile, bad tag → p', str_contains( $html, '<p class="lc-author__name">' . esc_html( $profile['name'] ) . '</p>' ), $html );
$check( 'card: bio from the profile, sanitized', str_contains( $html, 'Био из профиля' ) && ! str_contains( $html, '<script>' ), $html );
$check( 'card: link to the author archive only when there are posts', $profile['posts'] > 0 ? str_contains( $html, 'rel="author"' ) : ! str_contains( $html, 'rel="author"' ) );
$check( 'card: no structured data', ! str_contains( $html, 'ld+json' ) );
$check( 'card: missing user renders nothing', '' === trim( $render( 'lc-author-card', array( 'source' => 'user', 'user' => '999999999' ) ) ) );
$post = get_posts( array( 'numberposts' => 1, 'post_status' => 'publish' ) )[0] ?? null;
if ( $post ) {
	global $wp_query;
	$saved                     = $wp_query->queried_object;
	$wp_query->queried_object  = $post;
	$check( 'resolve "post": author of the viewed post', (int) $post->post_author === Author_Profile::resolve( 'post', 0 ) );
	$wp_query->queried_object = $saved;
}
$html = $render( 'lc-expert-tip', array( 'variant' => 'important', 'text' => '<p>Текст ' . $xss . '</p>', 'title' => 'T', 'title_tag' => 'h3' ) );
$check( 'tip: aside with the variant label', str_contains( $html, '<aside class="lc lc-tip lc-tip--important" aria-label="Важно">' ), $html );
$check( 'tip: text sanitized, no signature by default', ! str_contains( $html, '<script>' ) && ! str_contains( $html, 'lc-tip__author' ) );
$html = $render( 'lc-expert-tip', array( 'variant' => 'bogus', 'label' => 'Свой ярлык', 'text' => 'x', 'author_source' => 'user', 'author_user' => (string) $uid ) );
$check( 'tip: unknown variant → tip, own label, signature from the profile', str_contains( $html, 'lc-tip--tip' ) && str_contains( $html, 'aria-label="Свой ярлык"' ) && str_contains( $html, esc_html( $profile['name'] ) ), $html );
$check( 'tip: empty text renders nothing', '' === trim( $render( 'lc-expert-tip', array( 'text' => '<p> </p>' ) ) ) );
remove_filter( 'get_the_author_description', $bio );

WP_CLI::log( 'Test page pages/test-seo-blocks.json' );
$page = get_page_by_path( 'lc-test-seo-blocks', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::log( '  skip — build it: tools/wp.sh lcw page build /pages/test-seo-blocks.json --user=admin --overwrite' );
} else {
	$data = (string) get_post_meta( $page->ID, '_elementor_data', true );
	foreach ( array( 'lc-quick-answer', 'lc-author-card', 'lc-sources', 'lc-expert-tip', 'steps-list', 'row_headers' ) as $needle ) {
		$check( "page uses {$needle}", str_contains( $data, $needle ) );
	}
	$check( 'page stays a draft', 'draft' === $page->post_status, $page->post_status );
}

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
