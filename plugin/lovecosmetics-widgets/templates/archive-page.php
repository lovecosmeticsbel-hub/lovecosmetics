<?php
/**
 * Category, brand, product, blog category or blog post: the chosen page's Elementor content between the theme's header
 * and footer. Loaded by Archive_Pages\Router::template().
 */

use LoveCosmetics\Widgets\Archive_Pages\Product_Page;
use LoveCosmetics\Widgets\Archive_Pages\Router;

defined( 'ABSPATH' ) || exit;

get_header();
echo '<main id="content" class="lc-archive-main">' . Product_Page::before_content() . Router::html() . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor output.
get_footer();
