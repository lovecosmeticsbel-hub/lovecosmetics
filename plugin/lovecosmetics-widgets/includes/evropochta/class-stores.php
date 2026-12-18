<?php
/**
 * Европочта offices a buyer can collect a parcel at (API /stores, types "ОПС" and "ОПС при складе"),
 * in a compact form: id, city, name, hours. Cached for 12 hours; when the API fails the last good
 * list is used, so the checkout keeps working.
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Stores {

	private const CACHE  = 'lcw_ep_stores';
	private const BACKUP = 'lcw_ep_stores_backup';
	private const TTL    = 12 * HOUR_IN_SECONDS;
	private const RETRY  = 10 * MINUTE_IN_SECONDS;

	/** Office types open to buyers: 1 — ОПС, 4 — ОПС при складе (3, a warehouse, is not). */
	private const PICKUP_TYPES = array( 1, 4 );

	/** Regional centres go first in the city list. */
	private const MAIN_CITIES = array( 'Минск', 'Брест', 'Витебск', 'Гомель', 'Гродно', 'Могилев', 'Могилёв' );

	/** @var array<int,array>|null */
	private static ?array $memo = null;

	/** @return array<int, array{id:int, city:string, name:string, hours:string}> Sorted by city. */
	public static function all(): array {
		if ( null !== self::$memo ) {
			return self::$memo;
		}
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) ) {
			return self::$memo = $cached;
		}
		$fresh = self::fetch();
		if ( $fresh ) {
			update_option( self::BACKUP, $fresh, false );
			set_transient( self::CACHE, $fresh, self::TTL );
			return self::$memo = $fresh;
		}
		$backup = get_option( self::BACKUP, array() );
		$backup = is_array( $backup ) ? $backup : array();
		set_transient( self::CACHE, $backup, self::RETRY );
		return self::$memo = $backup;
	}

	public static function find( int $id ): ?array {
		foreach ( self::all() as $store ) {
			if ( $store['id'] === $id ) {
				return $store;
			}
		}
		return null;
	}

	/** One line for the order and the manager: "Гродно, Отделение №777 …". */
	public static function label( array $store ): string {
		return str_contains( $store['name'], $store['city'] ) ? $store['name'] : $store['city'] . ', ' . $store['name'];
	}

	public static function flush(): void {
		self::$memo = null;
		delete_transient( self::CACHE );
	}

	private static function fetch(): array {
		if ( ! Settings::configured() ) {
			return array();
		}
		$raw = Client::json( 'GET', '/stores' );
		if ( is_wp_error( $raw ) ) {
			return array();
		}
		$stores = array_values( array_filter( array_map( array( self::class, 'normalize' ), $raw ) ) );
		usort( $stores, array( self::class, 'compare' ) );
		return $stores;
	}

	/** @param mixed $raw */
	private static function normalize( $raw ): ?array {
		if ( ! is_array( $raw ) || ! in_array( (int) ( $raw['type'] ?? 1 ), self::PICKUP_TYPES, true ) ) {
			return null;
		}
		$id   = absint( $raw['id'] ?? 0 );
		$name = trim( (string) ( ( $raw['ops_name'] ?? '' ) ?: ( $raw['name'] ?? '' ) ) );
		if ( ! $id || '' === $name ) {
			return null;
		}
		return array(
			'id'    => $id,
			'city'  => self::city( (string) ( $raw['city'] ?? '' ) ),
			'name'  => $name,
			'hours' => trim( (string) ( $raw['working_hours'] ?? '' ) ),
		);
	}

	/** "г. Гродно" → "Гродно"; other prefixes (аг., д.) stay: they tell villages apart. */
	private static function city( string $city ): string {
		$city = trim( (string) preg_replace( '/^г\.\s*/u', '', trim( $city ) ) );
		return '' !== $city ? $city : __( 'Другие', 'lovecosmetics-widgets' );
	}

	private static function compare( array $a, array $b ): int {
		$rank = static function ( string $city ): int {
			$i = array_search( $city, self::MAIN_CITIES, true );
			return false === $i ? PHP_INT_MAX : (int) $i;
		};
		return array( $rank( $a['city'] ), $a['city'] ) <=> array( $rank( $b['city'] ), $b['city'] ) ?: strnatcasecmp( $a['name'], $b['name'] );
	}
}
