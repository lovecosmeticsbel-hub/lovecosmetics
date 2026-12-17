<?php
/**
 * Puts the LoveCosmetics design on a working WooCommerce site: builds the pages of pages/*.json under
 * the site's existing addresses, the header and footer menus, site parts, page templates and the
 * front page. The old theme's demo content is removed by cleanup-demo.php. Shop data (products, brands, orders,
 * customers, shop settings) is not touched. Idempotent: a second run rebuilds the same pages.
 *   wp eval-file tools/deploy/site.php --user=<administrator>   (deploy.sh runs it)
 * Only some pages, without menus and settings (names of pages/*.json, comma-separated):
 *   LCD_PAGES=gift-cards,home wp eval-file tools/deploy/site.php --user=<administrator>
 */

use LoveCosmetics\Widgets\Page_Builder\Page_Writer;

defined( 'ABSPATH' ) || exit;

/** Spec (pages/<name>.json) => [slug, title] on the site; null keeps the spec's own. Order = build order. */
const LCD_SPECS = array(
	'site-header'            => null,
	'site-footer'            => null,
	'category-template'      => null,
	'brand-template'         => null,
	'product-template'       => null,
	'blog-category-template' => null,
	'article-template'       => null,
	'cart-page'              => null,
	'checkout-page'          => null,
	'my-account'             => null,
	'search'                 => array( 'poisk', 'Поиск' ),
	'not-found'              => array( 'stranica-ne-najdena', 'Страница не найдена' ),
	'catalog'                => array( 'catalog', 'Каталог' ),
	'brands'                 => array( 'brendy', 'Бренды' ),
	'sale'                   => array( 'akczii', 'Акции' ),
	'wishlist'               => array( 'wishlist', 'Избранное' ),
	'about'                  => array( 'about-us', 'О нас' ),
	'delivery'               => array( 'oplata-i-dostavka', 'Оплата и доставка' ),
	'faq'                    => array( 'faq-page', 'Вопросы и ответы' ),
	'gift-cards'             => array( 'podarochnye-sertifikaty', 'Подарочные сертификаты' ),
	'certificates'           => array( 'sertifikaty', 'Сертификаты' ),
	'contacts'               => array( 'contact-us', 'Контакты' ),
	'blog'                   => array( 'blog', 'Журнал' ),
	'home'                   => array( 'main-home', 'Главная' ),
);

/** Page slugs of the local build (in "@page:" links of the specs) => slugs on the site. */
const LCD_LINKS = array(
	'lc-home-draft'         => 'main-home',
	'lc-catalog-draft'      => 'catalog',
	'lc-brands-draft'       => 'brendy',
	'lc-sale-draft'         => 'akczii',
	'lc-wishlist-draft'     => 'wishlist',
	'lc-search-draft'       => 'poisk',
	'lc-not-found-draft'    => 'stranica-ne-najdena',
	'lc-about-draft'        => 'about-us',
	'lc-delivery-draft'     => 'oplata-i-dostavka',
	'lc-faq-draft'          => 'faq-page',
	'lc-certificates-draft' => 'sertifikaty',
	'lc-gift-cards-draft'   => 'podarochnye-sertifikaty',
	'contacts'              => 'contact-us',
	'lc-cart-draft'         => 'cart',
	'lc-checkout-draft'     => 'checkout',
	'lc-account-draft'      => 'my-account',
);

/** Theme elements the LC header and footer replace (old theme and Hello Elementor). */
const LCD_HIDE_HEADER = '#qodef-top-area, #qodef-page-header, #qodef-page-mobile-header, #site-header, #masthead';
const LCD_HIDE_FOOTER = '#qodef-page-footer, #site-footer, #colophon';

function lcd_id( string $slug, string $type = 'page' ): int {
	$post = get_page_by_path( $slug, OBJECT, $type );
	return $post ? (int) $post->ID : 0;
}

