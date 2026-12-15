<?php
/**
 * Integration tests of the Yoast SEO integration: store settings (tools/deploy/yoast-settings.php),
 * template variables, sitemap exclusions, and the rendered site: one robots.txt group, and on every
 * page one title, canonical, robots meta, description and schema graph, noindex where Seo\Indexing says.
 * Needs Yoast active and the settings script run once:
 *   tools/wp.sh eval-file /tools/deploy/yoast-settings.php --user=admin
 *   tools/wp.sh eval-file /tools/tests/seo-yoast.php
 * Pages are fetched over HTTP from the web container (LC_TEST_ORIGIN, default http://wp). Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Seo\Image_Alt;
use LoveCosmetics\Widgets\Seo\Indexing;
use LoveCosmetics\Widgets\Seo\Yoast;
use LoveCosmetics\Widgets\Seo\Yoast_Sitemap;
use LoveCosmetics\Widgets\Seo\Yoast_Variables;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

if ( ! Yoast::active() ) {
	WP_CLI::error( 'Yoast SEO is not active.' );
}

/** Page of this site over HTTP from the WP-CLI container: the web server is the compose service "wp". */
$fetch = static function ( string $url ): array {
	$parts = wp_parse_url( $url );
	$path  = ( $parts['path'] ?? '/' ) . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
	$host  = $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	$res   = wp_remote_get( ( getenv( 'LC_TEST_ORIGIN' ) ?: 'http://wp' ) . $path, array( 'headers' => array( 'Host' => $host ), 'redirection' => 0, 'timeout' => 30 ) );
	return is_wp_error( $res ) ? array( 0, '' ) : array( (int) wp_remote_retrieve_response_code( $res ), (string) wp_remote_retrieve_body( $res ) );
};

/** Yoast's graph of a page, decoded. */
$graph = static function ( string $html ): array {
	if ( ! preg_match( '~<script type="application/ld\+json" class="yoast-schema-graph">(.*?)</script>~s', $html, $m ) ) {
		return array();
	}
	return (array) ( json_decode( $m[1], true )['@graph'] ?? array() );
};
$types = static fn( array $g ): array => array_merge( ...array_map( static fn( $piece ) => (array) ( $piece['@type'] ?? array() ), $g ?: array( array() ) ) );

/* ── Settings ─────────────────────────────────────────────────────── */

WP_CLI::log( 'Settings' );
$titles = (array) get_option( 'wpseo_titles' );
$check( 'product title and description by template', str_contains( $titles['title-product'] ?? '', 'Гродно' ) && '%%lc_product_desc%%' === ( $titles['metadesc-product'] ?? '' ) );
$check( 'category and brand descriptions by template', '%%lc_term_desc%%' === ( $titles['metadesc-tax-product_cat'] ?? '' ) && '%%lc_term_desc%%' === ( $titles['metadesc-tax-product_brand'] ?? '' ) );
$check( 'organization with logo', 'company' === $titles['company_or_person'] && '' !== $titles['company_name'] && (int) $titles['company_logo_id'] > 0 );
$check( 'author and date archives off', ! empty( $titles['disable-author'] ) && ! empty( $titles['disable-date'] ) );
$check( 'tags noindex, catalog taxonomies indexed', ! empty( $titles['noindex-tax-product_tag'] ) && empty( $titles['noindex-tax-product_cat'] ) && empty( $titles['noindex-tax-product_brand'] ) );
$check( 'Elementor templates noindex', ! empty( $titles['noindex-elementor_library'] ) && empty( $titles['noindex-product'] ) );
$wpseo = (array) get_option( 'wpseo' );
$check( 'URL parameters not stripped (product-page, filters, utm)', empty( $wpseo['clean_permalinks'] ) );
$check( 'llms.txt on, pages chosen by hand', ! empty( $wpseo['enable_llms_txt'] ) && 'manual' === get_option( 'wpseo_llmstxt' )['llms_txt_selection_mode'] );
$check( 'default sharing picture', (int) ( get_option( 'wpseo_social' )['og_default_image_id'] ?? 0 ) > 0 );

