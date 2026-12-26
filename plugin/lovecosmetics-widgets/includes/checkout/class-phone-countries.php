<?php
/**
 * Countries the checkout phone accepts: dialling code, length of the national number (without
 * the code), the digits it may start with, the national trunk prefix people type out of habit
 * («80» in Belarus, «8» in Russia, «0» in Ukraine), how it is grouped for display, an example.
 * Belarus first (the default), then the neighbours buyers come from, then the rest by name.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Phone_Countries {

	public const DEFAULT = 'BY';

	/**
	 * iso => [name, dial code, min digits, max digits, leading-digits regex, trunk prefix, groups].
	 * The example in the placeholder is built from the groups (Phone_Number::example()).
	 */
	private const LIST = array(
		'BY' => array( 'Беларусь', '375', 9, 9, '1[5-7]|2[1-59]|33|44', '80', array( 2, 3, 2, 2 ) ),
		'RU' => array( 'Россия', '7', 10, 10, '[3489]', '8', array( 3, 3, 2, 2 ) ),
		'KZ' => array( 'Казахстан', '7', 10, 10, '7', '8', array( 3, 3, 2, 2 ) ),
		'AZ' => array( 'Азербайджан', '994', 9, 9, '[1-9]', '0', array( 2, 3, 2, 2 ) ),
		'AM' => array( 'Армения', '374', 8, 8, '[1-9]', '0', array( 2, 3, 3 ) ),
		'GB' => array( 'Великобритания', '44', 9, 10, '[1-9]', '0', array( 4, 6 ) ),
		'DE' => array( 'Германия', '49', 6, 11, '[1-9]', '0', array( 4, 7 ) ),
		'GE' => array( 'Грузия', '995', 9, 9, '[3-7]', '0', array( 3, 2, 2, 2 ) ),
		'IL' => array( 'Израиль', '972', 8, 9, '[2-9]', '0', array( 2, 3, 4 ) ),
		'KG' => array( 'Кыргызстан', '996', 9, 9, '[2-9]', '0', array( 3, 3, 3 ) ),
		'LV' => array( 'Латвия', '371', 8, 8, '[26]', '', array( 2, 3, 3 ) ),
		'LT' => array( 'Литва', '370', 8, 8, '[3-9]', '8', array( 3, 5 ) ),
		'MD' => array( 'Молдова', '373', 8, 8, '[2-9]', '0', array( 3, 2, 3 ) ),
		'PL' => array( 'Польша', '48', 9, 9, '[1-9]', '', array( 3, 3, 3 ) ),
		'US' => array( 'США', '1', 10, 10, '[2-9]', '', array( 3, 3, 4 ) ),
		'TJ' => array( 'Таджикистан', '992', 9, 9, '[1-9]', '', array( 3, 3, 3 ) ),
		'TR' => array( 'Турция', '90', 10, 10, '[2-5]', '0', array( 3, 3, 2, 2 ) ),
		'UZ' => array( 'Узбекистан', '998', 9, 9, '[1-9]', '', array( 2, 3, 2, 2 ) ),
		'UA' => array( 'Украина', '380', 9, 9, '[3-9]', '0', array( 2, 3, 2, 2 ) ),
		'EE' => array( 'Эстония', '372', 7, 8, '[3-9]', '', array( 4, 4 ) ),
	);

	/** @return array<string, array{iso:string,name:string,dial:string,min:int,max:int,lead:string,trunk:string,groups:int[]}> */
	public static function all(): array {
		$out = array();
		foreach ( array_keys( self::LIST ) as $iso ) {
			$out[ $iso ] = self::get( $iso );
		}
		return $out;
	}

	/** @return array{iso:string,name:string,dial:string,min:int,max:int,lead:string,trunk:string,groups:int[]}|null */
	public static function get( string $iso ): ?array {
		$iso = strtoupper( $iso );
		if ( ! isset( self::LIST[ $iso ] ) ) {
			return null;
		}
		list( $name, $dial, $min, $max, $lead, $trunk, $groups ) = self::LIST[ $iso ];
		return compact( 'iso', 'name', 'dial', 'min', 'max', 'lead', 'trunk', 'groups' );
	}

	/** Flag emoji from the two ISO letters (regional indicator symbols). */
	public static function flag( string $iso ): string {
		$iso = strtoupper( $iso );
		if ( ! preg_match( '/^[A-Z]{2}$/', $iso ) ) {
			return '';
		}
		return mb_chr( 0x1F1E6 + ord( $iso[0] ) - 65 ) . mb_chr( 0x1F1E6 + ord( $iso[1] ) - 65 );
	}
}
