<?php
/**
 * Brand profile data on top of the WooCommerce brand term: a short tagline
 * («Корея · центелла и барьер») shown on brand cards and in the brand page hero.
 * The long text is the brand's own WooCommerce description.
 */

namespace LoveCosmetics\Widgets\Brands;

defined( 'ABSPATH' ) || exit;

final class Brand_Profile {

	public const TAXONOMY    = 'product_brand';
	public const TAGLINE_KEY = 'lcw_tagline';
	public const MAX_LENGTH  = 80;

	public static function tagline( \WP_Term $term ): string {
		return self::TAXONOMY === $term->taxonomy ? (string) get_term_meta( $term->term_id, self::TAGLINE_KEY, true ) : '';
	}

	/** Plain one-line text, at most MAX_LENGTH characters. */
	public static function sanitize_tagline( string $raw ): string {
		return mb_substr( trim( sanitize_text_field( $raw ) ), 0, self::MAX_LENGTH );
	}

	public static function save_tagline( int $term_id, string $raw ): void {
		$value = self::sanitize_tagline( $raw );
		'' === $value ? delete_term_meta( $term_id, self::TAGLINE_KEY ) : update_term_meta( $term_id, self::TAGLINE_KEY, $value );
	}
}