/** "@page:<local slug>" → "@page:<site slug>" anywhere in the spec. */
function lcd_relink( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'lcd_relink', $value );
	}
	if ( is_string( $value ) && str_starts_with( $value, '@page:' ) ) {
		$ref  = substr( $value, 6 );
		$slug = (string) strtok( $ref, '?#' );
		return '@page:' . ( LCD_LINKS[ $slug ] ?? $slug ) . substr( $ref, strlen( $slug ) );
	}
	return $value;
}

function lcd_spec( string $name ): array {
	$spec = json_decode( (string) file_get_contents( __DIR__ . "/../../pages/{$name}.json" ), true );
	if ( ! is_array( $spec ) ) {
		WP_CLI::error( "pages/{$name}.json is not valid JSON." );
	}
	$target = LCD_SPECS[ $name ];
	if ( $target ) {
		$spec['slug']  = $target[0];
		$spec['title'] = $target[1];
	}
	return lcd_relink( $spec );
}

/**
 * Two passes: a page may link to one built after it. Unresolved references are reported on the last.
 *
 * @param string[] $names Specs to build; all when empty.
 */
function lcd_build_pages( array $names = array() ): void {
	$names = $names ? $names : array_keys( LCD_SPECS );
	foreach ( array( false, true ) as $last ) {
		foreach ( $names as $name ) {
			$result = Page_Writer::write( lcd_spec( $name ), true );
			if ( is_wp_error( $result ) ) {
				WP_CLI::error( "{$name}: " . $result->get_error_message() );
			}
			if ( $last ) {
				foreach ( $result['missing'] as $ref ) {
					WP_CLI::warning( "{$name}: не найдено на сайте {$ref}" );
				}
				WP_CLI::log( sprintf( '%-24s %d %s', $name, $result['id'], get_permalink( $result['id'] ) ) );
			}
		}
	}
}

/**
 * Fills a menu again: items are [title, 'page', slug], [title, 'product_cat', slug] or [title, 'home'].
 */
function lcd_menu( string $slug, string $name, array $items ): void {
	$term = get_term_by( 'slug', $slug, 'nav_menu' );
	$id   = $term ? (int) $term->term_id : (int) wp_create_nav_menu( $name );
	if ( ! $term ) {
		wp_update_term( $id, 'nav_menu', array( 'slug' => $slug ) );
	}
	foreach ( (array) wp_get_nav_menu_items( $id ) as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach ( $items as $item ) {
		$args = lcd_menu_item( $item );
		if ( ! $args ) {
			WP_CLI::warning( "{$slug}: {$item[0]} — нет на сайте, пропущено" );
			continue;
		}
		wp_update_nav_menu_item( $id, 0, $args + array( 'menu-item-title' => $item[0], 'menu-item-status' => 'publish' ) );
	}
}

function lcd_menu_item( array $item ): ?array {
	if ( 'home' === $item[1] ) {
		return array( 'menu-item-type' => 'custom', 'menu-item-url' => home_url( '/' ) );
	}
	if ( 'page' === $item[1] ) {
		$id = lcd_id( $item[2] );
		return $id ? array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $id ) : null;
	}
	$term = get_term_by( 'slug', $item[2], $item[1] );
	return $term ? array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => $item[1], 'menu-item-object-id' => $term->term_id ) : null;
}

