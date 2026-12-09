<?php
/**
 * LC Контакты: contact cards (phone, address, e-mail), social links, a map (embedded map
 * service or decorative map with a pin) and the «Напишите нам» form sent by e-mail.
 * The form is handled by Forms\Contact_Controller; the recipient stays on the server.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Contacts\Map_Embed;
use LoveCosmetics\Widgets\Contacts\Social_Networks;
use LoveCosmetics\Widgets\Forms\Contact_Controller;

defined( 'ABSPATH' ) || exit;

class Contacts extends Widget_Base {

	/** Tags allowed in a contact value: links (tel:, mailto:, https:) and simple emphasis. */
	private const VALUE_TAGS = array(
		'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
		'br'     => array(),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'span'   => array( 'class' => true ),
	);

	/** Decorative map from the design: roads and a soft spot under the pin. */
	private const MAP_SVG = '<svg class="lc-contacts__map-svg" viewBox="0 0 600 440" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false"><g class="lc-contacts__road" stroke-width="10" opacity=".8"><path d="M-20 120 620 60"/><path d="M-20 300 620 340"/><path d="M180 -20 240 460"/><path d="M420 -20 380 460"/></g><g class="lc-contacts__road" stroke-width="4" opacity=".6"><path d="M-20 210 620 200"/><path d="M90 -20 120 460"/><path d="M520 -20 500 460"/></g><circle class="lc-contacts__spot" cx="312" cy="190" r="70" opacity=".08"/></svg>';

	protected function slug(): string {
		return 'contacts';
	}

	public function get_title() {
		return esc_html__( 'LC Контакты', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-map-pin';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'контакты', 'карта', 'форма', 'соцсети', 'contacts', 'map', 'form' ) );
	}

	protected function register_controls() {
		$this->register_cards_controls();
		$this->register_socials_controls();
		$this->register_map_controls();
		$this->register_form_controls();
		$this->register_style_controls();
		$this->add_button_style_controls( 'submit', '{{WRAPPER}} .lc-contacts__submit', esc_html__( 'Кнопка формы', 'lovecosmetics-widgets' ) );
	}

	/* ── Content controls ───────────────────────────────────────────── */

	private function register_cards_controls(): void {
		$this->start_controls_section( 'section_cards', array( 'label' => esc_html__( 'Контакты', 'lovecosmetics-widgets' ) ) );
		$rep = new Repeater();
		$rep->add_control( 'label', array( 'label' => esc_html__( 'Подпись', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Телефон', 'lovecosmetics-widgets' ) ) );
		$rep->add_control( 'value', array( 'label' => esc_html__( 'Значение', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3, 'default' => '', 'description' => esc_html__( 'Можно ссылки: <a href="tel:+375290000000">…</a>, <a href="mailto:…">…</a>.', 'lovecosmetics-widgets' ) ) );
		$rep->add_control( 'note', array( 'label' => esc_html__( 'Примечание (мелким текстом)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true ) );
		$this->add_control(
			'cards',
			array(
				'label'       => esc_html__( 'Карточки', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $rep->get_controls(),
				'title_field' => '{{{ label }}}',
				'default'     => array(
					array( 'label' => 'Телефон', 'value' => '<a href="tel:+375333041005">+375 (33) 304-10-05</a>' ),
					array( 'label' => 'Адрес', 'value' => 'Найдуса, 1, пом. 208, Гродно', 'note' => 'Беларусь' ),
					array( 'label' => 'E-mail', 'value' => '<a href="mailto:hello@lovecosmetics.by">hello@lovecosmetics.by</a>' ),
				),
			)
		);
		$this->end_controls_section();
	}

	private function register_socials_controls(): void {
		$this->start_controls_section( 'section_socials', array( 'label' => esc_html__( 'Соцсети', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'show_socials', array( 'label' => esc_html__( 'Показывать соцсети', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'socials_title', array( 'label' => esc_html__( 'Подпись', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Мы в соцсетях', 'lovecosmetics-widgets' ), 'condition' => array( 'show_socials' => 'yes' ) ) );
		$rep = new Repeater();
		$rep->add_control( 'network', array( 'label' => esc_html__( 'Соцсеть', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'instagram', 'options' => Social_Networks::options() ) );
		$rep->add_control( 'url', array( 'label' => esc_html__( 'Ссылка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::URL, 'default' => array( 'url' => '' ) ) );
		$rep->add_control( 'label', array( 'label' => esc_html__( 'Название (пусто — как у соцсети)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '' ) );
		$this->add_control(
			'socials',
			array(
				'label'       => esc_html__( 'Ссылки', 'lovecosmetics-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $rep->get_controls(),
				'title_field' => '{{{ network }}}',
				'default'     => Social_Networks::default_rows(),
				'condition'   => array( 'show_socials' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	private function register_map_controls(): void {
		$this->start_controls_section( 'section_map', array( 'label' => esc_html__( 'Карта', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'map_mode',
			array(
				'label'   => esc_html__( 'Карта', 'lovecosmetics-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'decor',
				'options' => array(
					'decor' => esc_html__( 'Рисунок карты с меткой', 'lovecosmetics-widgets' ),
					'embed' => esc_html__( 'Яндекс / Google / OpenStreetMap', 'lovecosmetics-widgets' ),
					'none'  => esc_html__( 'Не показывать', 'lovecosmetics-widgets' ),
				),
			)
		);
		$this->add_control( 'map_embed', array( 'label' => esc_html__( 'Ссылка для встраивания или код <iframe>', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3, 'default' => '', 'description' => esc_html__( 'Только https-адреса yandex.ru, yandex.by, google.com, openstreetmap.org. Например, «Поделиться → Встроить карту» в Яндекс Картах.', 'lovecosmetics-widgets' ), 'condition' => array( 'map_mode' => 'embed' ) ) );
		$this->add_control( 'map_pin', array( 'label' => esc_html__( 'Текст метки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => 'LoveCosmetics', 'condition' => array( 'map_mode' => 'decor' ) ) );
		$this->add_control( 'map_label', array( 'label' => esc_html__( 'Описание карты (для экранных дикторов)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Карта: Найдуса, 1, пом. 208, Гродно', 'lovecosmetics-widgets' ), 'label_block' => true, 'condition' => array( 'map_mode!' => 'none' ) ) );
		$this->end_controls_section();
	}

	private function register_form_controls(): void {
		$this->start_controls_section( 'section_form', array( 'label' => esc_html__( 'Форма «Напишите нам»', 'lovecosmetics-widgets' ) ) );
		$this->add_control( 'show_form', array( 'label' => esc_html__( 'Показывать форму', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'recipient', array( 'label' => esc_html__( 'Куда отправлять (e-mail, можно несколько через запятую)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true, 'placeholder' => (string) get_option( 'admin_email' ), 'description' => esc_html__( 'Пусто — на e-mail администратора сайта. Сообщения на сайте не хранятся.', 'lovecosmetics-widgets' ), 'condition' => array( 'show_form' => 'yes' ) ) );
		$this->add_control( 'mail_subject', array( 'label' => esc_html__( 'Тема письма', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Сообщение с сайта LoveCosmetics', 'lovecosmetics-widgets' ), 'label_block' => true, 'condition' => array( 'show_form' => 'yes' ) ) );

		$texts = array(
			'form_title'      => array( 'Заголовок формы', 'Напишите нам' ),
			'name_label'      => array( 'Поле «Имя»', 'Имя *' ),
			'contact_label'   => array( 'Поле «Телефон или e-mail»', 'Телефон или e-mail *' ),
			'message_label'   => array( 'Поле «Сообщение»', 'Сообщение' ),
			'submit_text'     => array( 'Кнопка', 'Отправить' ),
			'name_error'      => array( 'Ошибка: нет имени', 'Укажите имя' ),
			'contact_error'   => array( 'Ошибка: нет контакта', 'Как с вами связаться?' ),
			'contact_invalid' => array( 'Ошибка: неверный телефон или e-mail', 'Проверьте номер телефона или e-mail' ),
			'success_text'    => array( 'Сообщение отправлено', 'Сообщение отправлено — ответим в течение часа' ),
			'fail_text'       => array( 'Не удалось отправить', 'Не получилось отправить сообщение. Попробуйте ещё раз или позвоните нам.' ),
			'rate_text'       => array( 'Слишком много сообщений', 'Вы отправили много сообщений подряд. Попробуйте чуть позже.' ),
			'sending_text'    => array( 'Во время отправки', 'Отправляем…' ),
		);
		foreach ( $texts as $key => [ $label, $default ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true, 'condition' => array( 'show_form' => 'yes' ) ) );
		}
		$this->end_controls_section();
	}

	/* ── Style controls ─────────────────────────────────────────────── */

	private function register_style_controls(): void {
		$this->start_controls_section( 'style_cards', array( 'label' => esc_html__( 'Карточки', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$colors = array(
			'card_bg'     => array( 'Фон карточек и формы', '{{WRAPPER}} .lc-contacts .lc-panel', 'background-color' ),
			'label_color' => array( 'Цвет подписей', '{{WRAPPER}} .lc-contacts__label', 'color' ),
			'value_color' => array( 'Цвет значений', '{{WRAPPER}} .lc-contacts__value', 'color' ),
			'link_color'  => array( 'Цвет ссылок', '{{WRAPPER}} .lc-contacts__value a', 'color' ),
			'note_color'  => array( 'Цвет примечаний', '{{WRAPPER}} .lc-contacts__note', 'color' ),
		);
		foreach ( $colors as $key => [ $label, $selector, $prop ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $selector => $prop . ': {{VALUE}};' ) ) );
		}
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'value_typo', 'label' => esc_html__( 'Шрифт значений', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-contacts__value' ) );
		$this->add_responsive_control( 'gap', array( 'label' => esc_html__( 'Отступ между блоками', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-contacts' => '--lc-contacts-gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_socials', array( 'label' => esc_html__( 'Соцсети', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'show_socials' => 'yes' ) ) );
		$social = array(
			'social_color'        => array( 'Цвет текста', '{{WRAPPER}} .lc-socials a', 'color' ),
			'social_icon'         => array( 'Цвет иконок', '{{WRAPPER}} .lc-socials .lc-ico', 'color' ),
			'social_border'       => array( 'Цвет рамки', '{{WRAPPER}} .lc-socials a', 'border-color' ),
			'social_hover_bg'     => array( 'Фон при наведении', '{{WRAPPER}} .lc-socials a:is(:hover,:focus-visible)', 'background-color' ),
			'social_hover_color'  => array( 'Текст при наведении', '{{WRAPPER}} .lc-socials a:is(:hover,:focus-visible), {{WRAPPER}} .lc-socials a:is(:hover,:focus-visible) .lc-ico', 'color' ),
		);
		foreach ( $social as $key => [ $label, $selector, $prop ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $selector => $prop . ': {{VALUE}};' ) ) );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'style_map', array( 'label' => esc_html__( 'Карта', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'map_mode!' => 'none' ) ) );
		$this->add_responsive_control( 'map_height', array( 'label' => esc_html__( 'Высота', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 200, 'max' => 800 ) ), 'selectors' => array( '{{WRAPPER}} .lc-contacts__map' => 'min-height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'map_bg', array( 'label' => esc_html__( 'Фон рисунка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-contacts__map' => 'background: {{VALUE}};' ) ) );
		$this->add_control( 'pin_bg', array( 'label' => esc_html__( 'Фон метки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-contacts__pin' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'pin_color', array( 'label' => esc_html__( 'Текст метки', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-contacts__pin' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'map_radius', array( 'label' => esc_html__( 'Скругление', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'selectors' => array( '{{WRAPPER}} .lc-contacts__map' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_form', array( 'label' => esc_html__( 'Форма', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'show_form' => 'yes' ) ) );
		$this->add_control( 'form_title_color', array( 'label' => esc_html__( 'Цвет заголовка', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-contacts__ftitle' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'form_title_typo', 'label' => esc_html__( 'Шрифт заголовка', 'lovecosmetics-widgets' ), 'selector' => '{{WRAPPER}} .lc-contacts__ftitle' ) );
		$this->add_control( 'field_label_color', array( 'label' => esc_html__( 'Цвет подписей полей', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-contacts__form .lc-label' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		$s  = $this->get_settings_for_display();
		$id = 'lc-contacts-' . $this->get_id();

		printf( '<div class="lc lc-contacts" id="%s">', esc_attr( $id ) );
		$map = $this->map_html( $s );
		printf( '<div class="lc-contacts__grid%s">', '' === $map ? ' lc-contacts__grid--single' : '' );
		echo '<div class="lc-contacts__list">';
		$this->render_cards( $s );
		if ( 'yes' === $s['show_socials'] ) {
			$this->render_socials( $s );
		}
		echo '</div>';
		echo $map; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in map_html().
		echo '</div>';
		if ( 'yes' === $s['show_form'] ) {
			$this->render_form( $s, $id );
		}
		echo '</div>';
	}

	private function render_cards( array $s ): void {
		foreach ( (array) $s['cards'] as $card ) {
			$value = trim( (string) ( $card['value'] ?? '' ) );
			if ( '' === $value && '' === trim( (string) ( $card['label'] ?? '' ) ) ) {
				continue;
			}
			echo '<div class="lc-panel lc-contacts__card">';
			if ( '' !== trim( (string) ( $card['label'] ?? '' ) ) ) {
				echo '<small class="lc-contacts__label">' . esc_html( $card['label'] ) . '</small>';
			}
			if ( '' !== $value ) {
				echo '<p class="lc-contacts__value">' . nl2br( wp_kses( $value, self::VALUE_TAGS ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_kses.
			}
			if ( '' !== trim( (string) ( $card['note'] ?? '' ) ) ) {
				echo '<p class="lc-contacts__note">' . esc_html( $card['note'] ) . '</p>';
			}
			echo '</div>';
		}
	}

	private function render_socials( array $s ): void {
		$items = '';
		foreach ( (array) $s['socials'] as $row ) {
			$url = (string) ( $row['url']['url'] ?? '' );
			if ( '' === $url ) {
				continue;
			}
			$key    = (string) ( $row['network'] ?? '' );
			$label  = '' !== trim( (string) ( $row['label'] ?? '' ) ) ? (string) $row['label'] : Social_Networks::name( $key );
			$items .= sprintf(
				'<li><a href="%1$s" target="_blank" rel="noopener">%2$s<span>%3$s</span></a></li>',
				esc_url( $url ),
				Social_Networks::icon( $key ),
				esc_html( $label )
			);
		}
		if ( '' === $items ) {
			return;
		}
		echo '<div class="lc-panel lc-contacts__card">';
		if ( '' !== trim( (string) $s['socials_title'] ) ) {
			echo '<small class="lc-contacts__label">' . esc_html( $s['socials_title'] ) . '</small>';
		}
		echo '<ul class="lc-socials lc-socials--labeled">' . $items . '</ul></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}

	/** The map block, or '' when off (an embed with a disallowed address falls back to the drawing). */
	private function map_html( array $s ): string {
		$mode = (string) $s['map_mode'];
		if ( 'none' === $mode ) {
			return '';
		}
		$label = (string) $s['map_label'];
		$src   = 'embed' === $mode ? Map_Embed::sanitize( (string) $s['map_embed'] ) : '';
		if ( '' !== $src ) {
			return sprintf(
				'<div class="lc-contacts__map lc-contacts__map--embed"><iframe src="%1$s" title="%2$s" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>',
				esc_url( $src ),
				esc_attr( $label )
			);
		}
		$note = 'embed' === $mode && \Elementor\Plugin::$instance->editor->is_edit_mode()
			? '<span class="lc lc-empty lc-contacts__map-note">' . esc_html__( 'Адрес карты не подходит: нужна https-ссылка Яндекс, Google или OpenStreetMap. Пока показан рисунок.', 'lovecosmetics-widgets' ) . '</span>'
			: '';
		$pin = trim( (string) $s['map_pin'] );
		return sprintf(
			'<div class="lc-contacts__map" role="img" aria-label="%1$s">%2$s%3$s%4$s</div>',
			esc_attr( $label ),
			self::MAP_SVG,
			'' !== $pin ? '<span class="lc-contacts__pin">' . esc_html( $pin ) . '</span>' : '',
			$note
		);
	}

	private function render_form( array $s, string $id ): void {
		$document = \Elementor\Plugin::$instance->documents->get_current();
		$post_id  = $document ? (int) $document->get_main_id() : (int) get_the_ID();
		$messages = array(
			'success' => $s['success_text'],
			'fail'    => $s['fail_text'],
			'rate'    => $s['rate_text'],
			'sending' => $s['sending_text'],
		);
		printf(
			'<form class="lc-panel lc-contacts__form" id="%1$s-form" method="post" action="%2$s" novalidate data-lc-contact-form data-nonce="%3$s" data-messages="%4$s">',
			esc_attr( $id ),
			esc_url( Contact_Controller::url() ),
			esc_attr( wp_create_nonce( 'wp_rest' ) ),
			esc_attr( (string) wp_json_encode( $messages, JSON_UNESCAPED_UNICODE ) )
		);
		if ( '' !== trim( (string) $s['form_title'] ) ) {
			echo '<h2 class="lc-contacts__ftitle">' . esc_html( $s['form_title'] ) . '</h2>';
		}
		echo '<div class="lc-form-grid">';
		$this->render_field( $id, 'name', 'input', (string) $s['name_label'], array( 'required' => $s['name_error'] ), 'name' );
		$this->render_field( $id, 'contact', 'input', (string) $s['contact_label'], array( 'required' => $s['contact_error'], 'invalid' => $s['contact_invalid'] ), 'on' );
		$this->render_field( $id, 'message', 'textarea', (string) $s['message_label'], array(), 'off' );
		echo '</div>';
		printf(
			'<div class="lc-contacts__hp" aria-hidden="true"><label for="%1$s-website">Website</label><input id="%1$s-website" type="text" name="website" tabindex="-1" autocomplete="off" value=""></div>',
			esc_attr( $id )
		);
		printf( '<input type="hidden" name="post_id" value="%1$d"><input type="hidden" name="widget_id" value="%2$s">', (int) $post_id, esc_attr( $this->get_id() ) );
		echo '<div class="lc-contacts__status" role="status" aria-live="polite"></div>';
		printf( '<button class="lc-btn lc-btn--primary lc-contacts__submit" type="submit">%s</button>', esc_html( $s['submit_text'] ) );
		echo '</form>';
	}

	/** @param array<string,string> $errors code => message; a non-empty list makes the field required. */
	private function render_field( string $id, string $name, string $tag, string $label, array $errors, string $autocomplete ): void {
		$field_id = $id . '-' . $name;
		$err_id   = $field_id . '-err';
		$attrs    = sprintf( 'class="lc-%1$s" id="%2$s" name="%3$s" autocomplete="%4$s"%5$s', 'textarea' === $tag ? 'textarea' : 'input', esc_attr( $field_id ), esc_attr( $name ), esc_attr( $autocomplete ), $errors ? ' required aria-required="true" aria-describedby="' . esc_attr( $err_id ) . '"' : '' );
		printf( '<div class="lc-field%s">', 'textarea' === $tag ? ' lc-field--full' : '' );
		printf( '<label class="lc-label" for="%1$s">%2$s</label>', esc_attr( $field_id ), esc_html( $label ) );
		echo 'textarea' === $tag ? '<textarea ' . $attrs . ' rows="5" maxlength="5000"></textarea>' : '<input type="text" ' . $attrs . ' maxlength="120">'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		if ( $errors ) {
			$data = '';
			foreach ( $errors as $code => $message ) {
				$data .= sprintf( ' data-%1$s="%2$s"', esc_attr( $code ), esc_attr( $message ) );
			}
			printf( '<span class="lc-field__err" id="%1$s"%2$s hidden></span>', esc_attr( $err_id ), $data ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		}
		echo '</div>';
	}
}
