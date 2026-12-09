<?php
/**
 * 404 view: the chosen page's Elementor content between the theme's header and footer.
 * Loaded by Not_Found\Not_Found::template(); the status stays 404.
 */

use LoveCosmetics\Widgets\Not_Found\Not_Found;

defined( 'ABSPATH' ) || exit;

get_header();
echo '<main id="content" class="lc-not-found-page">' . Not_Found::html() . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor output.
get_footer();