/* ── Template variables ───────────────────────────────────────────── */

WP_CLI::log( 'Template variables' );
$branded = wc_get_products( array( 'status' => 'publish', 'limit' => 1, 'type' => 'simple', 'tax_query' => array( array( 'taxonomy' => 'product_brand', 'operator' => 'EXISTS' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
$product = $branded[0];
$desc    = Yoast_Variables::describe_product( $product );
$brand   = get_the_terms( $product->get_id(), 'product_brand' )[0]->name;
$check( 'product: starts with the brand', str_starts_with( $desc, html_entity_decode( $brand, ENT_QUOTES, 'UTF-8' ) ), $desc );
$check( 'product: ends with the store line', str_ends_with( $desc, Yoast_Variables::tail() ) );
$check( 'product: fits 155 characters', mb_strlen( $desc ) <= 155, (string) mb_strlen( $desc ) );
$check( '%%lc_brand%% = brand', html_entity_decode( $brand, ENT_QUOTES, 'UTF-8' ) === Yoast_Variables::brand( '', get_post( $product->get_id() ) ) );
$cat  = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 1, 'orderby' => 'count', 'order' => 'DESC', 'exclude' => array( Term_Query::placeholder_category() ) ) )[0];
$tdsc = Yoast_Variables::describe_term( $cat );
$check( 'category: count once, then brands', 1 === preg_match( '~^' . preg_quote( Term_Query::count_label( (int) $cat->count, array( 'средство', 'средства', 'средств' ) ), '~' ) . ': [^.]+\. ~u', $tdsc ), $tdsc );
$empty = new WP_Term( (object) array( 'term_id' => 0, 'name' => 'x', 'taxonomy' => 'product_brand', 'count' => 0 ) );
$check( 'empty brand without text: named lead + store line', 'Корейская косметика x. ' . Yoast_Variables::tail() === Yoast_Variables::describe_term( $empty ) );
$rubric = new WP_Term( (object) array( 'term_id' => 0, 'name' => 'Уход', 'taxonomy' => 'category', 'count' => 2, 'description' => '' ) );
$check( 'journal rubric: articles, journal line', '2 статьи. ' . Yoast_Variables::journal_tail() === Yoast_Variables::describe_term( $rubric ), Yoast_Variables::describe_term( $rubric ) );
$own = new WP_Term( (object) array( 'term_id' => 0, 'name' => 'y', 'taxonomy' => 'product_brand', 'count' => 3, 'description' => '<p>Бренд основан в Сеуле в 2015 году. Второе предложение.</p>' ) );
$check( 'term description first sentence leads', str_starts_with( Yoast_Variables::describe_term( $own ), 'Бренд основан в Сеуле в 2015 году. 3 средства.' ), Yoast_Variables::describe_term( $own ) );
foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => -1 ) ) as $any ) {
	if ( mb_strlen( Yoast_Variables::describe_product( $any ) ) > 155 ) {
		$check( 'every product description ≤ 155', false, $any->get_name() );
		break;
	}
}

/* ── Photo alt texts ──────────────────────────────────────────────── */

WP_CLI::log( 'Photo alt texts' );
$with_gallery = null;
foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => 50 ) ) as $candidate ) {
	if ( $candidate->get_image_id() && $candidate->get_gallery_image_ids() ) {
		$with_gallery = $candidate;
		break;
	}
}
if ( $with_gallery ) {
	$texts = Image_Alt::texts( $with_gallery );
	$ids   = array_keys( $texts );
	$saved = array_map( static fn( $id ) => get_post_meta( $id, '_wp_attachment_image_alt', true ), $ids );
	update_post_meta( $ids[0], '_wp_attachment_image_alt', '' );
	update_post_meta( $ids[1], '_wp_attachment_image_alt', 'ручной текст' );
	Image_Alt::fill( $with_gallery );
	$check( 'main photo: product name', $with_gallery->get_name() === get_post_meta( $ids[0], '_wp_attachment_image_alt', true ) );
	$check( 'text typed by hand kept', 'ручной текст' === get_post_meta( $ids[1], '_wp_attachment_image_alt', true ) );
	$check( 'gallery photo text numbered', str_ends_with( $texts[ $ids[1] ], '— фото 2' ) );
	foreach ( $ids as $i => $id ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $saved[ $i ] );
	}
}

