<?php
/**
 * HTML report of the product migrations: totals, what needs a person, the table of values, every product.
 */

namespace LoveCosmetics\Widgets\Cli;

use LoveCosmetics\Widgets\Characteristics\Attribute_Migration;
use LoveCosmetics\Widgets\Characteristics\Normalizer;
use LoveCosmetics\Widgets\Characteristics\Registry;
use LoveCosmetics\Widgets\Product_Content\Section_Migration;
use LoveCosmetics\Widgets\Product_Content\Section_Parser;

defined( 'ABSPATH' ) || exit;

final class Product_Report {

	private const STATUS = array(
		'moved'                   => 'Перенесено',
		Section_Migration::READY  => 'Готово к переносу',
		Section_Migration::MANUAL => 'Ручная проверка',
		Section_Migration::NONE   => 'Нет состава и применения в описании',
		Section_Migration::DONE   => 'Перенесено раньше',
		Section_Migration::SKIP   => 'Подарочные сертификаты (не трогаем)',
		'error'                   => 'Ошибка',
	);

	private string $title;
	private array $totals = array();
	private array $manual = array();
	private array $rows   = array();

	/** @var array<string, array<string, array{values:string[], count:int}>> Attribute => source text => target. */
	private array $values = array();

	/** Label → value nobody recognized → products. @var array<string, array<string, int>> */
	private array $unknown = array();

	public function __construct( string $title ) {
		$this->title = $title;
	}

	public function section_row( int $id, string $status, array $plan, string $source ): void {
		$this->count( self::STATUS[ $status ] ?? $status );
		$notes = array_merge( $plan['reasons'], array_map( array( Section_Parser::class, 'issue_label' ), $plan['parsed']['notes'] ?? array() ) );
		if ( in_array( $status, array( Section_Migration::MANUAL, 'error' ), true ) ) {
			$this->manual( $id, implode( '; ', $plan['reasons'] ) );
		}
		if ( ! $plan['parsed'] ) {
			return;
		}
		$cells = '';
		foreach ( array( 'Было' => $source, 'Описание' => $plan['parsed']['description'], 'Состав' => $plan['parsed']['composition'], 'Применение' => $plan['parsed']['usage'] ) as $label => $html ) {
			$cells .= '<td><b>' . esc_html( $label ) . '</b><div class="t">' . ( '' === trim( $html ) ? '<i>пусто</i>' : wp_kses_post( wpautop( $html ) ) ) . '</div></td>';
		}
		$this->rows[] = '<details><summary>' . $this->link( $id ) . ' <span class="s ' . esc_attr( $status ) . '">' . esc_html( self::STATUS[ $status ] ?? $status ) . '</span> ' . esc_html( implode( '; ', $notes ) ) . '</summary><table><tr>' . $cells . '</tr></table></details>';
	}

	public function attribute_row( int $id, array $plan, string $error ): void {
		$labels = array( Attribute_Migration::MOVE => 'в глобальный', Attribute_Migration::DROP => 'убрать', Attribute_Migration::KEEP => 'оставить текстом' );
		$keep   = array_filter( $plan, static fn( $row ) => Attribute_Migration::KEEP === $row['action'] );
		$this->count( ! $plan ? 'Товаров без текстовых атрибутов' : ( $keep ? 'Товаров переводится частично или не переводится' : 'Товаров переводится полностью' ) );
		$body = '';
		foreach ( $plan as $row ) {
			$target = $row['key'] ? Registry::all()[ $row['key'] ]['label'] : '';
			$this->count( 'Атрибутов ' . $labels[ $row['action'] ] );
			if ( Attribute_Migration::MOVE === $row['action'] ) {
				$this->values[ $row['name'] . ' → ' . $target ][ $row['text'] ] ??= array( 'values' => $row['values'], 'count' => 0 );
				++$this->values[ $row['name'] . ' → ' . $target ][ $row['text'] ]['count'];
			}
			if ( Attribute_Migration::KEEP === $row['action'] && $row['key'] ) {
				foreach ( Normalizer::normalize( $row['key'], $row['text'] )['unknown'] as $item ) {
					$this->unknown[ $target ][ $item ] = ( $this->unknown[ $target ][ $item ] ?? 0 ) + 1;
				}
			}
			$body .= '<tr class="' . esc_attr( $row['action'] ) . '"><td>' . esc_html( $row['name'] ) . '</td><td>' . esc_html( $row['text'] ) . '</td><td>' . esc_html( $labels[ $row['action'] ] ) . '</td><td>' . esc_html( $target ) . '</td><td>' . esc_html( implode( ' · ', $row['values'] ) ) . '</td><td>' . esc_html( $row['reason'] ) . '</td></tr>';
		}
		foreach ( $keep as $row ) {
			$this->manual( $id, $row['name'] . ': ' . $row['text'] . ' — ' . $row['reason'] );
		}
		if ( '' !== $error ) {
			$this->count( 'Ошибка' );
			$this->manual( $id, $error );
		}
		if ( $plan ) {
			$this->rows[] = '<details><summary>' . $this->link( $id ) . ( $keep ? ' <span class="s manual">Есть ручные</span>' : '' ) . '</summary><table><tr><th>Было</th><th>Значение</th><th>Действие</th><th>Атрибут</th><th>Станет</th><th>Причина</th></tr>' . $body . '</table></details>';
		}
	}

