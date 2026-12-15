<?php
/**
 * Store emails: the stylesheet WooCommerce inlines into every email (emails/email-styles.php).
 * Rules are built from the design tokens in Emails\Styles; other plugins can still add theirs
 * with the woocommerce_email_styles filter.
 */

use LoveCosmetics\Widgets\Emails\Styles;

defined( 'ABSPATH' ) || exit;

echo Styles::css(); // phpcs:ignore WordPress.Security.EscapeOutput -- CSS built from sanitized tokens.
