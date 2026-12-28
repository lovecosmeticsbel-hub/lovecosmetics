<?php
/**
 * Free text of a characteristic → clean separate values: «Ниацинамид, экстракт центеллы азиатской»
 * → «Ниацинамид (Витамин B3)», «Центелла азиатская». Values the dictionaries do not know are
 * returned apart and never mixed in silently. Pure functions, no database.
 */

namespace LoveCosmetics\Widgets\Characteristics;

defined( 'ABSPATH' ) || exit;

final class Normalizer {

	/** Value => stems that mean it. */
	public const SKIN = array(
		'для всех типов кожи'     => '(?:всех|все|всем|любого|любых)',
		'для нормальной кожи'     => 'нормальн',
		'для сухой кожи'          => 'сух',
		'для комбинированной кожи' => 'комби',
		'для жирной кожи'         => 'жирн',
		'для чувствительной кожи' => 'чувствительн',
		'для проблемной кожи'     => 'проблемн',
		'для обезвоженной кожи'   => 'обезвожен',
		'для возрастной кожи'     => '(?:возрастн|зрел|увядающ)',
		'для тусклой кожи'        => 'тускл',
		'для кожи с пигментацией' => 'пигмент',
	);

	public const HAIR = array(
		'для всех типов волос'    => '(?:всех|все|любого|любых)',
		'для нормальных волос'    => 'нормальн',
		'для сухих волос'         => 'сух',
		'для поврежденных волос'  => 'поврежд',
		'для окрашенных волос'    => 'окрашен',
		'для осветленных волос'   => '(?:осветлен|обесцвечен)',
		'для тонких волос'        => 'тонк',
		'для ломких волос'        => 'ломк',
		'для ослабленных волос'   => '(?:ослаблен|слаб)',
		'для пористых волос'      => 'порист',
		'для вьющихся волос'      => '(?:вьющ|кудряв|волнист)',
		'для непослушных волос'   => 'непослуш',
		'для жестких волос'       => 'жестк',
		'для тусклых волос'       => 'тускл',
		'для волос без объема'    => 'лишенн\S* объема',
	);

	private const COUNTRIES = array( 'Южная Корея' => array( 'южная корея', 'южгая корея', 'корея', 'республика корея' ), 'Россия' => array( 'россия' ), 'Италия' => array( 'италия' ), 'Япония' => array( 'япония' ), 'Казахстан' => array( 'казахстан' ) );

	private const FUNCTIONS = array(
		'Увлажнение'                 => array( 'глубокое увлажнение' ),
		'Питание'                    => array(),
		'Восстановление'             => array( 'восстановление структуры' ),
		'Придание блеска'            => array( 'блеск', 'для блеска волос', 'придание глянцевого блеска' ),
		'Разглаживание'              => array( 'гладкость', 'разглаживание пушистости', 'устранение пушистости' ),
		'Против морщин'              => array(),
		'Термозащита'                => array( 'термозащита (до 220 °c)' ),
		'Укрепление'                 => array(),
		'Защита цвета'               => array( 'сохранение цвета' ),
		'Очищение'                   => array( 'бережное очищение', 'мягкое очищение', 'деликатное очищение', 'глубокое очищение' ),
		'Облегчение расчесывания'    => array( 'легкое расчесывание' ),
		'Против отёков'              => array( 'уменешение отечности', 'уменьшение отечности' ),
		'Структурирование'           => array(),
		'Фиксация'                   => array( 'укладка', 'продление стойкости укладки' ),
		'Антистатик'                 => array( 'снятие статичекого напряжения' ),
		'Придание объема'            => array( 'объем', 'создание объема', 'прикорневой объем' ),
		'Уплотнение'                 => array(),
		'Матирование'                => array(),
		'Против секущихся кончиков'  => array( 'против сечения', 'защита от секущихся кончиков', 'запечатывание секущихся кончиков' ),
		'Против пигментации'         => array(),
		'Против акне'                => array(),
		'Против перхоти'             => array(),
		'Смягчение'                  => array( 'мягкость' ),
		'Повышение упругости'        => array( 'эластичность' ),
		'Защита от ломкости'         => array(),
		'Отшелушивание'              => array(),
		'Осветление'                 => array(),
		'Сияние'                     => array(),
		'Выравнивание тона'          => array(),
		'Тонирование'                => array(),
		'Удлинение'                  => array(),
		'Защита от влажности'        => array(),
		'Фиксация макияжа'           => array(),
	);

	/** Words around skin and hair types that carry no value of their own. */
	private const FILLER = 'для|кожи|кожа|кожу|коже|волос|волосы|типов|типы|типам|типа|типо|типу|тип|и|или|а|также|включая|в|том|числе|особенно|идеально|рекомендуется|подходит|подходят|к|с|неровным|тоном|тона|неровного|рекомендована|склонная|склонной|жирности|сухости';

	/**
	 * @return array{values:string[], unknown:string[]}
	 */
	public static function normalize( string $key, string $text ): array {
		$text = trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		switch ( $key ) {
			case 'volume':
				return self::measure( $text, 'мл', '' );
			case 'weight':
				return self::measure( $text, 'гр?', '' );
			case 'quantity':
				return self::measure( $text, 'шт', ' шт' );
			case 'skin':
				return self::types( $text, self::SKIN );
			case 'hair':
				return self::types( $text, self::HAIR );
			case 'country':
			case 'brand_country':
				return self::listed( $text, self::index( self::COUNTRIES ) );
			case 'function':
				return self::listed( $text, self::index( self::FUNCTIONS ) );
			case 'actives':
				return self::listed( $text, self::phrase_index() + self::ingredient_index() );
		}
		return array( 'values' => array(), 'unknown' => array( $text ) );
	}

