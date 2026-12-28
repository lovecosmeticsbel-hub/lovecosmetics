<?php
/**
 * Reliability of Telegram order messages. They are sent by the plugin «Notify Bot for WooCommerce»
 * (its code is not edited: updates would overwrite it), so everything here works through hooks:
 *  - a switched off «use proxy» really means a direct connection: the bot takes the saved 'no' for «yes»;
 *  - text typed by the buyer cannot break or cut the message (Telegram's HTML mode);
 *  - failed requests go to the WooCommerce log «lcw-telegram» without the token and personal data.
 */

namespace LoveCosmetics\Widgets\Telegram;

defined( 'ABSPATH' ) || exit;

final class Bot_Guard {

	public const LOG_SOURCE     = 'lcw-telegram';
	private const PROXY_OPTION  = 'wootb_use_proxy';
	private const HOSTS         = array( 'api.telegram.org', 'tlbot.devnow.ir' );
	private const REPEAT_AFTER  = 10 * MINUTE_IN_SECONDS;
	private const TYPED_BY_USER = '/^(order\.notes$|customer_note$|billing\.|shipping\.(?!total$))/';

	/** Order whose message is being built and sent now. */
	private static int $order_id = 0;

	public static function register_hooks(): void {
		add_filter( 'option_' . self::PROXY_OPTION, array( self::class, 'proxy_state' ) );
		// Before Telegram_Variable (10), which escapes its own value.
		add_filter( 'wootb_message_interpolate', array( self::class, 'prepare' ), 5, 2 );
		add_action( 'http_api_debug', array( self::class, 'log_failure' ), 10, 5 );
		add_filter( 'woocommerce_get_settings_wootb', array( self::class, 'warn' ) );
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	public static function proxy_state( $value ) {
		return 'no' === $value ? '' : $value;
	}

	/**
	 * @param mixed $values Variable => value.
	 * @param mixed $order_id
	 * @return mixed
	 */
	public static function prepare( $values, $order_id ) {
		self::$order_id = absint( $order_id );
		if ( ! is_array( $values ) ) {
			return $values;
		}
		foreach ( $values as $name => $value ) {
			if ( is_string( $value ) && preg_match( self::TYPED_BY_USER, (string) $name ) ) {
				$values[ $name ] = htmlspecialchars( $value, ENT_NOQUOTES, 'UTF-8', false );
			}
		}
		return $values;
	}

	/**
	 * @param mixed  $response Response or WP_Error.
	 * @param string $context
	 * @param string $transport
	 * @param mixed  $args
	 * @param mixed  $url
	 */
	public static function log_failure( $response, $context, $transport, $args, $url ): void {
		$host = (string) wp_parse_url( (string) $url, PHP_URL_HOST );
		if ( ! in_array( $host, self::HOSTS, true ) ) {
			return;
		}
		$body = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( 200 === $code && ! empty( $body['ok'] ) ) {
			return;
		}

		$method = basename( (string) wp_parse_url( (string) $url, PHP_URL_PATH ) );
		$reason = is_wp_error( $response ) ? $response->get_error_message() : (string) ( $body['description'] ?? 'ответ не от Telegram Bot API' );
		$reason = self::clean( $reason );

		// The bot repeats a failed message every minute: one record per reason is enough.
		$key = 'lcw_tg_' . md5( $host . $method . self::$order_id . $code . preg_replace( '/\d+/', '', $reason ) );
		if ( get_transient( $key ) ) {
			return;
		}
		set_transient( $key, 1, self::REPEAT_AFTER );

		wc_get_logger()->error(
			sprintf(
				'Telegram: %1$s не выполнен. Заказ: %2$s; получатель: %3$s; сервер: %4$s; код: %5$s; причина: %6$s',
				$method,
				self::$order_id ? '#' . self::$order_id : '—',
				self::recipient( (string) $url ),
				$host,
				$code ? (string) $code : 'нет ответа',
				$reason
			),
			array( 'source' => self::LOG_SOURCE )
		);
	}

	/** Place of the chat in the bot's list («2 из 6»), not its id. */
	private static function recipient( string $url ): string {
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		$users = json_decode( (string) get_option( 'wootb_setting_users', '[]' ), true );
		$ids   = array_map( 'strval', array_keys( is_array( $users ) ? $users : array() ) );
		$place = array_search( (string) ( $query['chat_id'] ?? '' ), $ids, true );
		return false === $place ? '—' : ( $place + 1 ) . ' из ' . count( $ids );
	}

	/** No token, no quoted pieces of the message, no long numbers (chat ids, phones). */
	private static function clean( string $text ): string {
		$text = (string) preg_replace( array( '/\d+:[\w-]{20,}/', '/"[^"]*"/u', '/\d{7,}/' ), array( '***', '"…"', '***' ), $text );
		return mb_substr( $text, 0, 200 );
	}

	/**
	 * @param mixed $settings Fields of the bot's current settings section.
	 * @return mixed
	 */
	public static function warn( $settings ) {
		if ( ! is_array( $settings ) ) {
			return $settings;
		}
		foreach ( $settings as &$field ) {
			if ( self::PROXY_OPTION === ( $field['id'] ?? '' ) ) {
				$field['desc'] = trim( ( $field['desc'] ?? '' ) . ' <strong>' . esc_html__( 'Не включать: это чужой сервер, через него уходят токен бота и данные покупателей. С нашего хостинга Telegram доступен напрямую.', 'lovecosmetics-widgets' ) . '</strong>' );
			}
		}
		return $settings;
	}
}
