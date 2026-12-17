<?php
/**
 * Yoast SEO settings of the store: titles and descriptions by template, the organization with its logo,
 * the default sharing picture, archives that are closed from search, a cleaner <head>, llms.txt with
 * the store's own pages. Idempotent; values typed in a page's own Yoast fields are kept.
 *   wp eval-file tools/deploy/yoast-settings.php --user=<administrator>   (deploy.sh full runs it)
 * URL parameters are not cleaned (clean_permalinks stays off): it would strip ?product-page=, ?lc_pg=,
 * ?q=, filter_*, utm_* and gclid. AI training bots are not blocked until the owner decides.
 */

use LoveCosmetics\Widgets\Seo\Sitemap;

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WPSEO_VERSION' ) ) {
	WP_CLI::error( 'Yoast SEO не активен: wp plugin install wordpress-seo --activate' );
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

const LCY_NAME      = 'LoveCosmetics';
const LCY_EMAIL     = 'hello@lovecosmetics.by';
const LCY_PHONE     = '+375 33 304-10-05';
const LCY_INSTAGRAM = 'https://www.instagram.com/love.cosmetics.by/';

/** Post types and taxonomies that have pages in search; every other public one gets noindex. */
const LCY_INDEXED_TYPES = array( 'product', 'page', 'post' );

/** Site page slug => slug of the same page in the local build. */
const LCY_PAGES = array(
	'about-us'          => 'lc-about-draft',
	'contact-us'        => 'contacts',
	'catalog'           => 'lc-catalog-draft',
	'oplata-i-dostavka' => 'lc-delivery-draft',
	'faq-page'          => 'lc-faq-draft',
	'sertifikaty'       => 'lc-certificates-draft',
	'podarochnye-sertifikaty' => 'lc-gift-cards-draft',
	'brendy'            => 'lc-brands-draft',
	'akczii'            => 'lc-sale-draft',
	'blog'              => 'blog',
);

function lcy_page( string $slug ): int {
	foreach ( array( $slug, LCY_PAGES[ $slug ] ?? '' ) as $candidate ) {
		$page = '' !== $candidate ? get_page_by_path( $candidate ) : null;
		if ( $page && 'publish' === $page->post_status ) {
			return (int) $page->ID;
		}
	}
	return 0;
}

/** Attachment of tools/data/design-img/<key>.png, uploaded once and found again by _lc_media_key. */
function lcy_image( string $key ): int {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids', 'meta_key' => '_lc_media_key', 'meta_value' => $key, 'posts_per_page' => 1 ) );
	if ( $found ) {
		return (int) $found[0];
	}
	$file = __DIR__ . "/../data/design-img/$key.png";
	$tmp  = wp_tempnam( basename( $file ) );
	copy( $file, $tmp );
	$id = media_handle_sideload( array( 'name' => basename( $file ), 'tmp_name' => $tmp ), 0, LCY_NAME );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( "$key: " . $id->get_error_message() );
	}
	update_post_meta( $id, '_lc_media_key', $key );
	update_post_meta( $id, '_wp_attachment_image_alt', LCY_NAME );
	return (int) $id;
}

function lcy_merge( string $option, array $values ): void {
	update_option( $option, array_merge( (array) get_option( $option, array() ), $values ) );
}

