<?php
/**
 * Where a site part is shown: on when a published template is chosen; skipped on pages that
 * already contain the part's widget, on Elementor Canvas pages (blank by design) and on the
 * template itself.
 */

namespace LoveCosmetics\Widgets\Site_Parts;

use LoveCosmetics\Widgets\Components\Page_Widgets;

defined( 'ABSPATH' ) || exit;

final class Visibility {

	/** A published template is chosen. */
	public static function enabled( Part $part ): bool {
		$template = Settings::get( $part )['template'];
		return $template > 0 && 'publish' === get_post_status( $template );
	}

	/** Is the part printed on this post (0 = archive, search, shop views without a post)? */
	public static function applies( Part $part, int $post_id ): bool {
		if ( ! self::enabled( $part ) || Settings::get( $part )['template'] === $post_id ) {
			return false;
		}
		if ( $post_id > 0 && ( 'elementor_canvas' === get_page_template_slug( $post_id ) || Page_Widgets::has( $post_id, $part->widget ) ) ) {
			return false;
		}
		return true;
	}

	/** A regular front-end page view (not admin, AJAX, feeds or embeds). */
	public static function front(): bool {
		return ! is_admin() && ! wp_doing_ajax() && ! is_feed() && ! is_embed();
	}

	/** The current front-end request shows the part. */
	public static function current( Part $part ): bool {
		if ( ! self::front() ) {
			return false;
		}
		$post_id = is_singular() ? (int) get_queried_object_id() : 0;
		return self::applies( $part, $post_id );
	}
}
