<?php
/**
 * Short lead from a category or brand description: its first paragraph as plain text.
 * The full description (headings, lists, FAQ) is shown by «LC Текстовый блок» lower on the page.
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Term_Lead {

	/** First block of the description (a <p>, or text up to a blank line or the first block tag), without tags. */
	public static function first_paragraph( string $description ): string {
		$html  = wpautop( trim( $description ) );
		$first = preg_match( '~<p[^>]*>(.*?)</p>~is', $html, $m ) ? $m[1] : $html;
		$first = preg_split( '~<(?:h[1-6]|ul|ol|table|blockquote)\b~i', $first )[0];
		return trim( preg_replace( '~\s+~u', ' ', wp_strip_all_tags( $first ) ) );
	}
}
