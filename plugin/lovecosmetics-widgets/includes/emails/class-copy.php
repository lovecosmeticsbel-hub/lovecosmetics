<?php
/**
 * Wording of the store emails, one dictionary per part: subject, heading, preview line, lead,
 * the highlighted note (it depends on how the order is paid — see Payment_State) and the button.
 * Payment is taken after the manager's call, so no text here says an order is paid unless
 * Payment_State proves it.
 *
 * Placeholders: WooCommerce's {order_number}, {site_title}… in subjects and headings; in texts
 * {number}, {name}, {customer}, {total}, {method}, {by_phone}, {refund}, {date}, {site}.
 */

namespace LoveCosmetics\Widgets\Emails;

defined( 'ABSPATH' ) || exit;

final class Copy {

	/** Email key (id, or id:variant) => [subject, heading]. */
	private const TITLES = array(
		'new_order'                       => array( 'Новый заказ №{order_number} — {customer}', 'Новый заказ' ),
		'cancelled_order'                 => array( 'Заказ №{order_number} отменён', 'Заказ отменён' ),
		'failed_order'                    => array( 'Заказ №{order_number}: оплата не прошла', 'Оплата не прошла' ),
		'customer_on_hold_order'          => array( 'Мы получили ваш заказ №{order_number}', 'Спасибо за заказ!' ),
		'customer_processing_order'       => array( 'Заказ №{order_number} подтверждён', 'Заказ подтверждён' ),
		'customer_completed_order'        => array( 'Заказ №{order_number} выполнен', 'Заказ выполнен' ),
		'customer_cancelled_order'        => array( 'Заказ №{order_number} отменён', 'Заказ отменён' ),
		'customer_failed_order'           => array( 'Не получилось оформить заказ №{order_number}', 'Заказ не оформлен' ),
		'customer_refunded_order'         => array( 'Возврат по заказу №{order_number}', 'Возврат средств' ),
		'customer_partially_refunded_order' => array( 'Частичный возврат по заказу №{order_number}', 'Частичный возврат' ),
		'customer_invoice'                => array( 'Детали заказа №{order_number}', 'Детали заказа' ),
		'customer_invoice:pay'            => array( 'Оплата заказа №{order_number}', 'Заказ ждёт оплаты' ),
		'customer_note'                   => array( 'Новости по заказу №{order_number}', 'Новости по заказу' ),
		'customer_new_account'            => array( 'Добро пожаловать в {site_title}', 'Добро пожаловать!' ),
		'customer_reset_password'         => array( 'Восстановление пароля на {site_title}', 'Новый пароль' ),
		'customer_verify_email'           => array( 'Подтвердите email на {site_title}', 'Подтвердите email' ),
	);

	/** Email key => first paragraph. */
	private const LEADS = array(
		'new_order'                       => 'Заказ №{number} от {customer} на сумму {total}.',
		'cancelled_order'                 => 'Заказ №{number} от {customer} отменён.',
		'failed_order'                    => 'Оплата заказа №{number} от {customer} не прошла. Заказ ждёт повторной оплаты или отмены.',
		'customer_on_hold_order'          => 'Мы получили ваш заказ №{number}. Осталось только подтвердить детали.',
		'customer_processing_order'       => 'Менеджер подтвердил ваш заказ №{number} — мы уже собираем его.',
		'customer_completed_order'        => 'Заказ №{number} выполнен. Спасибо, что выбрали {site}!',
		'customer_cancelled_order'        => 'Заказ №{number} отменён.',
		'customer_failed_order'           => 'Не получилось оформить заказ №{number}: оплата не прошла.',
		'customer_refunded_order'         => 'Мы вернули {refund} по заказу №{number}.',
		'customer_partially_refunded_order' => 'Мы вернули часть суммы — {refund} — по заказу №{number}.',
		'customer_invoice'                => 'Детали вашего заказа №{number} от {date}.',
		'customer_invoice:pay'            => 'Заказ №{number} ждёт оплаты. Оплатить его можно по кнопке ниже.',
		'customer_note'                   => 'Менеджер оставил комментарий к заказу №{number}:',
	);

