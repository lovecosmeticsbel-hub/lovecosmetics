<?php
/**
 * Европочта: delivery to an office with the office picked at checkout, parcels created from the
 * order. Wires settings, the checkout picker, the office list endpoint and the order box; the
 * shipping method itself is registered with the other LC methods (Plugin).
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Evropochta {

	public static function register_hooks(): void {
		Settings::register_hooks();
		Stores_Controller::register_hooks();
		Store_Picker::register_hooks();
		Store_Choice::register_hooks();
		Order_Box::register_hooks();
		Telegram_Variable::register_hooks();
		add_action( 'update_option_lcw_ep_url', array( Stores::class, 'flush' ) );
		add_action( 'update_option_lcw_ep_token', array( Stores::class, 'flush' ) );
	}
}
