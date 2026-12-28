<?php
/**
 * Integration tests: the home page. Main categories only (photo and name, no counts), the first
 * screen's promo and «Маска недели» tiles filled from the products, badge colours, site width.
 * Local site, after building pages/home.json:
 *   tools/wp.sh eval-file /tools/tests/home.php
 * Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$page = get_page_by_path( 'lc-home-draft' );
$check( 'home page exists (build pages/home.json)', $page instanceof WP_Post );
if ( ! $page instanceof WP_Post ) {
	WP_CLI::halt( 1 );
}
$html = LoveCosmetics\Widgets\Components\Page_Content::html( $page->ID );

WP_CLI::log( 'Categories: the main ones, photo and name' );
preg_match( '~<(?:section|div) class="lc lc-cats [\s\S]*?</ul>~', $html, $cats );
$cats = $cats[0] ?? '';
preg_match_all( '~lc-cats__tile" href="([^"]+)"~', $cats, $links );
$terms = array_map(
	static function ( string $url ) {
		$slug = basename( untrailingslashit( wp_parse_url( $url, PHP_URL_PATH ) ) );
		return get_term_by( 'slug', $slug, 'product_cat' );
	},
	$links[1]
);
$top = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'exclude' => array_filter( array( LoveCosmetics\Widgets\Components\Term_Query::placeholder_category() ) ) ) );
// The gift category has its own promo block on the home page, not a category tile.
$top = array_filter( $top, static fn( $t ) => LoveCosmetics\Widgets\Components\Term_Query::count( $t ) > 0 && LoveCosmetics\Widgets\Gift_Cards\Catalog::CATEGORY !== $t->slug );
$check( 'categories block on the page', '' !== $cats );
$check( 'only top-level categories', $terms && ! array_filter( $terms, static fn( $t ) => ! $t instanceof WP_Term || 0 !== $t->parent ) );
$check( 'every non-empty top-level category is there', count( $terms ) === count( $top ), count( $terms ) . ' из ' . count( $top ) );
$check( 'no product counts', ! str_contains( $cats, 'lc-cats__cnt' ) );
$check( 'every tile has a photo', substr_count( $cats, 'lc-cats__img' ) === count( $terms ) );

WP_CLI::log( 'First screen: «Ваш выбор» (brands tile)' );
preg_match( '~<div class="lc-hero__tile lc-hero__tile--brands[\s\S]*?</ul></div>~', $html, $fav );
$fav = $fav[0] ?? '';
preg_match_all( '~<a class="lc-hero__brand" href="([^"]+)">~', $fav, $fav_links );
preg_match_all( '~lc-hero__brand-name">([^<]+)<~', $fav, $fav_names );
$fav_urls = array_map( static fn( $slug ) => esc_url( (string) get_term_link( $slug, 'product_brand' ) ), array( 'anua', 'skin1004', 'aestura' ) );
$check( 'title and subtitle', str_contains( $fav, '>Ваш выбор</h2>' ) && str_contains( $fav, 'Самые продаваемые бренды нашего магазина' ) );
$check( 'ANUA, SKIN1004, AESTURA in this order', array( 'ANUA', 'SKIN1004', 'AESTURA' ) === $fav_names[1], implode( ', ', $fav_names[1] ) );
$check( 'whole strip links to the WooCommerce brand page', $fav_urls === $fav_links[1], implode( ', ', $fav_links[1] ) );
$check( 'own photo and arrow on every strip', 3 === preg_match_all( '~<img(?=[^>]*lc-hero__brand-img)(?=[^>]*top-brand-(?:aestura|anua|skin1004)-m[^>]*\.webp)~', $fav ) && 3 === substr_count( $fav, 'lc-hero__go' ) );
$check( 'descriptions', str_contains( $fav, 'Деликатный уход и натуральные компоненты.' ) && str_contains( $fav, 'Успокаивающий уход с мадагаскарской центеллой.' ) && str_contains( $fav, 'Восстановление и укрепление защитного барьера кожи.' ) );
$check( 'full height of the first screen', str_contains( $fav, 'lc-hero__tile--rows-2' ) );
$check( 'no separate brands block, the marquee stays', ! str_contains( $html, 'lc-bshow' ) && str_contains( $html, 'lc-brands--marquee' ) );

// Not on the page now, still offered in Elementor.
$widget = static function ( string $type, array $settings ): string {
	$element = \Elementor\Plugin::$instance->elements_manager->create_element_instance( array( 'id' => 'lctest1', 'elType' => 'widget', 'widgetType' => $type, 'settings' => $settings ) );
	ob_start();
	$element->print_element();
	return (string) ob_get_clean();
};
$anua = (string) ( get_term_by( 'slug', 'anua', 'product_brand' )->term_id ?? '' );

WP_CLI::log( 'Widget «LC Любимые бренды»' );
$show = $widget( 'lc-brand-showcase', array( 'items' => array( array( '_id' => 'a1', 'brand' => $anua, 'desc' => 'Описание' ), array( '_id' => 'a2', 'brand' => '999999999' ) ) ) );
$check( 'card of an existing brand, name from WooCommerce', 1 === substr_count( $show, 'lc-bshow__card' ) && (bool) preg_match( '~lc-bshow__name">Anua<~i', $show ) && str_contains( $show, '>Описание<' ) );

WP_CLI::log( 'First screen tiles' );
$ad = $widget( 'lc-hero', array( 'slides' => array(), 'tiles' => array( array( '_id' => 't1', 'type' => 'photo', 'brand_label' => 'ROUND LAB', 'label' => 'Заголовок', 'sublabel' => 'Описание' ) ) ) );
$check( 'photo tile with a brand is an ad', str_contains( $ad, 'lc-hero__tile--ad' ) && str_contains( $ad, '>ROUND LAB<' ) && str_contains( $ad, '>Заголовок<' ) );
$none = $widget( 'lc-hero', array( 'slides' => array(), 'tiles' => array( array( '_id' => 't1', 'type' => 'brands', 'label' => 'Ваш выбор' ) ), 'brands' => array() ) );
$check( 'brands tile without brands is not shown', ! str_contains( $none, 'lc-hero__tile--brands' ) );

WP_CLI::log( 'First screen: promo tile' );
preg_match( '~lc-hero__tile--promo[\s\S]*?</(?:a|div)>\s*(?=<(?:a|div)[^>]*lc-hero__tile|</div>)~', $html, $promo );
$promo = $promo[0] ?? '';
$check( 'promo tile found', '' !== $promo );
$check( 'promo shows the product photo', str_contains( $promo, 'lc-hero__promo-img' ) );
$check( 'discount comes from the product (−59%)', str_contains( $promo, '−59%' ) );
$check( 'promo has a call to action', str_contains( $promo, 'lc-hero__cta' ) );

WP_CLI::log( 'First screen: «Маска недели»' );
preg_match( '~lc-hero__tile--product[\s\S]*?</a>~', $html, $mask );
$mask = $mask[0] ?? '';
$check( 'product tile found', '' !== $mask );
$check( 'product name shown', (bool) preg_match( '~lc-hero__pname[^>]*>[^<]{10,}~u', $mask ) );
$check( 'price shown', str_contains( $mask, 'lc-hero__price' ) && str_contains( $mask, 'woocommerce-Price-amount' ) );
$check( 'arrow to the product', str_contains( $mask, 'lc-hero__go' ) );

WP_CLI::log( 'Badges and site width' );
$core = (string) file_get_contents( LCW_DIR . 'assets/css/core.css' );
preg_match( '~\.lc-tag--new\{([^}]*)\}~', $core, $new );
preg_match( '~\.lc-tag--sale\{([^}]*)\}~', $core, $sale );
$bg = static fn( string $rule ) => preg_match( '~background:([^;]+)~', $rule, $m ) ? trim( $m[1] ) : '';
$check( '«Новинка» and «Скидка» have different colours', '' !== $bg( $new[1] ?? '' ) && $bg( $new[1] ?? '' ) !== $bg( $sale[1] ?? '' ) );
$check( 'one site width for page sections', str_contains( $core, '--lc-site-max:1400px;--lc-site-pad:32px' ) && str_contains( $core, '--container-max-width:var(--lc-site-max)' ) );
$header = (string) file_get_contents( LCW_DIR . 'widgets/header/style.css' );
$footer = (string) file_get_contents( LCW_DIR . 'widgets/footer/style.css' );
$check( 'header and footer follow it', str_contains( $header, 'var(--lc-site-pad' ) && str_contains( $footer, 'var(--lc-site-pad' ) );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
