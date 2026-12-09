<?php
/**
 * Table of contents of an article: every <h2> of the text gets an anchor id (kept when the
 * author set one) and becomes an item of the list.
 */

namespace LoveCosmetics\Widgets\Blog;

defined( 'ABSPATH' ) || exit;

final class Toc {

	/**
	 * @return array{html:string, items:array<int,array{id:string,title:string}>}
	 */
	public static function build( string $html ): array {
		$items = array();
		$used  = array();
		$html  = (string) preg_replace_callback(
			'~<h2(\s[^>]*)?>(.*?)</h2>~is',
			static function ( array $m ) use ( &$items, &$used ): string {
				$attrs = (string) ( $m[1] ?? '' );
				$title = trim( wp_strip_all_tags( $m[2] ) );
				if ( '' === $title ) {
					return $m[0];
				}
				if ( preg_match( '~\sid=(["\'])(.*?)\1~i', $attrs, $id ) ) {
					$anchor = $id[2];
				} else {
					$anchor = self::unique( self::slug( $title, count( $items ) + 1 ), $used );
					$attrs .= ' id="' . esc_attr( $anchor ) . '"';
				}
				$used[ $anchor ] = true;
				$items[]         = array( 'id' => $anchor, 'title' => $title );
				return '<h2' . $attrs . '>' . $m[2] . '</h2>';
			},
			$html
		);
		return array( 'html' => $html, 'items' => $items );
	}

	/** A Latin title gives a readable anchor («spf-50»); others are numbered («section-2»). */
	private static function slug( string $title, int $n ): string {
		$slug = sanitize_title( $title );
		return preg_match( '~^[a-z0-9-]+$~', $slug ) && '' !== trim( $slug, '-' ) ? $slug : 'section-' . $n;
	}

	private static function unique( string $anchor, array $used ): string {
		$candidate = $anchor;
		for ( $i = 2; isset( $used[ $candidate ] ); $i++ ) {
			$candidate = $anchor . '-' . $i;
		}
		return $candidate;
	}
}
