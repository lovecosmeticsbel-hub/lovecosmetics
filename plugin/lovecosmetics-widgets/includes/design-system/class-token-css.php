<?php
/**
 * Builds the CSS custom properties block from token values. Pure: no WordPress state.
 *
 * Variables are declared on `body`, not `:root`: Elementor declares its kit globals on
 * `body.elementor-kit-N`, and a var() fallback chain resolves where it is declared,
 * so declaring on body lets kit edits in Site Settings win over our saved value.
 */

namespace LoveCosmetics\Widgets\Design_System;

defined( 'ABSPATH' ) || exit;

final class Token_Css {

	/** Elementor default breakpoints (max-width). */
	private const TABLET_MAX = 1024;
	private const MOBILE_MAX = 767;

	public static function build( array $fields, array $values ): string {
		$base   = array();
		$tablet = array();
		$mobile = array();

		foreach ( $fields as $key => $field ) {
			if ( empty( $field['var'] ) ) {
				continue;
			}
			$name  = '--lc-' . $field['var'];
			$value = $values[ $key ] ?? $field['default'];

			if ( Token_Schema::is_responsive( $field ) ) {
				$value    = (array) $value;
				$base[]   = $name . ':' . self::format( $field, $value[0] ?? '' );
				$tablet[] = $name . ':' . self::format( $field, $value[1] ?? $value[0] ?? '' );
				$mobile[] = $name . ':' . self::format( $field, $value[2] ?? $value[1] ?? $value[0] ?? '' );
				continue;
			}
			$base[] = $name . ':' . self::format( $field, (string) $value );
		}

		$css  = 'body{' . implode( ';', $base ) . '}';
		$css .= '@media (max-width:' . self::TABLET_MAX . 'px){body{' . implode( ';', $tablet ) . '}}';
		$css .= '@media (max-width:' . self::MOBILE_MAX . 'px){body{' . implode( ';', $mobile ) . '}}';
		return $css;
	}

	private static function format( array $field, string $value ): string {
		$unit = $field['unit'] ?? '';
		return match ( $field['type'] ) {
			'color' => ! empty( $field['kit'] )
				? sprintf( 'var(--e-global-color-%s,%s)', $field['kit'], $value )
				: $value,
			'font'  => ! empty( $field['kit'] )
				? sprintf( 'var(--e-global-typography-%s-font-family,"%s"),system-ui,sans-serif', $field['kit'], $value )
				: sprintf( '"%s",system-ui,sans-serif', $value ),
			'number' => $value . $unit,
			default  => $value,
		};
	}
}