/* ── Sitemap ──────────────────────────────────────────────────────── */

WP_CLI::log( 'Sitemap' );
$check( 'products, pages, posts in the sitemap; templates not', ! Yoast_Sitemap::exclude_post_type( false, 'product' ) && ! Yoast_Sitemap::exclude_post_type( false, 'page' ) && Yoast_Sitemap::exclude_post_type( false, 'elementor_library' ) );
$check( 'categories and brands in; tags out', ! Yoast_Sitemap::exclude_taxonomy( false, 'product_cat' ) && ! Yoast_Sitemap::exclude_taxonomy( false, 'product_brand' ) && Yoast_Sitemap::exclude_taxonomy( false, 'product_tag' ) );
$closed = Indexing::closed_page_ids();
$check( 'closed pages excluded (cart, checkout, account)', ! array_diff( array_filter( array( wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) ), static fn( $id ) => $id > 0 ), Yoast_Sitemap::exclude_posts( array() ) ) );
$check( 'placeholder category excluded', in_array( (int) Term_Query::placeholder_category(), array_map( 'intval', Yoast_Sitemap::exclude_terms( array() ) ), true ) );

[ $code, $index ] = $fetch( home_url( '/sitemap_index.xml' ) );
$check( 'sitemap_index.xml served', 200 === $code, (string) $code );
$check( 'index lists products and categories', str_contains( $index, 'product-sitemap.xml' ) && str_contains( $index, 'product_cat-sitemap.xml' ) );
$check( 'no author or tag sitemaps', ! str_contains( $index, 'author-sitemap' ) && ! str_contains( $index, 'product_tag-sitemap' ) );
[ , $products ] = $fetch( home_url( '/product-sitemap.xml' ) );
$check( 'product sitemap has this product', str_contains( $products, get_permalink( $product->get_id() ) ) );

/* ── robots.txt ───────────────────────────────────────────────────── */

WP_CLI::log( 'robots.txt' );
[ , $robots ] = $fetch( home_url( '/robots.txt' ) );
if ( '0' === (string) get_option( 'blog_public' ) ) {
	$check( 'closed site: Disallow all', str_contains( $robots, 'Disallow: /' ) );
} else {
	$check( 'one "User-agent: *" group', 1 === substr_count( $robots, 'User-agent: *' ), $robots );
	$check( 'cart actions closed', str_contains( $robots, 'add-to-cart=' ) && str_contains( $robots, 'wc-ajax=' ) );
	$check( 'admin closed, ajax open', str_contains( $robots, 'Disallow: /wp-admin/' ) && str_contains( $robots, 'Allow: /wp-admin/admin-ajax.php' ) );
	$check( 'Sitemap: Yoast index, not the core one', str_contains( $robots, 'sitemap_index.xml' ) && ! str_contains( $robots, 'wp-sitemap.xml' ) );
}

/* ── Rendered pages ───────────────────────────────────────────────── */

$post  = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1 ) )[0];
$cart  = wc_get_page_id( 'cart' );
$pages = array(
	'home'           => home_url( '/' ),
	'category'       => get_term_link( $cat ),
	'category p.2'   => add_query_arg( 'product-page', 2, get_term_link( $cat ) ),
	'category sort'  => add_query_arg( 'orderby', 'price', get_term_link( $cat ) ),
	'product'        => get_permalink( $product->get_id() ),
	'article'        => get_permalink( $post ),
	'cart'           => get_permalink( $cart ),
);
$noindex = array( 'category sort', 'cart' );

