<?php
/**
 * robots.txt with Yoast: one "User-agent: *" group. WordPress and WooCommerce write their rules
 * into core's group, which Yoast then leaves in place next to its own block (Yoast removes only
 * an untouched core group). Those rules are moved into Yoast's block through its rules API,
 * together with the LC cart-action rules (Robots::DISALLOW).
 */

namespace LoveCosmetics\Widgets\Seo;

defined( 'ABSPATH' ) || exit;

final class Yoast_Robots_Txt {

	/** @var array<int, array{0:string,1:string}> [Allow|Disallow, path] taken from core's group. */
	private static array $rules = array();

	public static function register_hooks(): void {
		// Just before Yoast builds its block (robots_txt, 99999).
		add_filter( 'robots_txt', array( self::class, 'take_core_group' ), 99998, 2 );
		add_action( 'Yoast\WP\SEO\register_robots_rules', array( self::class, 'register' ) );
	}

	/** Removes core's "User-agent: *" group from the text and keeps its rules for Yoast. */
	public static function take_core_group( string $output, $public ): string {
		self::$rules = array();
		if ( ! $public || ! preg_match( '~^User-agent: \*\R((?:(?:Allow|Disallow):[^\r\n]*\R?)*)~m', $output, $m, PREG_OFFSET_CAPTURE ) ) {
			return $output;
		}
		preg_match_all( '~^(Allow|Disallow):\s*(\S*)~m', $m[1][0], $lines, PREG_SET_ORDER );
		foreach ( $lines as $line ) {
			if ( '' !== $line[2] ) {
				self::$rules[] = array( $line[1], $line[2] );
			}
		}
		return ltrim( substr( $output, 0, $m[0][1] ) . substr( $output, $m[0][1] + strlen( $m[0][0] ) ) );
	}

	/** @param object $helper Yoast's Robots_Txt_Helper (add_disallow / add_allow). */
	public static function register( $helper ): void {
		$rules = self::$rules;
		foreach ( Robots::DISALLOW as $path ) {
			$rules[] = array( 'Disallow', $path );
		}
		foreach ( array_unique( $rules, SORT_REGULAR ) as [ $type, $path ] ) {
			'Allow' === $type ? $helper->add_allow( '*', $path ) : $helper->add_disallow( '*', $path );
		}
	}
}
