<?php
/**
 * Store emails in the LoveCosmetics look: wires the templates, the texts and the regular price
 * kept with each ordered item.
 */

namespace LoveCosmetics\Widgets\Emails;

defined( 'ABSPATH' ) || exit;

final class Emails {

	public static function register_hooks(): void {
		Current_Email::register_hooks();
		Templates::register_hooks();
		Texts::register_hooks();
		Regular_Price::register_hooks();
	}
}
