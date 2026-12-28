<?php
/**
 * View model of one attribute's choice for Swatches_View: resolved mode (swatch/button/select),
 * input name, values with their label (unit included), color/image and state.
 * card(): one-attribute products in a product card, a radio's value is the variation id.
 * page(): the product page form, a radio's value is the attribute value (attribute_pa_x=slug).
 */

namespace LoveCosmetics\Widgets\Variations;

use LoveCosmetics\Widgets\Components\Card_Data;

defined( 'ABSPATH' ) || exit;

final class Swatch_Group {

	/** More text chips than this in a card become a dropdown whatever their width. */
	private const CARD_CHIPS = 4;
	/** Steps of the card width (px) at which swatches.css swaps dots or chips for the dropdown. */
	private const CARD_FIT_STEP = 20;
	private const CARD_FIT_MIN  = 100;
	private const CARD_FIT_MAX  = 280;

	/**
	 * @param array  $attribute  One entry of Variation_Options::attributes().
	 * @param array  $variations Variation_Options::variations().
	 * @param string $image_size Card image size, for variation photos.
	 */
	public static function card( \WC_Product $product, array $attribute, array $variations, ?\WC_Product_Variation $selected, string $image_size ): array {
		$setting  = Attribute_Display::for_taxonomy( $attribute['taxonomy'] );
		$options  = array();
		$variants = array();
		foreach ( self::decorate( $attribute, $setting['unit'] ) as $option ) {
			$variation = self::variation_for( $variations, $attribute['key'], $option['value'] );
			if ( ! $variation ) {
				continue;
			}
			$id                   = $variation->get_id();
			$option['value']      = (string) $id;
			$option['available']  = Variation_Options::is_buyable( $variation );
			$option['checked']    = $selected && $selected->get_id() === $id;
			$options[]            = $option;
			$variants[ (string) $id ] = self::variant( $variation, $option['label'], $image_size );
		}
		$size = Attribute_Display::is_size( $attribute['label'], $setting['unit'] );
		$mode = Attribute_Display::resolve( $setting['display'], self::has_visual( $options ), 'card', $size );
		$fit  = self::fit( $mode, $options );
		if ( 0 === $fit ) {
			$mode    = Attribute_Display::SELECT;
			$options = self::available_first( $options );
		}
		static $salt = null;
		$salt = $salt ?? strtolower( wp_generate_password( 4, false, false ) );

		return array(
			'context'  => 'card',
			'mode'     => $mode,
			'name'     => 'lcsw-' . $product->get_id() . '-' . $salt . wp_unique_id(),
			'key'      => $attribute['key'],
			'label'    => $attribute['label'],
			'options'  => $options,
			'current'  => self::current_label( $options ),
			'fit'      => $fit,
			// The unit stands next to the value («30 мл»), so «Объем (мл)» is shortened to «Объем».
			'name_short' => '' !== $setting['unit'] ? trim( str_replace( '(' . $setting['unit'] . ')', '', $attribute['label'] ) ) : $attribute['label'],
			'variants' => $variants,
		);
	}

	/**
	 * @param array $attribute One entry of Variation_Options::attributes().
	 * @param array $views     Buy_Data variations (attrs, buyable).
	 * @param array $chosen    attribute key => value chosen at load.
	 */
	public static function page( array $attribute, array $views, array $chosen ): array {
		$setting = Attribute_Display::for_taxonomy( $attribute['taxonomy'] );
		$current = (string) ( $chosen[ $attribute['key'] ] ?? '' );
		$options = array();
		foreach ( self::decorate( $attribute, $setting['unit'] ) as $option ) {
			$option['checked']   = $option['value'] === $current;
			$option['available'] = self::value_buyable( $views, $attribute['key'], $option['value'] );
			$options[]           = $option;
		}
		return array(
			'context' => 'page',
			'mode'    => Attribute_Display::resolve( $setting['display'], self::has_visual( $options ), 'page' ),
			'name'    => $attribute['key'],
			'key'     => $attribute['key'],
			'label'   => $attribute['label'],
			'options' => $options,
			'current' => self::current_label( $options ),
		);
	}

