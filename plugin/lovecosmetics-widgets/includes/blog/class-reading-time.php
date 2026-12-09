<?php
/**
 * Reading time of a post («6 мин»): words in its text at 180 words a minute.
 */

namespace LoveCosmetics\Widgets\Blog;

defined( 'ABSPATH' ) || exit;

final class Reading_Time {

	private const WPM = 180;

	public static function minutes( \WP_Post $post ): int {
		$words = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ), -1, PREG_SPLIT_NO_EMPTY ) );
		return max( 1, (int) ceil( $words / self::WPM ) );
	}
}
