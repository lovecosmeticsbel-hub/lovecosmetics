<?php
/**
 * Settings of a site part: which Elementor template it is and which theme elements to hide
 * (CSS selectors). A part is off until a template is chosen.
 */

namespace LoveCosmetics\Widgets\Site_Parts;

defined( 'ABSPATH' ) || exit;

final class Settings {

	/** @return array{template:int, selector:string} */
	public static function get( Part $part ): array {
		return self::sanitize( (array) get_option( $part->option, array() ) );
	}

	/** @return array{template:int, selector:string} */
	public static function sanitize( array $raw ): array {
		return array(
			'template' => max( 0, (int) ( $raw['template'] ?? 0 ) ),
			'selector' => self::selector( (string) ( $raw['selector'] ?? '' ) ),
		);
	}

	/** CSS selectors only: anything that could end the rule or the style tag becomes a space. */
	private static function selector( string $raw ): string {
		$clean = preg_replace( '/[^\w\s#.,:>+~\[\]="\'*()-]/u', ' ', $raw );
		return trim( (string) preg_replace( '/\s+/u', ' ', (string) $clean ) );
	}
}
