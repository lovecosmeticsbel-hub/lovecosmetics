<?php
/**
 * Store emails: WooCommerce's button (emails/email-button.php, used by its account emails and
 * other plugins) as the LC pill button.
 *
 * @var string $url
 * @var string $label
 */

use LoveCosmetics\Widgets\Emails\Components;

defined( 'ABSPATH' ) || exit;

echo Components::button( (string) $label, (string) $url ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
