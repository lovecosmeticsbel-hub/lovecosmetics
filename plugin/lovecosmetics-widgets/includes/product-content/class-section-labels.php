<?php
/**
 * Headings that start a section of a product text, by target field. Patterns are matched against
 * a lower-case line with «ё» written as «е»; Latin look-alikes («Cостав») are handled by the parser.
 * Extend with the filter `lcw_product_section_labels`.
 */

namespace LoveCosmetics\Widgets\Product_Content;

defined( 'ABSPATH' ) || exit;

final class Section_Labels {

	public const DESCRIPTION = 'description';
	public const COMPOSITION = 'composition';
	public const USAGE       = 'usage';

	/** Cautions follow the text they belong to: usage stays usage, after a composition they start usage again. */
	public const CAUTION = 'caution';

	private const PATTERNS = array(
		self::COMPOSITION => array(
			'(?:полный |обновленный |основной |новый )?со(?:став|тав|ств)(?: (?:продукта|средства|товара|косметики))?',
			'(?:полный )?(?:список |перечень )?ингредиент(?:ы|ов)',
			'(?:full |full list of |list of )?ingredients?(?: list)?',
			'(?:состав )?inci',
		),
		self::USAGE       => array(
			'способ(?:ы)? (?:применени[яе]|использовани[яе]|нанесения)',
			'(?:применение|использование)(?: (?:продукта|средства))?',
			'как (?:использовать|применять|пользоваться|наносить)(?: (?:продукт|средство))?',
			'(?:инструкция|рекомендации|указания)(?: по (?:применению|использованию))',
			'инструкция',
			'how to (?:use|apply)',
			'directions?(?: (?:for|of) use)?',
			'(?:method of use|usage|application)',
		),
		self::CAUTION     => array(
			'меры предосторожности',
			'предостережени[ея]',
			'противопоказания',
			'рекомендации',
			'(?:cautions?|warnings?|precautions?)',
		),
		self::DESCRIPTION => array(
			'описание(?: (?:товара|продукта|средства))?',
			'о (?:продукте|товаре|средстве)',
			'(?:product )?description',
			'(?:(?:основные|главные|ключевые|активные|дополнительные|дополнительный|дополнительно|действующие) ){1,3}(?:компоненты|ингредиенты|вещества)',
			'(?:key|active|main) ingredients?',
			'(?:преимущества|особенности|свойства|характеристики|комплектация|эффект|результат|benefits|features)',
			'(?:объем|вес|тип кожи|тип волос|страна|страна[ -]производител[ья]|страна производства|производитель|бренд|срок годности|volume)',
		),
	);

	/** @return array<string, string> Section => one regex body for a whole heading. */
	public static function patterns(): array {
		$patterns = (array) apply_filters( 'lcw_product_section_labels', self::PATTERNS );
		return array_map( static fn( $list ) => '(?:' . implode( '|', (array) $list ) . ')', $patterns );
	}
}
