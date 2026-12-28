<?php
/**
 * Turns text attributes of products into the store's global ones, by the approved table of values.
 * Attributes with a value the dictionaries do not know stay as they are and go to the manual report.
 * Existing global attributes and everything used for variations are not touched. Can be repeated and undone.
 */

namespace LoveCosmetics\Widgets\Characteristics;

use LoveCosmetics\Widgets\Product_Content\Product_Fields;

defined( 'ABSPATH' ) || exit;

final class Attribute_Migration {

	public const BACKUP = '_lcw_attributes_backup';

	public const MOVE = 'move'; // Text → values of a global attribute.
	public const DROP = 'drop'; // Repeats the brand or a value that is already there.
	public const KEEP = 'keep'; // Stays as text, see reason.

	/**
	 * What happens to each text attribute of a product.
	 *
	 * @return array<int, array{attribute:string, name:string, text:string, action:string, key:?string, values:string[], reason:string, manufacturer:bool}>
	 */
	public static function plan( \WC_Product $product ): array {
		if ( ! Product_Fields::is_cosmetic( $product->get_id() ) ) {
			return array();
		}
		$rows  = array();
		$taken = array();
		foreach ( $product->get_attributes( 'edit' ) as $attribute ) {
			if ( $attribute->is_taxonomy() ) {
				$taken[ $attribute->get_name() ] = array();
			}
		}
		foreach ( $product->get_attributes( 'edit' ) as $index => $attribute ) {
			if ( $attribute->is_taxonomy() ) {
				continue;
			}
			$text   = implode( ', ', $attribute->get_options() );
			$row    = array( 'attribute' => (string) $index, 'name' => $attribute->get_name(), 'text' => html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ), 'action' => self::KEEP, 'key' => null, 'values' => array(), 'reason' => '', 'manufacturer' => Registry::is_manufacturer( $attribute->get_name() ) );
			$rows[] = array_merge( $row, self::decide( $product, $attribute, $row['text'], $taken ) );
			$last   = end( $rows );
			if ( self::MOVE === $last['action'] ) {
				$slot           = self::slot( $last['key'] );
				$taken[ $slot ] = array_merge( $taken[ $slot ] ?? array(), $last['values'] );
			}
		}
		return $rows;
	}

	/** Runs the plan. @return int Number of attributes changed. */
	public static function apply( \WC_Product $product ): int {
		$plan = array_filter( self::plan( $product ), static fn( $row ) => self::KEEP !== $row['action'] );
		if ( ! $plan ) {
			return 0;
		}
		$id     = $product->get_id();
		$before = get_post_meta( $id, '_product_attributes', true );
		$old    = $product->get_attributes( 'edit' );
		$new    = array();
		$added  = array();
		$plan   = array_column( $plan, null, 'attribute' );
		foreach ( $old as $index => $attribute ) {
			$row = $plan[ $index ] ?? null;
			if ( ! $row ) {
				$new[ $index ] = $attribute;
				continue;
			}
			if ( self::DROP === $row['action'] ) {
				continue;
			}
			$taxonomy = Registry::taxonomy( $row['key'] );
			if ( ! $taxonomy ) {
				throw new \RuntimeException( 'Нет глобального атрибута «' . Registry::all()[ $row['key'] ]['label'] . '»: сначала создайте атрибуты' );
			}
			$ids = array_map( static fn( $v ) => Terms::find_or_create( $taxonomy, $v )->term_id, $row['values'] );
			if ( isset( $added[ $taxonomy ] ) ) {
				$ids = array_merge( $new[ $taxonomy ]->get_options(), $ids );
			}
			$ids               = array_values( array_unique( array_map( 'intval', $ids ) ) );
			$global            = new \WC_Product_Attribute();
			$global->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
			$global->set_name( $taxonomy );
			$global->set_options( $ids );
			$global->set_position( isset( $added[ $taxonomy ] ) ? $new[ $taxonomy ]->get_position() : $attribute->get_position() );
			$global->set_visible( $attribute->get_visible() );
			$global->set_variation( false );
			$new[ $taxonomy ]   = $global;
			$added[ $taxonomy ] = true;
		}
		// A product changed twice (new words in the dictionary) keeps the very first copy.
		$backup          = get_post_meta( $id, self::BACKUP, true );
		// Edited by hand since then: rollback must keep asking for --force.
		$edited          = is_array( $backup ) && self::hash( $id ) !== ( $backup['hash'] ?? '' );
		$backup          = is_array( $backup ) ? $backup : array( 'attributes' => $before, 'taxonomies' => array(), 'date' => current_time( 'mysql' ) );
		$backup['taxonomies'] = array_values( array_unique( array_merge( $backup['taxonomies'], array_keys( $added ) ) ) );
		update_post_meta( $id, self::BACKUP, wp_slash( $backup ) );
		self::save( $product, $new );
		$backup['hash'] = $edited ? '' : self::hash( $id );
		update_post_meta( $id, self::BACKUP, wp_slash( $backup ) );
		return count( $plan );
	}

	/** Puts the text attributes back. @return string '' on success, otherwise the reason. */
	public static function rollback( int $product_id, bool $force = false ): string {
		$backup = get_post_meta( $product_id, self::BACKUP, true );
		if ( ! is_array( $backup ) ) {
			return __( 'не переносился', 'lovecosmetics-widgets' );
		}
		if ( ! $force && self::hash( $product_id ) !== ( $backup['hash'] ?? '' ) ) {
			return __( 'атрибуты меняли после переноса', 'lovecosmetics-widgets' );
		}
		foreach ( $backup['taxonomies'] as $taxonomy ) {
			wp_set_object_terms( $product_id, array(), $taxonomy );
		}
		update_post_meta( $product_id, '_product_attributes', wp_slash( $backup['attributes'] ) );
		delete_post_meta( $product_id, self::BACKUP );
		wc_delete_product_transients( $product_id );
		clean_post_cache( $product_id );
		self::save( wc_get_product( $product_id ), null );
		return '';
	}

	private static function hash( int $product_id ): string {
		return md5( maybe_serialize( get_post_meta( $product_id, '_product_attributes', true ) ) );
	}

	/** Two characteristics may live in one attribute; before the attributes exist the key stands for it. */
	private static function slot( string $key ): string {
		return Registry::taxonomy( $key ) ?? $key;
	}

	private static function decide( \WC_Product $product, \WC_Product_Attribute $attribute, string $text, array $taken ): array {
		if ( $attribute->get_variation() ) {
			return array( 'reason' => __( 'используется для вариаций', 'lovecosmetics-widgets' ) );
		}
		if ( Registry::is_manufacturer( $attribute->get_name() ) ) {
			$brands = wp_get_post_terms( $product->get_id(), 'product_brand', array( 'fields' => 'names' ) );
			$same   = ! is_wp_error( $brands ) && in_array( Registry::brand_key( $text ), array_map( array( Registry::class, 'brand_key' ), $brands ), true );
			return $same
				? array( 'action' => self::DROP, 'reason' => __( 'совпадает с брендом', 'lovecosmetics-widgets' ) )
				/* translators: %s: brand names. */
				: array( 'reason' => sprintf( __( 'не совпадает с брендом (%s)', 'lovecosmetics-widgets' ), is_wp_error( $brands ) || ! $brands ? '—' : html_entity_decode( implode( ', ', $brands ), ENT_QUOTES, 'UTF-8' ) ) );
		}
		$key = Registry::by_name( $attribute->get_name() );
		if ( ! $key ) {
			return array( 'reason' => __( 'нет такого глобального атрибута', 'lovecosmetics-widgets' ) );
		}
		$result = Normalizer::normalize( $key, $text );
		if ( 'skin' === $key && $result['unknown'] ) {
			// Hair types written under «Тип кожи»: moved only when every word is a hair type.
			$hair = Normalizer::normalize( 'hair', $text );
			if ( $hair['values'] && ! $hair['unknown'] ) {
				$key    = 'hair';
				$result = $hair;
			}
		}
		if ( $result['unknown'] || ! $result['values'] ) {
			/* translators: %s: values. */
			return array( 'key' => $key, 'values' => $result['values'], 'reason' => sprintf( __( 'не распознано: %s', 'lovecosmetics-widgets' ), implode( '; ', $result['unknown'] ) ) );
		}
		$slot = self::slot( $key );
		if ( isset( $taken[ $slot ] ) ) {
			if ( ! array_diff( $result['values'], $taken[ $slot ] ) ) {
				return array( 'action' => self::DROP, 'key' => $key, 'values' => $result['values'], 'reason' => __( 'повтор', 'lovecosmetics-widgets' ) );
			}
			if ( 'function' !== $key ) {
				return array( 'key' => $key, 'values' => $result['values'], 'reason' => __( 'такой глобальный атрибут у товара уже есть', 'lovecosmetics-widgets' ) );
			}
		}
		return array( 'action' => self::MOVE, 'key' => $key, 'values' => $result['values'] );
	}

	/** Saved by WooCommerce, so its lookup tables stay right; the date of modification is put back. */
	private static function save( \WC_Product $product, ?array $attributes ): void {
		global $wpdb;
		$post = get_post( $product->get_id() );
		if ( null !== $attributes ) {
			$product->set_attributes( $attributes );
			$product->save();
		} else {
			do_action( 'woocommerce_update_product', $product->get_id(), $product );
		}
		$wpdb->update( $wpdb->posts, array( 'post_modified' => $post->post_modified, 'post_modified_gmt' => $post->post_modified_gmt ), array( 'ID' => $post->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( $post->ID );
	}
}
