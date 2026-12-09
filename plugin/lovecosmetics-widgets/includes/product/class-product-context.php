<?php
/**
 * "Which product is this block about": the product page being viewed, or a product picked
 * in the widget (for hand-built pages and the editor).
 */

namespace LoveCosmetics\Widgets\Product;

use Elementor\Controls_Manager;
use LoveCosmetics\Widgets\Components\Term_Query;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

final class Product_Context {

	/** @param array $condition Elementor condition for both controls (e.g. only for some sources). */
	public static function add_controls( $stack, string $prefix = 'product_', array $condition = array() ): void {
		$stack->add_control(
			$prefix . 'source',
			array(
				'condition' => $condition,
				'label'   => esc_html__( 'Товар', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'   => esc_html__( 'Авто: товар открытой страницы', 'lovecosmetics-widgets' ),
					'manual' => esc_html__( 'Выбранный товар', 'lovecosmetics-widgets' ),
				),
			)
		);
		$stack->add_control(
			$prefix . 'id',
			array(
				'condition'   => $condition,
				'label'       => esc_html__( 'Выберите товар', 'lovecosmetics-widgets' ),
				'description' => esc_html__( 'Для «Авто» — какой показывать, если страница не товар (черновик, редактор).', 'lovecosmetics-widgets' ),
				'type'        => Search_Select_Control::TYPE,
				'search_type' => 'product',
				'multiple'    => false,
				'label_block' => true,
			)
		);
	}

	public static function resolve( array $s, string $prefix = 'product_' ): ?\WC_Product {
		$picked = Term_Query::ids( $s[ $prefix . 'id' ] ?? '' )[0] ?? 0;
		if ( 'auto' === ( $s[ $prefix . 'source' ] ?? 'auto' ) ) {
			$viewed = self::viewed();
			if ( $viewed ) {
				return $viewed;
			}
		}
		$product = $picked ? wc_get_product( $picked ) : null;
		return $product instanceof \WC_Product && 'publish' === $product->get_status() ? $product : null;
	}

	/** The product whose page is being viewed. */
	public static function viewed(): ?\WC_Product {
		if ( ! is_singular( 'product' ) ) {
			return null;
		}
		$product = wc_get_product( get_queried_object_id() );
		return $product instanceof \WC_Product ? $product : null;
	}
}
