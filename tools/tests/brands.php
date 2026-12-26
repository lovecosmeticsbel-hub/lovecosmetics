<?php
/**
 * Integration tests: brand tagline (term meta + admin field), brand cards and the
 * data-driven brand page hero. Local site, after tools/import/brand-profiles.php and
 * building pages/brands.json + pages/brand-template.json:
 *   tools/wp.sh eval-file /tools/tests/brands.php
 * Restores every tagline and the main query it touches. Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$profile = 'LoveCosmetics\Widgets\Brands\Brand_Profile';
$fields  = 'LoveCosmetics\Widgets\Brands\Brand_Fields';
$check( 'Brand_Profile exists', class_exists( $profile ) );
$check( 'Brand_Fields exists', class_exists( $fields ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}

$brand = get_term_by( 'slug', 'cu-skin', 'product_brand' );
$check( 'test brand cu-skin exists', $brand instanceof WP_Term );
if ( ! $brand instanceof WP_Term ) {
	WP_CLI::halt( 1 );
}
$saved_tagline = get_term_meta( $brand->term_id, $profile::TAGLINE_KEY, true );

WP_CLI::log( 'Tagline' );
$check( 'tags stripped, trimmed', 'Корея · уход' === $profile::sanitize_tagline( "  <b>Корея</b> · уход \n" ) );
$check( 'cut to MAX_LENGTH characters', $profile::MAX_LENGTH === mb_strlen( $profile::sanitize_tagline( str_repeat( 'ж', 200 ) ) ) );
$profile::save_tagline( $brand->term_id, 'Тестовая подпись' );
$check( 'saved and read back', 'Тестовая подпись' === $profile::tagline( get_term( $brand->term_id ) ) );
$profile::save_tagline( $brand->term_id, '   ' );
$check( 'empty value deletes the meta', '' === get_term_meta( $brand->term_id, $profile::TAGLINE_KEY, true ) );
$cat = get_term_by( 'slug', 'ochishhenie', 'product_cat' );
$check( 'other taxonomies have no tagline', $cat && '' === $profile::tagline( $cat ) );

WP_CLI::log( 'Admin field' );
$check( 'field hooked on brand forms', false !== has_action( 'product_brand_edit_form_fields', array( $fields, 'edit_field' ) ) && false !== has_action( 'edited_product_brand', array( $fields, 'save' ) ) );
$prev_user = get_current_user_id();
$_POST     = array( 'lcw_tagline' => 'Без нонса' );
wp_set_current_user( 1 );
$fields::save( $brand->term_id );
$check( 'save without nonce is ignored', '' === get_term_meta( $brand->term_id, $profile::TAGLINE_KEY, true ) );
$_POST = array( 'lcw_tagline' => 'С нонсом', 'lcw_brand_tagline_nonce' => wp_create_nonce( 'lcw_brand_tagline' ) );
$fields::save( $brand->term_id );
$check( 'save with nonce by an editor', 'С нонсом' === get_term_meta( $brand->term_id, $profile::TAGLINE_KEY, true ) );
wp_set_current_user( 0 );
$_POST = array( 'lcw_tagline' => 'Гость', 'lcw_brand_tagline_nonce' => wp_create_nonce( 'lcw_brand_tagline' ) );
$fields::save( $brand->term_id );
$check( 'guest cannot save', 'С нонсом' === get_term_meta( $brand->term_id, $profile::TAGLINE_KEY, true ) );
$_POST = array();
wp_set_current_user( $prev_user );
ob_start();
$fields::edit_field( get_term( $brand->term_id ) );
$form = ob_get_clean();
$check( 'edit form shows the value, nonce and limit', str_contains( $form, 'value="С нонсом"' ) && str_contains( $form, 'lcw_brand_tagline_nonce' ) && str_contains( $form, 'maxlength="' . $profile::MAX_LENGTH . '"' ), $form );

'' === $saved_tagline ? delete_term_meta( $brand->term_id, $profile::TAGLINE_KEY ) : update_term_meta( $brand->term_id, $profile::TAGLINE_KEY, $saved_tagline );

WP_CLI::log( 'Imported profiles' );
$data   = json_decode( (string) file_get_contents( '/tools/data/brand-profiles.json' ), true );
$brands = get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => true ) );
$no_data = array();
$no_meta = array();
foreach ( is_array( $brands ) ? $brands : array() as $term ) {
	if ( ! isset( $data[ $term->slug ] ) ) {
		$no_data[] = $term->slug;
	}
	if ( '' === $profile::tagline( $term ) || '' === trim( $term->description ) ) {
		$no_meta[] = $term->slug;
	}
}
$check( 'data file covers every brand with products', is_array( $data ) && ! $no_data, implode( ', ', $no_data ) );
$check( 'every brand with products has a tagline and a description', ! $no_meta, implode( ', ', $no_meta ) );
$too_long = array_filter( is_array( $data ) ? $data : array(), static fn( $row ) => mb_strlen( (string) ( $row[0] ?? '' ) ) > $profile::MAX_LENGTH );
$check( 'no tagline in the data file is over the limit', ! $too_long, implode( ', ', array_keys( $too_long ) ) );

WP_CLI::log( 'Brands page' );
$page = get_page_by_path( 'lc-brands-draft' );
$check( 'brands page exists', $page instanceof WP_Post );
if ( $page instanceof WP_Post ) {
	$html    = LoveCosmetics\Widgets\Components\Page_Content::html( $page->ID );
	$tagline = $profile::tagline( get_term( $brand->term_id ) );
	$check( 'card shows the brand tagline', '' !== $tagline && str_contains( $html, esc_html( $tagline ) ) );
	$check( 'card shows the product count', (bool) preg_match( '~lc-brands__cnt[^>]*>\d+ товар~u', $html ) );
}

WP_CLI::log( 'Brand page' );
$router   = 'LoveCosmetics\Widgets\Archive_Pages\Router';
$original = $GLOBALS['wp_query'];
$GLOBALS['wp_the_query'] = new WP_Query( array( 'product_brand' => 'cu-skin' ) );
$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
if ( $router::current_page() ) {
	$html    = $router::html();
	$tagline = $profile::tagline( get_term( $brand->term_id ) );
	$check( 'hero chip is the brand tagline', str_contains( $html, esc_html( $tagline ) ) );
	$check( 'hero text is the brand description', str_contains( $html, esc_html( mb_substr( wp_strip_all_tags( $brand->description ), 0, 40 ) ) ) );
	$check( 'hero image is a brand product photo', (bool) preg_match( '~lc-hero[\s\S]*?<img~', $html ) );
	$check( 'other brands block on the page', str_contains( $html, 'Другие бренды' ) && str_contains( $html, 'lc-brands' ) );

	// A long description: the hero gets only its first paragraph, the full text goes to the text block.
	$saved_desc = $brand->description;
	$long       = "<p>Первый абзац о бренде.</p>\n<h2>Что есть в наличии</h2>\n<ul><li>Сыворотка</li></ul>\n<h2>Вопросы и ответы</h2>\n<h3>Это оригинал?</h3>\n<p>Да.</p>";
	remove_filter( 'pre_term_description', 'wp_filter_kses' ); // As in wp-admin, where WooCommerce allows HTML in term descriptions.
	wp_update_term( $brand->term_id, 'product_brand', array( 'description' => $long ) );
	$GLOBALS['wp_the_query'] = new WP_Query( array( 'product_brand' => 'cu-skin' ) ); // Fresh queried term with the new description.
	$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
	$html                    = $router::html();
	preg_match( '~<section class="lc lc-hero".*?</section>~s', $html, $hero );
	$hero = $hero[0] ?? '';
	$check( 'hero text is the first paragraph only', str_contains( $hero, 'Первый абзац о бренде.' ) && ! str_contains( $hero, 'Что есть в наличии' ) );
	$check( 'full description in the text block as a guide, headings kept', (bool) preg_match( '~lc-guide[\s\S]*<h2 class="lc-guide__title">Что есть в наличии</h2>[\s\S]*<h3 class="lc-faq__q-text">Это оригинал\?</h3>~u', $html ) );
	$check( 'text block after the catalog', strpos( $html, 'lc-guide' ) > strpos( $html, 'id="products"' ) );
	wp_update_term( $brand->term_id, 'product_brand', array( 'description' => $saved_desc ) );
	add_filter( 'pre_term_description', 'wp_filter_kses' );
	$lead = 'LoveCosmetics\Widgets\Components\Term_Lead';
	$check( 'lead of plain text without <p>', 'Один абзац.' === $lead::first_paragraph( "Один абзац.\n\nВторой." ) );
	$check( 'lead stops at a heading', 'Начало' === $lead::first_paragraph( 'Начало<h2>Заголовок</h2>' ) );
	$check( 'lead of empty description', '' === $lead::first_paragraph( '' ) );
} else {
	$check( 'brand page is assigned in «Категории и бренды»', false );
}
$GLOBALS['wp_query']     = $original;
$GLOBALS['wp_the_query'] = $original;

WP_CLI::log( 'Brands without visible products' );
// WordPress counts hidden (out-of-stock) products too; WooCommerce's visible count is what the shopper sees.
$tq        = 'LoveCosmetics\Widgets\Components\Term_Query';
$count_key = 'product_count_product_brand';
$saved_cnt = get_term_meta( $brand->term_id, $count_key, true );
update_term_meta( $brand->term_id, $count_key, 0 );
$ids = wp_list_pluck( $tq::terms( 'product_brand', array( 'hide_empty' => true ) ), 'term_id' );
$check( 'brand with 0 visible products is hidden', ! in_array( $brand->term_id, $ids, true ) );
$ids = wp_list_pluck( $tq::terms( 'product_brand', array( 'hide_empty' => false ) ), 'term_id' );
$check( 'shown when hide_empty is off', in_array( $brand->term_id, $ids, true ) );
$catalog = get_page_by_path( 'lc-catalog-draft' );
if ( $catalog instanceof WP_Post ) {
	$visible = count( $tq::terms( 'product_brand', array( 'hide_empty' => true ) ) );
	$html    = LoveCosmetics\Widgets\Components\Page_Content::html( $catalog->ID );
	$check( 'catalog lead counts only brands with visible products', str_contains( $html, ' от ' . $tq::count_label( $visible, array( 'бренда', 'брендов', 'брендов' ) ) ), "ожидалось {$visible}" );
}
$limited = $tq::terms( 'product_brand', array( 'hide_empty' => true, 'limit' => 3 ) );
$check( 'limit counts only non-empty brands', 3 === count( $limited ) && ! array_filter( $limited, static fn( $t ) => 0 === $tq::count( $t ) ) );
'' === $saved_cnt ? delete_term_meta( $brand->term_id, $count_key ) : update_term_meta( $brand->term_id, $count_key, $saved_cnt );

WP_CLI::log( 'Brand from the product name (tools/import/product-brands.php)' );
define( 'LCPB_LIB_ONLY', true );
require '/tools/import/product-brands.php';
$lcpb_brands = lcpb_brand_index();
$lcpb_slug   = static fn( string $title ) => ( $t = lcpb_match( $title, $lcpb_brands ) ) ? $t->slug : '';
$check( 'brand by its full name', 'celimax' === $lcpb_slug( 'Слабокислотная пенка Celimax Derma Nature Relief 150 мл' ) );
$check( 'punctuation in the name: Derma:B', 'dermab' === $lcpb_slug( 'Крем для тела Derma:B Ultra Moisture Body Cream 430' ) );
$check( 'two-word brand: VT Cosmetics', 'vt-cosmetics' === $lcpb_slug( 'Маска VT Cosmetics Reedle Shot 100 2 Step Mask' ) );
$check( 'alias: Manyo → Manyo Factory', 'manyo-factory' === $lcpb_slug( 'Сыворотка для губ Manyo Treatment Lip Serum 10 мл' ) );
$check( 'whole words only: «Derma» alone is not Derma:B', 'celimax' === $lcpb_slug( 'Пенка Celimax Derma Nature' ) );
$check( 'no brand in the name: nothing', '' === $lcpb_slug( 'Увлажняющий крем для лица 50 мл' ) );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
