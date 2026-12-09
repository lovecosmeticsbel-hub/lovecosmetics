<?php
/**
 * FAQ data: groups the flat Q/A repeater of «LC Вопросы и ответы» by its "group" field
 * and builds the schema.org FAQPage JSON-LD for it.
 */

namespace LoveCosmetics\Widgets\Content;

defined( 'ABSPATH' ) || exit;

final class Faq_Data {

	/**
	 * Consecutive items share a group; an item with an empty group continues the previous one.
	 *
	 * @param array<int,array<string,mixed>> $items Repeater rows: group, question, answer, _id.
	 * @return array<int,array{title:string,items:array<int,array<string,mixed>>}>
	 */
	public static function groups( array $items ): array {
		$groups = array();
		foreach ( $items as $item ) {
			$question = trim( (string) ( $item['question'] ?? '' ) );
			if ( '' === $question ) {
				continue;
			}
			$title = trim( (string) ( $item['group'] ?? '' ) );
			$last  = array_key_last( $groups );
			if ( null === $last || ( '' !== $title && $title !== $groups[ $last ]['title'] ) ) {
				$groups[] = array( 'title' => $title, 'items' => array() );
				$last     = array_key_last( $groups );
			}
			$groups[ $last ]['items'][] = $item;
		}
		return $groups;
	}

	/** FAQPage JSON, safe to print inside a script tag (tags are \u-escaped). */
	public static function json_ld( array $groups ): string {
		$entities = array();
		foreach ( $groups as $group ) {
			foreach ( $group['items'] as $item ) {
				$entities[] = array(
					'@type'          => 'Question',
					'name'           => wp_strip_all_tags( (string) $item['question'] ),
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => trim( wp_strip_all_tags( (string) ( $item['answer'] ?? '' ) ) ),
					),
				);
			}
		}
		if ( ! $entities ) {
			return '';
		}
		$data = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		);
		return (string) wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP );
	}
}