	/** Email key => second paragraph. */
	private const TEXTS = array(
		'customer_completed_order'        => 'Надеемся, средства вам понравятся. Будем рады вашему отзыву на сайте.',
		'customer_cancelled_order'        => 'Если вы не отменяли заказ или хотите оформить его заново — свяжитесь с нами, мы поможем.',
		'customer_failed_order'           => 'Попробуйте ещё раз или свяжитесь с нами — поможем завершить заказ.',
		'customer_refunded_order'         => 'Деньги вернутся тем же способом, которым вы платили. Срок зачисления зависит от банка.',
		'customer_partially_refunded_order' => 'Деньги вернутся тем же способом, которым вы платили. Срок зачисления зависит от банка.',
	);

	/** Email key => payment state => highlighted note. A missing state shows no note. */
	private const NOTES = array(
		'new_order'                 => array(
			Payment_State::AFTER_CALL  => 'Позвоните покупателю{by_phone}, чтобы подтвердить заказ и договориться об оплате.',
			Payment_State::ON_DELIVERY => 'Оплата при получении. Подтвердите заказ звонком{by_phone}.',
			Payment_State::AWAITING    => 'Покупатель выбрал «{method}» — заказ ждёт оплаты.',
			Payment_State::PAID        => 'Заказ оплачен онлайн — можно собирать.',
		),
		'cancelled_order'           => array(
			Payment_State::PAID => 'Заказ был оплачен — проверьте, нужен ли возврат.',
		),
		'customer_on_hold_order'    => array(
			Payment_State::AFTER_CALL  => 'Менеджер позвонит вам{by_phone}, чтобы подтвердить заказ и рассказать, как его оплатить. Сейчас платить ничего не нужно.',
			Payment_State::ON_DELIVERY => 'Менеджер позвонит вам{by_phone}, чтобы подтвердить заказ. Оплата — при получении.',
			Payment_State::AWAITING    => 'Заказ ждёт оплаты. Как только она поступит, мы начнём его собирать.',
			Payment_State::PAID        => 'Оплату получили, спасибо! Скоро начнём собирать заказ.',
		),
		'customer_processing_order' => array(
			Payment_State::AFTER_CALL  => 'Если остались вопросы по оплате или доставке — просто ответьте на это письмо.',
			Payment_State::ON_DELIVERY => 'Оплата — при получении заказа.',
			Payment_State::AWAITING    => 'Заказ ждёт оплаты — менеджер подскажет, как её внести.',
			Payment_State::PAID        => 'Оплату получили, спасибо!',
		),
		'customer_cancelled_order'  => array(
			Payment_State::PAID => 'Деньги за заказ вернутся тем же способом, которым вы платили.',
		),
	);

	/** Preview line under the subject in the inbox. */
	private const PREVIEWS = array(
		'new_order'                 => 'Позвоните покупателю, чтобы подтвердить заказ',
		'customer_on_hold_order'    => 'Менеджер позвонит, чтобы подтвердить заказ',
		'customer_processing_order' => 'Мы уже собираем ваш заказ',
		'customer_completed_order'  => 'Спасибо, что выбрали нас',
		'customer_new_account'      => 'Ваш личный кабинет готов',
		'customer_reset_password'   => 'Ссылка для нового пароля',
		'customer_verify_email'     => 'Подтвердите адрес, чтобы видеть свои заказы',
		'lc_back_in_stock'          => 'Товар, который вы ждали, снова можно заказать',
	);

	public static function subject( \WC_Email $email ): string {
		return self::TITLES[ self::key( $email ) ][0] ?? '';
	}

	public static function heading( \WC_Email $email ): string {
		return self::TITLES[ self::key( $email ) ][1] ?? '';
	}

	public static function preview( \WC_Email $email ): string {
		return self::PREVIEWS[ $email->id ] ?? '';
	}

	public static function has( \WC_Email $email ): bool {
		return isset( self::TITLES[ self::key( $email ) ] );
	}

