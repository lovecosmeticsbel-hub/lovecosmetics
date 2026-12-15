<?php
/**
 * Integration tests: the product page through the chosen Elementor page («Шаблоны страниц → Товар»,
 * pages/product-template.json) and description sections cut from pasted markup.
 *   tools/wp.sh eval-file /tools/tests/product-page.php
 * Restores the query it changes. Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Archive_Pages\Product_Page;
use LoveCosmetics\Widgets\Archive_Pages\Router;
use LoveCosmetics\Widgets\Archive_Pages\Settings;
use LoveCosmetics\Widgets\Archive_Pages\Types;
use LoveCosmetics\Widgets\Product\Description_Sections;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};
$balanced = static function ( string $html ): bool {
	return preg_match_all( '~<div[\s>]~i', $html ) === preg_match_all( '~</div>~i', $html );
};

WP_CLI::log( 'Description sections' );
$pasted = '<div class="a"><div class="b">Текст описания.</div><div class="c"><p><strong class="x" data-y="1">Способ применения:</strong> нанесите на кожу. Распределите.</p></div><p><strong>Состав:</strong></p><p>Aqua, Glycerin.</p></div>';
$chunks = Description_Sections::split( $pasted, array( 'Способ применения', 'Состав' ) );
$labels = array_column( $chunks, 'label' );
$check( 'bold label with attributes starts a section', in_array( 'способ применения', $labels, true ), implode( ',', $labels ) );
$check( 'plain bold label still works', in_array( 'состав', $labels, true ) );
$without = Description_Sections::without( $chunks, array( 'Способ применения', 'Состав' ) );
$body    = Description_Sections::bodies( $chunks, array( 'Способ применения' ) );
$inci    = Description_Sections::bodies( $chunks, array( 'Состав' ) );
$check( 'description without the sections is balanced and keeps its text', $balanced( $without ) && str_contains( $without, 'Текст описания.' ) && ! str_contains( $without, 'Aqua' ), $without );
$check( 'section bodies are balanced', $balanced( $body ) && $balanced( $inci ) && str_contains( $body, 'нанесите' ) && str_contains( $inci, 'Aqua' ), $body . ' | ' . $inci );
$check( 'a label in the middle of a sentence is not a section', 1 === count( Description_Sections::split( '<p>Наш <b>Состав:</b> вода</p>', array( 'Состав' ) ) ) );

WP_CLI::log( 'Product page template' );
$template = get_page_by_path( 'lc-product-template' );
$check( 'template page built and private', $template instanceof WP_Post && 'private' === $template->post_status );
$check( 'template chosen for products', $template && Settings::page_for( 'product' ) === $template->ID );

$product = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'type' => 'variable', 'return' => 'objects' ) )[0];
$original = $GLOBALS['wp_query'];
$GLOBALS['wp_the_query'] = new WP_Query( array( 'p' => $product->get_id(), 'post_type' => 'product' ) );
$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
$GLOBALS['post']         = $GLOBALS['wp_query']->post;

$check( 'product page detected', 'product' === Types::current() );
$check( 'theme template replaced', LCW_DIR . Router::TEMPLATE === Router::template( 'single-product.php' ) );
$html = Router::html();
foreach ( array( 'lc-ph', 'lc-pdp', 'lc-ptabs', 'lc-reviews', 'lc-pcol' ) as $class ) {
	$check( "block {$class}", str_contains( $html, $class ) );
}
$check( 'one H1: the product name', 1 === substr_count( $html, '<h1' ) && str_contains( $html, esc_html( $product->get_name() ) . '</h1>' ) );
$check( 'crumbs Главная → Каталог → category → product', (bool) preg_match( '~Главная.*?Каталог.*?aria-current="page"[^>]*>' . preg_quote( esc_html( $product->get_name() ), '~' ) . '~su', $html ) );
$check( 'page markup balanced (a description cannot close the page containers)', $balanced( $html ) );
$check( 'related products exclude this product', ! str_contains( $html, 'data-product-id="' . $product->get_id() . '"' ) || 1 === substr_count( $html, 'data-product-id="' . $product->get_id() . '"' ) );

WC()->structured_data = new WC_Structured_Data();
wc_add_notice( 'lc test notice', 'success' );
$notices = Product_Page::before_content();
$types   = wp_list_pluck( WC()->structured_data->get_data(), '@type' );
$check( 'notices printed before the content', str_contains( $notices, 'lc test notice' ) );
if ( \LoveCosmetics\Widgets\Seo\Yoast::active() ) {
	$check( 'no separate Product script next to Yoast\'s graph', ! in_array( 'Product', $types, true ), implode( ',', $types ) );
} else {
	$check( 'Product structured data for the footer', in_array( 'Product', $types, true ), implode( ',', $types ) );
}
$check( 'global $product is the viewed product', isset( $GLOBALS['product'] ) && $GLOBALS['product']->get_id() === $product->get_id() );

$GLOBALS['wp_the_query'] = new WP_Query( array( 'pagename' => 'blog' ) );
$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
$check( 'nothing added on other pages', '' === Product_Page::before_content() );

$GLOBALS['wp_query']     = $original;
$GLOBALS['wp_the_query'] = $original;
wp_reset_postdata();
wc_clear_notices();

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