	/** Enumeration without splitting inside brackets. @return string[] */
	public static function items( string $text ): array {
		return array_values( array_filter( array_map( static fn( $v ) => trim( $v, " \t\n\r.,;\u{00A0}" ), (array) preg_split( '~[,;\n|](?![^()]*\))~u', $text ) ), 'strlen' ) );
	}

	/** @return array<string, array{ru:string[], inci:string[]}> */
	public static function dictionary(): array {
		static $dictionary = null;
		$dictionary ??= require __DIR__ . '/dictionary.php';
		return (array) apply_filters( 'lcw_ingredient_dictionary', $dictionary );
	}

	/** @return array<string, string[]> Exact text => values, see phrases.php. */
	public static function phrases(): array {
		static $phrases = null;
		$phrases ??= require __DIR__ . '/phrases.php';
		return (array) apply_filters( 'lcw_ingredient_phrases', $phrases );
	}

	/** Comparable form of an ingredient: without percentages, «экстракт», «N видов». */
	public static function ingredient_key( string $text ): string {
		$key = Registry::key( $text );
		$key = (string) preg_replace( '~\s*\((?:[\d.,\s]+(?:%|ppm|ррм)|\d+ видов)\)~u', '', $key );
		$key = (string) preg_replace( '~^[\d.,\s]+%\s*|\s+[\d.,]+\s*%$~u', '', $key );
		$key = (string) preg_replace( '~^\d+ вид(?:а|ов) ~u', '', $key );
		return trim( (string) preg_replace( '~^(?:экстракты?|сок|комплекс(?= масел)) ~u', '', $key ) );
	}

	/** «50», «50 мл» → «50»; anything else («30+30», «2 крема по 50 мл») is unknown. */
	private static function measure( string $text, string $unit, string $suffix ): array {
		if ( ! preg_match( '~^(\d+(?:[.,]\d+)?)\s*(?:' . $unit . ')?\.?$~iu', $text, $m ) ) {
			return array( 'values' => array(), 'unknown' => array( $text ) );
		}
		return array( 'values' => array( str_replace( '.', ',', $m[1] ) . $suffix ), 'unknown' => array() );
	}

	private static function types( string $text, array $types ): array {
		$values  = array();
		$unknown = array();
		$scalp   = false;
		foreach ( self::items( str_replace( array( '(', ')', '. ' ), array( ', ', '', ', ' ), $text ) ) as $item ) {
			$rest = str_replace( 'ё', 'е', mb_strtolower( $item ) );
			if ( preg_match( '~головы~u', $rest ) || ( self::SKIN === $types && preg_match( '~волос~u', $rest ) ) || ( self::HAIR === $types && preg_match( '~кож~u', $rest ) ) ) {
				$unknown[] = $item;
				continue;
			}
			$found = array();
			foreach ( $types as $value => $stem ) {
				$rest = (string) preg_replace( '~(?<!\p{L})' . $stem . '\p{L}*~u', ' ', $rest, -1, $count );
				if ( $count ) {
					$found[] = $value;
				}
			}
			$rest = (string) preg_replace( '~(?<!\p{L})(?:' . self::FILLER . ')(?!\p{L})~u', ' ', $rest );
			if ( ! $found || '' !== trim( $rest, " \t.:-–—" ) ) {
				$unknown[] = $item;
				continue;
			}
			$values = array_merge( $values, $found );
		}
		return array( 'values' => array_values( array_unique( $values ) ), 'unknown' => $unknown );
	}

	/** @param array<string,string|string[]> $index Comparable form => value or values. */
	private static function listed( string $text, array $index ): array {
		$values  = array();
		$unknown = array();
		foreach ( self::items( $text ) as $item ) {
			$found = self::lookup( $item, $index );
			if ( ! $found && preg_match( '~\s(?:и|\+)\s~u', $item ) ) {
				$parts = array_map( static fn( $p ) => self::lookup( $p, $index ), (array) preg_split( '~\s(?:и|\+)\s~u', $item ) );
				$found = in_array( array(), $parts, true ) ? array() : array_merge( ...$parts );
			}
			if ( $found ) {
				$values = array_merge( $values, $found );
			} else {
				$unknown[] = $item;
			}
		}
		return array( 'values' => array_values( array_unique( $values ) ), 'unknown' => array_values( array_unique( $unknown ) ) );
	}

	private static function lookup( string $item, array $index ): array {
		$value = $index[ Registry::key( $item ) ] ?? $index[ self::ingredient_key( $item ) ] ?? null;
		return null === $value ? array() : (array) $value;
	}

	private static function index( array $list ): array {
		$index = array();
		foreach ( $list as $value => $aliases ) {
			foreach ( array_merge( array( $value ), $aliases ) as $alias ) {
				$index[ Registry::key( $alias ) ] = $value;
			}
		}
		return $index;
	}

	/** Written both as in the product and as a value, so a typed «Арбуз» or «Масло лайма» is known too. */
	private static function phrase_index(): array {
		static $index = null;
		if ( null === $index ) {
			$index = array();
			foreach ( self::phrases() as $text => $values ) {
				$index[ Registry::key( (string) $text ) ] = $values;
				if ( 1 === count( $values ) && ! isset( self::ingredient_index()[ Registry::key( $values[0] ) ] ) ) {
					$index[ Registry::key( $values[0] ) ] = $values;
				}
			}
		}
		return $index;
	}

	private static function ingredient_index(): array {
		static $index = null;
		if ( null === $index ) {
			$index = array();
			foreach ( self::dictionary() as $value => $names ) {
				foreach ( array_merge( array( $value ), $names['ru'] ) as $alias ) {
					$index[ Registry::key( $alias ) ]         = $value;
					$index[ self::ingredient_key( $alias ) ] ??= $value;
				}
			}
		}
		return $index;
	}
}
