<?php
/**
 * Reads the saved settings of a form widget from its Elementor page, so private values
 * (recipient address, mail subject) never travel through the browser.
 */

namespace LoveCosmetics\Widgets\Forms;

defined( 'ABSPATH' ) || exit;

final class Form_Settings {

	/** Settings of widget $widget_id of type $type on published post $post_id, or []. */
	public static function for_widget( int $post_id, string $widget_id, string $type ): array {
		if ( $post_id <= 0 || '' === $widget_id || 'publish' !== get_post_status( $post_id ) ) {
			return array();
		}
		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $document ) {
			return array();
		}
		$element = \Elementor\Utils::find_element_recursive( (array) $document->get_elements_data(), $widget_id );
		if ( ! is_array( $element ) || $type !== ( $element['widgetType'] ?? '' ) ) {
			return array();
		}
		// The widget instance adds control defaults for values never changed in the editor.
		$widget = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $element );
		return $widget ? (array) $widget->get_settings() : (array) ( $element['settings'] ?? array() );
	}
}
