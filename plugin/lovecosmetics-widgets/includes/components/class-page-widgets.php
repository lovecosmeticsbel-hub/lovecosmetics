<?php
/**
 * Which LC widgets an Elementor page uses (read from its saved Elementor data, no rendering).
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Page_Widgets {

	public static function has( int $post_id, string $widget ): bool {
		if ( $post_id <= 0 ) {
			return false;
		}
		$data = (string) get_post_meta( $post_id, '_elementor_data', true );
		return '' !== $data && str_contains( $data, '"widgetType":"' . $widget . '"' );
	}
}
