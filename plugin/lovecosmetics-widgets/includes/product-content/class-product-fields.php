<?php
/**
 * «Состав» and «Применение» of a product: post meta next to WooCommerce's own description.
 *
 * Three states: no meta — never filled, the site still reads the section from the description;
 * text — shown; empty string — cleared on purpose, nothing is shown and the old text does not come back.
 */

namespace LoveCosmetics\Widgets\Product_Content;

use LoveCosmetics\Widgets\Gift_Cards\Catalog;

defined( 'ABSPATH' ) || exit;

final class Product_Fields {

	public const COMPOSITION = Section_Labels::COMPOSITION;
	public const USAGE       = Section_Labels::USAGE;

	public const META = array(
		self::COMPOSITION => '_lcw_composition',
		self::USAGE       => '_lcw_usage',
	);

	/** HTML of the field; null when it was never filled. */
	public static function get( int $product_id, string $field ): ?string {
		return metadata_exists( 'post', $product_id, self::META[ $field ] )
			? (string) get_post_meta( $product_id, self::META[ $field ], true )
			: null;
	}

	/** An empty value is stored only over an existing one: saving an untouched form must not switch the old text off. */
	public static function save( int $product_id, string $field, string $html ): void {
		$html = trim( wp_kses_post( $html ) );
		if ( '' === Section_Parser::text( $html ) && ! str_contains( $html, '<img' ) ) {
			$html = '';
		}
		if ( '' === $html && null === self::get( $product_id, $field ) ) {
			return;
		}
		update_post_meta( $product_id, self::META[ $field ], wp_slash( $html ) );
	}

	/** Field that a tab with these description headings shows; null for any other tab. */
	public static function field_for( array $labels ): ?string {
		foreach ( $labels as $label ) {
			$label = str_replace( 'ё', 'е', mb_strtolower( trim( $label ) ) );
			foreach ( Section_Labels::patterns() as $type => $pattern ) {
				if ( isset( self::META[ $type ] ) && preg_match( '~^' . $pattern . '$~u', $label ) ) {
					return $type;
				}
			}
		}
		return null;
	}

	/** Gift certificates have no composition, usage or cosmetic characteristics. */
	public static function is_cosmetic( int $product_id ): bool {
		return ! has_term( Catalog::CATEGORY, 'product_cat', $product_id );
	}
}
