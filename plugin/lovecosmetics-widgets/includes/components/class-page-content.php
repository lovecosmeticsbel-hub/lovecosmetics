<?php
/**
 * Shows an Elementor page's content outside of that page (404, category and brand archives):
 * its HTML, plus its Elementor CSS and the styles of its widgets enqueued in <head>.
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Page_Content {

	public static function html( int $page ): string {
		return $page > 0 ? (string) \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $page ) : '';
	}

	public static function enqueue( int $page ): void {
		if ( $page <= 0 ) {
			return;
		}
		$elementor = \Elementor\Plugin::$instance;
		$elementor->frontend->enqueue_styles();
		( new \Elementor\Core\Files\CSS\Post( $page ) )->enqueue();
		foreach ( self::widget_types( $page ) as $type ) {
			$widget = $elementor->widgets_manager->get_widget_types( $type );
			if ( $widget ) {
				array_map( 'wp_enqueue_style', $widget->get_style_depends() );
			}
		}
	}

	/** @return string[] Widget types used on the page (from its saved Elementor data). */
	public static function widget_types( int $page ): array {
		$document = \Elementor\Plugin::$instance->documents->get( $page );
		$types    = array();
		$walk     = static function ( array $elements ) use ( &$walk, &$types ) {
			foreach ( $elements as $element ) {
				if ( ! empty( $element['widgetType'] ) ) {
					$types[ $element['widgetType'] ] = true;
				}
				$walk( (array) ( $element['elements'] ?? array() ) );
			}
		};
		$walk( $document ? (array) $document->get_elements_data() : array() );
		return array_keys( $types );
	}
}
