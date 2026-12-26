<?php
/**
 * How a global attribute (pa_*) is shown on the storefront: color/image swatches, text buttons
 * or a dropdown, plus an optional unit for its values («мл»). WooCommerce itself only knows
 * the "select" type, so this setting lives in our own option, keyed by attribute id.
 * Local (per-product) attributes are always shown as text.
 */

namespace LoveCosmetics\Widgets\Variations;

defined( 'ABSPATH' ) || exit;

final class Attribute_Display {

	public const OPTION = 'lcw_attribute_display';

	/** Resolved modes the view knows how to draw. */
	public const SWATCH = 'swatch';
	public const BUTTON = 'button';
	public const SELECT = 'select';

	/** Setting value => admin label. */
	public static function choices(): array {
		return array(
			'auto'   => __( 'Автоматически', 'lovecosmetics-widgets' ),
			'color'  => __( 'Цвет (кружки)', 'lovecosmetics-widgets' ),
			'image'  => __( 'Изображение (кружки с фото)', 'lovecosmetics-widgets' ),
			'button' => __( 'Кнопки с текстом', 'lovecosmetics-widgets' ),
			'select' => __( 'Выпадающий список', 'lovecosmetics-widgets' ),
		);
	}

	/** @return array{display:string,unit:string} */
	public static function get( int $attribute_id ): array {
		$all = (array) get_option( self::OPTION, array() );
		$row = (array) ( $all[ $attribute_id ] ?? array() );
		return array(
			'display' => isset( self::choices()[ $row['display'] ?? '' ] ) ? (string) $row['display'] : 'auto',
			'unit'    => (string) ( $row['unit'] ?? '' ),
		);
	}

	public static function for_taxonomy( string $taxonomy ): array {
		$id = '' !== $taxonomy ? (int) wc_attribute_taxonomy_id_by_name( $taxonomy ) : 0;
		return $id ? self::get( $id ) : array( 'display' => 'auto', 'unit' => '' );
	}

	public static function save( int $attribute_id, string $display, string $unit ): void {
		$all  = (array) get_option( self::OPTION, array() );
		$unit = mb_substr( trim( sanitize_text_field( $unit ) ), 0, 12 );
		if ( ! isset( self::choices()[ $display ] ) || ( 'auto' === $display && '' === $unit ) ) {
			unset( $all[ $attribute_id ] );
		} else {
			$all[ $attribute_id ] = array( 'display' => $display, 'unit' => $unit );
		}
		update_option( self::OPTION, $all, false );
	}

	public static function delete( int $attribute_id ): void {
		$all = (array) get_option( self::OPTION, array() );
		unset( $all[ $attribute_id ] );
		update_option( self::OPTION, $all, false );
	}

	/** Value label with the attribute's unit: «30» → «30 мл» (unless it already ends with it). */
	public static function with_unit( string $label, string $unit ): string {
		if ( '' === $unit || str_ends_with( mb_strtolower( $label ), mb_strtolower( $unit ) ) ) {
			return $label;
		}
		return $label . ' ' . $unit;
	}

	/**
	 * Final mode for a group of values: color/image dots when the values have them, otherwise
	 * text chips (a card scrolls them in one row, the page wraps them). A dropdown only when the
	 * attribute is set to «Выпадающий список» in the admin.
	 *
	 * @param string   $setting    Stored setting (auto|color|image|button|select).
	 * @param string[] $labels     Value labels, units included.
	 * @param bool     $has_visual At least one value has a color or an image.
	 * @param string   $context    card|page.
	 */
	public static function resolve( string $setting, array $labels, bool $has_visual, string $context ): string {
		if ( self::SELECT === $setting ) {
			return self::SELECT;
		}
		// Colors are never guessed from names: without a color or image the value stays text.
		if ( $has_visual && in_array( $setting, array( 'auto', 'color', 'image' ), true ) ) {
			return self::SWATCH;
		}
		return self::BUTTON;
	}
}
