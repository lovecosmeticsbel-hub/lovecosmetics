<?php
/**
 * Splits one product text (HTML or plain) into description, composition and usage by its headings.
 * A heading is recognised by its words at the start of a line, whatever the markup: bold or not,
 * any case, inside <p>, <div>, <li>, <h3> or after <br>. Pure functions.
 *
 * The text is cut by raw offsets, never rebuilt: what stays and what moves keeps its lists, links
 * and formatting. Doubts are returned as issues, so that nothing ambiguous is moved silently.
 */

namespace LoveCosmetics\Widgets\Product_Content;

defined( 'ABSPATH' ) || exit;

final class Section_Parser {

	/** Issues that need a person: the migration skips such products, the editor shows a warning. */
	public const BLOCKING = array( 'composition_empty', 'composition_not_inci', 'composition_has_prose', 'usage_empty', 'usage_has_inci', 'description_has_inci', 'description_empty', 'text_lost', 'orphan_list' );

	private const BLOCK_TAGS = array( 'p', 'div', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'section', 'article', 'blockquote', 'header', 'footer', 'figure', 'hr', 'br', 'pre', 'dl', 'dt', 'dd' );

	/** Latin letters that look like Cyrillic ones. */
	private const LOOKALIKES = array( 'a' => 'а', 'b' => 'в', 'c' => 'с', 'e' => 'е', 'h' => 'н', 'k' => 'к', 'm' => 'м', 'o' => 'о', 'p' => 'р', 't' => 'т', 'x' => 'х', 'y' => 'у' );

	/** One empty thing at an edge of a fragment. */
	private const BLANK = '(?:\s|&nbsp;|\x{00A0}|\x{200B}|<!--(?:(?!-->).)*-->|<br\b[^>]*>|<(p|div|span|b|strong|em|i|u|h[1-6]|li|ul|ol)\b[^>]*>(?:\s|&nbsp;|\x{00A0}|\x{200B}|<!--(?:(?!-->).)*-->|<br\b[^>]*>)*</\1>)';

	/**
	 * @return array{description:string, composition:string, usage:string, found:string[], issues:string[], notes:string[]}
	 *         found: sections with a heading in the text; issues: codes, see issue_label(); notes: informational codes.
	 */
	public static function parse( string $html ): array {
		$events = self::headings( $html );
		$parts  = array( Section_Labels::DESCRIPTION => array(), Section_Labels::COMPOSITION => array(), Section_Labels::USAGE => array() );
		$found  = array();
		$notes  = array();
		$issues = array();
		$cut    = '';

		$first = $events ? $events[0]['open'] : strlen( $html );
		$parts[ Section_Labels::DESCRIPTION ][] = substr( $html, 0, $first );
		foreach ( $events as $i => $event ) {
			$type  = $event['type'];
			$end   = $events[ $i + 1 ]['open'] ?? strlen( $html );
			$raw   = substr( $html, $event['open'], $end - $event['open'] );
			$keep  = $event['keep'];
			if ( Section_Labels::DESCRIPTION !== $type && ! $event['continues'] ) {
				if ( in_array( $type, $found, true ) ) {
					$keep    = true;
					$notes[] = 'several_' . $type;
				}
				$found[] = $type;
			}
			if ( ! $keep ) {
				$from  = $event['label'][0] - $event['open'];
				$label = substr( $raw, $from, $event['label'][1] - $event['label'][0] );
				$cut  .= $label;
				preg_match_all( '~<[^>]+>~', $label, $tags );
				$raw = self::without_leading_blank( substr( $raw, 0, $from ) . implode( '', $tags[0] ) . substr( $raw, $from + strlen( $label ) ) );
				if ( '' === self::text( $raw ) ) {
					$issues[] = $type . '_empty';
				}
			}
			if ( preg_match( '~^\s*<li[\s>]~i', $raw ) && Section_Labels::DESCRIPTION !== $type ) {
				$issues[] = 'orphan_list';
			}
			$parts[ $type ][] = $raw;
		}

		$out = array();
		foreach ( $parts as $type => $list ) {
			$out[ $type ] = self::tidy( implode( "\n", array_filter( array_map( 'force_balance_tags', $list ), static fn( $p ) => '' !== trim( $p ) ) ) );
		}
		$out['found']  = array_values( array_unique( $found ) );
		$out['issues'] = array_values( array_unique( array_merge( $issues, self::doubts( $out, $html, $cut ) ) ) );
		$out['notes']  = array_values( array_unique( $notes ) );
		return $out;
	}