/** Templates by page type. %%lc_*%% are the store variables of Seo\Yoast_Variables. */
function lcy_titles( int $logo ): array {
	$titles = array(
		'separator'            => 'sc-pipe',
		'website_name'         => LCY_NAME,
		'company_or_person'    => 'company',
		'company_name'         => LCY_NAME,
		'company_logo'         => (string) wp_get_attachment_url( $logo ),
		'company_logo_id'      => $logo,
		'org-email'            => LCY_EMAIL,
		'org-phone'            => LCY_PHONE,
		'disable-author'       => true,
		'disable-date'         => true,
		'disable-attachment'   => true,
		'breadcrumbs-enable'   => false,
		'title-search-wpseo'   => 'Поиск: %%searchphrase%% %%page%% %%sep%% %%sitename%%',
		'title-404-wpseo'      => 'Страница не найдена %%sep%% %%sitename%%',
		'title-product'        => '%%title%% %%sep%% купить в Гродно, доставка по Беларуси',
		'metadesc-product'     => '%%lc_product_desc%%',
		'title-post'           => '%%title%% %%sep%% %%sitename%%',
		'metadesc-post'        => '%%excerpt%%',
		'title-page'           => '%%title%% %%page%% %%sep%% %%sitename%%',
		'title-tax-product_cat'   => '%%term_title%% — купить в Гродно и с доставкой по Беларуси %%page%% %%sep%% %%sitename%%',
		'metadesc-tax-product_cat' => '%%lc_term_desc%%',
		'title-tax-product_brand'   => '%%term_title%% — корейская косметика в Гродно %%page%% %%sep%% %%sitename%%',
		'metadesc-tax-product_brand' => '%%lc_term_desc%%',
		'title-tax-category'   => '%%term_title%% — журнал %%page%% %%sep%% %%sitename%%',
		'metadesc-tax-category' => '%%lc_term_desc%%',
		'schema-article-type-post' => 'BlogPosting',
		'schema-page-type-product' => 'ItemPage',
	);
	foreach ( get_post_types( array( 'public' => true ) ) as $type ) {
		$titles[ "noindex-$type" ] = ! in_array( $type, LCY_INDEXED_TYPES, true );
	}
	foreach ( get_taxonomies( array( 'public' => true ) ) as $taxonomy ) {
		$titles[ "noindex-tax-$taxonomy" ] = ! in_array( $taxonomy, Sitemap::TAXONOMIES, true );
	}
	return $titles;
}

/** Removes only what nobody uses; feeds, REST and oEmbed links stay. */
const LCY_CRAWL = array(
	'remove_shortlinks'         => true,
	'remove_rsd_wlw_links'      => true,
	'remove_generator'          => true,
	'remove_emoji_scripts'      => true,
	'remove_powered_by_header'  => true,
	'remove_pingback_header'    => true,
	'remove_feed_global_comments' => true,
	'remove_feed_post_comments' => true,
	'clean_permalinks'          => false,
	'enable_xml_sitemap'        => true,
	'enable_llms_txt'           => true,
);

/** Site page slug => [title, description] in the page's own Yoast fields (set only while empty). */
const LCY_PAGE_META = array(
	'catalog'           => array( 'Каталог корейской косметики в Гродно %%sep%% %%sitename%%', 'Каталог оригинальной корейской косметики: уход за лицом, телом и волосами, макияж. Самовывоз в Гродно, доставка по Беларуси, бесплатно от 100 Br.' ),
	'brendy'            => array( 'Бренды корейской косметики %%sep%% %%sitename%%', 'Все бренды корейской косметики в LoveCosmetics: только оригинальная продукция от официальных дистрибьюторов. Самовывоз в Гродно и доставка по Беларуси.' ),
	'akczii'            => array( 'Акции и скидки на корейскую косметику %%sep%% %%sitename%%', 'Корейская косметика со скидкой: все акции LoveCosmetics на одной странице. Цены обновляются автоматически, доставка по Беларуси бесплатно от 100 Br.' ),
	'oplata-i-dostavka' => array( 'Оплата и доставка по Беларуси %%sep%% %%sitename%%', 'Доставка по Беларуси Европочтой и Белпочтой, бесплатно от 100 Br, самовывоз в Гродно в день заказа. Оплата картой онлайн, через ЕРИП или при получении.' ),
	'about-us'          => array( 'О магазине корейской косметики %%sep%% %%sitename%%', 'LoveCosmetics — магазин оригинальной корейской косметики в Гродно: поставки от официальных дистрибьюторов, понятный разбор составов и помощь в подборе ухода.' ),
	'contact-us'        => array( 'Контакты магазина в Гродно %%sep%% %%sitename%%', 'Контакты LoveCosmetics: шоурум на Найдуса, 1 в Гродно, телефон +375 33 304-10-05, e-mail hello@lovecosmetics.by. Самовывоз в день заказа после 16:00.' ),
	'faq-page'          => array( 'Вопросы и ответы о заказе и доставке %%sep%% %%sitename%%', 'Ответы на частые вопросы: как оформить и изменить заказ, сроки доставки, самовывоз в Гродно, способы оплаты и возврат товара.' ),
	'sertifikaty'       => array( 'Декларации соответствия ЕАЭС на косметику %%sep%% %%sitename%%', 'Декларации соответствия ЕАЭС на корейскую косметику LoveCosmetics: Anua, COSRX, Medicube, Round Lab, Torriden и другие бренды. Оригинальная продукция.' ),
	'podarochnye-sertifikaty' => array( 'Подарочный сертификат на корейскую косметику %%sep%% %%sitename%%', 'Электронный сертификат на почту или пластиковая карта в конверте, от 50 до 500 Br. Получатель сам выберет корейский уход. Доставка по Беларуси.' ),
	'blog'              => array( 'Журнал о корейском уходе %%sep%% %%sitename%%', 'Журнал LoveCosmetics о корейском уходе: разбираем ингредиенты, ритуалы и средства простыми словами.' ),
);

