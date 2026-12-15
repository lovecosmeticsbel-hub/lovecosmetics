<?php
/**
 * Yoast's schema graph, adjusted to the store:
 * - BreadcrumbList stays the visible LC breadcrumbs' microdata (Components\Breadcrumbs, the
 *   same trail the visitor sees), so Yoast's own, differently built list is left out;
 * - an article's author is the byline of the article (Blog\Article_Meta) or the store itself,
 *   never the WordPress account that happened to publish it.
 */

namespace LoveCosmetics\Widgets\Seo;

use LoveCosmetics\Widgets\Blog\Article_Meta;

defined( 'ABSPATH' ) || exit;

final class Yoast_Schema {

	public static function register_hooks(): void {
		add_filter( 'wpseo_schema_needs_breadcrumb', '__return_false' );
		add_filter( 'wpseo_schema_needs_author', array( self::class, 'needs_author' ) );
		add_filter( 'wpseo_schema_webpage', array( self::class, 'webpage' ) );
		add_filter( 'wpseo_schema_article', array( self::class, 'article' ) );
	}

	/** The account page piece only on author archives (which the store keeps closed anyway). */
	public static function needs_author( $needed ): bool {
		return (bool) $needed && is_author();
	}

	public static function webpage( array $data ): array {
		unset( $data['breadcrumb'] );
		if ( ! is_author() ) {
			unset( $data['author'] );
		}
		return $data;
	}

	public static function article( array $data ): array {
		$post = get_queried_object();
		$name = $post instanceof \WP_Post ? Article_Meta::byline( $post->ID ) : '';
		$data['author'] = '' !== $name
			? array( '@type' => 'Person', 'name' => $name )
			: array( '@id' => trailingslashit( home_url() ) . '#organization' );
		return $data;
	}
}
