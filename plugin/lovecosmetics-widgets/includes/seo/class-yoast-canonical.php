<?php
/**
 * Canonical with Yoast: Yoast prints the only <link rel="canonical">; the LC listing pages
 * that page by their own parameter (?product-page=N on catalog and term archives, ?lc_pg=N on
 * blog pages) keep it in the canonical, the same way Seo\Canonical does without Yoast.
 */

namespace LoveCosmetics\Widgets\Seo;

defined( 'ABSPATH' ) || exit;

final class Yoast_Canonical {

	public static function register_hooks(): void {
		add_filter( 'wpseo_canonical', array( self::class, 'filter' ), 20 );
	}

	/** @param string|false $canonical */
	public static function filter( $canonical ) {
		$archive = Canonical::archive_url();
		if ( '' !== $archive ) {
			return $archive;
		}
		$post = get_queried_object();
		if ( is_string( $canonical ) && '' !== $canonical && $post instanceof \WP_Post && is_singular() ) {
			return Canonical::paged_listing( $canonical, $post );
		}
		return $canonical;
	}
}
