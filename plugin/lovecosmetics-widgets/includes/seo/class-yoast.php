<?php
/**
 * Yoast SEO integration switch. When Yoast is active it is the only one that prints meta,
 * canonical, robots.txt, the XML sitemap and the schema graph; the LC modules then only feed
 * it data through its own filters. Without Yoast the LC modules (Robots, Canonical, Sitemap)
 * work on WordPress core as before.
 */

namespace LoveCosmetics\Widgets\Seo;

defined( 'ABSPATH' ) || exit;

final class Yoast {

	public static function active(): bool {
		return defined( 'WPSEO_VERSION' );
	}

	public static function register_hooks(): void {
		if ( ! self::active() ) {
			return;
		}
		Yoast_Robots_Txt::register_hooks();
		Yoast_Canonical::register_hooks();
		Yoast_Sitemap::register_hooks();
		Yoast_Schema::register_hooks();
		Yoast_Product::register_hooks();
		Yoast_Variables::register_hooks();
		add_action( 'wp_head', array( self::class, 'drop_theme_description' ), 0 );
	}

	/** Hello Elementor prints its own meta description from the excerpt: a second one next to Yoast's. */
	public static function drop_theme_description(): void {
		remove_action( 'wp_head', 'hello_elementor_add_description_meta_tag' );
	}
}
