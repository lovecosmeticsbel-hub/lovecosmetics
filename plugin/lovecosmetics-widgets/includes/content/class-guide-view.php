<?php
/**
 * Markup of a description read by Guide_Parser: a lead paragraph, numbered step cards,
 * task → product recommendation cards, and a FAQ accordion (native <details>, the same look as
 * «LC Вопросы и ответы»). Headings keep their levels (H2 sections, H3 questions) for search engines.
 * All HTML from the description passes wp_kses_post.
 */

namespace LoveCosmetics\Widgets\Content;

defined( 'ABSPATH' ) || exit;

final class Guide_View {

	private const SECTIONS = array(
		'intro' => 'intro',
		'steps' => 'steps',
		'tips'  => 'tips',
		'faq'   => 'faq',
		'prose' => 'prose',
	);

	/** @param array<int,array<string,mixed>> $blocks Guide_Parser::parse(). */
	public static function render( array $blocks ): string {
		$html = '';
		foreach ( $blocks as $block ) {
			$method = self::SECTIONS[ $block['type'] ?? '' ] ?? null;
			if ( $method ) {
				$html .= self::$method( $block );
			}
		}
		return '<div class="lc lc-guide">' . $html . '</div>';
	}

	private static function intro( array $block ): string {
		return '<div class="lc-guide__intro">' . wp_kses_post( $block['html'] ) . '</div>';
	}

	private static function head( array $block ): string {
		$lead = '' !== ( $block['lead'] ?? '' ) ? '<div class="lc-guide__lead">' . wp_kses_post( $block['lead'] ) . '</div>' : '';
		return '<header class="lc-guide__head"><h2 class="lc-guide__title">' . wp_kses_post( $block['title'] ) . '</h2>' . $lead . '</header>';
	}

	private static function steps( array $block ): string {
		$total = count( $block['items'] );
		$html  = '<section class="lc-guide__sec lc-guide__sec--steps">' . self::head( $block ) . '<ol class="lc-guide__steps" style="--lc-guide-n:' . (int) $total . '">';
		foreach ( $block['items'] as $i => $item ) {
			$html .= '<li class="lc-guide__step"><span class="lc-guide__num" aria-hidden="true">' . ( $i + 1 ) . '</span><div class="lc-guide__card-body">'
				. ( '' !== $item['title'] ? '<p class="lc-guide__step-title">' . wp_kses_post( $item['title'] ) . '</p>' : '' )
				. '<p class="lc-guide__text">' . wp_kses_post( $item['body'] ) . '</p></div></li>';
		}
		return $html . '</ol></section>';
	}

	private static function tips( array $block ): string {
		$html = '<section class="lc-guide__sec lc-guide__sec--tips">' . self::head( $block ) . '<ul class="lc-guide__tips">';
		foreach ( $block['items'] as $item ) {
			$html .= '<li class="lc-guide__tip">'
				. ( '' !== $item['title'] ? '<p class="lc-guide__tip-title">' . wp_kses_post( $item['title'] ) . '</p>' : '' )
				. '<p class="lc-guide__text">' . wp_kses_post( $item['body'] ) . '</p></li>';
		}
		return $html . '</ul></section>';
	}

	/** Questions as <details>; the first one open so the block reads as answers, not a wall of headings. */
	private static function faq( array $block ): string {
		$html = '<section class="lc-guide__sec lc-guide__sec--faq">' . self::head( $block ) . '<div class="lc-faq"><div class="lc-faq__list">';
		foreach ( $block['items'] as $i => $item ) {
			$html .= sprintf(
				'<details class="lc-faq__item"%1$s><summary class="lc-faq__q"><h3 class="lc-faq__q-text">%2$s</h3><span class="lc-faq__ico" aria-hidden="true"></span></summary><div class="lc-faq__a">%3$s</div></details>',
				0 === $i ? ' open' : '',
				esc_html( $item['question'] ),
				wp_kses_post( $item['answer'] )
			);
		}
		return $html . '</div></div></section>';
	}

	private static function prose( array $block ): string {
		return '<section class="lc-guide__sec lc-guide__sec--prose lc-prose"><h2>' . wp_kses_post( $block['title'] ) . '</h2>' . wp_kses_post( $block['html'] ) . '</section>';
	}
}