	/**
	 * Texts above the order: HTML with the values escaped.
	 *
	 * @return array{lead:string, text:string, note:string}
	 */
	public static function order_message( \WC_Email $email, \WC_Order $order ): array {
		$key  = self::key( $email );
		$vars = self::vars( $email, $order );
		$note = self::NOTES[ $email->id ][ Payment_State::of( $order ) ] ?? '';
		return array(
			'lead' => self::fill( self::LEADS[ $key ] ?? '', $vars ),
			'text' => self::fill( self::TEXTS[ $key ] ?? '', $vars ),
			'note' => self::fill( $note, $vars ),
		);
	}

	/** «Здравствуйте, Анна!» for the buyer; '' in staff emails. */
	public static function greeting( string $name ): string {
		$name = trim( $name );
		return '' !== $name
			/* translators: %s: buyer's first name. */
			? sprintf( esc_html__( 'Здравствуйте, %s!', 'lovecosmetics-widgets' ), esc_html( $name ) )
			: esc_html__( 'Здравствуйте!', 'lovecosmetics-widgets' );
	}

	/**
	 * Main button of an order email: the order in the admin for staff; for the buyer the payment
	 * page when the email asks to pay, else the order in the account (the account for guests).
	 *
	 * @return array{label:string, url:string}
	 */
	public static function button( \WC_Email $email, \WC_Order $order, bool $sent_to_admin ): array {
		if ( $sent_to_admin ) {
			return array( 'label' => __( 'Открыть заказ в админ-панели', 'lovecosmetics-widgets' ), 'url' => $order->get_edit_order_url() );
		}
		if ( in_array( self::key( $email ), array( 'customer_invoice:pay', 'customer_failed_order' ), true ) && $order->needs_payment() ) {
			return array( 'label' => __( 'Оплатить заказ', 'lovecosmetics-widgets' ), 'url' => $order->get_checkout_payment_url() );
		}
		if ( $order->get_customer_id() > 0 ) {
			return array( 'label' => __( 'Перейти к заказу', 'lovecosmetics-widgets' ), 'url' => $order->get_view_order_url() );
		}
		return array( 'label' => __( 'Личный кабинет', 'lovecosmetics-widgets' ), 'url' => (string) wc_get_page_permalink( 'myaccount' ) );
	}

	/**
	 * Dictionary key: the email id (WooCommerce gives a partial refund its own id), and
	 * «customer_invoice:pay» for an invoice that asks to pay.
	 */
	private static function key( \WC_Email $email ): string {
		$pay = 'customer_invoice' === $email->id && $email->object instanceof \WC_Order && $email->object->needs_payment();
		return $pay ? 'customer_invoice:pay' : $email->id;
	}

	/** Placeholder => escaped HTML value. */
	private static function vars( \WC_Email $email, \WC_Order $order ): array {
		$phone   = trim( (string) $order->get_billing_phone() );
		$refunds = $order->get_refunds();
		$refund  = ! empty( $email->partial_refund ) && $refunds ? (float) $refunds[0]->get_amount() : (float) $order->get_total_refunded();
		$date    = $order->get_date_created();
		return array(
			'{number}'   => '<b>' . esc_html( $order->get_order_number() ) . '</b>',
			'{name}'     => esc_html( $order->get_billing_first_name() ),
			'{customer}' => esc_html( trim( $order->get_formatted_billing_full_name() ) ),
			'{total}'    => '<b>' . wp_kses_post( Order_Summary::money( $order, (float) $order->get_total() ) ) . '</b>',
			'{method}'   => esc_html( wp_strip_all_tags( (string) $order->get_payment_method_title() ) ),
			/* translators: %s: phone number. */
			'{by_phone}' => '' !== $phone ? ' ' . sprintf( esc_html__( 'по номеру %s', 'lovecosmetics-widgets' ), '<b>' . esc_html( $phone ) . '</b>' ) : '',
			'{refund}'   => '<b>' . wp_kses_post( Order_Summary::money( $order, $refund ) ) . '</b>',
			'{date}'     => $date ? esc_html( wc_format_datetime( $date ) ) : '',
			'{site}'     => esc_html( Brand::name() ),
		);
	}

	private static function fill( string $text, array $vars ): string {
		return '' === $text ? '' : strtr( esc_html( $text ), $vars );
	}
}
