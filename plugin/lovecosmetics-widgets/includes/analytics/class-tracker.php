<?php
/**
 * Whether this request is tracked: a Measurement ID is set, it is a storefront request (not the
 * admin, the Elementor editor or the Customizer preview), the visitor is not staff (when staff is
 * excluded) and no other plugin already sends Google Analytics — two senders would double every event.
 */

namespace LoveCosmetics\Widgets\Analytics;

defined( 'ABSPATH' ) || exit;

final class Tracker {

	/** Plugins that put their own Google tag on the store (plugin file => name). */
	private const CONFLICTS = array(
		'woocommerce-google-analytics-integration/woocommerce-google-analytics-integration.php' => 'Google Analytics for WooCommerce',
		'google-site-kit/google-site-kit.php'                                                     => 'Site Kit by Google',
		'duracelltomi-google-tag-manager/duracelltomi-google-tag-manager-for-wordpress.php'      => 'GTM4WP',
		'google-analytics-for-wordpress/googleanalytics.php'                                      => 'MonsterInsights',
		'pixelyoursite/facebook-pixel-master.php'                                                 => 'PixelYourSite',
		'ga-google-analytics/ga-google-analytics.php'                                             => 'GA Google Analytics',
		'woo-gtm/woo-gtm.php'                                                                     => 'WooCommerce Google Tag Manager',
	);

	private static ?bool $active = null;

	public static function is_active(): bool {
		if ( null === self::$active ) {
			self::$active = self::decide();
		}
		return self::$active;
	}

	/** Names of active plugins that send Google Analytics themselves. */
	public static function conflicts(): array {
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		$found = array_intersect_key( self::CONFLICTS, array_flip( $active ) );
		return array_values( (array) apply_filters( 'lcw/analytics/conflicts', $found ) );
	}

	public static function is_staff(): bool {
		return is_user_logged_in() && ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_shop_orders' ) || current_user_can( 'edit_posts' ) );
	}

	/** Test seam: forget the cached decision. */
	public static function reset(): void {
		self::$active = null;
	}

	private static function decide(): bool {
		$settings = Settings::all();
		if ( '' === $settings['measurement_id'] || ( is_admin() && ! wp_doing_ajax() ) || is_customize_preview() || self::in_elementor() ) {
			return false;
		}
		if ( $settings['exclude_staff'] && self::is_staff() ) {
			return false;
		}
		return ! self::conflicts();
	}

	private static function in_elementor(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check.
		if ( isset( $_GET['elementor-preview'] ) ) {
			return true;
		}
		return class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode();
	}
}
