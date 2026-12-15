<?php
/**
 * Robots rules. The meta tag: "noindex, follow" for service pages and narrowed listings
 * (see Indexing) — links on them are still followed. robots.txt: keeps crawlers away from
 * cart actions (remove links, wc-ajax). Pages are never blocked there: a crawler must read their noindex. WordPress adds the sitemap line itself.
 * Nothing changes while the site is closed in Settings → Reading (WordPress then closes all).
 */

namespace LoveCosmetics\Widgets\Seo;

defined( 'ABSPATH' ) || exit;

final class Robots {

	/** Action URLs, not pages (WooCommerce itself already disallows add-to-cart links). */
	public const DISALLOW = array( '/*remove_item=', '/*?wc-ajax=', '/*&wc-ajax=' );

	public static function register_hooks(): void {
		add_filter( 'wp_robots', array( self::class, 'meta' ), 20 );
		if ( ! Yoast::active() ) {
			// With Yoast the rules go into its block (Yoast_Robots_Txt).
			add_filter( 'robots_txt', array( self::class, 'txt' ), 10, 2 );
		}
	}

	public static function meta( array $robots ): array {
		if ( ! empty( $robots['noindex'] ) || ! ( Indexing::is_closed_page() || Indexing::is_narrowed_request() ) ) {
			return $robots;
		}
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['nofollow'], $robots['max-image-preview'] );
		return $robots;
	}

	/** @param bool|string $public blog_public option. */
	public static function txt( string $output, $public ): string {
		if ( ! $public ) {
			return $output;
		}
		$lines = array_map( static fn( string $path ): string => 'Disallow: ' . $path, self::DISALLOW );
		$add   = implode( "\n", $lines ) . "\n";
		$group = "User-agent: *\n";
		// Inside WordPress' own "User-agent: *" group: a blank line would end the group.
		$pos = strpos( $output, $group );
		return false === $pos
			? $group . $add . "\n" . $output
			: substr( $output, 0, $pos + strlen( $group ) ) . $add . substr( $output, $pos + strlen( $group ) );
	}
}
