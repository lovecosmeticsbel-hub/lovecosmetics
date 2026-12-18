<?php
/**
 * Who waits for which product: one hidden meta row per address on the product (or variation)
 * itself, so the list goes away together with the product. An address is kept only until the
 * back-in-stock email is sent.
 */

namespace LoveCosmetics\Widgets\Stock_Alerts;

defined( 'ABSPATH' ) || exit;

final class Store {

	public const META = '_lcw_stock_alert';

	public static function register_hooks(): void {
		add_filter( 'woocommerce_duplicate_product_exclude_meta', array( self::class, 'exclude_from_copy' ) );
	}

	/** A copied product must not take the subscribers with it. */
	public static function exclude_from_copy( $keys ): array {
		return array_merge( (array) $keys, array( self::META ) );
	}

	/** True when the address is on the list afterwards (also when it already was). */
	public static function add( int $product_id, string $email ): bool {
		return self::has( $product_id, $email ) || (bool) add_post_meta( $product_id, self::META, $email );
	}

	public static function has( int $product_id, string $email ): bool {
		return in_array( $email, self::emails( $product_id ), true );
	}

	/** @return string[] */
	public static function emails( int $product_id ): array {
		return array_values( array_map( 'strval', (array) get_post_meta( $product_id, self::META, false ) ) );
	}

	/** True only for the caller that really removed the row: two parallel runs cannot both take one address. */
	public static function take( int $product_id, string $email ): bool {
		return delete_post_meta( $product_id, self::META, $email );
	}

	/** @return int[] Products and variations somebody waits for. */
	public static function product_ids(): array {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s", self::META ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/** @return int[] What this address waits for. */
	public static function product_ids_of( string $email ): array {
		if ( '' === $email ) {
			return array();
		}
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s", self::META, $email ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery
	}
}
