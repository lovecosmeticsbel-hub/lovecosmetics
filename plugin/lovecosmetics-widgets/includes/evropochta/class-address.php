<?php
/**
 * The address of an order for a Европочта courier. The checkout has one line for street and house
 * («ул. Ленина, 12-34», «пр-т Купалы 82А, кв. 5»), the API wants them apart: house and flat are taken
 * from the end of the line.
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Address {

	/** «street[,] [д.]house[/N][ к.N][-N | , кв. N]» */
	private const PATTERN = '~^(?<street>.*?\p{L}.*?)[,\s]+(?:(?:дом|д)\.?\s*)?(?<house>\d+\s?\p{L}?(?:/\d+\p{L}?)?(?:,?\s*(?:корп|к)\.?\s*\d+)?)(?:(?:\s*-\s*|[,\s]+(?:квартира|кв)?\.?\s*)(?<flat>\d+\p{L}?))?$~iu';

	/** One line: "Гродно, ул. Ленина, 12-34". */
	public static function full( \WC_Order $order ): string {
		return implode( ', ', array_filter( self::source( $order ) ) );
	}

	/** API fields, or null when the city, street or house is missing. */
	public static function parts( \WC_Order $order ): ?array {
		[ $city, $line ] = self::source( $order );
		$split = self::split( $line );
		if ( '' === $city || ! $split ) {
			return null;
		}
		return array_filter(
			array(
				'address_full'         => self::full( $order ),
				'address_city'         => $city,
				'address_street'       => $split['street'],
				'address_house_number' => $split['house'],
				'flat_number'          => $split['flat'],
			),
			'strlen'
		);
	}

	/** @return array{street:string, house:string, flat:string}|null */
	public static function split( string $line ): ?array {
		if ( ! preg_match( self::PATTERN, trim( $line, " ,\t" ), $m ) ) {
			return null;
		}
		return array(
			'street' => trim( $m['street'], ' ,' ),
			'house'  => trim( $m['house'] ),
			'flat'   => $m['flat'] ?? '',
		);
	}

	/** [city, "street, house, flat"]: the shipping address when filled, else the billing one. */
	private static function source( \WC_Order $order ): array {
		$address = $order->get_address( '' !== trim( $order->get_shipping_address_1() ) ? 'shipping' : 'billing' );
		return array(
			trim( (string) $address['city'] ),
			implode( ', ', array_filter( array_map( 'trim', array( $address['address_1'], $address['address_2'] ) ) ) ),
		);
	}
}
