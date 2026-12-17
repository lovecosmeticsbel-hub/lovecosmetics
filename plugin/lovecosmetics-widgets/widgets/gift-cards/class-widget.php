<?php
/**
 * LC Подарочные сертификаты: the gift page form. A live card preview on the left; on the right the kind
 * (electronic certificate by e-mail or plastic card with delivery), the nominal, from/to/e-mail/wish and
 * two buttons — to the cart or straight to checkout. Posts to Gift_Cards\Purchase, so it works without
 * JavaScript; script.js only updates the preview and shows the e-mail field for the electronic kind.
 * ?lc-kind=card&lc-sum=200 in the address preselects (links from the home page block).
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Components\Icons;
use LoveCosmetics\Widgets\Gift_Cards\Card_Face;
use LoveCosmetics\Widgets\Gift_Cards\Catalog;
use LoveCosmetics\Widgets\Gift_Cards\Gift_Note;
use LoveCosmetics\Widgets\Gift_Cards\Purchase;
use LoveCosmetics\Widgets\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Gift_Cards extends Widget_Base {

	/** Editable texts: key => [label, default]. */
	private const TEXTS = array(
		'step_kind'      => array( 'Шаг 1', 'Что дарим' ),
		'ecert_title'    => array( 'Электронный — название', 'Электронный сертификат' ),
		'ecert_text'     => array( 'Электронный — подпись', 'Придёт на почту получателю' ),
		'card_title'     => array( 'Карта — название', 'Подарочная карта' ),
		'card_text'      => array( 'Карта — подпись', 'Доставим как обычный заказ' ),
		'step_sum'       => array( 'Шаг 2', 'Номинал' ),
		'step_note'      => array( 'Шаг 3', 'Кому дарим' ),
		'from'           => array( 'Поле «От кого»', 'От кого' ),
		'from_ph'        => array( 'Подсказка «От кого»', 'Ваше имя' ),
		'to'             => array( 'Поле «Кому»', 'Кому' ),
		'to_ph'          => array( 'Подсказка «Кому»', 'Имя получателя' ),
		'email'          => array( 'Поле «Почта»', 'Почта получателя' ),
		'email_hint'     => array( 'Подсказка к почте', 'Отправим сертификат с вашим пожеланием' ),
		'message'        => array( 'Поле «Пожелание»', 'Пожелание' ),
		'message_ph'     => array( 'Подсказка «Пожелание»', 'С днём рождения! Пусть уход будет в радость' ),
		'total'          => array( 'Итого', 'К оплате' ),
		'btn_checkout'   => array( 'Кнопка «Оформить»', 'Оформить' ),
		'btn_cart'       => array( 'Кнопка «В корзину»', 'В корзину' ),
		'ecert_stage'    => array( 'Под картой — электронный', 'Менеджер отправит сертификат на почту получателя после оплаты' ),
		'card_stage'     => array( 'Под картой — карта', 'Пластиковая карта в конверте — курьером, почтой или самовывозом' ),
	);

	private const KIND_ICONS = array(
		Catalog::ECERT => 'mail',
		Catalog::CARD  => 'gift',
	);

	protected function slug(): string {
		return 'gift-cards';
	}

	protected function extra_styles(): array {
		return array( Assets::GIFT_HANDLE );
	}

	public function get_title() {
		return esc_html__( 'LC Подарочные сертификаты', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-price-list';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'сертификат', 'подарок', 'карта', 'gift', 'card', 'certificate' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_choice', array( 'label' => esc_html__( 'Выбор по умолчанию', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'default_kind',
			array(
				'label'   => esc_html__( 'Вид', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => Catalog::ECERT,
				'options' => array(
					Catalog::ECERT => esc_html__( 'Электронный сертификат', 'lovecosmetics-widgets' ),
					Catalog::CARD  => esc_html__( 'Подарочная карта', 'lovecosmetics-widgets' ),
				),
			)
		);
		$sums = array_map( static fn( $s ) => $s . ' Br', array_combine( Catalog::SUMS, Catalog::SUMS ) );
		$this->add_control( 'default_sum', array( 'label' => esc_html__( 'Номинал', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => '100', 'options' => $sums ) );
		$this->add_control( 'note', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'Номиналы — товары «Подарочный сертификат N Br» и «Подарочная карта N Br». Вид или номинал без товара не показывается.', 'lovecosmetics-widgets' ), 'content_classes' => 'elementor-descriptor' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_texts', array( 'label' => esc_html__( 'Тексты', 'lovecosmetics-widgets' ) ) );
		foreach ( self::TEXTS as $key => [ $label, $default ] ) {
			$this->add_control( "t_$key", array( 'label' => $label, 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => $default ) );
		}
		$this->end_controls_section();
	}

	protected function render() {
		$offers = Catalog::offers();
		if ( ! $offers ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="lc lc-empty">' . esc_html__( 'LC Подарочные сертификаты: нет товаров-сертификатов (tools/import/gift-cards.php).', 'lovecosmetics-widgets' ) . '</div>';
			}
			return;
		}
		$s    = $this->get_settings_for_display();
		$t    = fn( string $key ): string => (string) ( '' !== trim( (string) ( $s[ "t_$key" ] ?? '' ) ) ? $s[ "t_$key" ] : self::TEXTS[ $key ][1] );
		$kind = $this->pick_kind( $offers, $s );
		$sum  = $this->pick_sum( $offers[ $kind ], $s );
		$sums = array_unique( array_merge( ...array_map( 'array_keys', array_values( $offers ) ) ) );
		sort( $sums );

		printf( '<section class="lc lc-gift" id="lc-gift" data-lc-gift data-offers="%s">', esc_attr( (string) wp_json_encode( array_map( 'array_keys', $offers ) ) ) );
		$this->render_stage( $kind, $sum, $t );
		printf( '<form class="lc-gift__form" method="post" action="%s" novalidate>', esc_url( get_permalink() ?: home_url( add_query_arg( array() ) ) ) );
		wp_nonce_field( Purchase::ACTION, Purchase::ACTION, false );
		$this->render_error();
		$this->render_kinds( $offers, $kind, $t );
		$this->render_sums( $sums, $offers[ $kind ], $sum, $t );
		$this->render_note( $kind, $t );
		printf(
			'<div class="lc-gift__total"><span>%1$s</span><strong><span data-lc-gift-total>%2$d</span> Br</strong></div>'
			. '<div class="lc-gift__actions"><button type="submit" name="lc_gift_next" value="checkout" class="lc-btn lc-btn--primary">%3$s</button><button type="submit" name="lc_gift_next" value="cart" class="lc-btn lc-btn--outline">%4$s</button></div>',
			esc_html( $t( 'total' ) ),
			(int) $sum,
			esc_html( $t( 'btn_checkout' ) ),
			esc_html( $t( 'btn_cart' ) )
		);
		echo '</form></section>';
	}

	private function pick_kind( array $offers, array $s ): string {
		$asked = sanitize_key( wp_unslash( $_GET['lc-kind'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preselect only.
		foreach ( array( $asked, (string) $s['default_kind'], Catalog::ECERT ) as $kind ) {
			if ( isset( $offers[ $kind ] ) ) {
				return $kind;
			}
		}
		return (string) array_key_first( $offers );
	}

	/** @param array<int, int> $sums Sum => product id of the chosen kind. */
	private function pick_sum( array $sums, array $s ): int {
		$asked = absint( $_GET['lc-sum'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preselect only.
		foreach ( array( $asked, (int) $s['default_sum'] ) as $sum ) {
			if ( isset( $sums[ $sum ] ) ) {
				return $sum;
			}
		}
		return (int) array_key_first( $sums );
	}

	private function render_stage( string $kind, int $sum, callable $t ): void {
		echo '<div class="lc-gift__stage"><div class="lc-gift__float">';
		echo Card_Face::html( $kind, $sum, 'lc-gift__card' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		echo '</div>';
		foreach ( array( Catalog::ECERT, Catalog::CARD ) as $for ) {
			printf( '<p class="lc-gift__stage-note" data-for="%1$s"%2$s>%3$s</p>', esc_attr( $for ), $for === $kind ? '' : ' hidden', esc_html( $t( "{$for}_stage" ) ) );
		}
		echo '</div>';
	}

	private function render_error(): void {
		$code = sanitize_key( wp_unslash( $_GET[ Purchase::ERR_PARAM ] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- message only.
		$text = Purchase::ERRORS[ $code ] ?? '';
		printf( '<p class="lc-gift__err" role="alert" data-lc-gift-err%1$s>%2$s</p>', '' === $text ? ' hidden' : '', esc_html( $text ) );
	}

	private function render_kinds( array $offers, string $kind, callable $t ): void {
		$this->step( 1, $t( 'step_kind' ) );
		echo '<div class="lc-gift__kinds" role="radiogroup">';
		foreach ( array_keys( Catalog::KINDS ) as $for ) {
			if ( ! isset( $offers[ $for ] ) ) {
				continue;
			}
			printf(
				'<label class="lc-gift__kind"><input type="radio" name="lc_gift_kind" value="%1$s"%2$s>%3$s<span class="lc-gift__kind-text"><strong>%4$s</strong><small>%5$s</small></span></label>',
				esc_attr( $for ),
				checked( $for, $kind, false ),
				Icons::svg( self::KIND_ICONS[ $for ] ?? 'gift', 'lc-ico lc-gift__kind-ico' ), // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
				esc_html( $t( "{$for}_title" ) ),
				esc_html( $t( "{$for}_text" ) )
			);
		}
		echo '</div></fieldset>';
	}

	/** @param array<int, int> $available Sums of the chosen kind. */
	private function render_sums( array $sums, array $available, int $sum, callable $t ): void {
		$this->step( 2, $t( 'step_sum' ) );
		echo '<div class="lc-gift__sums">';
		foreach ( $sums as $value ) {
			printf(
				'<label class="lc-gift__sum"><input type="radio" name="lc_gift_sum" value="%1$d"%2$s%3$s><span>%1$d <small>Br</small></span></label>',
				(int) $value,
				checked( $value, $sum, false ),
				isset( $available[ $value ] ) ? '' : ' disabled'
			);
		}
		echo '</div></fieldset>';
	}

	private function render_note( string $kind, callable $t ): void {
		$this->step( 3, $t( 'step_note' ) );
		$field = static fn( string $name, string $label, string $control, string $extra = '' ): string => sprintf( '<div class="lc-field lc-gift__field%4$s"><label for="lc-gift-%1$s">%2$s</label>%3$s</div>', esc_attr( $name ), esc_html( $label ), $control, $extra );
		echo '<div class="lc-gift__fields">';
		echo $field( 'from', $t( 'from' ), sprintf( '<input class="lc-input" id="lc-gift-from" name="lc_gift_from" maxlength="%1$d" autocomplete="name" placeholder="%2$s">', Gift_Note::NAME_MAX, esc_attr( $t( 'from_ph' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped parts.
		echo $field( 'to', $t( 'to' ), sprintf( '<input class="lc-input" id="lc-gift-to" name="lc_gift_to" maxlength="%1$d" autocomplete="off" placeholder="%2$s">', Gift_Note::NAME_MAX, esc_attr( $t( 'to_ph' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped parts.
		$email = sprintf(
			'<input class="lc-input" id="lc-gift-email" type="email" name="lc_gift_email" inputmode="email" autocomplete="off" placeholder="name@mail.ru"%1$s><span class="lc-field__hint">%2$s</span><span class="lc-field__err" data-lc-gift-email-err hidden>%3$s</span>',
			Catalog::ECERT === $kind ? ' required' : ' disabled',
			esc_html( $t( 'email_hint' ) ),
			esc_html( Purchase::ERRORS['email'] )
		);
		printf( '<div class="lc-gift__wide" data-lc-gift-email%1$s>%2$s</div>', Catalog::ECERT === $kind ? '' : ' hidden', $field( 'email', $t( 'email' ), $email ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped parts.
		$message = sprintf( '<textarea class="lc-textarea" id="lc-gift-message" name="lc_gift_message" rows="3" maxlength="%1$d" placeholder="%2$s" data-lc-gift-message></textarea><span class="lc-field__hint lc-gift__count"><span data-lc-gift-count>0</span> / %1$d</span>', Gift_Note::MESSAGE_MAX, esc_attr( $t( 'message_ph' ) ) );
		echo $field( 'message', $t( 'message' ), $message, ' lc-gift__wide' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped parts.
		echo '</div></fieldset>';
	}

	/** Opens a numbered fieldset; the caller closes it. */
	private function step( int $n, string $title ): void {
		printf( '<fieldset class="lc-gift__step"><legend class="lc-gift__legend"><span class="lc-gift__num">%1$d</span>%2$s</legend>', $n, esc_html( $title ) );
	}
}
