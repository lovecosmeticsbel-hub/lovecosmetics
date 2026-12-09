<?php
/**
 * LC Сертификаты: grid of declaration cards (a decorative document with a seal, brand name
 * and caption). A card opens the attached file or link in a new tab when one is set.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use LoveCosmetics\Widgets\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Certificates extends Widget_Base {

	private const DOC_LINES = 7;

	protected function slug(): string {
		return 'certificates';
	}

	public function get_title() {
		return esc_html__( 'LC Сертификаты', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-document-file';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'сертификаты', 'декларации', 'документы', 'certificates', 'documents' ) );
	}

	protected function register_controls() {
		$this->add_heading_controls();

		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Документы', 'lovecosmetics-widgets' ) ) );
		$r = new Repeater();
		$r->add_control( 'brand', array( 'label' => esc_html__( 'Бренд', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'caption', array( 'label' => esc_html__( 'Подпись', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => 'Декларация ЕАЭС · до 2028' ) );
		$r->add_control(
			'source',
			array(
				'label'   => esc_html__( 'Открывает', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none' => esc_html__( 'Ничего', 'lovecosmetics-widgets' ),
					'file' => esc_html__( 'Файл из медиатеки (PDF или фото)', 'lovecosmetics-widgets' ),
					'url'  => esc_html__( 'Ссылку', 'lovecosmetics-widgets' ),
				),
			)
		);
		$r->add_control( 'file', array( 'label' => esc_html__( 'Файл', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'media_types' => array( 'image', 'application/pdf' ), 'default' => array( 'url' => '' ), 'condition' => array( 'source' => 'file' ) ) );
		$r->add_control( 'url', array( 'label' => esc_html__( 'Ссылка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'options' => false, 'condition' => array( 'source' => 'url' ) ) );
		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Документы', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ brand }}}',
				'default'     => array(
					array( 'brand' => 'Anua' ),
					array( 'brand' => 'Beauty of Joseon' ),
					array( 'brand' => 'COSRX' ),
					array( 'brand' => 'Medicube' ),
				),
			)
		);
		$this->add_control( 'seal', array( 'label' => esc_html__( 'Текст печати', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Пробел — перенос строки.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'ЕАЭС ✓', 'separator' => 'before' ) );
		$this->add_control( 'open_label', array( 'label' => esc_html__( 'Подсказка для экранных дикторов', 'lovecosmetics-widgets' ), 'description' => esc_html__( '{brand} — название бренда.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => 'Открыть документ {brand} в новой вкладке' ) );
		$this->add_responsive_control( 'columns', array( 'label' => esc_html__( 'Колонок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 6, 'default' => 4, 'tablet_default' => 3, 'mobile_default' => 2, 'selectors' => array( '{{WRAPPER}} .lc-certs__list' => '--lc-cols: {{VALUE}};' ) ) );
		$this->end_controls_section();

		$this->add_heading_style_controls();
		$this->start_controls_section( 'style_card', array( 'label' => esc_html__( 'Карточка', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'card_bg', array( 'label' => esc_html__( 'Фон', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cert' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'doc_bg', array( 'label' => esc_html__( 'Фон документа', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cert__doc' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'seal_color', array( 'label' => esc_html__( 'Цвет печати', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cert__seal' => 'color: {{VALUE}}; border-color: {{VALUE}};' ) ) );
		$this->add_control( 'brand_color', array( 'label' => esc_html__( 'Цвет бренда', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .lc-cert__brand' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'brand_typo', 'label' => esc_html__( 'Бренд', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-cert__brand' ) );
		$this->add_control( 'caption_color', array( 'label' => esc_html__( 'Цвет подписи', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-cert__caption' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'caption_typo', 'label' => esc_html__( 'Подпись', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-cert__caption' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = array_filter( (array) $s['items'], static fn( $i ) => '' !== trim( (string) ( $i['brand'] ?? '' ) ) );

		if ( ! $items ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Сертификаты: добавьте документы.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$doc = $this->doc_html( (string) $s['seal'] );

		echo '<div class="lc lc-certs">';
		$this->render_heading();
		echo '<ul class="lc-certs__list">';
		foreach ( $items as $item ) {
			$url  = $this->file_url( $item );
			$body = $doc
				. '<b class="lc-cert__brand">' . esc_html( $item['brand'] ) . '</b>'
				. ( '' !== trim( (string) $item['caption'] ) ? '<span class="lc-cert__caption">' . esc_html( $item['caption'] ) . '</span>' : '' );
			echo '<li class="lc-certs__item elementor-repeater-item-' . esc_attr( $item['_id'] ?? '' ) . '">';
			if ( '' === $url ) {
				echo '<div class="lc-cert">' . $body . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			} else {
				printf(
					'<a class="lc-cert lc-cert--link" href="%1$s" target="_blank" rel="noopener" aria-label="%2$s">%3$s</a>',
					esc_url( $url ),
					esc_attr( str_replace( '{brand}', (string) $item['brand'], (string) $s['open_label'] ) ),
					$body // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
				);
			}
			echo '</li>';
		}
		echo '</ul></div>';
	}

	/** Decorative document: text lines and a round seal. */
	private function doc_html( string $seal ): string {
		$seal = str_replace( ' ', '<br>', esc_html( trim( $seal ) ) );
		return '<span class="lc-cert__doc" aria-hidden="true">' . str_repeat( '<i></i>', self::DOC_LINES )
			. ( '' !== $seal ? '<span class="lc-cert__seal">' . $seal . '</span>' : '' ) . '</span>';
	}

	private function file_url( array $item ): string {
		$sources = array(
			'file' => static function () use ( $item ): string {
				$id = (int) ( $item['file']['id'] ?? 0 );
				return $id ? (string) wp_get_attachment_url( $id ) : (string) ( $item['file']['url'] ?? '' );
			},
			'url'  => static fn(): string => (string) ( $item['url']['url'] ?? '' ),
		);
		return isset( $sources[ $item['source'] ?? '' ] ) ? $sources[ $item['source'] ]() : '';
	}
}
