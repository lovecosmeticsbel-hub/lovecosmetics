<?php
/**
 * Setting "404 page": the published page whose Elementor content is shown for missing URLs.
 * Off (0) until a page is chosen.
 */

namespace LoveCosmetics\Widgets\Not_Found;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'lcw_not_found';

	/** Id of the chosen page when it is published, else 0. */
	public static function page_id(): int {
		$id = self::sanitize( get_option( self::OPTION, 0 ) );
		return $id > 0 && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	public static function sanitize( $raw ): int {
		return is_scalar( $raw ) ? max( 0, (int) $raw ) : 0;
	}
}
