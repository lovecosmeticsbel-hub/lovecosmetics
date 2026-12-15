<?php
/**
 * Swatch of an attribute value (a pa_* term): a HEX color, an optional second color for
 * two-tone items (a comb and its teeth) and/or an image from the media library, stored as term
 * meta. Colors are never guessed at render time: a value without stored color stays text.
 */

namespace LoveCosmetics\Widgets\Variations;

defined( 'ABSPATH' ) || exit;

final class Term_Swatch {

	public const COLOR   = 'lcw_swatch_color';
	public const COLOR_2 = 'lcw_swatch_color_2';
	public const IMAGE   = 'lcw_swatch_image';

	/** Loads the meta of many terms in one query before color()/image() are called per term. */
	public static function prime( array $term_ids ): void {
		$term_ids = array_filter( array_map( 'intval', $term_ids ) );
		if ( $term_ids ) {
			update_termmeta_cache( $term_ids );
		}
	}

	/** Sanitized #rrggbb / #rgb, or ''. */
	public static function color( int $term_id ): string {
		return (string) sanitize_hex_color( (string) get_term_meta( $term_id, self::COLOR, true ) );
	}

	/** Second color of a two-tone value, or ''. */
	public static function color_2( int $term_id ): string {
		return (string) sanitize_hex_color( (string) get_term_meta( $term_id, self::COLOR_2, true ) );
	}

	public static function image_id( int $term_id ): int {
		$id = (int) get_term_meta( $term_id, self::IMAGE, true );
		return $id && wp_attachment_is_image( $id ) ? $id : 0;
	}

	/** URL of the swatch image at a small size, or ''. */
	public static function image_url( int $term_id, string $size = 'thumbnail' ): string {
		$id = self::image_id( $term_id );
		return $id ? (string) wp_get_attachment_image_url( $id, $size ) : '';
	}

	/** Saves a color; '' or an invalid value removes it. Returns whether a color is stored. */
	public static function save_color( int $term_id, string $value ): bool {
		return self::save_hex( $term_id, self::COLOR, $value );
	}

	/** Saves the second color; '' or an invalid value removes it. */
	public static function save_color_2( int $term_id, string $value ): bool {
		return self::save_hex( $term_id, self::COLOR_2, $value );
	}

	private static function save_hex( int $term_id, string $key, string $value ): bool {
		$hex = sanitize_hex_color( trim( $value ) );
		if ( ! $hex ) {
			delete_term_meta( $term_id, $key );
			return false;
		}
		update_term_meta( $term_id, $key, strtolower( $hex ) );
		return true;
	}

	/** Saves an image attachment id; 0 or a non-image removes it. Returns whether an image is stored. */
	public static function save_image( int $term_id, int $attachment_id ): bool {
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			delete_term_meta( $term_id, self::IMAGE );
			return false;
		}
		update_term_meta( $term_id, self::IMAGE, $attachment_id );
		return true;
	}
}
