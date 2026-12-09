<?php
/**
 * Category and brand archives (/product-category/…, /brand/…), product pages, blog categories and blog posts
 * show the chosen Elementor page inside the theme's header and footer (templates/archive-page.php).
 * The page's widgets set to "auto" follow what is being viewed: category, brand, product, blog category or post.
 */

namespace LoveCosmetics\Widgets\Archive_Pages;

use LoveCosmetics\Widgets\Components\Page_Content;

defined( 'ABSPATH' ) || exit;

final class Router {

	public const TEMPLATE = 'templates/archive-page.php';

	public static function register_hooks(): void {
		add_filter( 'template_include', array( self::class, 'template' ), 99 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 20 );
		add_filter( 'body_class', array( self::class, 'body_class' ) );
	}

	/** The page to show on this request, or 0 (not one of our archives, or no page chosen). */
	public static function current_page(): int {
		$taxonomy = Types::current();
		return '' !== $taxonomy ? Settings::page_for( $taxonomy ) : 0;
	}

	public static function template( string $template ): string {
		return self::current_page() ? LCW_DIR . self::TEMPLATE : $template;
	}

	public static function enqueue(): void {
		Page_Content::enqueue( self::current_page() );
	}

	public static function html(): string {
		return Page_Content::html( self::current_page() );
	}

	/** @param string[] $classes */
	public static function body_class( array $classes ): array {
		if ( self::current_page() ) {
			$classes[] = 'lc-archive-page';
			$classes[] = 'lc-archive-page--' . sanitize_html_class( Types::current() );
		}
		return $classes;
	}
}