	/** True when the text can be split without a person looking at it. */
	public static function is_safe( array $parsed ): bool {
		return ! array_intersect( $parsed['issues'], self::BLOCKING );
	}

	public static function issue_label( string $code ): string {
		$labels = array(
			'composition_empty'     => __( 'после заголовка «Состав» нет текста', 'lovecosmetics-widgets' ),
			'composition_not_inci'  => __( 'раздел «Состав» не похож на список ингредиентов', 'lovecosmetics-widgets' ),
			'composition_has_prose' => __( 'в разделе «Состав» есть обычный текст', 'lovecosmetics-widgets' ),
			'usage_empty'           => __( 'после заголовка «Применение» нет текста', 'lovecosmetics-widgets' ),
			'usage_has_inci'        => __( 'внутри «Применения» есть список ингредиентов без заголовка', 'lovecosmetics-widgets' ),
			'description_has_inci'  => __( 'в описании есть список ингредиентов без заголовка', 'lovecosmetics-widgets' ),
			'description_empty'     => __( 'после переноса описание станет пустым', 'lovecosmetics-widgets' ),
			'text_lost'             => __( 'текст после разделения не совпал с исходным', 'lovecosmetics-widgets' ),
			'orphan_list'           => __( 'заголовок раздела находится внутри списка', 'lovecosmetics-widgets' ),
			'several_composition'   => __( 'несколько составов — перенесены вместе, со своими заголовками', 'lovecosmetics-widgets' ),
			'several_usage'         => __( 'несколько разделов применения — перенесены вместе', 'lovecosmetics-widgets' ),
		);
		return $labels[ $code ] ?? $code;
	}

