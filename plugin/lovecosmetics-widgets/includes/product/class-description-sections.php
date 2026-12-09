<?php
/**
 * Splits a product description into sections by its own bold labels, as the store writes them:
 * <p><b>Способ применения:</b> …</p> or <p><strong>Состав:</strong></p><p>INCI…</p>.
 * A section runs from its label paragraph to the next known label. Pure functions on HTML.
 * Sections cut nested markup (descriptions pasted with <div> wrappers), so every result is
 * balanced: no stray closing tag can leak out and close the page's own containers.
 */

namespace LoveCosmetics\Widgets\Product;

defined( 'ABSPATH' ) || exit;

final class Description_Sections {

	/**
	 * @param string   $html   Description HTML.
	 * @param string[] $labels Labels that start a section (any case, colon optional).
	 * @return array<int, array{label:string, head:string, rest:string, tail:string}> In document order; label '' is text
	 *         before any section. head: the label paragraph as written; rest: its text after the label; tail: what follows.
	 */
	public static function split( string $html, array $labels ): array {
		$known  = array_filter( array_map( array( self::class, 'normalize' ), $labels ) );
		$chunks = array( array( 'label' => '', 'head' => '', 'rest' => '', 'tail' => '' ) );
		foreach ( self::paragraphs( wpautop( $html ) ) as $part ) {
			$match = self::label_of( $part );
			if ( null !== $match && in_array( self::normalize( $match[0] ), $known, true ) ) {
				$chunks[] = array( 'label' => self::normalize( $match[0] ), 'head' => $part, 'rest' => $match[1], 'tail' => '' );
				continue;
			}
			$chunks[ count( $chunks ) - 1 ]['tail'] .= $part;
		}
		return array_values( array_filter( $chunks, static fn( $c ) => '' !== $c['head'] || self::has_text( $c['tail'] ) ) );
	}

	/** Bodies of the sections with one of $labels, joined. */
	public static function bodies( array $chunks, array $labels ): string {
		$wanted = array_map( array( self::class, 'normalize' ), $labels );
		$out    = '';
		foreach ( $chunks as $chunk ) {
			if ( '' !== $chunk['label'] && in_array( $chunk['label'], $wanted, true ) ) {
				$out .= $chunk['rest'] . $chunk['tail'];
			}
		}
		return force_balance_tags( $out );
	}

	/** Everything except the sections with one of $labels: the description as written. */
	public static function without( array $chunks, array $labels ): string {
		$skip = array_map( array( self::class, 'normalize' ), $labels );
		$out  = '';
		foreach ( $chunks as $chunk ) {
			if ( '' === $chunk['label'] || ! in_array( $chunk['label'], $skip, true ) ) {
				$out .= $chunk['head'] . $chunk['tail'];
			}
		}
		return force_balance_tags( $out );
	}

	/** Steps for a list: one per paragraph or list item; a single paragraph is split by sentences. */
	public static function steps( string $html ): array {
		preg_match_all( '~<(p|li)[^>]*>(.*?)</\1>~su', $html, $m );
		$items = array_values( array_filter( array_map( static fn( $s ) => trim( wp_kses( $s, array( 'b' => array(), 'strong' => array(), 'em' => array(), 'i' => array(), 'a' => array( 'href' => true ) ) ) ), $m[2] ), array( self::class, 'has_text' ) ) );
		if ( 1 === count( $items ) ) {
			$items = preg_split( '~(?<=[.!?])\s+(?=[\p{Lu}0-9])~u', $items[0] );
		}
		return array_values( array_filter( $items, array( self::class, 'has_text' ) ) );
	}

	public static function normalize( string $label ): string {
		$label = html_entity_decode( wp_strip_all_tags( $label ), ENT_QUOTES, 'UTF-8' );
		return trim( mb_strtolower( preg_replace( '~\s+~u', ' ', $label ) ), " \t\n\r\0\x0B:.\u{00A0}" );
	}

	private static function has_text( string $html ): bool {
		return '' !== trim( str_replace( "\u{00A0}", ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	/** @return string[] Top-level paragraphs and other blocks; empty paragraphs dropped. */
	private static function paragraphs( string $html ): array {
		$parts = preg_split( '~(?=<(?:p|ul|ol|h[1-6]|table|div)[\s>])~i', $html, -1, PREG_SPLIT_NO_EMPTY );
		return array_values( array_filter( array_map( 'trim', $parts ), static fn( $p ) => '' !== $p && ( self::has_text( $p ) || false !== stripos( $p, '<img' ) ) ) );
	}

	/** [label, rest of the paragraph] when the paragraph starts with a bold label (closing tags of wrappers may follow it). */
	private static function label_of( string $part ): ?array {
		if ( ! preg_match( '~^<p[^>]*>\s*<(b|strong)\b[^>]*>(.*?)</\1>(.*)</p>(?:\s*</[a-z0-9]+>)*\s*$~su', $part, $m ) ) {
			return null;
		}
		$label = self::normalize( $m[2] );
		if ( '' === $label || mb_strlen( $label ) > 40 || preg_match( '~^[\x{2014}\x{2013}-]~u', $label ) ) {
			return null;
		}
		$rest = ltrim( $m[3], " :\u{00A0}" );
		return array( $label, self::has_text( $rest ) ? '<p>' . $rest . '</p>' : '' );
	}
}
