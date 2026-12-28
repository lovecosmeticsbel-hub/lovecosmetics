<?php
/**
 * «Состав» and «Способ применения» as columns of WooCommerce's product export and import, so the
 * texts travel with the product without «Экспортировать все метаданные».
 * An empty cell on import changes nothing. A copy of a product does not take the migration's service data.
 */

namespace LoveCosmetics\Widgets\Product_Editor;

use LoveCosmetics\Widgets\Characteristics\Attribute_Migration;
use LoveCosmetics\Widgets\Product_Content\Product_Fields;
use LoveCosmetics\Widgets\Product_Content\Review;
use LoveCosmetics\Widgets\Product_Content\Section_Migration;

defined( 'ABSPATH' ) || exit;

final class Csv_Columns {

	private const PREFIX = 'lcw_';

	public static function register_hooks(): void {
		foreach ( array( 'woocommerce_product_export_column_names', 'woocommerce_product_export_product_default_columns', 'woocommerce_csv_product_import_mapping_options' ) as $hook ) {
			add_filter( $hook, array( self::class, 'columns' ) );
		}
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( self::class, 'default_mapping' ) );
		foreach ( array_keys( Product_Fields::META ) as $field ) {
			add_filter( 'woocommerce_product_export_product_column_' . self::PREFIX . $field, static fn( $value, $product ) => (string) Product_Fields::get( $product->get_id(), $field ), 10, 2 );
		}
		add_filter( 'woocommerce_product_export_skip_meta_keys', array( self::class, 'service_keys' ) );
		add_filter( 'woocommerce_product_importer_formatting_callbacks', array( self::class, 'keep_html' ), 10, 2 );
		add_action( 'woocommerce_product_import_inserted_product_object', array( self::class, 'import' ), 10, 2 );
		add_filter( 'woocommerce_duplicate_product_exclude_meta', array( self::class, 'not_copied' ) );
	}

	public static function columns( array $columns ): array {
		return $columns + array(
			self::PREFIX . Product_Fields::COMPOSITION => __( 'Состав', 'lovecosmetics-widgets' ),
			self::PREFIX . Product_Fields::USAGE       => __( 'Способ применения', 'lovecosmetics-widgets' ),
		);
	}

	public static function default_mapping( array $columns ): array {
		return $columns + array_flip( self::columns( array() ) );
	}

	/** Unknown columns are stripped of tags by WooCommerce; ours are read like the description and cleaned on save. */
	public static function keep_html( array $callbacks, $importer ): array {
		foreach ( $importer->get_mapped_keys() as $index => $key ) {
			if ( in_array( $key, array_keys( self::columns( array() ) ), true ) ) {
				$callbacks[ $index ] = array( $importer, 'parse_description_field' );
			}
		}
		return $callbacks;
	}

	public static function import( \WC_Product $product, array $data ): void {
		foreach ( array_keys( Product_Fields::META ) as $field ) {
			$value = $data[ self::PREFIX . $field ] ?? '';
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				Product_Fields::save( $product->get_id(), $field, $value );
			}
		}
	}

	public static function not_copied( array $keys ): array {
		return array_merge( $keys, array( Section_Migration::BACKUP, Attribute_Migration::BACKUP, Review::META, Review::CHECKED ) );
	}

	/** Own columns and service data are not repeated as «Meta: …». */
	public static function service_keys( array $keys ): array {
		return self::not_copied( array_merge( $keys, array_values( Product_Fields::META ) ) );
	}
}
