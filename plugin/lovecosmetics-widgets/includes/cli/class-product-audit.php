<?php
/**
 * State of the catalogue in numbers, «До → После» of the migrations. Reads only.
 * «До» comes from the copies that the migrations keep in every changed product.
 */

namespace LoveCosmetics\Widgets\Cli;

use LoveCosmetics\Widgets\Characteristics\Attribute_Migration;
use LoveCosmetics\Widgets\Characteristics\Normalizer;
use LoveCosmetics\Widgets\Characteristics\Registry;
use LoveCosmetics\Widgets\Characteristics\Terms;
use LoveCosmetics\Widgets\Product_Content\Product_Fields;
use LoveCosmetics\Widgets\Product_Content\Review;
use LoveCosmetics\Widgets\Product_Content\Section_Migration;
use LoveCosmetics\Widgets\Product_Editor\Missing_Filter;

defined( 'ABSPATH' ) || exit;

final class Product_Audit {

	/** @return array{rows: array<int, array{0:string,1:string,2:string}>, problems: string[]} */
	public static function run( array $ids ): array {
		$n = array_fill_keys( array( 'gift', 'local', 'local_before', 'attr', 'moved', 'dropped', 'sections', 'composition', 'usage', 'review' ), 0 );
		$spellings = array();
		$problems  = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			$local   = array_filter( $product->get_attributes( 'edit' ), static fn( $a ) => ! $a->is_taxonomy() );
			$backup  = get_post_meta( $id, Attribute_Migration::BACKUP, true );
			$texts   = get_post_meta( $id, Section_Migration::BACKUP, true );
			$n['gift']         += Product_Fields::is_cosmetic( $id ) ? 0 : 1;
			$n['local']        += $local ? 1 : 0;
			$n['local_before'] += $local || is_array( $backup ) ? 1 : 0;
			$n['review']       += Review::get( $id ) ? 1 : 0;
			if ( is_array( $texts ) ) {
				++$n['sections'];
				$n['composition'] += isset( $texts['fields'][ Product_Fields::COMPOSITION ] ) ? 1 : 0;
				$n['usage']       += isset( $texts['fields'][ Product_Fields::USAGE ] ) ? 1 : 0;
			}
			if ( is_array( $backup ) ) {
				++$n['attr'];
				$left = array_map( static fn( $a ) => $a->get_name(), $local );
				foreach ( (array) $backup['attributes'] as $row ) {
					if ( ! empty( $row['is_taxonomy'] ) || in_array( $row['name'], $left, true ) ) {
						continue;
					}
					++$n[ Registry::is_manufacturer( $row['name'] ) ? 'dropped' : 'moved' ];
					self::collect( $spellings, $row );
				}
			}
			$problems = array_merge( $problems, self::variation_problems( $product ) );
		}
		$changed = 0;
		$merged  = 0;
		foreach ( $spellings as $values ) {
			foreach ( $values as $value => $texts ) {
				$changed += count( array_filter( array_keys( $texts ), static fn( $t ) => (string) $t !== (string) $value ) );
				$merged  += count( $texts ) - 1;
			}
		}
		$rows = array(
			array( 'Проверено товаров', '', (string) count( $ids ) ),
			array( 'Из них сертификаты (исключены из переноса)', '', (string) $n['gift'] ),
			array( 'Товары с текстовыми атрибутами', (string) $n['local_before'], (string) $n['local'] ),
			array( 'Товары, переведённые на глобальные атрибуты', '0', (string) $n['attr'] ),
			array( 'Атрибуты: из текста в глобальные', '', (string) $n['moved'] ),
			array( '«Производитель» = бренд, убрано', '', (string) $n['dropped'] ),
			array( 'Глобальные атрибуты', '', (string) count( wc_get_attribute_taxonomies() ) ),
			array( 'Написания, приведённые к единому виду', '', (string) $changed ),
			array( 'Устранено дублей значений', '', (string) $merged ),
			array( 'Товары с перенесёнными текстами', '0', (string) $n['sections'] ),
			array( 'Перенесено составов', '0', (string) $n['composition'] ),
			array( 'Перенесено способов применения', '0', (string) $n['usage'] ),
			array( 'Нужна ручная проверка', '', (string) $n['review'] ),
		);
		foreach ( Missing_Filter::choices() as $key => $label ) {
			if ( ! in_array( $key, array( 'local', 'review' ), true ) ) {
				$rows[] = array( $label, '', (string) self::count_missing( $key ) );
			}
		}
		return array( 'rows' => $rows, 'problems' => array_merge( $problems, self::duplicates() ) );
	}

	/** Same value written differently inside one global attribute. @return string[] */
	private static function duplicates(): array {
		$out = array();
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			$names = array();
			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$names[ Terms::key( $taxonomy, $term->name ) ][] = $term->name . ' (' . $term->count . ')';
			}
			foreach ( array_filter( $names, static fn( $list ) => count( $list ) > 1 ) as $list ) {
				$out[] = wc_attribute_label( $taxonomy ) . ': дубль значения — ' . implode( ', ', $list );
			}
		}
		return $out;
	}

	/** A variation whose value is not among the values of its product cannot be chosen on the site. @return string[] */
	private static function variation_problems( \WC_Product $product ): array {
		$out = array();
		if ( ! $product->is_type( 'variable' ) ) {
			return $out;
		}
		foreach ( $product->get_children() as $child ) {
			$variation = wc_get_product( $child );
			foreach ( $variation ? $variation->get_attributes() : array() as $name => $value ) {
				if ( '' !== $value && taxonomy_exists( $name ) && ! has_term( $value, $name, $product->get_id() ) ) {
					$out[] = "Товар {$product->get_id()}, вариация {$child}: значения «{$value}» ({$name}) нет у товара";
				}
			}
		}
		return $out;
	}

	private static function collect( array &$spellings, array $row ): void {
		$key = Registry::by_name( $row['name'] );
		if ( ! $key ) {
			return;
		}
		foreach ( Normalizer::items( str_replace( '|', ',', html_entity_decode( (string) $row['value'], ENT_QUOTES, 'UTF-8' ) ) ) as $item ) {
			$values = Normalizer::normalize( $key, $item )['values'];
			if ( 1 === count( $values ) ) {
				$spellings[ $key ][ $values[0] ][ $item ] = true;
			}
		}
	}

	private static function count_missing( string $what ): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND " . Missing_Filter::sql( $what ) ); // phpcs:ignore WordPress.DB -- conditions are built in Missing_Filter.
	}
}
