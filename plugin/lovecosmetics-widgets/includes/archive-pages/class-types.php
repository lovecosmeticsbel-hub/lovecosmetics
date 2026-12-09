<?php
/**
 * Kinds of pages that can show a chosen Elementor page instead of the theme's template:
 * product categories, brands, single products, blog categories and single blog posts.
 */

namespace LoveCosmetics\Widgets\Archive_Pages;

defined( 'ABSPATH' ) || exit;

final class Types {

	/** @return array<string,string> key => admin label. */
	public static function all(): array {
		return array(
			'product_cat'   => __( 'Категория товаров', 'lovecosmetics-widgets' ),
			'product_brand' => __( 'Бренд', 'lovecosmetics-widgets' ),
			'product'       => __( 'Товар', 'lovecosmetics-widgets' ),
			'category'      => __( 'Рубрика блога', 'lovecosmetics-widgets' ),
			'post'          => __( 'Статья блога', 'lovecosmetics-widgets' ),
		);
	}

	/** The kind of the current request, or ''. */
	public static function current(): string {
		foreach ( self::detectors() as $key => $is_current ) {
			if ( $is_current() ) {
				return $key;
			}
		}
		return '';
	}

	/** @return array<string,callable():bool> */
	private static function detectors(): array {
		return array(
			'product_cat'   => static fn() => taxonomy_exists( 'product_cat' ) && is_tax( 'product_cat' ),
			'product_brand' => static fn() => taxonomy_exists( 'product_brand' ) && is_tax( 'product_brand' ),
			'product'       => static fn() => is_singular( 'product' ),
			'category'      => static fn() => is_category(),
			'post'          => static fn() => is_singular( 'post' ),
		);
	}
}
