<?php
/**
 * Integration tests: the category tree (tools/import/category-tree.php), the drill-down catalog of the
 * mobile menu in LC Хедер, the phone menu and the accent font of the categories block.
 * Local site, after category-tree.php and building pages/home.json:
 *   tools/wp.sh eval-file /tools/tests/catalog-menu.php
 * Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Components\Catalog_Menu;
use LoveCosmetics\Widgets\Components\Category_Tree;
use LoveCosmetics\Widgets\Components\Page_Content;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};
$names = static fn( array $nodes ): array => array_column( $nodes, 'name' );
$find  = static function ( array $nodes, string $name ): array {
	foreach ( $nodes as $node ) {
		if ( $node['name'] === $name ) {
			return $node;
		}
	}
	return array( 'children' => array() );
};

WP_CLI::log( 'Category tree' );
$tree = Category_Tree::nodes();
$check( 'top level in the shop order', array( 'Уход за лицом', 'Уход за волосами', 'Макияж', 'Уход за телом', 'Бомбочки для ванны', 'Диффузоры', 'Наборы и Боксы', 'Другое' ) === $names( $tree ), implode( ', ', $names( $tree ) ) );
$reverse = static fn( $terms ) => is_array( $terms ) ? array_reverse( $terms ) : $terms;
add_filter( 'get_terms', $reverse );
$check( 'shop order holds when a plugin reorders get_terms()', $names( Category_Tree::nodes() ) === $names( $tree ) );
remove_filter( 'get_terms', $reverse );
$check( 'Uncategorized is never shown', ! in_array( 'Uncategorized', $names( $tree ), true ) );
$makeup = $find( $tree, 'Макияж' );
foreach ( array( 'ББ кремы и тональные', 'Консилеры и скульпторы', 'Румяна', 'Фиксаторы и пудры', 'Для губ', 'Для глаз и бровей' ) as $name ) {
	$check( "makeup has «{$name}»", in_array( $name, $names( $makeup['children'] ), true ) );
}
$check( 'lips: balms, glosses, pencils', array( 'Бальзамы и масла', 'Блески и тинты', 'Карандаши' ) === $names( $find( $makeup['children'], 'Для губ' )['children'] ) );
$check( 'hair subcategories as in the list', array( 'Шампуни', 'Пилинги и тоники', 'Маски и кондиционеры', 'Несмываемый уход', 'Стайлинг', 'Расчески и массажеры' ) === $names( $find( $tree, 'Уход за волосами' )['children'] ) );
$check( 'body subcategories as in the list', array( 'Гели для душа и скрабы', 'Кремы и лосьоны', 'Для рук', 'Для ног', 'Дезодоранты', 'Мисты', 'Уход за полостью рта' ) === $names( $find( $tree, 'Уход за телом' )['children'] ) );
foreach ( array( 'kushony', 'tush-dlya-resnicz', 'kondiczionery-dlya-volos', 'masla-dlya-volos', 'gidrofilnoe-maslo' ) as $slug ) {
	$check( "folded category {$slug} is gone", ! get_term_by( 'slug', $slug, 'product_cat' ) );
}
$lips = get_term_by( 'slug', 'bleski-i-tinty', 'product_cat' );
$check( 'glosses and tints hold products', $lips && $lips->count > 0 );
$conditioners = get_term_by( 'slug', 'maski-dlya-volos', 'product_cat' );
$check( 'conditioners moved into «Маски и кондиционеры»', $conditioners && $conditioners->count >= 13 );
$check( 'hide_empty leaves out categories without products', ! in_array( 'Диффузоры', $names( Category_Tree::nodes( true ) ), true ) );

WP_CLI::log( 'Catalog screens' );
$html = Catalog_Menu::html( 'm', $tree, array( 'title' => 'Каталог', 'all' => 'Весь каталог', 'all_url' => home_url( '/catalog/' ), 'see_all' => 'Смотреть все', 'back' => 'Назад' ) );
$face = $find( $tree, 'Уход за лицом' );
$check( 'root screen with a back row titled «Каталог»', (bool) preg_match( '~<div class="lc-hdr__screen" id="m-cat" hidden data-lc-screen><button type="button" class="lc-hdr__cback" data-lc-back>.*?Каталог</span></button>~s', $html ) );
$check( 'root screen starts with «Весь каталог»', (bool) preg_match( '~id="m-cat".*?<ul class="lc-hdr__clist"><li><a class="lc-hdr__crow lc-hdr__crow--all" href="[^"]+/catalog/">Весь каталог</a>~s', $html ) );
$check( 'a category with subcategories opens its own screen', str_contains( $html, 'data-lc-go="m-c' . $face['id'] . '"' ) && str_contains( $html, 'id="m-c' . $face['id'] . '"' ) );
$check( 'its screen starts with «Смотреть все» to the category', str_contains( $html, 'id="m-c' . $face['id'] . '"' ) && (bool) preg_match( '~id="m-c' . $face['id'] . '".*?lc-hdr__crow--all" href="' . preg_quote( esc_url( $face['url'] ), '~' ) . '">Смотреть все</a>~s', $html ) );
$diff = $find( $tree, 'Диффузоры' );
$check( 'a category without subcategories is a link', str_contains( $html, '<a class="lc-hdr__crow" href="' . esc_url( $diff['url'] ) . '">Диффузоры' ) );
$check( 'every screen is hidden until opened', substr_count( $html, 'data-lc-screen>' ) === substr_count( $html, 'hidden data-lc-screen>' ) );
$check( 'no catalog without categories', '' === Catalog_Menu::html( 'm', array(), array() ) );

WP_CLI::log( 'Header on the home page' );
$page = get_page_by_path( 'lc-home-draft' );
$out  = $page ? Page_Content::html( $page->ID ) : '';
$check( 'menu drawer opens the catalog first', (bool) preg_match( '~<div class="lc-hdr__screen is-root" data-lc-screen><button type="button" class="lc-hdr__crow lc-hdr__crow--top" data-lc-go="[^"]+-cat">Каталог~', $out ) );
preg_match( '~<nav class="lc-hdr__mnav".*?</nav>~s', $out, $mnav );
preg_match_all( '~>([^<>]+)</a>~', $mnav[0] ?? '', $mitems );
$check( 'phone menu has no category items', array( 'Главная', 'Бренды', 'Акции', 'Блог', 'Контакты' ) === $mitems[1], implode( ', ', $mitems[1] ) );
preg_match( '~<nav class="lc-hdr__nav".*?</nav>~s', $out, $nav );
$check( 'desktop menu has hair and body care', str_contains( $nav[0] ?? '', '>Уход за волосами</a>' ) && str_contains( $nav[0] ?? '', '>Уход за телом</a>' ) );

WP_CLI::log( 'Accent font' );
$css = file_get_contents( LCW_DIR . 'widgets/categories/style.css' );
$check( 'categories heading and names use the accent font', str_contains( $css, '.lc-cats .lc-sec-head .lc-h2{font-family:var(--lc-font-accent' ) && str_contains( $css, '.lc-cats .lc-cats__name{font-family:var(--lc-font-accent' ) );
do_action( 'wp_enqueue_scripts' );
$fonts = wp_styles()->registered['lcw-fonts']->src ?? '';
$check( 'accent font is loaded from Google Fonts', str_contains( (string) $fonts, 'family=Inter%20Tight' ), (string) $fonts );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
