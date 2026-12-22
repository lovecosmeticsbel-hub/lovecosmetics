<?php
/**
 * Integration tests: the category tree (tools/import/category-tree.php), the drill-down catalog of the
 * mobile menu in LC Хедер, the desktop «Каталог» dropdown, the phone menu and the accent font of the categories block.
 * Local site, after category-tree.php and building pages/home.json:
 *   tools/wp.sh eval-file /tools/tests/catalog-menu.php
 * Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Components\Catalog_Menu;
use LoveCosmetics\Widgets\Components\Category_Tree;
use LoveCosmetics\Widgets\Components\Mega_Menu;
use LoveCosmetics\Widgets\Components\Term_Query;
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
$check( 'top level in the shop order', array( 'Уход за лицом', 'Уход за волосами', 'Макияж', 'Уход за телом', 'Бомбочки для ванны', 'Диффузоры', 'Наборы и Боксы', 'Другое' ) === array_values( array_diff( $names( $tree ), array( 'Подарочные сертификаты' ) ) ), implode( ', ', $names( $tree ) ) ); // the gift category has its own catalog item.
$reverse = static fn( $terms ) => is_array( $terms ) ? array_reverse( $terms ) : $terms;
add_filter( 'get_terms', $reverse );
$check( 'shop order holds when a plugin reorders get_terms()', $names( Category_Tree::nodes() ) === $names( $tree ) );
remove_filter( 'get_terms', $reverse );
$check( 'Uncategorized is never shown', ! in_array( 'Uncategorized', $names( $tree ), true ) );
$masks       = get_term_by( 'slug', 'maski', 'product_cat' );
$old_default = get_option( 'default_product_cat' );
update_option( 'default_product_cat', $masks ? $masks->term_id : 0 );
$check( 'a real category made the default stays in the menu (shop: «Маски»)', $masks && in_array( 'Маски', $names( $find( Category_Tree::nodes(), 'Уход за лицом' )['children'] ), true ) );
update_option( 'default_product_cat', $old_default );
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
preg_match_all( '~>([^<>]+)</a>~', $nav[0] ?? '', $items );
$check( 'desktop menu: Акции, Блог, Контакты (categories and brands are in the dropdown)', array( 'Акции', 'Блог', 'Контакты' ) === $items[1], implode( ', ', $items[1] ) );
$check( '«Каталог» button right after the logo, before the menu', (bool) preg_match( '~</a><button type="button" class="lc-hdr__catbtn" aria-expanded="false" aria-controls="([^"]+)-mega" data-lc-mega-toggle>.*?<span>Каталог</span></button><nav class="lc-hdr__nav"~s', $out, $btn ) );
$check( 'the button controls the dropdown, hidden until opened', isset( $btn[1] ) && str_contains( $out, '<div class="lc-mega" id="' . $btn[1] . '-mega" hidden data-lc-mega>' ) );
$check( 'dropdown brands link to the brands page', (bool) preg_match( '~class="lc-mega__top is-active" href="[^"]+/lc-brands-draft/"[^>]*>.*?Бренды~s', $out ) );
preg_match_all( '~<span class="lc-mega__name">([^<]+)</span>~', $out, $sides );
$check( 'dropdown: brands first, gift certificates last', 'Бренды' === ( $sides[1][0] ?? '' ) && 'Подарочные сертификаты' === end( $sides[1] ), implode( ', ', $sides[1] ) );
$check( 'dropdown: the gift category is not a second item', 1 === count( array_keys( $sides[1], 'Подарочные сертификаты', true ) ), implode( ', ', $sides[1] ) );
$check( 'gift pane links to both kinds', str_contains( $out, '/lc-gift-cards-draft/?lc-kind=ecert#lc-gift">Электронный сертификат</a>' ) && str_contains( $out, '/lc-gift-cards-draft/?lc-kind=card#lc-gift">Пластиковая карта</a>' ) );
preg_match( '~id="[^"]+-cat" hidden data-lc-screen>.*?</ul>~s', $out, $screen );
preg_match_all( '~class="lc-hdr__crow[^"]*"[^>]*>([^<]+)<~', $screen[0] ?? '', $rows );
$check( 'phone catalog: whole catalog, brands, categories, gift certificates', array( 'Весь каталог', 'Бренды' ) === array_slice( $rows[1], 0, 2 ) && 'Подарочные сертификаты' === end( $rows[1] ), implode( ', ', $rows[1] ) );
$check( 'phone catalog: the gift category is not a second item', 1 === count( array_keys( $rows[1], 'Подарочные сертификаты', true ) ), implode( ', ', $rows[1] ) );
$check( 'dropdown script is loaded with the header', in_array( 'lcw-mega-menu', ( new LoveCosmetics\Widgets\Widgets_Lib\Header() )->get_script_depends(), true ) );

WP_CLI::log( 'Desktop catalog dropdown' );
$brands = Term_Query::terms( 'product_brand', array( 'orderby' => 'name', 'hide_empty' => true ) );
$texts  = array( 'label' => 'Каталог', 'see_all' => 'Смотреть все', 'brands' => 'Бренды', 'brands_url' => home_url( '/brendy/' ), 'search' => 'Найти бренд', 'empty' => 'Нет', 'az' => 'Алфавит' );
$mega   = Mega_Menu::html( 'd', $tree, $brands, $texts );
preg_match_all( '~<(?:a|button) class="lc-mega__top[^"]*"[^>]*>.*?<span class="lc-mega__name">([^<]+)</span>~s', $mega, $tops );
$check( 'left column: brands, then main categories in shop order', array_merge( array( 'Бренды' ), $names( $tree ) ) === $tops[1], implode( ', ', $tops[1] ) );
$check( 'every main category has an icon', count( $tree ) + 1 === substr_count( $mega, '<span class="lc-mega__icon' ) );
$check( 'brands active, their pane shown, the others hidden', str_contains( $mega, '<a class="lc-mega__top is-active" href="' . esc_url( $texts['brands_url'] ) . '"' ) && str_contains( $mega, '<section class="lc-mega__pane lc-mega__pane--brands" id="d-mpb">' ) && count( $tree ) === substr_count( $mega, '" hidden>' ) );
$cleansing = $find( $face['children'], 'Очищение' );
$check( 'subcategory is a column heading link with its children', (bool) preg_match( '~<a class="lc-mega__head" href="' . preg_quote( esc_url( $cleansing['url'] ), '~' ) . '">Очищение</a><ul><li><a href="[^"]+">' . preg_quote( esc_html( $cleansing['children'][0]['name'] ), '~' ) . '</a>~', $mega ) );
$links = 0;
array_walk_recursive( $tree, static function ( $v, $k ) use ( &$links ) { $links += 'url' === $k ? 1 : 0; } );
$check( 'every category and subcategory is a link', $links <= substr_count( $mega, 'href=' ) && ! str_contains( $mega, 'href=""' ) );
$check( 'category pane: title and «Смотреть все» to the category', str_contains( $mega, '<a class="lc-mega__cat" href="' . esc_url( $face['url'] ) . '">Уход за лицом</a><a class="lc-mega__all" href="' . esc_url( $face['url'] ) . '">Смотреть все' ) );
$check( 'brands pane: search field and A–Z buttons', str_contains( $mega, 'data-lc-mega-search' ) && substr_count( $mega, 'data-lc-mega-letter=' ) === substr_count( $mega, 'data-lc-mega-group>' ) && substr_count( $mega, 'data-lc-mega-letter=' ) > 3 );
$check( 'every brand with products is listed, by name', count( $brands ) > 0 && count( $brands ) === substr_count( $mega, 'data-lc-mega-brand=' ) );
$check( 'brand without products is left out', ! array_filter( $brands, static fn( $b ) => Term_Query::count( $b ) < 1 ) );
$check( 'no brands item when brands are off', ! str_contains( Mega_Menu::html( 'd', $tree, array(), $texts ), 'lc-mega__pane--brands' ) );
$check( 'no dropdown without categories and brands', '' === Mega_Menu::html( 'd', array(), array(), $texts ) );
$css = file_get_contents( LCW_DIR . 'widgets/header/style.css' );
$check( 'dropdown and button exist on desktop only (tablet keeps the burger)', str_contains( $css, '.lc .lc-hdr__catbtn,.lc .lc-mega{display:none}' ) && str_contains( $css, '@media (min-width:1025px){' ) && str_contains( $css, "@media (max-width:1024px){\n\t.lc .lc-hdr__nav{display:none}\n\t.lc .lc-hdr__burger{display:flex}" ) );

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
