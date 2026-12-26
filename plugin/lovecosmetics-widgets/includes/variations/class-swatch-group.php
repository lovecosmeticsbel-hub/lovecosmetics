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

	/** Dots rendered in a card; container queries hide the 5th and 4th on narrow cards. */
	public const CARD_DOTS = 5;
	/** The chosen dot is moved up to this position so it stays visible on the narrowest card. */
	private const CARD_ALWAYS_VISIBLE = 3;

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
		$mode = self::mode( $setting['display'], $options, 'card' );
		if ( Attribute_Display::SWATCH === $mode ) {
			$options = self::lift_checked( $options );
		} elseif ( Attribute_Display::BUTTON === $mode ) {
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
			'more_url' => $product->get_permalink(),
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
			'mode'    => self::mode( $setting['display'], $options, 'page' ),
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

	private static function mode( string $setting, array $options, string $context ): string {
		$visual = (bool) array_filter( $options, static fn( $o ) => '' !== $o['color'] || '' !== $o['image'] );
		return Attribute_Display::resolve( $setting, array_column( $options, 'label' ), $visual, $context );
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

	/** Moves the checked value up to CARD_ALWAYS_VISIBLE so a narrow card never hides it. */
	private static function lift_checked( array $options ): array {
		$index = array_search( true, array_column( $options, 'checked' ), true );
		if ( false === $index || $index < self::CARD_ALWAYS_VISIBLE ) {
			return $options;
		}
		$checked = array_splice( $options, (int) $index, 1 );
		array_splice( $options, self::CARD_ALWAYS_VISIBLE - 1, 0, $checked );
		return $options;
	}

	/** Card chips scroll in one row: what can be bought comes first, sold-out values after it, each in its order. */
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
