<?php
/**
 * Plugin Name:       LoveCosmetics Widgets
 * Description:       Библиотека виджетов Elementor и дизайн-система LoveCosmetics для WooCommerce. Работает с Elementor Free.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            LoveCosmetics
 * Text Domain:       lovecosmetics-widgets
 * Domain Path:       /languages
 * Requires Plugins:  elementor, woocommerce
 *
 * Elementor tested up to: 4.4.1
 * WC tested up to:        11.3.1
 */

defined( 'ABSPATH' ) || exit;

define( 'LCW_VERSION', '0.1.0' );
define( 'LCW_FILE', __FILE__ );
define( 'LCW_DIR', plugin_dir_path( __FILE__ ) );
define( 'LCW_URL', plugin_dir_url( __FILE__ ) );

require_once LCW_DIR . 'includes/class-autoloader.php';
\LoveCosmetics\Widgets\Autoloader::register();

add_action( 'plugins_loaded', array( \LoveCosmetics\Widgets\Plugin::class, 'instance' ) );

register_activation_hook( __FILE__, array( \LoveCosmetics\Widgets\Design_System\Kit_Sync::class, 'on_activation' ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
