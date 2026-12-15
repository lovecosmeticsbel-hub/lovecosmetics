<?php
/**
 * One-time store setup for variation swatches, run after a plugin update:
 * - «Цвет» and «Оттенок» are shown as color dots, «Объем (мл)» gets the unit «мл»;
 * - values of the color attributes get their starting colors from swatch-palette.php.
 * Only empty things are filled: a color or setting changed in the admin is never overwritten.
 * Bump VERSION to apply a palette update to values that are still empty.
 */

namespace LoveCosmetics\Widgets\Variations;

defined( 'ABSPATH' ) || exit;

final class Swatch_Seed {

	public const VERSION = '1';
	public const OPTION  = 'lcw_swatch_seed';

	/** Attribute name (without pa_) => display setting / unit applied when still default. */
	private const DISPLAY = array(
		'czvet'   => 'color',
		'ottenok' => 'color',
	);
	private const UNITS   = array(
		'obem' => 'мл',
	);

	public static function register_hooks(): void {
		// After WooCommerce has registered the attribute taxonomies (init, priority 5).
		add_action( 'init', array( self::class, 'maybe_run' ), 30 );
	}

	public static function maybe_run(): void {
		if ( self::VERSION === get_option( self::OPTION ) || ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
			return;
		}
		self::apply_settings();
		foreach ( self::palette() as $taxonomy => $colors ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				self::apply_palette( $taxonomy, $colors );
			}
		}
		update_option( self::OPTION, self::VERSION, true );
	}

	/** Display mode and unit for the known attributes, only where nothing is set yet. */
	public static function apply_settings(): void {
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$id      = (int) $attribute->attribute_id;
			$name    = (string) $attribute->attribute_name;
			$current = Attribute_Display::get( $id );
			$display = 'auto' === $current['display'] && isset( self::DISPLAY[ $name ] ) ? self::DISPLAY[ $name ] : $current['display'];
			$unit    = '' === $current['unit'] && isset( self::UNITS[ $name ] ) ? self::UNITS[ $name ] : $current['unit'];
			if ( $display !== $current['display'] || $unit !== $current['unit'] ) {
				Attribute_Display::save( $id, $display, $unit );
			}
		}
	}

	/**
	 * Writes palette colors into values of a taxonomy that have neither a color nor an image.
	 *
	 * @param array<string, string|string[]> $colors value name => HEX or [HEX, second HEX].
	 * @return int Number of values colored.
	 */
	public static function apply_palette( string $taxonomy, array $colors ): int {
		$by_name = array();
		foreach ( $colors as $name => $hex ) {
			$by_name[ self::normalize( (string) $name ) ] = (array) $hex;
		}
		$done  = 0;
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$hex = $by_name[ self::normalize( $term->name ) ] ?? null;
			if ( ! $hex || '' !== Term_Swatch::color( $term->term_id ) || Term_Swatch::image_id( $term->term_id ) ) {
				continue;
			}
			Term_Swatch::save_color( $term->term_id, $hex[0] );
			if ( isset( $hex[1] ) ) {
				Term_Swatch::save_color_2( $term->term_id, $hex[1] );
			}
			++$done;
		}
		return $done;
	}

	/** Name key that ignores case, ё/е, dash kinds, entities and extra spaces. */
	public static function normalize( string $name ): string {
		$name = html_entity_decode( $name, ENT_QUOTES, 'UTF-8' );
		$name = str_replace( array( 'ё', 'Ё', '−', '–', '—' ), array( 'е', 'е', '-', '-', '-' ), $name );
		return trim( (string) preg_replace( '~\s+~u', ' ', mb_strtolower( $name ) ) );
	}

	private static function palette(): array {
		return (array) require __DIR__ . '/swatch-palette.php';
	}
}
