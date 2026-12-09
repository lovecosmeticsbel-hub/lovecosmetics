<?php
/**
 * Wishlist storage for signed-in customers (user meta). Guests keep their list in the
 * browser (localStorage); both sides store only ids of published products.
 */

namespace LoveCosmetics\Widgets\Wishlist;

defined( 'ABSPATH' ) || exit;

final class Store {

	public const META = '_lcw_wishlist';
	public const MAX  = 100;

	/**
	 * Keeps ids of published products only, unique, in the given order.
	 *
	 * @param mixed $ids Array or comma-separated string.
	 * @return int[]
	 */
	public static function sanitize_ids( $ids ): array {
		$ids = is_array( $ids ) ? $ids : explode( ',', (string) $ids );
		$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, self::MAX );
		if ( ! $ids ) {
			return array();
		}
		$valid = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'post__in'       => $ids,
				'posts_per_page' => count( $ids ),
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$valid = array_flip( array_map( 'intval', $valid ) );
		return array_values( array_filter( $ids, static fn( $id ) => isset( $valid[ $id ] ) ) );
	}

	/** @return int[] */
	public static function get( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return array();
		}
		return self::sanitize_ids( (array) get_user_meta( $user_id, self::META, true ) );
	}

	/** @return int[] The ids that were stored. */
	public static function save( int $user_id, $ids ): array {
		$ids = self::sanitize_ids( $ids );
		if ( $user_id > 0 ) {
			update_user_meta( $user_id, self::META, $ids );
		}
		return $ids;
	}
}
