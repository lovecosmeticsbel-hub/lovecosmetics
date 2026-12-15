<?php
/**
 * LC Таблица: a simple 2–6 column table (payment methods, prices, product comparisons) in a
 * white card; the first column is bold and can be marked up as row headers, an optional caption
 * describes the table. On mobile each row becomes a card with column labels.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Table extends Widget_Base {

	private const MAX_COLS = 6;

	protected function slug(): string {
		return 'table';
	}

	public function get_title() {
		return esc_html__( 'LC Таблица', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-table';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'таблица', 'оплата', 'цены', 'table', 'price', 'сравнение', 'comparison' ) );
	}

	protected function register_controls() {
		$this->add_heading_controls( array( 'title' => 'Способы оплаты' ) );

		$this->start_controls_section( 'section_cols', array( 'label' => esc_html__( 'Колонки', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'cols', array( 'label' => esc_html__( 'Число колонок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => '3', 'options' => array_combine( array_map( 'strval', range( 2, self::MAX_COLS ) ), array_map( 'strval', range( 2, self::MAX_COLS ) ) ) ) );
		$defaults = array( 'Способ', 'Как', 'Зачисление', '', '', '' );
		for ( $c = 1; $c <= self::MAX_COLS; $c++ ) {
			$this->add_control(
				'head_' . $c,
				array(
					/* translators: %d: column number. */
					'label'     => sprintf( esc_html__( 'Заголовок колонки %d', 'lovecosmetics-widgets' ), $c ),
					'type'      => Controls_Manager::TEXT,
					'default'   => $defaults[ $c - 1 ],
					'condition' => $c > 2 ? array( 'cols' => array_map( 'strval', range( $c, self::MAX_COLS ) ) ) : array(),
				)
			);
		}
		$this->add_control( 'row_headers', array( 'label' => esc_html__( 'Первая колонка — заголовки строк', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Для сравнительных таблиц: в первой колонке — что сравниваем (параметр или товар).', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'separator' => 'before' ) );
		$this->add_control( 'caption', array( 'label' => esc_html__( 'Подпись к таблице', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Что сравнивается и по каким данным. Видна под таблицей.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_rows', array( 'label' => esc_html__( 'Строки', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		for ( $c = 1; $c <= self::MAX_COLS; $c++ ) {
			/* translators: %d: column number. */
			$r->add_control( 'col' . $c, array( 'label' => sprintf( esc_html__( 'Колонка %d', 'lovecosmetics-widgets' ), $c ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		}
		$this->add_control(
			'rows',
			array(
				'label'       => esc_html__( 'Строки', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ col1 }}}',
				'default'     => array(
					array( 'col1' => 'Банковская карта онлайн', 'col2' => 'Visa, Mastercard, Белкарт', 'col3' => 'Сразу' ),
					array( 'col1' => 'ЕРИП', 'col2' => 'Через интернет-банкинг или инфокиоск', 'col3' => 'До 24 часов' ),
				),
			)
		);
		$this->end_controls_section();

		$this->add_heading_style_controls();
		$this->start_controls_section( 'style_table', array( 'label' => esc_html__( 'Таблица', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'table_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-table__box, {{WRAPPER}} .lc-table__row' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'line_color', array( 'label' => esc_html__( 'Цвет линий', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-table' => '--lc-table-line: {{VALUE}};' ) ) );
		$this->add_control( 'head_color', array( 'label' => esc_html__( 'Цвет заголовков колонок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-table__head, {{WRAPPER}} .lc-table__cell::before' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'head_typo', 'label' => esc_html__( 'Заголовки колонок', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-table__head' ) );
		$this->add_control( 'cell_color', array( 'label' => esc_html__( 'Цвет текста', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-table__cell' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'cell_typo', 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-table__cell' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$cols = max( 2, min( self::MAX_COLS, (int) $s['cols'] ) );
		$rows = array_filter( (array) $s['rows'], static fn( $r ) => '' !== trim( implode( '', array_map( static fn( $c ) => (string) ( $r[ 'col' . $c ] ?? '' ), range( 1, $cols ) ) ) ) );

		if ( ! $rows ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Таблица: добавьте строки.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$heads    = array_map( static fn( $c ) => (string) ( $s[ 'head_' . $c ] ?? '' ), range( 1, $cols ) );
		$has_head = '' !== trim( implode( '', $heads ) );

		echo '<div class="lc lc-table">';
		$this->render_heading();
		echo '<div class="lc-table__box"><table class="lc-table__table">';
		if ( '' !== trim( (string) ( $s['caption'] ?? '' ) ) ) {
			echo '<caption class="lc-table__caption">' . esc_html( $s['caption'] ) . '</caption>';
		}
		$row_head = 'yes' === ( $s['row_headers'] ?? '' );
		if ( $has_head ) {
			echo '<thead><tr>';
			foreach ( $heads as $head ) {
				echo '<th class="lc-table__head" scope="col">' . esc_html( $head ) . '</th>';
			}
			echo '</tr></thead>';
		}
		echo '<tbody>';
		foreach ( $rows as $row ) {
			echo '<tr class="lc-table__row elementor-repeater-item-' . esc_attr( $row['_id'] ?? '' ) . '">';
			foreach ( range( 1, $cols ) as $c ) {
				$value = (string) ( $row[ 'col' . $c ] ?? '' );
				$cell  = 1 === $c && $row_head ? 'th scope="row"' : 'td';
				printf(
					'<%1$s class="lc-table__cell" data-label="%2$s">%3$s</%4$s>',
					$cell, // phpcs:ignore WordPress.Security.EscapeOutput -- one of two literals.
					esc_attr( $heads[ $c - 1 ] ),
					1 === $c ? '<b>' . esc_html( $value ) . '</b>' : esc_html( $value ),
					strtok( $cell, ' ' )
				);
			}
			echo '</tr>';
		}
		echo '</tbody></table></div></div>';
	}
}
