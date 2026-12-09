<?php
/**
 * Validates raw token input (settings form, kit import) against the schema.
 * Invalid values fall back to the field default.
 */

namespace LoveCosmetics\Widgets\Design_System;

defined( 'ABSPATH' ) || exit;

final class Token_Sanitizer {

	public static function sanitize_all( array $raw ): array {
		$out = array();
		foreach ( Token_Schema::fields() as $key => $field ) {
			if ( ! array_key_exists( $key, $raw ) ) {
				continue;
			}
			if ( Token_Schema::is_responsive( $field ) ) {
				$values = array_values( (array) $raw[ $key ] );
				$out[ $key ] = array();
				foreach ( $field['default'] as $i => $default ) {
					$out[ $key ][ $i ] = self::sanitize( $field, (string) ( $values[ $i ] ?? '' ), $default );
				}
				continue;
			}
			$out[ $key ] = self::sanitize( $field, (string) $raw[ $key ], $field['default'] );
		}
		return $out;
	}

	public static function sanitize( array $field, string $value, string $default ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return $default;
		}
		switch ( $field['type'] ) {
			case 'color':
				return sanitize_hex_color( $value ) ?: ( self::is_rgba( $value ) ? $value : $default );
			case 'number':
				return is_numeric( $value ) ? (string) ( 0 + $value ) : $default;
			case 'font':
				return preg_match( '/^[\p{L}0-9 \-]{1,60}$/u', $value ) ? $value : $default;
			case 'select':
				return array_key_exists( $value, $field['options'] ) ? $value : $default;
			case 'shadow':
				return preg_match( '/^[0-9a-z.,()%#\s\-]{1,120}$/i', $value ) ? $value : $default;
			default:
				return sanitize_text_field( $value );
		}
	}

	private static function is_rgba( string $value ): bool {
		return (bool) preg_match( '/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/', $value );
	}
}
