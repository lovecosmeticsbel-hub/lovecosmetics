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

WP_CLI::log( '«Ваш выбор» (brands)' );
preg_match( '~<section class="lc lc-bshow">[\s\S]*?</section>~', $html, $fav );
$fav = $fav[0] ?? '';
preg_match_all( '~<a class="lc-bshow__card" href="([^"]+)">~', $fav, $fav_links );
preg_match_all( '~lc-bshow__name">([^<]+)<~', $fav, $fav_names );
$fav_urls = array_map( static fn( $slug ) => esc_url( (string) get_term_link( $slug, 'product_brand' ) ), array( 'aestura', 'anua', 'skin1004' ) );
$check( 'title and subtitle', str_contains( $fav, '>Ваш выбор<' ) && str_contains( $fav, 'Самые продаваемые бренды нашего магазина' ) );
$check( 'AESTURA, ANUA, SKIN1004 in this order', array( 'AESTURA', 'ANUA', 'SKIN1004' ) === $fav_names[1], implode( ', ', $fav_names[1] ) );
$check( 'whole card links to the WooCommerce brand page', $fav_urls === $fav_links[1], implode( ', ', $fav_links[1] ) );
$check( 'own webp photo with srcset, lazy, on every card', 3 === preg_match_all( '~<img(?=[^>]*lc-bshow__img)(?=[^>]*top-brand-(?:aestura|anua|skin1004)[^>]*\.webp)(?=[^>]*srcset=)(?=[^>]*loading="lazy")~', $fav ) );
$check( 'phone photo and description on every card', 3 === preg_match_all( '~<source media="\(max-width:767px\)" srcset="[^"]*top-brand-[a-z0-9]+-m~', $fav ) && 3 === substr_count( $fav, 'lc-bshow__desc' ) );
$check( 'dark text, no veil', ! str_contains( $fav, 'lc-bshow__card--light' ) );
$check( 'arrow on every card', 3 === substr_count( $fav, 'lc-bshow__go' ) );
$check( 'above the marquee of all brands', '' !== $fav && strpos( $html, $fav ) < strpos( $html, 'lc-brands--marquee' ) );

WP_CLI::log( 'First screen: Round Lab tile' );
preg_match( '~<a[^>]*lc-hero__tile--ad[\s\S]*?</a>~', $html, $ad );
$ad = $ad[0] ?? '';
$check( 'brand, title and text', str_contains( $ad, '>ROUND LAB<' ) && str_contains( $ad, '>Ритуал мягкого очищения<' ) && str_contains( $ad, 'Гель-маска с камелией для деликатного очищения кожи.' ) );
$check( 'girl photo and packshot', str_contains( $ad, 'l-cleansing' ) && (bool) preg_match( '~lc-hero__ad-pack~', $ad ) && str_contains( $ad, 'roundlab-camellia-cleanser' ) );
$check( 'arrow, link to the product', str_contains( $ad, 'lc-hero__go' ) && str_contains( $ad, 'round-lab-camellia' ) );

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