foreach ( $pages as $name => $url ) {
	WP_CLI::log( "Page: $name" );
	[ $code, $html ] = $fetch( $url );
	$head            = substr( $html, 0, (int) strpos( $html, '</head>' ) );
	$check( "$name: 200", 200 === $code, (string) $code );
	$check( "$name: one <title>", 1 === substr_count( $head, '<title' ) );
	$check( "$name: one canonical", 1 === preg_match_all( '~rel=["\']canonical["\']~', $head ) );
	$check( "$name: one robots meta", 1 === preg_match_all( '~name=["\']robots["\']~', $head ) );
	$check( "$name: at most one description", preg_match_all( '~name=["\']description["\']~', $head ) <= 1 );
	$check( "$name: one Yoast graph", 1 === substr_count( $html, 'yoast-schema-graph' ) );
	preg_match( '~<meta name=["\']robots["\'] content=["\']([^"\']*)~', $head, $m );
	$robots_meta = $m[1] ?? '';
	if ( in_array( $name, $noindex, true ) ) {
		$check( "$name: noindex, follow", str_contains( $robots_meta, 'noindex' ) && str_contains( $robots_meta, 'follow' ) && ! str_contains( $robots_meta, 'nofollow' ), $robots_meta );
	} elseif ( '1' === (string) get_option( 'blog_public' ) ) {
		$check( "$name: indexable", str_contains( $robots_meta, 'index' ) && ! str_contains( $robots_meta, 'noindex' ), $robots_meta );
	}
	$g = $graph( $html );
	$check( "$name: no BreadcrumbList in the graph (visible crumbs keep theirs)", ! in_array( 'BreadcrumbList', $types( $g ), true ) );
	$check( "$name: no BYR anywhere in JSON-LD", ! preg_match( '~"(priceCurrency|currency)":\s*"BYR"~', $html ) );

	if ( 'category p.2' === $name ) {
		preg_match( '~<link rel="canonical" href="([^"]+)"~', $head, $c );
		$check( 'category p.2: canonical keeps ?product-page=2', str_contains( html_entity_decode( $c[1] ?? '' ), 'product-page=2' ), $c[1] ?? '' );
	}
	if ( 'product' === $name ) {
		preg_match( '~<meta name="description" content="([^"]*)"~', $head, $d );
		$check( 'product: description from the template', str_contains( html_entity_decode( $d[1] ?? '' ), Yoast_Variables::tail() ), $d[1] ?? '' );
		$check( 'product: one JSON-LD script (Yoast graph only)', 1 === substr_count( $html, 'application/ld+json' ) );
		$prod = array_values( array_filter( $g, static fn( $p ) => 'Product' === ( $p['@type'] ?? '' ) ) );
		$check( 'product: Product in the graph, tied to its page', 1 === count( $prod ) && ! empty( $prod[0]['mainEntityOfPage']['@id'] ) );
		$offer = (array) ( $prod[0]['offers'][0] ?? array() );
		$check( 'product: offer in BYN, sold by the store', 'BYN' === ( $offer['priceCurrency'] ?? '' ) && str_ends_with( (string) ( $offer['seller']['@id'] ?? '' ), '#organization' ), wp_json_encode( $offer ) );
		$check( 'product: brand from product_brand', ! empty( $prod[0]['brand']['name'] ) );
		$check( 'product: page is an ItemPage', in_array( 'ItemPage', $types( $g ), true ) );
	}
	if ( 'article' === $name ) {
		$article = array_values( array_filter( $g, static fn( $p ) => array_intersect( (array) ( $p['@type'] ?? array() ), array( 'Article', 'BlogPosting' ) ) ) );
		$check( 'article: one Article, with an author', 1 === count( $article ) && ! empty( $article[0]['author'] ) );
		$check( 'article: no second Article script', 1 === preg_match_all( '~"@type":\s*\[?\s*"(Article|BlogPosting)"~', $html ) );
	}
	if ( 'home' === $name ) {
		$org = array_values( array_filter( $g, static fn( $p ) => in_array( 'Organization', (array) ( $p['@type'] ?? array() ), true ) ) );
		$check( 'home: Organization with logo and Instagram', $org && ! empty( $org[0]['logo'] ) && in_array( 'https://www.instagram.com/love.cosmetics.by/', (array) ( $org[0]['sameAs'] ?? array() ), true ) );
	}
}

WP_CLI::log( '' );
WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	exit( 1 );
}