	/** Visible text on one line. */
	public static function text( string $html ): string {
		$html = preg_replace( '~<(?:/?(?:' . implode( '|', self::BLOCK_TAGS ) . '))\b[^>]*>~i', ' ', $html );
		return trim( (string) preg_replace( '~[\s\x{00A0}\x{200B}]+~u', ' ', html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	/** A list of ingredients in Latin: «Water, Glycerin, Niacinamide…». */
	public static function looks_like_inci( string $text, int $min_items = 6 ): bool {
		return substr_count( $text, ',' ) + 1 >= $min_items && self::latin_share( $text ) > 0.7;
	}

	/* ── Headings ─────────────────────────────────────────────────── */

	/**
	 * @return array<int, array{type:string, open:int, label:array{0:int,1:int}, keep:bool, continues:bool}>
	 *         open: where the fragment starts, with the opening tags of its heading; label: raw range of the heading.
	 */
	private static function headings( string $html ): array {
		$patterns = Section_Labels::patterns();
		$lines    = self::lines( $html );
		$events   = array();
		$current  = Section_Labels::DESCRIPTION;
		foreach ( $lines as $n => $line ) {
			$following = $line['text'] . ' ' . ( $lines[ $n + 1 ]['text'] ?? '' ) . ' ' . ( $lines[ $n + 2 ]['text'] ?? '' );
			foreach ( self::match_line( $line, $patterns, $following ) as $match ) {
				$type      = $match['type'];
				$continues = false;
				if ( Section_Labels::CAUTION === $type ) {
					if ( Section_Labels::COMPOSITION !== $current ) {
						continue;
					}
					$type          = Section_Labels::USAGE;
					$continues     = true;
					$match['keep'] = true;
				}
				if ( Section_Labels::DESCRIPTION === $type ) {
					if ( Section_Labels::DESCRIPTION === $current ) {
						continue;
					}
					$match['keep'] = true;
				}
				$events[] = array( 'type' => $type, 'open' => $match['open'], 'label' => $match['label'], 'keep' => $match['keep'], 'continues' => $continues );
				$current  = $type;
			}
		}
		return $events;
	}

	/** Headings of one line: at its start, or after the end of a sentence («…лица. Состав: Water, …»). */
	private static function match_line( array $line, array $patterns, string $following ): array {
		$found = array();
		$lower = str_replace( 'ё', 'е', mb_strtolower( $line['text'] ) );
		$cyr   = strtr( $lower, self::LOOKALIKES );
		foreach ( $patterns as $type => $body ) {
			foreach ( array( $lower, $cyr ) as $text ) {
				if ( preg_match( '~^[^\p{L}\p{N}(]{0,6}' . $body . '(?:\s*\([^)]{0,60}\))?(\s*(?:[:：]|[—–-](?=\s)|$))?~u', $text, $m ) ) {
					$length = mb_strlen( $m[0] );
					$closed = isset( $m[1] ) || self::bold_ends_at( $line, $length );
					if ( $closed ) {
						$found[] = array( 'type' => $type, 'open' => $line['open'], 'label' => array( $line['offsets'][0], $line['ends'][ $length - 1 ] ), 'keep' => false );
						break 2;
					}
				}
			}
		}
		// «Состав шампуня: Water, …» — a set: the heading says whose composition it is and stays in the text.
		if ( ! $found && preg_match( '~^(?:обновленный )?состав [^:.,]{2,60}[:：]~u', $cyr ) && self::looks_like_inci( $following ) ) {
			$found[] = array( 'type' => Section_Labels::COMPOSITION, 'open' => $line['open'], 'label' => array( $line['offsets'][0], $line['offsets'][0] ), 'keep' => true );
		}
		foreach ( array( Section_Labels::COMPOSITION => 'состав|ingredients', Section_Labels::USAGE => 'способ применения|how to use' ) as $type => $words ) {
			if ( preg_match( '~[.!?)]\s*(?=(' . $words . ')\s*[:：])~u', $lower, $m, PREG_OFFSET_CAPTURE ) ) {
				$at = mb_strlen( substr( $lower, 0, $m[1][1] ) );
				$to = $at + mb_strlen( $m[1][0] );
				while ( preg_match( '~[\s:：]~u', mb_substr( $lower, $to, 1 ) ) && ! preg_match( '~[:：]~u', mb_substr( $lower, $to - 1, 1 ) ) ) {
					++$to;
				}
				if ( Section_Labels::USAGE === $type || self::looks_like_inci( mb_substr( $line['text'], $to ) ) ) {
					$found[] = array( 'type' => $type, 'open' => $line['offsets'][ $at ], 'label' => array( $line['offsets'][ $at ], $line['ends'][ $to - 1 ] ), 'keep' => false );
				}
			}
		}
		usort( $found, static fn( $a, $b ) => $a['open'] <=> $b['open'] );
		return $found;
	}

	/**
	 * Visible lines with raw offsets of every character.
	 *
	 * @return array<int, array{text:string, offsets:int[], ends:int[], open:int, bold:int[]}>
	 */
	private static function lines( string $html ): array {
		preg_match_all( '~<!--.*?-->|</?[a-zA-Z][^>]*>|&(?:\#\d+|\#x[0-9a-fA-F]+|[a-zA-Z][a-zA-Z0-9]*);|\r?\n|.~us', $html, $m, PREG_OFFSET_CAPTURE );
		$lines = array();
		$line  = null;
		$open  = null;
		$flush = static function () use ( &$lines, &$line ): void {
			if ( $line ) {
				$lines[] = $line;
			}
			$line = null;
		};
		foreach ( $m[0] as [ $token, $offset ] ) {
			if ( '<' === $token[0] && strlen( $token ) > 1 ) {
				if ( ! preg_match( '~^<(/?)([a-zA-Z][a-zA-Z0-9]*)~', $token, $tag ) ) {
					continue;
				}
				$name  = strtolower( $tag[2] );
				$block = in_array( $name, self::BLOCK_TAGS, true );
				if ( $block ) {
					$flush();
				} elseif ( $line && '' !== $tag[1] && in_array( $name, array( 'b', 'strong' ), true ) ) {
					$line['bold'][] = mb_strlen( $line['text'] );
				}
				if ( '' !== $tag[1] || in_array( $name, array( 'br', 'hr' ), true ) ) {
					$open = null;
				} elseif ( null === $open ) {
					$open = $offset;
				}
				continue;
			}
			if ( "\n" === $token || "\r\n" === $token ) {
				$flush();
				continue;
			}
			$char  = '&' === $token[0] && strlen( $token ) > 1 ? html_entity_decode( $token, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $token;
			$char  = 1 === mb_strlen( $char ) ? $char : '?';
			$blank = (bool) preg_match( '~^[\s\x{00A0}\x{200B}\x{FEFF}]$~u', $char );
			if ( ! $line ) {
				if ( $blank ) {
					continue;
				}
				$line = array( 'text' => '', 'offsets' => array(), 'ends' => array(), 'open' => $open ?? $offset, 'bold' => array() );
			}
			if ( ! $blank ) {
				$open = null;
			}
			$line['text']     .= $blank ? ' ' : $char;
			$line['offsets'][] = $offset;
			$line['ends'][]    = $offset + strlen( $token );
		}
		$flush();
		return $lines;
	}

	private static function bold_ends_at( array $line, int $length ): bool {
		$tail = mb_substr( $line['text'], 0, $length );
		return (bool) array_intersect( $line['bold'], array( $length, mb_strlen( rtrim( $tail ) ), $length + 1 ) );
	}

	/* ── Checks ───────────────────────────────────────────────────── */

	private static function doubts( array $out, string $html, string $cut ): array {
		$issues = array();
		if ( self::characters( $html ) !== self::characters( $cut . ' ' . $out['description'] . ' ' . $out['composition'] . ' ' . $out['usage'] )
			|| self::media( $html ) !== self::media( $out['description'] . $out['composition'] . $out['usage'] ) ) {
			$issues[] = 'text_lost';
		}
		if ( ! $out['found'] ) {
			return self::has_inci_line( $out['description'] ) ? array_merge( $issues, array( 'description_has_inci' ) ) : $issues;
		}
		if ( '' === self::text( $out['description'] ) ) {
			$issues[] = 'description_empty';
		}
		$composition = self::text( $out['composition'] );
		if ( '' !== $composition && self::latin_share( $composition ) < 0.6 && ! self::is_plain_list( $composition ) ) {
			$issues[] = 'composition_not_inci';
		} elseif ( self::has_prose_line( $out['composition'] ) && ! self::is_plain_list( $composition ) ) {
			$issues[] = 'composition_has_prose';
		}
		foreach ( array( 'usage', 'description' ) as $field ) {
			if ( self::has_inci_line( $out[ $field ] ) ) {
				$issues[] = $field . '_has_inci';
			}
		}
		return $issues;
	}

	private static function has_inci_line( string $html ): bool {
		foreach ( self::lines( $html ) as $line ) {
			if ( self::looks_like_inci( $line['text'], 8 ) ) {
				return true;
			}
		}
		return false;
	}

	private static function has_prose_line( string $html ): bool {
		foreach ( self::lines( $html ) as $line ) {
			// «Состав может отличаться в зависимости от оттенка» belongs to the composition.
			if ( mb_strlen( $line['text'] ) > 40 && self::latin_share( $line['text'] ) < 0.4 && ! preg_match( '~^\W*состав\s~iu', $line['text'] ) ) {
				return true;
			}
		}
		return false;
	}

	/** Ingredients written in Russian: a long enumeration of short items without sentences. */
	private static function is_plain_list( string $text ): bool {
		$items = array_map( 'trim', explode( ',', rtrim( $text, ' .' ) ) );
		return count( $items ) >= 8 && max( array_map( 'mb_strlen', $items ) ) <= 60 && ! preg_match( '~[.!?]\s+\p{Lu}~u', $text );
	}

	/** Share of Latin letters among all letters. */
	private static function latin_share( string $text ): float {
		$latin = preg_match_all( '~[a-z]~i', $text );
		$other = preg_match_all( '~\p{Cyrillic}~u', $text );
		return $latin + $other > 0 ? $latin / ( $latin + $other ) : 0.0;
	}

	/** @return array<int,int> How many times each visible byte occurs, whitespace aside. */
	private static function characters( string $html ): array {
		return count_chars( str_replace( ' ', '', self::text( $html ) ), 1 );
	}

	/** @return array<string,int> Things that must survive the cut. */
	private static function media( string $html ): array {
		$count = array();
		foreach ( array( 'a', 'img', 'li', 'iframe', 'table' ) as $tag ) {
			$count[ $tag ] = preg_match_all( '~<' . $tag . '[\s>/]~i', $html );
		}
		return $count;
	}

	/* ── Fragments ────────────────────────────────────────────────── */

	/** After the heading is taken out: its empty wrappers, line breaks and a leftover colon. */
	private static function without_leading_blank( string $html ): string {
		do {
			$before = $html;
			$html   = (string) preg_replace( '~^((?:\s*<(?!br|/)[a-z][^>]*>)*)' . str_replace( '\1', '\2', self::BLANK ) . '~isu', '$1', $html );
			$html   = (string) preg_replace( '~^((?:\s*</?[a-z][^>]*>)*)\s*[:：]\s*~iu', '$1', $html );
		} while ( $before !== $html );
		return $html;
	}

	/** Without empty paragraphs and line breaks at both ends. */
	private static function tidy( string $html ): string {
		$html = (string) preg_replace( '~^' . self::BLANK . '+~isu', '', $html );
		do {
			$before = $html;
			$html   = (string) preg_replace( '~' . self::BLANK . '+((?:\s*</[a-z][a-z0-9]*>)*)\s*$~isu', '$2', $html );
		} while ( $before !== $html );
		return trim( $html );
	}
}