	/** @return array<string, int> */
	public function totals(): array {
		return $this->totals;
	}

	/** @return string[] */
	public function manual_lines(): array {
		return array_map( static fn( $row ) => $row[0] . ' ' . get_the_title( $row[0] ) . ' — ' . $row[1], $this->manual );
	}

	public function html(): string {
		$html = '<!DOCTYPE html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $this->title ) . '</title><style>body{font:14px/1.5 -apple-system,"Segoe UI",sans-serif;margin:24px;color:#222}table{border-collapse:collapse;width:100%;margin:8px 0 16px}td,th{border:1px solid #ddd;padding:6px 8px;text-align:left;vertical-align:top}details{border-bottom:1px solid #eee;padding:6px 0}summary{cursor:pointer}.t{max-height:320px;overflow:auto;font-size:13px}.s{font-size:12px;padding:1px 8px;border-radius:9px;background:#e4f3e6}.s.manual,.s.error{background:#fde2d8}tr.keep{background:#fff4ef}tr.drop{color:#777}td p{margin:0 0 6px}</style><h1>' . esc_html( $this->title ) . '</h1><p>' . esc_html( wp_date( 'd.m.Y H:i' ) ) . '</p><table style="width:auto">';
		foreach ( $this->totals as $label => $count ) {
			$html .= '<tr><td>' . esc_html( $label ) . '</td><td><b>' . (int) $count . '</b></td></tr>';
		}
		$html .= '</table>';
		if ( $this->manual ) {
			$html .= '<h2>Нужна ручная проверка</h2><table>';
			foreach ( $this->manual as [ $id, $reason ] ) {
				$html .= '<tr><td>' . $this->link( $id ) . '</td><td>' . esc_html( $reason ) . '</td></tr>';
			}
			$html .= '</table>';
		}
		if ( $this->values ) {
			$html .= '<h2>Таблица соответствий</h2><p>Неоднозначные значения — в следующем разделе.</p>' . $this->value_tables();
		}
		if ( $this->unknown ) {
			$html .= '<h2>Значения, по которым нужно решение</h2><p>Из-за них весь атрибут товара остаётся текстом.</p><table><tr><th>Атрибут</th><th>Сейчас написано</th><th>Товаров</th><th>Статус</th></tr>';
			foreach ( $this->unknown as $label => $items ) {
				arsort( $items );
				foreach ( $items as $item => $count ) {
					$html .= '<tr class="keep"><td>' . esc_html( $label ) . '</td><td>' . esc_html( (string) $item ) . '</td><td>' . (int) $count . '</td><td>Нужно решение</td></tr>';
				}
			}
			$html .= '</table>';
		}
		return $html . '<h2>Товары</h2>' . implode( "\n", $this->rows ) . '</html>';
	}

	/** Separate values: how each is written in products → what it becomes. */
	private function value_tables(): string {
		$html = '';
		foreach ( $this->values as $title => $sources ) {
			$map = array();
			foreach ( $sources as $text => $target ) {
				$items = Normalizer::items( (string) $text );
				$key   = Registry::by_name( explode( ' → ', $title )[0] );
				foreach ( $items as $item ) {
					$one   = Normalizer::normalize( (string) $key, $item );
					$value = implode( ' · ', $one['values'] );
					$map[ $value ][ $item ] = ( $map[ $value ][ $item ] ?? 0 ) + $target['count'];
				}
			}
			uasort( $map, static fn( $a, $b ) => array_sum( $b ) <=> array_sum( $a ) );
			$html .= '<details open><summary><b>' . esc_html( $title ) . '</b> — значений: ' . count( $map ) . '</summary><table><tr><th>Станет</th><th>Товаров</th><th>Сейчас написано</th><th>Статус</th></tr>';
			foreach ( $map as $value => $items ) {
				arsort( $items );
				$list  = array_map( static fn( $item, $count ) => esc_html( $item ) . ' <small>×' . (int) $count . '</small>', array_keys( $items ), $items );
				$html .= '<tr><td>' . esc_html( (string) $value ) . '</td><td>' . (int) array_sum( $items ) . '</td><td>' . implode( ', ', $list ) . '</td><td>' . ( array( (string) $value ) === array_map( 'strval', array_keys( $items ) ) ? 'Без изменений' : 'Автоматически' ) . '</td></tr>';
			}
			$html .= '</table></details>';
		}
		return $html;
	}

	private function count( string $label ): void {
		$this->totals[ $label ] = ( $this->totals[ $label ] ?? 0 ) + 1;
	}

	private function manual( int $id, string $reason ): void {
		$this->manual[] = array( $id, $reason );
	}

	private function link( int $id ): string {
		return '<a href="' . esc_url( get_permalink( $id ) ) . '">' . (int) $id . '</a> ' . esc_html( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) );
	}
}
