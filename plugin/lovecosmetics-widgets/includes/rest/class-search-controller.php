<?php
/**
 * REST endpoint for the editor search control: find products and terms by name.
 * GET /wp-json/lcw/v1/search?type=product&q=крем   → [{id, text}]
 * GET /wp-json/lcw/v1/search?type=product&ids=1,2  → labels for saved values
 */

namespace LoveCosmetics\Widgets\Rest;

defined( 'ABSPATH' ) || exit;

final class Search_Controller {

	public const NAMESPACE = 'lcw/v1';
	public const TYPES     = array( 'product', 'product_cat', 'product_brand', 'product_tag', 'pa_term', 'post', 'category' );

	/** Search types backed by posts (the rest are taxonomies). */
	private const POST_TYPES = array( 'product', 'post' );

	public static function register_hooks(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/search',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'search' ),
				'permission_callback' => static fn() => current_user_can( 'edit_posts' ),
				'args'                => array(
					'type' => array( 'required' => true, 'enum' => self::TYPES ),
					'q'    => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
					'ids'  => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				),
			)
		);
	}

	public static function search( \WP_REST_Request $request ): \WP_REST_Response {
		$type = $request['type'];
		$ids  = array_values( array_filter( array_map( 'absint', explode( ',', (string) $request['ids'] ) ) ) );
		$q    = (string) $request['q'];

		$items = in_array( $type, self::POST_TYPES, true ) ? self::posts( $type, $q, $ids ) : self::terms( $type, $q, $ids );
		return new \WP_REST_Response( $items );
	}

	private static function posts( string $type, string $q, array $ids ): array {
		$args = array(
			'post_type'      => $type,
			'post_status'    => array( 'publish', 'private', 'draft' ),
			'posts_per_page' => $ids ? count( $ids ) : 30,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);
		if ( $ids ) {
			$args['post__in'] = $ids;
			$args['orderby']  = 'post__in';
		} else {
			$args['s'] = $q;
		}
		$out = array();
		foreach ( ( new \WP_Query( $args ) )->posts as $id ) {
			// Private posts and drafts only for those who may read them (an author: not other people's drafts).
			if ( 'publish' !== get_post_status( $id ) && ! current_user_can( 'read_post', $id ) ) {
				continue;
			}
			if ( 'product' !== $type ) {
				$out[] = array( 'id' => $id, 'text' => get_the_title( $id ) );
				continue;
			}
			$product = wc_get_product( $id );
			if ( $product ) {
				$sku   = $product->get_sku();
				$out[] = array( 'id' => $id, 'text' => $product->get_name() . ( $sku ? " ($sku)" : '' ) );
			}
		}
		return $out;
	}

	private static function terms( string $type, string $q, array $ids ): array {
		$taxonomies = 'pa_term' === $type ? wc_get_attribute_taxonomy_names() : array( $type );
		if ( ! $taxonomies ) {
			return array();
		}
		$args = array( 'taxonomy' => $taxonomies, 'hide_empty' => false, 'number' => 50 );
		if ( $ids ) {
			$args['include'] = $ids;
			$args['orderby'] = 'include';
		} elseif ( '' !== $q ) {
			$args['search'] = $q;
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		return array_map(
			static function ( \WP_Term $term ) use ( $type ) {
				$prefix = '';
				if ( 'pa_term' === $type ) {
					$prefix = wc_attribute_label( $term->taxonomy ) . ': ';
				} elseif ( $term->parent ) {
					$prefix = implode( ' › ', array_reverse( array_map( static fn( $id ) => get_term( $id )->name, get_ancestors( $term->term_id, $term->taxonomy ) ) ) ) . ' › ';
				}
				return array( 'id' => $term->term_id, 'text' => $prefix . $term->name . ' (' . $term->count . ')' );
			},
			$terms
		);
	}
}
