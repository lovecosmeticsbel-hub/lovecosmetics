<?php
/**
 * Compiles a page spec (JSON) into Elementor document data. Pure: no WordPress writes.
 *
 * Spec:
 * {
 *   "title": "Главная", "slug": "home-new", "status": "draft",
 *   "sections": [
 *     { "widget": "lc-product-collection", "settings": { ... }, "container": { "padding_top": 40 } }
 *   ]
 * }
 * Each section becomes a boxed Elementor container holding one widget, so every block
 * stays a separate, editable element in the Elementor editor.
 *
 * Vertical rhythm (as in the design): the site header → first block PAGE_TOP; page title →
 * content HEAD_GAP; between sections twice SECTION_PAD; the last block ends at 0 (the footer
 * keeps its own gap). "container" may still override: padding (top and bottom), padding_top,
 * padding_bottom — each with _tablet / _mobile.
 */

namespace LoveCosmetics\Widgets\Page_Builder;

defined( 'ABSPATH' ) || exit;

final class Spec_Compiler {

	/** Half the gap between sections: 100 / 64 / 56 px between blocks, like --sec in the design. */
	private const SECTION_PAD = array( 50, 32, 28 );

	/** Site header → the first block of the page. */
	private const PAGE_TOP = array( 16, 12, 10 );

	/** Page title (lc-page-head) → the content under it. */
	private const HEAD_GAP = array( 30, 24, 20 );

	/** Blocks that are not part of the page rhythm (old drafts still start with the header). */
	private const CHROME = array( 'lc-header', 'lc-footer' );

	private const DEVICES = array( '', '_tablet', '_mobile' );

	/** Side padding per device (design token --lc-side-pad). */
	private const SIDE_PAD = array( 32, 24, 16 ); // Matches --lc-site-pad in core.css.

	public static function compile( array $spec ): array {
		$sections = array_values( array_filter( (array) ( $spec['sections'] ?? array() ), static fn( $s ) => ! empty( $s['widget'] ) ) );
		$content  = array_keys( array_filter( $sections, static fn( $s ) => ! in_array( $s['widget'], self::CHROME, true ) ) );
		$elements = array();
		foreach ( $sections as $i => $section ) {
			$elements[] = self::container( $section, self::rhythm( $sections, $content, $i ) );
		}
		return $elements;
	}

	/**
	 * Default [top, bottom] padding per device of section $i, from its place on the page.
	 *
	 * @param int[] $content Indexes of the sections that take part in the rhythm.
	 * @return array<int, array{0:int,1:int}>
	 */
	private static function rhythm( array $sections, array $content, int $i ): array {
		$at = array_search( $i, $content, true );
		if ( false === $at ) {
			return array_fill( 0, 3, array( 0, 0 ) );
		}
		$prev = 0 === $at ? null : $sections[ $content[ $at - 1 ] ]['widget'];
		$last = array_key_last( $content ) === $at;
		$head = 'lc-page-head' === $sections[ $i ]['widget'];
		$out  = array();
		foreach ( array_keys( self::DEVICES ) as $d ) {
			$top    = null === $prev ? self::PAGE_TOP[ $d ] : ( 'lc-page-head' === $prev ? self::HEAD_GAP[ $d ] : self::SECTION_PAD[ $d ] );
			$bottom = $last || $head ? 0 : self::SECTION_PAD[ $d ];
			$out[]  = array( $top, $bottom );
		}
		return $out;
	}

	/** @param array<int, array{0:int,1:int}> $rhythm Default [top, bottom] per device. */
	private static function container( array $section, array $rhythm ): array {
		$c   = (array) ( $section['container'] ?? array() );
		$pad = static fn( $top, $bottom, $side ) => array( 'unit' => 'px', 'top' => (string) $top, 'right' => (string) $side, 'bottom' => (string) $bottom, 'left' => (string) $side, 'isLinked' => false );

		// "padding_x": side padding for all devices (0 for edge-to-edge blocks such as the header).
		$side     = static fn( int $i ) => $c['padding_x'] ?? self::SIDE_PAD[ $i ];
		$settings = array(
			'content_width'  => 'boxed',
			'flex_direction' => 'column',
		);
		foreach ( self::DEVICES as $d => $suffix ) {
			$both = $c[ 'padding' . $suffix ] ?? null;
			$settings[ 'padding' . $suffix ] = $pad(
				$c[ 'padding_top' . $suffix ] ?? $both ?? $rhythm[ $d ][0],
				$c[ 'padding_bottom' . $suffix ] ?? $both ?? $rhythm[ $d ][1],
				$side( $d )
			);
		}
		if ( ! empty( $c['background'] ) ) {
			$settings['background_background'] = 'classic';
			$settings['background_color']      = $c['background'];
		}
		if ( ! empty( $c['full_width'] ) ) {
			$settings['content_width'] = 'full';
		}

		return array(
			'id'       => self::id(),
			'elType'   => 'container',
			'isInner'  => false,
			'settings' => $settings,
			'elements' => array(
				array(
					'id'         => self::id(),
					'elType'     => 'widget',
					'widgetType' => (string) $section['widget'],
					'isInner'    => false,
					'settings'   => self::with_item_ids( (array) ( $section['settings'] ?? array() ) ),
					'elements'   => array(),
				),
			),
		);
	}

	/** Repeater rows (lists of associative arrays) need an "_id" for per-item styles ({{CURRENT_ITEM}}). */
	private static function with_item_ids( array $settings ): array {
		foreach ( $settings as $key => $value ) {
			if ( ! is_array( $value ) || ! array_is_list( $value ) ) {
				continue;
			}
			foreach ( $value as $i => $row ) {
				if ( is_array( $row ) && ! array_is_list( $row ) && empty( $row['_id'] ) ) {
					$settings[ $key ][ $i ]['_id'] = self::id();
				}
			}
		}
		return $settings;
	}

	/** Elementor-style 7-char element id. */
	private static function id(): string {
		return substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
	}
}
