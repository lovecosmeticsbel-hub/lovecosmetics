<?php
/**
 * LC Подарочные сертификаты — промо: a home page block for the gift page. Photo background, the text on
 * the left, a fan of three gift cards that opens on hover, quick links to nominals (open the gift page
 * with the sum chosen) and a link to the plastic card.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Components\Link_Target;
use LoveCosmetics\Widgets\Gift_Cards\Card_Face;
use LoveCosmetics\Widgets\Gift_Cards\Catalog;
use LoveCosmetics\Widgets\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Gift_Promo extends Widget_Base {

	/** The fan, back to front: kind, sum. */
	private const FAN = array(
		array( Catalog::CARD, 500 ),
		array( Catalog::ECERT, 200 ),
		array( Catalog::ECERT, 100 ),
	);

	protected function slug(): string {
		return 'gift-promo';
	}

	protected function extra_styles(): array {
		return array( Assets::GIFT_HANDLE );
	}

	public function get_title() {
		return esc_html__( 'LC Сертификаты — промо', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-call-to-action';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'сертификат', 'подарок', 'карта', 'промо', 'gift', 'promo' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => esc_html__( 'Содержимое', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'image', array( 'label' => esc_html__( 'Фото фона', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$this->add_control( 'eyebrow', array( 'label' => esc_html__( 'Надзаголовок', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => 'Подарок без промаха' ) );
		$this->add_control( 'title', array( 'label' => esc_html__( 'Заголовок', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Слово в [квадратных скобках] выделяется.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => 'Пусть уход [выберут сами]' ) );
		$this->add_control( 'text', array( 'label' => esc_html__( 'Текст', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'default' => 'Подарочный сертификат LoveCosmetics — от 50 до 500 Br. Электронный придёт на почту получателю, пластиковую карту привезём в конверте.' ) );
		$this->add_control( 'sums', array( 'label' => esc_html__( 'Быстрые номиналы', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Через запятую. Ведут на страницу сертификатов с выбранной суммой.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '50, 100, 200, 300, 500' ) );
		$this->add_control( 'btn_text', array( 'label' => esc_html__( 'Кнопка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Выбрать сертификат', 'separator' => 'before' ) );
		Link_Target::add_controls( $this, 'btn_', array(), esc_html__( 'Страница сертификатов', 'lovecosmetics-widgets' ) );
		$this->add_control( 'card_text', array( 'label' => esc_html__( 'Ссылка на карту', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'Нужна пластиковая карта?' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$page = (string) ( Link_Target::resolve( $s, 'btn_' )['url'] ?? '' );
		if ( '' === $page ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Сертификаты — промо: укажите страницу сертификатов.', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$title = preg_replace( '/\[(.+?)\]/u', '<span class="lc-gpromo__hl">$1</span>', esc_html( (string) $s['title'] ) );

		echo '<section class="lc lc-gpromo">';
		echo $this->photo( $s ); // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
		echo '<div class="lc-gpromo__body">';
		if ( '' !== trim( (string) $s['eyebrow'] ) ) {
			printf( '<p class="lc-gpromo__eyebrow">%s</p>', esc_html( $s['eyebrow'] ) );
		}
		printf( '<h2 class="lc-h2 lc-gpromo__title">%s</h2>', $title ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped before markup is added.
		if ( '' !== trim( (string) $s['text'] ) ) {
			printf( '<p class="lc-gpromo__text">%s</p>', esc_html( $s['text'] ) );
		}
		$this->render_sums( (string) $s['sums'], $page );
		printf( '<div class="lc-gpromo__actions"><a class="lc-btn lc-btn--primary" href="%1$s">%2$s</a>', esc_url( $page . '#lc-gift' ), esc_html( $s['btn_text'] ) );
		if ( '' !== trim( (string) $s['card_text'] ) ) {
			printf( '<a class="lc-gpromo__link" href="%1$s">%2$s <span aria-hidden="true">→</span></a>', esc_url( add_query_arg( 'lc-kind', Catalog::CARD, $page ) . '#lc-gift' ), esc_html( $s['card_text'] ) );
		}
		echo '</div></div>';
		echo '<a class="lc-gpromo__fan" href="' . esc_url( $page . '#lc-gift' ) . '" tabindex="-1" aria-hidden="true">';
		foreach ( self::FAN as $i => [ $kind, $sum ] ) {
			echo Card_Face::html( $kind, $sum, 'lc-gpromo__card lc-gpromo__card--' . ( $i + 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
		echo '</a></section>';
	}

	private function photo( array $s ): string {
		$id  = (int) ( $s['image']['id'] ?? 0 );
		$img = $id ? wp_get_attachment_image( $id, 'full', false, array( 'class' => 'lc-gpromo__img', 'alt' => '', 'sizes' => '100vw', 'loading' => 'lazy' ) ) : '';
		if ( '' === $img && ! empty( $s['image']['url'] ) ) {
			$img = sprintf( '<img class="lc-gpromo__img" src="%s" alt="" loading="lazy">', esc_url( $s['image']['url'] ) );
		}
		return '' === $img ? '' : '<div class="lc-gpromo__photo">' . $img . '</div>';
	}

	private function render_sums( string $list, string $page ): void {
		$sums = array_values( array_intersect( array_map( 'intval', preg_split( '/[\s,;]+/', $list ) ?: array() ), Catalog::SUMS ) );
		if ( ! $sums ) {
			return;
		}
		echo '<ul class="lc-gpromo__sums">';
		foreach ( $sums as $sum ) {
			printf( '<li><a class="lc-gpromo__sum" href="%1$s">%2$d <small>Br</small></a></li>', esc_url( add_query_arg( 'lc-sum', $sum, $page ) . '#lc-gift' ), (int) $sum );
		}
		echo '</ul>';
	}
}
