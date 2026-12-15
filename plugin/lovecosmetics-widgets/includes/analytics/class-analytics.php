<?php
/**
 * GA4 module wiring. The admin page is always there; storefront hooks only when a Measurement ID is
 * set (Tracker then decides per request).
 */

namespace LoveCosmetics\Widgets\Analytics;

defined( 'ABSPATH' ) || exit;

final class Analytics {

	public static function register_hooks(): void {
		Settings_Page::register_hooks();
		if ( '' === Settings::measurement_id() ) {
			return;
		}
		Tag::register_hooks();
		Event_Queue::register_hooks();
		add_action( 'lcw/catalog/search', array( Page_Events::class, 'catalog_searched' ), 10, 2 );
	}
}
