<?php
/**
 * Settings of an LC widget as saved in Elementor (the first published page or template that has
 * it). Lets the emails reuse what the shop already filled in once — contacts and social links —
 * instead of a second copy in another settings screen.
 */

namespace LoveCosmetics\Widgets\Emails;

defined( 'ABSPATH' ) || exit;

final class Widget_Settings {

	/** @var array<string, array> */
	private static array $found = array();

	public static function first( string $widget_type ): array {
		if ( ! isset( self::$found[ $widget_type ] ) ) {
			self::$found[ $widget_type ] = self::lookup( $widget_type );
		}
		return self::$found[ $widget_type ];
	}

	private static function lookup( string $widget_type ): array {
		global $wpdb;
		$like = '%' . $wpdb->esc_like( '"widgetType":"' . $widget_type . '"' ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one lookup per email send, memoized for the request.
		$data = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
				WHERE m.meta_key = '_elementor_data' AND m.meta_value LIKE %s AND p.post_status = 'publish'
				ORDER BY p.post_type = 'page' DESC, p.ID ASC LIMIT 1",
				$like
			)
		);
		$elements = is_string( $data ) ? json_decode( $data, true ) : null;
		return is_array( $elements ) ? self::find( $elements, $widget_type ) : array();
	}

	private static function find( array $elements, string $widget_type ): array {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( ( $element['widgetType'] ?? '' ) === $widget_type ) {
				return (array) ( $element['settings'] ?? array() );
			}
			$inner = self::find( (array) ( $element['elements'] ?? array() ), $widget_type );
			if ( $inner ) {
				return $inner;
			}
		}
		return array();
	}
}
