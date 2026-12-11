<?php
/**
 * "Where does this banner lead": a custom URL, a live WooCommerce object (product, category, brand)
 * or a link that puts a product in the cart.
 * Adds the controls to a repeater/widget and resolves them to an Elementor URL array,
 * so links follow the store when slugs change.
 */

namespace LoveCosmetics\Widgets\Components;

use Elementor\Controls_Manager;
use LoveCosmetics\Widgets\Cart\Buy_Link;
use LoveCosmetics\Widgets\Controls\Search_Select_Control;

defined( 'ABSPATH' ) || exit;

final class Link_Target {

	/** Link type → search_type of the picker (null = plain URL control). */
	private const TYPES = array(
		'url'           => null,
		'product'       => 'product',
		'add_to_cart'   => 'product',
		'product_cat'   => 'product_cat',
		'product_brand' => 'product_brand',
	);

	public static function type_options(): array {
		return array(
			'url'           => esc_html__( 'Ссылка (URL)', 'lovecosmetics-widgets' ),
			'product'       => esc_html__( 'Товар', 'lovecosmetics-widgets' ),
			'add_to_cart'   => esc_html__( 'Товар в корзину', 'lovecosmetics-widgets' ),
			'product_cat'   => esc_html__( 'Категория', 'lovecosmetics-widgets' ),
			'product_brand' => esc_html__( 'Бренд', 'lovecosmetics-widgets' ),
		);
	}

	/**
	 * Adds "{prefix}link_type", "{prefix}link" and "{prefix}link_{type}" controls.
	 *
	 * @param \Elementor\Controls_Stack|\Elementor\Repeater $stack
	 */
	public static function add_controls( $stack, string $prefix = '', array $condition = array(), string $label = '' ): void {
		$stack->add_control(
			$prefix . 'link_type',
			array(
				'label'     => $label ?: esc_html__( 'Куда ведёт', 'lovecosmetics-widgets' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'url',
				'options'   => self::type_options(),
				'condition' => $condition,
			)
		);
		$stack->add_control( $prefix . 'link', array( 'label' => esc_html__( 'URL', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'dynamic' => array( 'active' => true ), 'condition' => $condition + array( $prefix . 'link_type' => 'url' ) ) );
		foreach ( array_filter( self::TYPES ) as $type => $search ) {
			$stack->add_control(
				$prefix . 'link_' . $type,
				array(
					'label'       => self::type_options()[ $type ],
					'type'        => Search_Select_Control::TYPE,
					'search_type' => $search,
					'multiple'    => false,
					'label_block' => true,
					'condition'   => $condition + array( $prefix . 'link_type' => $type ),
				)
			);
		}
	}

	/** Elementor URL array ({url, is_external, nofollow, custom_attributes}) or empty url. */
	public static function resolve( array $settings, string $prefix = '' ): array {
		$type = $settings[ $prefix . 'link_type' ] ?? 'url';
		if ( 'url' === $type || ! isset( self::TYPES[ $type ] ) ) {
			$link = $settings[ $prefix . 'link' ] ?? array();
			return is_array( $link ) ? $link + array( 'url' => '' ) : array( 'url' => '' );
		}
		$id = Term_Query::ids( $settings[ $prefix . 'link_' . $type ] ?? '' )[0] ?? 0;
		return array( 'url' => $id ? self::object_url( $type, $id ) : '' );
	}

	private static function object_url( string $type, int $id ): string {
		$urls = array(
			'product'     => static fn( int $id ) => 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '',
			'add_to_cart' => array( Buy_Link::class, 'url' ),
		);
		return ( $urls[ $type ] ?? array( self::class, 'term_url' ) )( $id, $type );
	}

	private static function term_url( int $id, string $taxonomy ): string {
		$url = get_term_link( $id, $taxonomy );
		return is_wp_error( $url ) ? '' : $url;
	}
}
