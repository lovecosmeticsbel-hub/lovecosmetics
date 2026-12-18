<?php
/**
 * The single reusable product card. Every product listing (collections, catalog,
 * related products) renders through this class, so the card looks the same everywhere.
 *
 * Markup lives in templates/product-card.php; a theme can override it by copying it to
 * <theme>/lovecosmetics-widgets/product-card.php.
 */

namespace LoveCosmetics\Widgets\Components;

use LoveCosmetics\Widgets\Stock_Alerts\Stock_Alerts;

defined( 'ABSPATH' ) || exit;

final class Product_Card {

	public const SHOW_DEFAULTS = array(
		'image'         => true,
		'hover_image'   => true,
		'title'         => true,
		'brand'         => true,
		'category'      => true,
		'subtitle'      => true,
		'price'         => true,
		'regular_price' => true,
		'save'          => true,
		'discount'      => true,
		'badges'        => true,
		'rating'        => true,
		'stock'         => false,
		'chips'         => true,
		'add_to_cart'   => true,
		'wishlist'      => true,
		'quick_view'    => false,
	);

	public static function label_defaults(): array {
		return array(
			'new'      => __( 'Новинка', 'lovecosmetics-widgets' ),
			'featured' => __( 'Хит', 'lovecosmetics-widgets' ),
			'oos'      => __( 'Нет в наличии', 'lovecosmetics-widgets' ),
			'from'     => __( 'от', 'lovecosmetics-widgets' ),
			'quick'    => __( 'Быстрый просмотр', 'lovecosmetics-widgets' ),
		);
	}

	/**
	 * @param array $show   Feature toggles, see SHOW_DEFAULTS.
	 * @param array $opts   Card_Data options plus 'heading_tag', 'labels' and 'list_name' (the list the card is shown in, for analytics).
	 */
	public static function render( \WC_Product $product, array $show = array(), array $opts = array() ): string {
		$card   = Card_Data::from_product( $product, $opts );
		$show   = array_merge( self::SHOW_DEFAULTS, $show );
		$labels = array_merge( self::label_defaults(), array_filter( (array) ( $opts['labels'] ?? array() ) ) );
		$tag    = (string) ( $opts['heading_tag'] ?? 'h3' );
		$tag    = in_array( $tag, array( 'h2', 'h3', 'h4', 'p' ), true ) ? $tag : 'h3';

		$extras = array(
			'wishlist'   => $show['wishlist'] ? (string) apply_filters( 'lcw/card/wishlist_html', '', $product ) : '',
			'quick_view' => $show['quick_view'] ? (string) apply_filters( 'lcw/card/quick_view_html', '', $product, $labels['quick'] ) : '',
			// Extra attributes of the card element (leading space, escaped by the integration), e.g. analytics data.
			'attrs'      => (string) apply_filters( 'lcw/card/item_attr', '', $product, (string) ( $opts['list_name'] ?? '' ) ),
		);

		// For every card, not only sold-out ones: the next catalog page comes by AJAX and may have them.
		Stock_Alerts::enqueue();

		$template = locate_template( 'lovecosmetics-widgets/product-card.php' ) ?: LCW_DIR . 'templates/product-card.php';

		ob_start();
		include $template;
		return (string) ob_get_clean();
	}
}