function lcd_menus(): void {
	// Desktop menu: the logo leads home, categories and brands live in the «Каталог» dropdown of the header.
	lcd_menu( 'lc-main', 'LC Main', array(
		array( 'Акции', 'page', 'akczii' ),
		array( 'Блог', 'page', 'blog' ),
		array( 'Контакты', 'page', 'contact-us' ),
	) );
	// Phone menu: the header puts the category catalog above it, so no category items here.
	lcd_menu( 'lc-mobile', 'LC Мобильное меню', array(
		array( 'Главная', 'home' ),
		array( 'Бренды', 'page', 'brendy' ),
		array( 'Акции', 'page', 'akczii' ),
		array( 'Блог', 'page', 'blog' ),
		array( 'Контакты', 'page', 'contact-us' ),
	) );
	lcd_menu( 'lc-footer-shop', 'LC Футер: Магазин', array(
		array( 'Каталог', 'page', 'catalog' ),
		array( 'Бренды', 'page', 'brendy' ),
		array( 'Акции', 'page', 'akczii' ),
		array( 'Избранное', 'page', 'wishlist' ),
	) );
	lcd_menu( 'lc-footer-help', 'LC Футер: Покупателям', array(
		array( 'Оплата и доставка', 'page', 'oplata-i-dostavka' ),
		array( 'FAQ', 'page', 'faq-page' ),
		array( 'Сертификаты', 'page', 'sertifikaty' ),
		array( 'Подарочные сертификаты', 'page', 'podarochnye-sertifikaty' ),
		array( 'Личный кабинет', 'page', 'my-account' ),
	) );
	lcd_menu( 'lc-footer-about', 'LC Футер: LoveCosmetics', array(
		array( 'О нас', 'page', 'about-us' ),
		array( 'Блог', 'page', 'blog' ),
		array( 'Контакты', 'page', 'contact-us' ),
	) );
}

/** Site parts, page templates, 404 page, the /shop/ redirect and the front page. Stops if a page they need is missing. */
function lcd_settings(): void {
	$ids = array(
		'header'   => lcd_id( 'lc-site-header', 'elementor_library' ),
		'footer'   => lcd_id( 'lc-site-footer', 'elementor_library' ),
		'cat'      => lcd_id( 'lc-category-template' ),
		'brand'    => lcd_id( 'lc-brand-template' ),
		'product'  => lcd_id( 'lc-product-template' ),
		'rubric'   => lcd_id( 'lc-blog-category-template' ),
		'article'  => lcd_id( 'lc-article-template' ),
		'notfound' => lcd_id( 'stranica-ne-najdena' ),
		'catalog'  => lcd_id( 'catalog' ),
		'home'     => lcd_id( 'main-home' ),
		'blog'     => lcd_id( 'blog' ),
	);
	$absent = array_keys( array_filter( $ids, static fn( $id ) => 0 === $id ) );
	if ( $absent ) {
		WP_CLI::error( 'Нет страниц: ' . implode( ', ', $absent ) );
	}
	update_option( 'lcw_site_header', array( 'template' => $ids['header'], 'selector' => LCD_HIDE_HEADER ) );
	update_option( 'lcw_site_footer', array( 'template' => $ids['footer'], 'selector' => LCD_HIDE_FOOTER ) );
	update_option(
		'lcw_archive_pages',
		array( 'product_cat' => $ids['cat'], 'product_brand' => $ids['brand'], 'product' => $ids['product'], 'category' => $ids['rubric'], 'post' => $ids['article'] )
	);
	update_option( 'lcw_not_found', $ids['notfound'] );
	update_option( 'lcw_shop_redirect', $ids['catalog'] ); // /shop/ → /catalog/
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['home'] );
	if ( (int) get_option( 'page_for_posts' ) === $ids['blog'] ) {
		update_option( 'page_for_posts', 0 ); // The journal is an Elementor page with «LC Статьи», not the posts index.
	}
}

$lcd_only = array_values( array_filter( array_map( 'trim', explode( ',', (string) getenv( 'LCD_PAGES' ) ) ) ) );
if ( $lcd_only ) {
	$unknown = array_diff( $lcd_only, array_keys( LCD_SPECS ) );
	if ( $unknown ) {
		WP_CLI::error( 'Нет таких страниц в LCD_SPECS: ' . implode( ', ', $unknown ) );
	}
	lcd_build_pages( $lcd_only );
	WP_CLI::success( 'Пересобраны страницы: ' . implode( ', ', $lcd_only ) );
	return;
}

lcd_menus();       // The header and footer specs point to these menus.
lcd_build_pages();
lcd_menus();       // Again, now with every page in place.
lcd_settings();
\Elementor\Plugin::$instance->files_manager->clear_cache();
flush_rewrite_rules( false );
WP_CLI::success( 'Дизайн LoveCosmetics на сайте: ' . home_url( '/' ) );
