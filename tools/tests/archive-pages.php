<?php
/**
 * Integration tests: category and brand archives show the chosen Elementor page whose
 * "auto" widgets follow the viewed term. Local site, after building
 * pages/category-template.json and pages/brand-template.json:
 *   tools/wp.sh eval-file /tools/tests/archive-pages.php
 * Restores the setting and the main query. Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$ns = 'LoveCosmetics\Widgets\Archive_Pages\\';
foreach ( array( 'Types', 'Settings', 'Router' ) as $class ) {
	$check( "class {$class} exists", class_exists( $ns . $class ) );
}
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
$types    = $ns . 'Types';
$settings = $ns . 'Settings';
$router   = $ns . 'Router';

$cat_page   = get_page_by_path( 'lc-category-template' );
$brand_page = get_page_by_path( 'lc-brand-template' );
$check( 'category template page exists and is private', $cat_page && 'private' === $cat_page->post_status );
$check( 'brand template page exists and is private', $brand_page && 'private' === $brand_page->post_status );

WP_CLI::log( 'Settings' );
$clean = $settings::sanitize( array( 'product_cat' => '12x', 'product_brand' => -5, 'post_tag' => 9 ) );
$check( 'ids are non-negative integers, unknown types dropped', array( 'product_cat' => 12, 'product_brand' => 0, 'product' => 0, 'category' => 0, 'post' => 0 ) === $clean, wp_json_encode( $clean ) );

$saved = get_option( $settings::OPTION, null );
$draft = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'lc test draft template', 'post_status' => 'draft' ) );
update_option( $settings::OPTION, array( 'product_cat' => $draft ) );
$check( 'draft page is not used as a template', 0 === $settings::page_for( 'product_cat' ) );
wp_delete_post( $draft, true );

$go = static function ( array $query ) {
	$GLOBALS['wp_the_query'] = new WP_Query( $query );
	$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
};
$original = $GLOBALS['wp_query'];

if ( $cat_page && $brand_page ) {
	update_option( $settings::OPTION, array( 'product_cat' => $cat_page->ID, 'product_brand' => $brand_page->ID ) );

	WP_CLI::log( 'Category archive' );
	$term = get_term_by( 'slug', 'ochishhenie', 'product_cat' );
	$go( array( 'product_cat' => 'ochishhenie' ) );
	$check( 'archive type detected', 'product_cat' === $types::current() );
	$check( 'chosen page is used', $cat_page->ID === $router::current_page() );
	$check( 'plugin template is loaded', str_ends_with( $router::template( '/theme/archive.php' ), 'templates/archive-page.php' ) );
	$html = $router::html();
	$check( 'H1 is the viewed category', (bool) preg_match( '~<h1[^>]*>\s*' . preg_quote( $term->name, '~' ) . '\s*</h1>~u', $html ), wp_strip_all_tags( substr( $html, 0, 300 ) ) );
	$check( 'subcategories of the viewed category', str_contains( $html, 'lc-cats__tile' ) );
	$check( 'products of the viewed category in the catalog', str_contains( $html, 'lc-card' ) && str_contains( $html, 'lc-cat' ) );
	$check( 'breadcrumbs lead to the parent category', str_contains( $html, (string) get_term_link( (int) $term->parent, 'product_cat' ) ) );

	WP_CLI::log( 'Brand archive' );
	$brand = get_term_by( 'slug', 'anua', 'product_brand' );
	$go( array( 'product_brand' => 'anua' ) );
	$check( 'brand archive uses the brand page', 'product_brand' === $types::current() && $brand_page->ID === $router::current_page() );
	$html = $router::html();
	$check( 'brand name and products on the page', $brand && str_contains( $html, $brand->name ) && str_contains( $html, 'lc-card' ) );

	WP_CLI::log( 'Elsewhere' );
	$go( array( 'post_type' => 'product', 'posts_per_page' => 1 ) );
	$check( 'not an archive of ours: theme template kept', 0 === $router::current_page() && '/theme/archive.php' === $router::template( '/theme/archive.php' ) );

	update_option( $settings::OPTION, array( 'product_cat' => 0, 'product_brand' => 0 ) );
	$go( array( 'product_cat' => 'ochishhenie' ) );
	$check( 'switched off: theme template kept', 0 === $router::current_page() );
}

$GLOBALS['wp_query']     = $original;
$GLOBALS['wp_the_query'] = $original;
null === $saved ? delete_option( $settings::OPTION ) : update_option( $settings::OPTION, $saved );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
