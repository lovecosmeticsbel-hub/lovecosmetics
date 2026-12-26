<?php
/**
 * Reads the HTML of a category or brand description («Здесь собран…», «С чего начать уход»,
 * «Что добавить под задачу», «Частые вопросы») into blocks Guide_View can draw:
 *   intro — what comes before the first H2;
 *   steps — an H2 over a numbered list;
 *   tips  — an H2 over a bulleted list;
 *   faq   — an H2 over H3 questions, each followed by its answer;
 *   prose — any other H2 section, kept as it is.
 * A list item that opens with a link or a short label and a colon or full stop («Очищение. …»,
 * «Не хватает увлажнения: …») gets that part as its title. The texts and links are not changed:
 * the owner keeps editing the description in WooCommerce.
 */

namespace LoveCosmetics\Widgets\Content;

defined( 'ABSPATH' ) || exit;

final class Guide_Parser {

	/** A label before «:» longer than this is a sentence, not a title. */
	private const LABEL_MAX = 60;

	/**
	 * @return array<int,array<string,mixed>> Blocks; empty when the text has no H2 sections
	 *                                         (nothing to structure — show it as prose).
	 */
	public static function parse( string $html ): array {
		$root = self::root( $html );
		if ( ! $root ) {
			return array();
		}
		$intro    = array();
		$sections = array();
		$current  = null;
		foreach ( iterator_to_array( $root->childNodes ) as $node ) {
			if ( self::is( $node, 'h2' ) ) {
				if ( null !== $current ) {
					$sections[] = $current;
				}
				$current = array( 'title' => self::inner( $node ), 'nodes' => array() );
				continue;
			}
			if ( self::blank( $node ) ) {
				continue;
			}
			if ( null === $current ) {
				$intro[] = $node;
			} else {
				$current['nodes'][] = $node;
			}
		}
		if ( null !== $current ) {
			$sections[] = $current;
		}
		if ( ! $sections ) {
			return array();
		}

		$blocks = array();
		if ( $intro ) {
			$blocks[] = array( 'type' => 'intro', 'html' => self::outer( $intro ) );
		}
		foreach ( $sections as $section ) {
			$blocks[] = self::section( $section['title'], $section['nodes'] );
		}
		return $blocks;
	}

	private static function section( string $title, array $nodes ): array {
		$lists = array_values( array_filter( $nodes, static fn( $n ) => self::is( $n, 'ol' ) || self::is( $n, 'ul' ) ) );
		$last  = end( $nodes );
		// One list closing the section, maybe with a short lead before it.
		if ( 1 === count( $lists ) && $last === $lists[0] ) {
			$lead = array_slice( $nodes, 0, -1 );
			if ( ! array_filter( $lead, static fn( $n ) => ! self::is( $n, 'p' ) ) ) {
				return array(
					'type'  => self::is( $last, 'ol' ) ? 'steps' : 'tips',
					'title' => $title,
					'lead'  => self::outer( $lead ),
					'items' => self::items( $last ),
				);
			}
		}
		if ( $nodes && self::is( $nodes[0], 'h3' ) ) {
			return array( 'type' => 'faq', 'title' => $title, 'items' => self::questions( $nodes ) );
		}
		return array( 'type' => 'prose', 'title' => $title, 'html' => self::outer( $nodes ) );
	}

	/** @return array<int,array{title:string,body:string}> */
	private static function items( \DOMElement $list ): array {
		$items = array();
		foreach ( $list->childNodes as $li ) {
			if ( self::is( $li, 'li' ) ) {
				$items[] = self::split_item( $li );
			}
		}
		return $items;
	}

	/** «<a>Очищение</a>. Утром…» or «Не хватает увлажнения: <a>тонер</a>…» → title + body. */
	private static function split_item( \DOMElement $li ): array {
		$children = array_values( array_filter( iterator_to_array( $li->childNodes ), static fn( $n ) => ! self::blank( $n ) ) );
		$first    = $children[0] ?? null;
		$second   = $children[1] ?? null;

		if ( $first instanceof \DOMElement && in_array( $first->nodeName, array( 'a', 'strong', 'b' ), true )
			&& $second instanceof \DOMText && preg_match( '/^\s*[.:]\s*/u', $second->data, $m ) ) {
			$rest = array_slice( $children, 2 );
			$tail = mb_substr( $second->data, mb_strlen( $m[0] ) );
			return array(
				'title' => self::html( $first ),
				'body'  => self::capital( esc_html( $tail ) . self::outer( $rest ) ),
			);
		}
		if ( $first instanceof \DOMText ) {
			$colon = mb_strpos( $first->data, ':' );
			if ( false !== $colon && $colon > 0 && $colon <= self::LABEL_MAX ) {
				$tail = ltrim( mb_substr( $first->data, $colon + 1 ) );
				return array(
					'title' => esc_html( trim( mb_substr( $first->data, 0, $colon ) ) ),
					'body'  => self::capital( esc_html( $tail ) . self::outer( array_slice( $children, 1 ) ) ),
				);
			}
		}
		return array( 'title' => '', 'body' => self::inner( $li ) );
	}

	/** @return array<int,array{question:string,answer:string}> */
	private static function questions( array $nodes ): array {
		$items = array();
		foreach ( $nodes as $node ) {
			if ( self::is( $node, 'h3' ) ) {
				$items[] = array( 'question' => trim( $node->textContent ), 'answer' => array() );
				continue;
			}
			$items[ count( $items ) - 1 ]['answer'][] = $node;
		}
		foreach ( $items as &$item ) {
			$item['answer'] = self::outer( $item['answer'] );
		}
		return $items;
	}

	/** First letter of a body upper-case when the label before it ended with «:» («тонер…» stays; «для…» → «Для…»). */
	private static function capital( string $html ): string {
		return (string) preg_replace_callback( '/^(\s*)(\p{Ll})/u', static fn( $m ) => $m[1] . mb_strtoupper( $m[2] ), $html );
	}

	private static function root( string $html ): ?\DOMElement {
		if ( '' === trim( $html ) ) {
			return null;
		}
		$doc  = new \DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$ok   = $doc->loadHTML( '<?xml encoding="utf-8"?><div id="lc-guide-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$root = $ok ? $doc->getElementById( 'lc-guide-root' ) : null;
		return $root instanceof \DOMElement ? $root : null;
	}

	private static function is( $node, string $tag ): bool {
		return $node instanceof \DOMElement && $tag === strtolower( $node->nodeName );
	}

	private static function blank( \DOMNode $node ): bool {
		return ( $node instanceof \DOMText && '' === trim( $node->data ) ) || $node instanceof \DOMComment;
	}

	private static function html( \DOMNode $node ): string {
		return (string) $node->ownerDocument->saveHTML( $node );
	}

	private static function inner( \DOMNode $node ): string {
		return self::outer( iterator_to_array( $node->childNodes ) );
	}

	/** @param \DOMNode[] $nodes */
	private static function outer( array $nodes ): string {
		return trim( implode( '', array_map( array( self::class, 'html' ), $nodes ) ) );
	}
}
