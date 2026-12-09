<?php
/**
 * Removes the old theme's (Sante) demo content from a live site: demo pages, demo journal posts,
 * demo Elementor templates, and the brand texts brand-profiles.php wrote over the shop's own
 * (empty) ones. Everything goes to the trash, so it can be restored from the admin.
 * Products, brands, categories, orders and customers are not touched. Idempotent.
 *   wp eval-file tools/deploy/cleanup-demo.php --user=<administrator>   (deploy.sh full runs it)
 */

use LoveCosmetics\Widgets\Brands\Brand_Profile;

defined( 'ABSPATH' ) || exit;

/** Demo pages of Sante, plus the old payment page our «Оплата и доставка» replaces. */
const LCC_DEMO_PAGES = array(
	'new-homepage', 'cosmetics-home', 'products-home', 'tea-shop-home', 'organic-food-store', 'organic-pasta',
	'landing', 'shop-slider', 'vertical-split-slider', 'divided-showcase', 'coming-soon', 'single-category',
	'cosmetic-shop', 'info-bellow', 'info-bellow-centerd', 'three-columns-grid', 'four-columns-grid',
	'four-columns-wide', 'five-columns-wide', 'six-columns-wide', 'without-sidebar', 'right-sidebar',
	'test-headings', 'sample-page', 'sample-page-2', 'blog-2', 'shop-2', 'cart-2', 'checkout-2', 'my-account-2',
	'order-tracking',
	'%d1%81%d0%bf%d0%be%d1%81%d0%be%d0%b1-%d0%be%d0%bf%d0%bb%d0%b0%d1%82%d1%8b-%d0%b8-%d0%b4%d0%be%d1%81%d1%82%d0%b0%d0%b2%d0%ba%d0%b8', // «способ-оплаты-и-доставки»
);

/** Sante imported its demo journal in 2020; the shop opened later. */
const LCC_DEMO_BEFORE = '2021-01-01 00:00:00';

/** IDs of posts of $type whose post_name is one of $slugs, in any status but trash. */
function lcc_ids_by_slug( array $slugs, string $type ): array {
	return get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'post_name__in' => $slugs, 'fields' => 'ids', 'numberposts' => -1 ) );
}

/** Trashes $ids, never the front page; returns how many went. */
function lcc_trash( array $ids ): int {
	$front = (int) get_option( 'page_on_front' );
	$done  = 0;
	foreach ( $ids as $id ) {
		if ( (int) $id !== $front && wp_trash_post( (int) $id ) ) {
			++$done;
		}
	}
	return $done;
}

function lcc_demo_posts(): array {
	$old   = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => -1, 'date_query' => array( array( 'before' => LCC_DEMO_BEFORE ) ) ) );
	$hello = array_merge(
		lcc_ids_by_slug( array( 'hello-world' ), 'post' ),
		get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'title' => 'Привет, мир!', 'fields' => 'ids', 'numberposts' => -1 ) ) // WordPress's first post on a Russian install.
	);
	return array_unique( array_merge( $old, $hello ) );
}

/** Saved Elementor sections of the demo; the active kit and LC site parts stay. */
function lcc_demo_templates(): array {
	$kit = (int) get_option( 'elementor_active_kit' );
	$ids = get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => -1, 'date_query' => array( array( 'before' => LCC_DEMO_BEFORE ) ) ) );
	return array_filter( $ids, static fn( $id ) => (int) $id !== $kit && 'kit' !== get_post_meta( $id, '_elementor_template_type', true ) );
}

/** Clears a brand text only where it is still exactly what brand-profiles.php wrote. */
function lcc_restore_brands(): int {
	$profiles = json_decode( (string) file_get_contents( __DIR__ . '/../data/brand-profiles.json' ), true );
	$done     = 0;
	foreach ( (array) $profiles as $slug => $profile ) {
		$term = get_term_by( 'slug', $slug, Brand_Profile::TAXONOMY );
		if ( ! $term ) {
			continue;
		}
		$changed = false;
		if ( Brand_Profile::tagline( $term ) === Brand_Profile::sanitize_tagline( (string) $profile[0] ) ) {
			Brand_Profile::save_tagline( $term->term_id, '' );
			$changed = true;
		}
		if ( trim( $term->description ) === trim( (string) $profile[1] ) ) {
			wp_update_term( $term->term_id, Brand_Profile::TAXONOMY, array( 'description' => '' ) );
			$changed = true;
		}
		$done += (int) $changed;
	}
	return $done;
}

WP_CLI::log( 'Демо-страницы в корзину: ' . lcc_trash( lcc_ids_by_slug( LCC_DEMO_PAGES, 'page' ) ) );
WP_CLI::log( 'Демо-записи журнала в корзину: ' . lcc_trash( lcc_demo_posts() ) );
WP_CLI::log( 'Демо-шаблоны Elementor в корзину: ' . lcc_trash( lcc_demo_templates() ) );
WP_CLI::log( 'Брендам возвращены прежние тексты: ' . lcc_restore_brands() );
WP_CLI::success( 'Демо-контент убран.' );