function lcy_fill( int $post_id, string $title, string $desc ): int {
	$filled = 0;
	foreach ( $post_id ? array( '_yoast_wpseo_title' => $title, '_yoast_wpseo_metadesc' => $desc ) : array() as $key => $value ) {
		if ( '' === (string) get_post_meta( $post_id, $key, true ) ) {
			update_post_meta( $post_id, $key, $value );
			++$filled;
		}
	}
	return $filled;
}

/** Title and description of the front page and the store's information pages. */
function lcy_front_page(): void {
	$front = (int) get_option( 'page_on_front' );
	$meta  = array(
		'_yoast_wpseo_title'    => 'LoveCosmetics — оригинальная корейская косметика в Гродно с доставкой по Беларуси',
		'_yoast_wpseo_metadesc' => 'Корейская уходовая и декоративная косметика от официальных поставщиков. Самовывоз в Гродно в день заказа, доставка по всей Беларуси.',
	);
	lcy_fill( $front, $meta['_yoast_wpseo_title'], $meta['_yoast_wpseo_metadesc'] );
	foreach ( LCY_PAGE_META as $slug => [ $title, $desc ] ) {
		lcy_fill( lcy_page( $slug ), $title, $desc );
	}
}

$logo = lcy_image( 'logo-mark' );
$og   = lcy_image( 'og-default' );

lcy_merge( 'wpseo_titles', lcy_titles( $logo ) );
lcy_merge(
	'wpseo_social',
	array(
		'opengraph'           => true,
		'og_default_image'    => (string) wp_get_attachment_url( $og ),
		'og_default_image_id' => $og,
		'other_social_urls'   => array( LCY_INSTAGRAM ),
	)
);
lcy_merge( 'wpseo', LCY_CRAWL );

$others = array_values( array_filter( array_map( 'lcy_page', array( 'oplata-i-dostavka', 'faq-page', 'sertifikaty', 'brendy', 'akczii', 'blog' ) ) ) );
lcy_merge(
	'wpseo_llmstxt',
	array(
		'llms_txt_selection_mode' => 'manual',
		'about_us_page'           => lcy_page( 'about-us' ),
		'contact_page'            => lcy_page( 'contact-us' ),
		'shop_page'               => lcy_page( 'catalog' ),
		'privacy_policy_page'     => (int) get_option( 'wp_page_for_privacy_policy' ),
		'other_included_pages'    => $others,
	)
);

lcy_front_page();

// Yoast rebuilds llms.txt weekly; build it now with the chosen pages. Pages under noindex (a closed site) get no links.
do_action( 'wpseo_llms_txt_population' );

$llms = get_option( 'wpseo_llmstxt' );
$pages = count( array_filter( array( $llms['about_us_page'], $llms['contact_page'], $llms['shop_page'], $llms['privacy_policy_page'] ) ) ) + count( $llms['other_included_pages'] );
WP_CLI::success( sprintf( 'Yoast: логотип #%d, картинка соцсетей #%d, страниц в llms.txt: %d.', $logo, $og, $pages ) );
