<?php
/**
 * Google Analytics 4 settings (LoveCosmetics → Аналитика): Measurement ID, whether staff
 * visits are counted, DebugView mode. Stored in one option; nothing is hardcoded in the code or theme.
 */

namespace LoveCosmetics\Widgets\Analytics;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'lcw_analytics';

	private const DEFAULTS = array(
		'measurement_id' => '',
		'exclude_staff'  => true,
		'debug'          => false,
	);

	public static function all(): array {
		return self::sanitize( get_option( self::OPTION, array() ) );
	}

	/** Valid Measurement ID (G-XXXXXXXXXX) or ''. */
	public static function measurement_id(): string {
		return self::all()['measurement_id'];
	}

	/** @param mixed $raw */
	public static function sanitize( $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		$id  = strtoupper( trim( (string) ( $raw['measurement_id'] ?? '' ) ) );
		return array(
			'measurement_id' => self::is_valid_id( $id ) ? $id : '',
			'exclude_staff'  => (bool) ( $raw['exclude_staff'] ?? self::DEFAULTS['exclude_staff'] ),
			'debug'          => (bool) ( $raw['debug'] ?? self::DEFAULTS['debug'] ),
		);
	}

	public static function is_valid_id( string $id ): bool {
		return 1 === preg_match( '/^G-[A-Z0-9]{4,20}$/', $id );
	}
}
