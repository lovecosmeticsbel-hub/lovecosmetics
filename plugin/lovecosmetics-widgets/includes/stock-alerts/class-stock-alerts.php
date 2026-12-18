<?php
/**
 * Back-in-stock alerts: sold-out products stay in the listings, and instead of buying a visitor
 * asks to be told when the product is back. Wires the storage, the endpoint, the sending, the
 * WooCommerce email and the browser script (docs/spec/stock-alerts.md).
 */

namespace LoveCosmetics\Widgets\Stock_Alerts;

use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Newsletter\Subscription;

defined( 'ABSPATH' ) || exit;

final class Stock_Alerts {

	public const HANDLE    = 'lcw-stock-alert';
	public const EMAIL_KEY = 'LC_Back_In_Stock';

	private static bool $config_added = false;

	/** @var array<int, int[]> User id => products the user waits for (one query per request). */
	private static array $own = array();

	public static function register_hooks(): void {
		Store::register_hooks();
		Notifier::register_hooks();
		Rest_Controller::register_hooks();
		add_filter( 'woocommerce_email_classes', array( self::class, 'add_email' ) );
		add_action( 'init', array( self::class, 'register_assets' ), 11 );
	}

	public static function add_email( $emails ): array {
		$emails                    = (array) $emails;
		$emails[ self::EMAIL_KEY ] = new Back_In_Stock_Email();
		return $emails;
	}

	public static function register_assets(): void {
		wp_register_style( self::HANDLE, LCW_URL . 'assets/css/stock-alert.css', array( Assets::CORE_HANDLE ), Assets::ver( 'assets/css/stock-alert.css' ) );
		wp_register_script( self::HANDLE, LCW_URL . 'assets/js/stock-alert.js', array(), Assets::ver( 'assets/js/stock-alert.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}

	/** @return int[] Products the signed-in visitor already waits for. */
	public static function own_ids(): array {
		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			return array();
		}
		self::$own[ $user->ID ] ??= Store::product_ids_of( Subscription::email( (string) $user->user_email ) );
		return self::$own[ $user->ID ];
	}

	/** Enqueues the script and style once; called for every card, so cards loaded later by AJAX work too. */
	public static function enqueue(): void {
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
		if ( self::$config_added ) {
			return;
		}
		self::$config_added = true;
		$config             = array(
			'url'   => esc_url_raw( Rest_Controller::url() ),
			'user'  => is_user_logged_in(),
			'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
			'ids'   => self::own_ids(),
			'texts' => self::texts(),
		);
		wp_add_inline_script( self::HANDLE, 'window.lcwStockAlert=' . wp_json_encode( $config ) . ';', 'before' );
	}

	private static function texts(): array {
		return array(
			'title'        => __( 'Сообщить о поступлении', 'lovecosmetics-widgets' ),
			'lead'         => __( 'Этого товара сейчас нет в наличии. Оставьте почту — напишем, когда он появится.', 'lovecosmetics-widgets' ),
			'email'        => __( 'Электронная почта', 'lovecosmetics-widgets' ),
			'submit'       => __( 'Подписаться', 'lovecosmetics-widgets' ),
			'note'         => __( 'Придёт одно письмо о поступлении. Для рассылок адрес не используем.', 'lovecosmetics-widgets' ),
			'close'        => __( 'Закрыть', 'lovecosmetics-widgets' ),
			'done'         => __( 'Вы подписаны на товар. Напишем на почту, когда он появится.', 'lovecosmetics-widgets' ),
			'already'      => __( 'Вы уже подписаны на этот товар. Напишем на почту, когда он появится.', 'lovecosmetics-widgets' ),
			'lcw_email'    => __( 'Проверьте адрес почты.', 'lovecosmetics-widgets' ),
			'lcw_in_stock' => __( 'Товар уже в наличии — обновите страницу.', 'lovecosmetics-widgets' ),
			'lcw_rate'     => __( 'Слишком много запросов. Попробуйте позже.', 'lovecosmetics-widgets' ),
			'rest_cookie_invalid_nonce' => __( 'Сессия устарела — обновите страницу.', 'lovecosmetics-widgets' ),
			'error'        => __( 'Не получилось подписаться. Попробуйте ещё раз.', 'lovecosmetics-widgets' ),
		);
	}
}
