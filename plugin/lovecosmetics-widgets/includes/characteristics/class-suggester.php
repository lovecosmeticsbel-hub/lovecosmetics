<?php
/**
 * Offers characteristics for a product from its own texts. Only values that already exist in the
 * global attributes are offered; what is written in the text but has no value yet is reported apart.
 * Skin and hair types come only from an explicit phrase («Подходит для сухой кожи»), never from ingredients.
 */

namespace LoveCosmetics\Widgets\Characteristics;

use LoveCosmetics\Widgets\Product_Content\Section_Parser;

defined( 'ABSPATH' ) || exit;

final class Suggester {

	/** Ingredients are listed by amount: the first ones are what the product is made of. */
	private const LEADING = 12;

	/**
	 * @param array{title:string, description:string, composition:string, usage?:string} $texts
	 * @return array{items: array<int, array{taxonomy:string, label:string, id:int, name:string, reason:string, checked:bool}>, unknown:string[]}
	 */
	public static function suggest( array $texts ): array {
		$title       = Section_Parser::text( (string) ( $texts['title'] ?? '' ) );
		$description = self::sentences( (string) ( $texts['description'] ?? '' ) );
		$composition = Section_Parser::text( (string) ( $texts['composition'] ?? '' ) );
		$found       = array_merge(
			self::sizes( $title, $description ),
			self::ingredients( $title . '. ' . $description, $composition ),
			self::types( 'skin', $title . '. ' . $description, 'кож[иаеу]', Normalizer::SKIN ),
			self::types( 'hair', $title . '. ' . $description, 'волос', Normalizer::HAIR ),
			self::country( $description )
		);

		$items   = array();
		$unknown = array();
		foreach ( $found as [ $key, $value, $reason, $checked ] ) {
			$taxonomy = Registry::taxonomy( $key );
			$label    = Registry::all()[ $key ]['label'];
			$term     = $taxonomy ? Terms::find( $taxonomy, $value ) : null;
			if ( ! $term ) {
				if ( $checked ) {
					$unknown[] = $label . ': ' . $value;
				}
				continue;
			}
			$items[ $taxonomy . ':' . $term->term_id ] ??= array( 'taxonomy' => $taxonomy, 'label' => wc_attribute_label( $taxonomy ), 'id' => (int) $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), 'reason' => $reason, 'checked' => $checked );
		}
		return array( 'items' => array_values( $items ), 'unknown' => array_values( array_unique( $unknown ) ) );
	}

	/* ── Rules: each returns [characteristic, value, why, sure enough to be ticked] ── */

	/** One size in the title; several («30 мл + 50 мл», variations) are ambiguous and give nothing. */
	private static function sizes( string $title, string $description ): array {
		$out   = array();
		$units = array( 'volume' => 'мл|ml', 'weight' => 'гр?|g', 'quantity' => 'шт|штук|патчей|пэдов|пар' );
		foreach ( $units as $key => $unit ) {
			$pattern = '~(?<![\d.,])(\d+(?:[.,]\d+)?)\s*(?:' . $unit . ')(?![\p{L}\d])\.?~iu';
			$reason  = __( 'указано в названии', 'lovecosmetics-widgets' );
			preg_match_all( $pattern, $title, $m );
			if ( ! $m[1] && 'quantity' !== $key ) {
				$reason = __( 'указано в описании', 'lovecosmetics-widgets' );
				preg_match_all( '~(?:объем|объём|вес|volume)\s*[:：—–-]\s*(\d+(?:[.,]\d+)?)\s*(?:' . $unit . ')(?![\p{L}\d])~iu', $description, $m );
			}
			$values = array_unique( $m[1] );
			if ( 1 === count( $values ) && 1 === count( $m[1] ) && ! preg_match( '~\d\s*\+\s*\d|[x×х]\s*\d~iu', $title ) ) {
				$clean = Normalizer::normalize( $key, reset( $values ) )['values'];
				$out[] = array( $key, $clean[0], $reason, true );
			}
		}
		return $out;
	}

	private static function ingredients( string $text, string $composition ): array {
		$out   = array();
		$inci  = array_map( static fn( $v ) => self::inci_key( $v ), Normalizer::items( $composition ) );
		$plain = self::words( $text );
		foreach ( Normalizer::dictionary() as $value => $names ) {
			$at    = self::first_match( $inci, $names['inci'] );
			$named = false;
			foreach ( array_merge( array( $value ), $names['ru'] ) as $alias ) {
				// Short plain words («роза», «соя») are too common in prose: the description must name them as they are.
				$needle = self::words( $alias );
				if ( mb_strlen( trim( $needle ) ) >= 3 && str_contains( $plain, $needle ) ) {
					$named = true;
					break;
				}
			}
			foreach ( $named ? array() : $names['inci'] as $alias ) {
				$needle = self::words( rtrim( $alias, ' *' ) );
				if ( ! str_contains( $alias, '-*' ) && mb_strlen( trim( $needle ) ) >= 4 && str_contains( $plain, $needle ) ) {
					$named = true;
					break;
				}
			}
			if ( $named ) {
				$out[] = array( 'actives', $value, null === $at ? __( 'названо в описании', 'lovecosmetics-widgets' ) : __( 'названо в описании и есть в составе', 'lovecosmetics-widgets' ), true );
			} elseif ( null !== $at ) {
				/* translators: %s: ingredient as written in the composition. */
				$out[] = array( 'actives', $value, sprintf( __( 'в составе: %s', 'lovecosmetics-widgets' ), Normalizer::items( $composition )[ $at ] ), $at < self::LEADING );
			}
		}
		return $out;
	}

	/** «Подходит для сухой, нормальной и чувствительной кожи» — but not «не подходит для…». */
	private static function types( string $key, string $text, string $noun, array $types ): array {
		$out = array();
		foreach ( (array) preg_split( '~(?<=[.!?;])\s+~u', $text ) as $sentence ) {
			if ( preg_match( '~не (?:подходит|рекоменд|предназнач|использ|для)|кроме|исключ|противопоказ~iu', $sentence ) ) {
				continue;
			}
			preg_match_all( '~(?<!\p{L})для\s+((?:[\p{L}-]+(?:\s*,\s*|\s+)){0,12}?)' . $noun . '(?!\p{L})(?!\s+(?:головы|вокруг))~iu', $sentence, $m );
			foreach ( $m[1] as $phrase ) {
				$result = Normalizer::normalize( $key, $phrase );
				if ( $result['values'] && ! $result['unknown'] ) {
					foreach ( $result['values'] as $value ) {
						$out[] = array( $key, $value, __( 'указано в описании', 'lovecosmetics-widgets' ), true );
					}
				}
			}
		}
		return $out;
	}

	private static function country( string $text ): array {
		if ( ! preg_match( '~(?:страна(?:[ -]производител\p{L}+| производства)?|производство|сделано в)\s*[:：—–-]?\s*((?:южная |южной )?\p{L}+)~iu', $text, $m ) ) {
			return array();
		}
		$values = Normalizer::normalize( 'country', str_ireplace( array( 'южной корее', 'корее' ), 'Южная Корея', $m[1] ) )['values'];
		return $values ? array( array( 'country', $values[0], __( 'указано в описании', 'lovecosmetics-widgets' ), true ) ) : array();
	}

	/* ── Text ─────────────────────────────────────────────────────── */

	private static function sentences( string $html ): string {
		return Section_Parser::text( (string) preg_replace( '~</(?:p|li|h[1-6]|div|td)>|<br\s*/?>|\n~i', '. ', $html ) );
	}

	/** « ниацинамид пантенол » — for whole-word search. */
	private static function words( string $text ): string {
		return ' ' . trim( (string) preg_replace( '~[^\p{L}\p{N}+]+~u', ' ', Registry::key( $text ) ) ) . ' ';
	}

	private static function inci_key( string $item ): string {
		$item = (string) preg_replace( '~\((?:[\d.,\s]+(?:%|ppm|ppb|мг/кг)?)\)|[\d.,]+\s*(?:%|ppm|ppb)|\*+~iu', '', $item );
		$item = (string) preg_replace( '~^[^:]{2,40}:\s*~u', '', $item );
		return trim( (string) preg_replace( '~\s+~u', ' ', mb_strtolower( $item ) ), ' .' );
	}

	/** Position of the first ingredient that matches one of the names; * stands for anything. */
	private static function first_match( array $inci, array $names ): ?int {
		if ( ! $names ) {
			return null;
		}
		$pattern = '~^(?:' . implode( '|', array_map( static fn( $n ) => str_replace( array( '\ \*', '\*' ), array( '(?: .*)?', '.*' ), preg_quote( $n, '~' ) ), $names ) ) . ')$~u';
		$pattern = str_replace( ' \*', '(?: .*)?', $pattern );
		foreach ( $inci as $i => $item ) {
			if ( preg_match( $pattern, $item ) ) {
				return $i;
			}
		}
		return null;
	}
}
