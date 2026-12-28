<?php
/**
 * «Требует ручной проверки»: what the migrations could not decide about a product, kept in post meta
 * so the product list can filter by it. Recounted when the product is saved and by WP-CLI; a person
 * can mark the product as checked, then the same reasons do not come back.
 */

namespace LoveCosmetics\Widgets\Product_Content;

use LoveCosmetics\Widgets\Characteristics\Attribute_Migration;

defined( 'ABSPATH' ) || exit;

final class Review {

	public const META    = '_lcw_review';
	public const CHECKED = '_lcw_review_checked';

	/** @return string[] */
	public static function get( int $product_id ): array {
		return array_filter( (array) get_post_meta( $product_id, self::META, true ) );
	}

	/** Recounts and stores. @return string[] Reasons that still need a person. */
	public static function refresh( int $product_id ): array {
		$reasons = self::reasons( $product_id );
		if ( $reasons && self::hash( $reasons ) === get_post_meta( $product_id, self::CHECKED, true ) ) {
			$reasons = array();
		}
		if ( $reasons ) {
			update_post_meta( $product_id, self::META, wp_slash( $reasons ) );
		} else {
			delete_post_meta( $product_id, self::META );
		}
		return $reasons;
	}

	public static function mark_checked( int $product_id ): void {
		update_post_meta( $product_id, self::CHECKED, self::hash( self::reasons( $product_id ) ) );
		delete_post_meta( $product_id, self::META );
	}

	/** @return string[] */
	private static function reasons( int $product_id ): array {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array();
		}
		$out  = array();
		$plan = Section_Migration::plan( $product_id );
		if ( Section_Migration::MANUAL === $plan['status'] ) {
			$out[] = __( 'Тексты', 'lovecosmetics-widgets' ) . ': ' . implode( '; ', $plan['reasons'] );
		}
		foreach ( Attribute_Migration::plan( $product ) as $row ) {
			// An attribute the store has no global one for («Габариты») is fine as text.
			if ( Attribute_Migration::KEEP === $row['action'] && ( $row['key'] || $row['manufacturer'] ) ) {
				$out[] = $row['name'] . ': ' . $row['text'] . ' — ' . $row['reason'];
			}
		}
		return $out;
	}

	private static function hash( array $reasons ): string {
		return md5( implode( "\n", $reasons ) );
	}
}