	/** Adds unit, color and image to the attribute's values. */
	private static function decorate( array $attribute, string $unit ): array {
		Term_Swatch::prime( array_column( $attribute['options'], 'term_id' ) );
		$out = array();
		foreach ( $attribute['options'] as $option ) {
			$term  = (int) $option['term_id'];
			$out[] = array(
				'value'     => (string) $option['value'],
				'label'     => Attribute_Display::with_unit( (string) $option['label'], $unit ),
				'color'     => $term ? Term_Swatch::color( $term ) : '',
				'color_2'   => $term ? Term_Swatch::color_2( $term ) : '',
				'image'     => $term ? Term_Swatch::image_url( $term ) : '',
				'available' => true,
				'checked'   => false,
			);
		}
		return $out;
	}

	private static function has_visual( array $options ): bool {
		return (bool) array_filter( $options, static fn( $o ) => '' !== $o['color'] || '' !== $o['image'] );
	}

	/**
	 * Card width (px, rounded up to a CARD_FIT_STEP) that the row of dots or chips needs;
	 * a narrower card shows the dropdown instead. 0 — no card is wide enough, dropdown only.
	 * Estimated from the sizes in swatches.css, so nothing is measured in the browser.
	 */
	private static function fit( string $mode, array $options ): int {
		$count = count( $options );
		if ( Attribute_Display::SWATCH === $mode ) {
			$width = $count * 22 + ( $count - 1 ) * 10;
		} elseif ( Attribute_Display::BUTTON === $mode && $count <= self::CARD_CHIPS ) {
			$width = ( $count - 1 ) * 6;
			foreach ( $options as $option ) {
				$width += 22 + (int) ceil( 7.6 * mb_strlen( $option['label'] ) );
			}
		} else {
			return 0;
		}
		$fit = max( self::CARD_FIT_MIN, (int) ceil( $width / self::CARD_FIT_STEP ) * self::CARD_FIT_STEP );
		return $fit <= self::CARD_FIT_MAX ? $fit : 0;
	}

	private static function variation_for( array $variations, string $key, string $value ): ?\WC_Product_Variation {
		foreach ( $variations as $variation ) {
			if ( ( $variation['attrs'][ $key ] ?? null ) === $value ) {
				return $variation['product'];
			}
		}
		return null;
	}

	private static function value_buyable( array $views, string $key, string $value ): bool {
		foreach ( $views as $view ) {
			$own = (string) ( $view['attrs'][ $key ] ?? '' );
			if ( $view['buyable'] && ( '' === $own || $own === $value ) ) {
				return true;
			}
		}
		return false;
	}

	/** What card.js needs to show a variation: price (plain text), discount, stock, photo. */
	private static function variant( \WC_Product_Variation $variation, string $label, string $image_size ): array {
		$image = (int) $variation->get_image_id( 'edit' );
		$src   = $image ? wp_get_attachment_image_src( $image, $image_size ) : false;
		return array(
			'label'    => $label,
			'price'    => array_map( array( Card_Data::class, 'plain' ), Card_Data::price( $variation, false ) ),
			'discount' => Card_Data::discount( $variation ),
			'stock'    => wp_strip_all_tags( wc_get_stock_html( $variation ) ),
			'in_stock' => $variation->is_in_stock(),
			'buyable'  => Variation_Options::is_buyable( $variation ),
			'image'    => $src ? array( 'src' => $src[0], 'srcset' => (string) wp_get_attachment_image_srcset( $image, $image_size ) ) : null,
		);
	}

	/** Dropdown in a card: what can be bought comes first, sold-out values after it, each in its order. */
	private static function available_first( array $options ): array {
		return array_merge(
			array_values( array_filter( $options, static fn( $o ) => $o['available'] ) ),
			array_values( array_filter( $options, static fn( $o ) => ! $o['available'] ) )
		);
	}

	private static function current_label( array $options ): string {
		foreach ( $options as $option ) {
			if ( $option['checked'] ) {
				return $option['label'];
			}
		}
		return '';
	}
}
