<?php
/**
 * Integration tests: «Состав» and «Применение» fields, splitting of a pasted text, characteristics
 * from texts, both migrations with rollback, filter of unfilled products.
 *   tools/wp.sh eval-file /tools/tests/product-content.php
 * Creates its own products and removes them. Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Characteristics\Attribute_Migration;
use LoveCosmetics\Widgets\Characteristics\Normalizer;
use LoveCosmetics\Widgets\Characteristics\Registry;
use LoveCosmetics\Widgets\Characteristics\Suggester;
use LoveCosmetics\Widgets\Characteristics\Terms;
use LoveCosmetics\Widgets\Gift_Cards\Catalog;
use LoveCosmetics\Widgets\Product\Product_Specs;
use LoveCosmetics\Widgets\Product_Content\Product_Fields;
use LoveCosmetics\Widgets\Product_Content\Section_Migration;
use LoveCosmetics\Widgets\Product_Content\Section_Parser;
use LoveCosmetics\Widgets\Product_Editor\Missing_Filter;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};
$inci = 'Water, Glycerin, Niacinamide, Butylene Glycol, Panthenol, Salicylic Acid, Centella Asiatica Extract, Sodium Hyaluronate';
$text = static fn( string $html ): string => Section_Parser::text( $html );

WP_CLI::log( 'Splitting a text' );
$forms = array(
	'bold label'             => "<p>Описание.</p><p><b>Состав:</b> {$inci}</p><p><strong>Способ применения:</strong> нанесите.</p>",
	'plain text, upper case' => "Описание.\n\nСОСТАВ\n{$inci}\n\nСПОСОБ ПРИМЕНЕНИЯ\nнанесите.",
	'English labels'         => "<div>Описание.</div><h3>Ingredients</h3><div>{$inci}</div><h3>How to use</h3><div>нанесите.</div>",
	'full composition, how'  => "<p>Описание.<br>Полный состав: {$inci}<br>Как использовать: нанесите.</p>",
	'INCI, usage'            => "<p>Описание.</p><p>INCI: {$inci}</p><p><i>Применение</i> — нанесите.</p>",
	'Latin C, typo'          => "<p>Описание.</p><p><b>Cостав:</b><br>{$inci}</p><p>Применение: нанесите.</p>",
	'inside one paragraph'   => "<p>Описание. Состав: {$inci}</p><p>Способ применения (утром): нанесите.</p>",
);
foreach ( $forms as $name => $html ) {
	$r = Section_Parser::parse( $html );
	$check( $name, 'Описание.' === $text( $r['description'] ) && $inci === $text( $r['composition'] ) && 'нанесите.' === $text( $r['usage'] ) && ! $r['issues'], wp_json_encode( $r, JSON_UNESCAPED_UNICODE ) );
}
$r = Section_Parser::parse( "<div class=\"a\"><p>Текст <a href=\"/x/\">ссылка</a>.</p><p><b>Способ применения:</b></p><ul><li><b>Шаг</b> 1</li><li>Шаг 2</li></ul></div><p>Состав:{$inci}</p>" );
$check( 'lists, links and bold survive, tags are balanced', str_contains( $r['description'], '<a href="/x/">ссылка</a>' ) && str_contains( $r['usage'], '<ul><li><b>Шаг</b> 1</li><li>Шаг 2</li></ul>' ) && force_balance_tags( $r['usage'] ) === $r['usage'] && ! $r['issues'], $r['usage'] );
$r = Section_Parser::parse( '<p>Состав крема насыщен пептидами. Применение средства даёт сияние.</p><p>Наш гипоаллергенный состав: крем без отдушек.</p>' );
$check( 'words inside sentences are not headings', ! $r['found'] );
$r = Section_Parser::parse( "<p>Набор.</p><p>Применение: нанесите.</p><p>Меры предосторожности: только наружно.</p><p>Состав шампуня: {$inci}</p><p>Состав маски: {$inci}</p>" );
$check( 'cautions stay with usage; compositions of a set keep their headings', str_contains( $r['usage'], 'Меры предосторожности' ) && str_contains( $r['composition'], 'Состав шампуня' ) && str_contains( $r['composition'], 'Состав маски' ) && Section_Parser::is_safe( $r ), wp_json_encode( $r, JSON_UNESCAPED_UNICODE ) );
$check( 'ingredients without a heading are a doubt', ! Section_Parser::is_safe( Section_Parser::parse( "<p>Крем.</p><p>Применение: нанесите.</p><p>{$inci}, Adenosine</p>" ) ) );
$check( 'heading without a text is a doubt', ! Section_Parser::is_safe( Section_Parser::parse( '<p>Крем.</p><p><b>Состав:</b></p>' ) ) );

WP_CLI::log( 'Fields and tabs' );
Registry::create_missing();
$make = static function ( string $name, string $description, array $attributes = array(), array $args = array() ): int {
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_description( $description );
	$product->set_regular_price( '10' );
	$product->set_status( 'publish' );
	$list = array();
	foreach ( $attributes as $label => $value ) {
		$a = new WC_Product_Attribute();
		$a->set_name( $label );
		$a->set_options( array( $value ) );
		$a->set_visible( true );
		$a->set_position( count( $list ) );
		$list[] = $a;
	}
	$product->set_attributes( $list );
	$id = $product->save();
	foreach ( $args as $taxonomy => $terms ) {
		wp_set_object_terms( $id, $terms, $taxonomy );
	}
	return $id;
};
$render = static function ( int $id ): array {
	$tabs   = new LoveCosmetics\Widgets\Widgets_Lib\Product_Tabs();
	$panels = new ReflectionMethod( $tabs, 'panels' );
	$panels->setAccessible( true );
	$default = array(
		array( 'title' => 'Описание', 'type' => 'description' ),
		array( 'title' => 'Состав', 'type' => 'section', 'labels' => 'Состав', 'style' => 'inci' ),
		array( 'title' => 'Применение', 'type' => 'section', 'labels' => 'Способ применения, Применение', 'style' => 'steps' ),
	);
	return array_map( 'wp_strip_all_tags', array_column( $panels->invoke( $tabs, $default, wc_get_product( $id ) ), 'html', 'title' ) );
};
$source = "<p>Крем для лица.</p>\n<p><b>Способ применения:</b> нанесите. Распределите.</p>\n<p>&nbsp;</p>\n<p><b>Состав:</b> {$inci}</p>";
$id     = $make( 'LC test cream 50 мл', $source );
$tabs   = $render( $id );
$check( 'never filled: sections come from the description', $inci === trim( $tabs['Состав'] ?? '' ) && isset( $tabs['Применение'] ) );
Product_Fields::save( $id, Product_Fields::COMPOSITION, '' );
$check( 'saving an untouched empty form changes nothing', null === Product_Fields::get( $id, Product_Fields::COMPOSITION ) );
Product_Fields::save( $id, Product_Fields::COMPOSITION, '<p>Aqua</p><script>x</script>' );
$tabs = $render( $id );
$check( 'the field wins over the description', 'Aqua' === trim( str_replace( 'x', '', $tabs['Состав'] ) ) && ! str_contains( (string) Product_Fields::get( $id, 'composition' ), '<script' ) );
Product_Fields::save( $id, Product_Fields::COMPOSITION, '<p>&nbsp;</p>' );
$tabs = $render( $id );
$check( 'cleared on purpose: no tab, the old text does not come back', '' === Product_Fields::get( $id, 'composition' ) && ! isset( $tabs['Состав'] ) && ! str_contains( $tabs['Описание'], 'Glycerin' ) );
delete_post_meta( $id, Product_Fields::META['composition'] );

WP_CLI::log( 'Migration of texts' );
$before = get_post( $id );
$check( 'plan: ready', 'ready' === Section_Migration::plan( $id )['status'] );
$check( 'moved', Section_Migration::apply( $id ) );
$after = get_post( $id );
$check( 'description without the sections, fields filled', 'Крем для лица.' === $text( $after->post_content ) && $inci === $text( Product_Fields::get( $id, 'composition' ) ) && 'нанесите. Распределите.' === $text( Product_Fields::get( $id, 'usage' ) ) );
$check( 'date of modification kept', $before->post_modified === $after->post_modified );
$check( 'second run changes nothing', ! Section_Migration::apply( $id ) && 'done' === Section_Migration::plan( $id )['status'] );
Product_Fields::save( $id, 'usage', '<p>Новый текст</p>' );
$check( 'rollback refuses when edited later', '' !== Section_Migration::rollback( $id ) && 'Новый текст' === $text( Product_Fields::get( $id, 'usage' ) ) );
$check( 'forced rollback returns the original', '' === Section_Migration::rollback( $id, true ) && $source === get_post( $id )->post_content && null === Product_Fields::get( $id, 'usage' ) );
$gift = $make( 'LC test gift', $source, array( 'Страна' => 'Россия' ), array( 'product_cat' => array( Catalog::category_id() ) ) );
$check( 'gift certificates are skipped', 'skip' === Section_Migration::plan( $gift )['status'] && ! Attribute_Migration::plan( wc_get_product( $gift ) ) );

WP_CLI::log( 'Values' );
$n = static fn( $key, $value ) => Normalizer::normalize( $key, $value );
$check( 'ingredients: spellings, percentages, order', array( 'Центелла азиатская', 'Ниацинамид (Витамин B3)', 'Гиалуроновая кислота' ) === $n( 'actives', 'экстракт центеллы азиатской, Ниацинамид (2%), 10 видов гиалуроновой кислоты' )['values'] );
$check( 'unknown ingredient is reported', array( 'Лунная пыль' ) === $n( 'actives', 'Пантенол, Лунная пыль' )['unknown'] );
$check( 'skin types', array( 'для сухой кожи', 'для нормальной кожи' ) === $n( 'skin', 'для сухой, нормальной кожи' )['values'] && $n( 'skin', 'для сухой кожи головы' )['unknown'] );
$check( 'volume', array( '1,3' ) === $n( 'volume', '1.3 мл' )['values'] && $n( 'volume', '30+30' )['unknown'] );
$check( 'brand comparison', Registry::brand_key( 'Dr. Althea' ) === Registry::brand_key( 'DR.ALTHEA' ) && Registry::brand_key( 'Тorriden' ) === Registry::brand_key( 'Torriden' ) );

WP_CLI::log( 'Migration of attributes' );
$brand = $make( 'LC test serum', '', array( 'Производитель' => 'LC Test Brand', 'Объём (мл)' => '50', 'Активные компоненты' => 'Пантенол, Аденозин, ниацинамид', 'Тип кожи' => 'для сухой, жирной кожи', 'Страна' => 'Южгая Корея', 'Габариты' => '1×2' ), array( 'product_brand' => array( 'LC Test Brand' ) ) );
$old   = get_post_meta( $brand, '_product_attributes', true );
$count = Attribute_Migration::apply( wc_get_product( $brand ) );
$names = array_keys( wc_get_product( $brand )->get_attributes() );
$rows  = array_column( Product_Specs::rows( wc_get_product( $brand ) ), 1, 0 );
$check( 'five of six moved, unknown one stays', 5 === $count && 5 === count( $names ) && in_array( '1×2', $rows, true ), implode( ',', $names ) );
$check( 'values keep the order of the product', 'Пантенол (Витамин B5), Аденозин, Ниацинамид (Витамин B3)' === ( $rows['Активные компоненты'] ?? '' ), $rows['Активные компоненты'] ?? '' );
$check( 'typo fixed', 'Южная Корея' === ( $rows['Страна'] ?? '' ) );
$check( 'label lookup finds the global attribute', 'для сухой кожи, для жирной кожи' === Product_Specs::value( wc_get_product( $brand ), array( 'Тип кожи' ) ) );
$check( 'second run changes nothing', 0 === Attribute_Migration::apply( wc_get_product( $brand ) ) );
$check( 'rollback returns text attributes', '' === Attribute_Migration::rollback( $brand ) && get_post_meta( $brand, '_product_attributes', true ) === $old && ! wp_get_object_terms( $brand, 'pa_strana' ) );
Attribute_Migration::apply( wc_get_product( $brand ) );
$check( 'no duplicate values', Terms::find( Registry::taxonomy( 'actives' ), 'пантенол' )->term_id === Terms::find_or_create( Registry::taxonomy( 'actives' ), 'Пантенол (витамин B5)' )->term_id );

WP_CLI::log( 'Suggestions' );
foreach ( array( 'volume' => '50', 'skin' => 'для чувствительной кожи' ) as $key => $value ) {
	Terms::find_or_create( Registry::taxonomy( $key ), $value );
}
Terms::find_or_create( Registry::taxonomy( 'actives' ), 'Центелла азиатская' );
$s     = Suggester::suggest( array( 'title' => 'Крем 50 мл', 'description' => '<p>Подходит для сухой и чувствительной кожи. Не подходит для жирной кожи.</p>', 'composition' => $inci ) );
$names = array_column( $s['items'], 'name' );
$check( 'examples of the brief', ! array_diff( array( '50', 'Ниацинамид (Витамин B3)', 'Пантенол (Витамин B5)', 'Салициловая кислота', 'Центелла азиатская', 'Гиалуронат натрия', 'для сухой кожи', 'для чувствительной кожи' ), $names ), implode( ' | ', $names ) );
$check( 'negation is respected', ! in_array( 'для жирной кожи', $names, true ) );
$s = Suggester::suggest( array( 'title' => 'Набор 30 мл + 50 мл', 'description' => '', 'composition' => $inci ) );
$check( 'no skin type from ingredients, no volume of a set', ! array_intersect( array_column( $s['items'], 'taxonomy' ), array_filter( array( Registry::taxonomy( 'skin' ), Registry::taxonomy( 'volume' ) ) ) ) );
$s = Suggester::suggest( array( 'title' => 'Крем 777 мл', 'description' => '', 'composition' => '' ) );
$check( 'a missing value is reported, not created', ! $s['items'] && array( 'Объем (мл): 777' ) === $s['unknown'], wp_json_encode( $s, JSON_UNESCAPED_UNICODE ) );

$terms = array_map( static fn( $name ) => new WP_Term( (object) array( 'name' => $name ) ), array( '1000', 'набор', '30', '4,5', '1.3', '100', '4' ) );
$check( 'filter sizes go from small to large', array( '1.3', '4', '4,5', '30', '100', '1000', 'набор' ) === array_column( \LoveCosmetics\Widgets\Catalog\Catalog_Facets::by_number( $terms ), 'name' ) );

WP_CLI::log( 'Unfilled products' );
global $wpdb;
$has = static fn( string $what, int $id ): bool => (bool) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE ID = {$id} AND " . Missing_Filter::sql( $what ) );
$check( 'composition', $has( 'composition', $brand ) && ! $has( 'composition', $gift ) );
$check( 'description', $has( 'description', $brand ) && ! $has( 'description', $id ) );
$check( 'characteristics', $has( 'size', $id ) && ! $has( 'size', $brand ) && ! $has( 'actives', $brand ) && $has( 'country', $id ) && ! $has( 'country', $gift ) );
$check( 'any', $has( 'any', $brand ) && $has( 'any', $id ) && '' === $wpdb->last_error );

foreach ( array( $id, $gift, $brand ) as $post ) {
	wp_delete_post( $post, true );
}
wp_delete_term( get_term_by( 'name', 'LC Test Brand', 'product_brand' )->term_id, 'product_brand' );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
