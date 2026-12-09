<?php
/**
 * Missing URLs show the chosen 404 page: its Elementor content inside the theme's header and
 * footer (templates/not-found.php). The response keeps the 404 status and gets noindex.
 * Its Elementor CSS and the styles of its widgets are enqueued in <head>.
 */

namespace LoveCosmetics\Widgets\Not_Found;

use LoveCosmetics\Widgets\Components\Page_Content;

defined( 'ABSPATH' ) || exit;

final class Not_Found {

	public const TEMPLATE = 'templates/not-found.php';

	public static function register_hooks(): void {
		add_filter( 'template_include', array( self::class, 'template' ), 99 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 20 );
		add_filter( 'wp_robots', array( self::class, 'robots' ) );
	}

	/** The page to show on this request, or 0 (not a 404, or no page chosen). */
	public static function current_page(): int {
		return is_404() ? Settings::page_id() : 0;
	}

	public static function template( string $template ): string {
		return self::current_page() ? LCW_DIR . self::TEMPLATE : $template;
	}

	public static function robots( array $robots ): array {
		return self::current_page() ? wp_robots_no_robots( $robots ) : $robots;
	}

	public static function html(): string {
		return Page_Content::html( self::current_page() );
	}

	public static function enqueue(): void {
		Page_Content::enqueue( self::current_page() );
	}
}
