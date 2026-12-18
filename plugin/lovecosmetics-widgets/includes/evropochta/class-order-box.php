<?php
/**
 * «Европочта» box on the order screen (classic and HPOS) for orders with Европочта delivery: the
 * office (can be changed until the parcel exists), track number and status, buttons «Создать
 * отправление», «Обновить статус», «Отменить», «Ярлык А5», «Термоярлык». Actions go through
 * admin-post with a nonce; the result is shown as a notice on the order screen.
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Order_Box {

	private const ACTION = 'lcw_ep';
	private const NOTICE = 'lcw_ep_notice_';
	private const FIELD  = 'lc_ep_store_admin';

	/** do => Shipment method that changes the parcel. */
	private const OPERATIONS = array(
		'create'  => 'create',
		'refresh' => 'refresh',
		'cancel'  => 'cancel',
	);

	public static function register_hooks(): void {
		add_action( 'add_meta_boxes', array( self::class, 'add' ), 10, 2 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle' ) );
		add_action( 'admin_notices', array( self::class, 'notice' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( self::class, 'save_store' ), 50 );
	}

	public static function add( $screen, $object = null ): void {
		$order = $object instanceof \WP_Post ? wc_get_order( $object->ID ) : $object;
		if ( ! $order instanceof \WC_Order || ! Store_Choice::order_has_delivery( $order ) ) {
			return;
		}
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}
		add_meta_box( 'lcw-evropochta', __( 'Европочта', 'lovecosmetics-widgets' ), array( self::class, 'render' ), array_unique( $screens ), 'side', 'high' );
	}

	public static function render( $object ): void {
		$order = $object instanceof \WP_Post ? wc_get_order( $object->ID ) : $object;
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$number = Shipment::number( $order );
		if ( Store_Choice::order_by_courier( $order ) ) {
			echo '<p><strong>' . esc_html__( 'Курьером до двери:', 'lovecosmetics-widgets' ) . '</strong><br>' . esc_html( Address::full( $order ) ) . '</p>';
		} else {
			self::office( $order );
		}
		if ( '' !== $number ) {
			printf( '<p><strong>%1$s</strong> <code>%2$s</code><br>%3$s</p>', esc_html__( 'Трек-номер:', 'lovecosmetics-widgets' ), esc_html( $number ), esc_html( (string) $order->get_meta( Shipment::META_STATUS ) ) );
		}
		if ( ! Settings::configured() ) {
			printf( '<p><a href="%1$s">%2$s</a></p>', esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping&section=' . Settings::SECTION ) ), esc_html__( 'Подключить API Европочты', 'lovecosmetics-widgets' ) );
			return;
		}
		echo '<p style="display:flex;flex-wrap:wrap;gap:6px">';
		if ( Shipment::can_create( $order ) ) {
			self::button( $order, 'create', __( 'Создать отправление', 'lovecosmetics-widgets' ), 'button-primary' );
		}
		if ( '' !== $number ) {
			self::button( $order, 'refresh', __( 'Обновить статус', 'lovecosmetics-widgets' ) );
			if ( Shipment::STATUS_CANCELLED !== Shipment::status_code( $order ) ) {
				self::button( $order, 'a5', __( 'Ярлык А5', 'lovecosmetics-widgets' ), '', true );
				self::button( $order, 'thermal', __( 'Термоярлык', 'lovecosmetics-widgets' ), '', true );
			}
		}
		if ( Shipment::can_cancel( $order ) ) {
			self::button( $order, 'cancel', __( 'Отменить', 'lovecosmetics-widgets' ), 'button-link-delete' );
		}
		echo '</p>';
	}

	public static function handle(): void {
		$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked below.
		$do       = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- checked below.
		check_admin_referer( self::ACTION . '_' . $do . '_' . $order_id );
		$order = wc_get_order( $order_id );
		if ( ! $order || ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'Нет доступа.', 'lovecosmetics-widgets' ), 403 );
		}
		if ( isset( Shipment::LABELS[ $do ] ) ) {
			self::send_label( $order, $do );
		}
		$operation = self::OPERATIONS[ $do ] ?? null;
		$result    = $operation ? Shipment::$operation( $order ) : new \WP_Error( 'lc_ep_do', __( 'Неизвестное действие.', 'lovecosmetics-widgets' ) );
		set_transient(
			self::NOTICE . get_current_user_id(),
			is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', self::done_text( $do, $order ) ),
			MINUTE_IN_SECONDS
		);
		wp_safe_redirect( $order->get_edit_order_url() );
		exit;
	}

	public static function notice(): void {
		$key    = self::NOTICE . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( $key );
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $notice[0] ), esc_html( $notice[1] ) );
	}

	/** The manager picked another office in the box and saved the order. */
	public static function save_store( $order_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verified the order form.
		$id    = isset( $_POST[ self::FIELD ] ) ? absint( wp_unslash( $_POST[ self::FIELD ] ) ) : 0;
		$order = $id ? wc_get_order( $order_id ) : null;
		$store = $order ? Stores::find( $id ) : null;
		if ( ! $store || ! Shipment::can_create( $order ) || Store_Choice::order_store_id( $order ) === $id ) {
			return;
		}
		foreach ( $order->get_shipping_methods() as $item ) {
			if ( Method::ID === $item->get_method_id() ) {
				$item->update_meta_data( Store_Choice::META_ID, $id );
				$item->update_meta_data( __( 'Отделение', 'lovecosmetics-widgets' ), Stores::label( $store ) );
				$item->save();
				/* translators: %s office */
				$order->add_order_note( sprintf( __( 'Европочта: отделение изменено на «%s».', 'lovecosmetics-widgets' ), Stores::label( $store ) ) );
				return;
			}
		}
	}

	private static function office( \WC_Order $order ): void {
		$store = Stores::find( Store_Choice::order_store_id( $order ) );
		echo '<p><strong>' . esc_html__( 'Отделение:', 'lovecosmetics-widgets' ) . '</strong><br>';
		echo $store ? esc_html( Stores::label( $store ) ) : '<span style="color:#b32d2e">' . esc_html__( 'не выбрано', 'lovecosmetics-widgets' ) . '</span>';
		echo '</p>';
		if ( Shipment::can_create( $order ) ) {
			self::store_select( $store ? (int) $store['id'] : 0 );
		}
	}

	private static function store_select( int $current ): void {
		$stores = Stores::all();
		if ( ! $stores ) {
			return;
		}
		printf( '<p><label for="%1$s">%2$s</label><select name="%1$s" id="%1$s" class="wc-enhanced-select" style="width:100%%"><option value="">—</option>', esc_attr( self::FIELD ), esc_html__( 'Изменить отделение (сохранится с заказом):', 'lovecosmetics-widgets' ) );
		foreach ( $stores as $store ) {
			printf( '<option value="%1$d"%2$s>%3$s</option>', (int) $store['id'], selected( $store['id'], $current, false ), esc_html( Stores::label( $store ) ) );
		}
		echo '</select></p>';
	}

	private static function button( \WC_Order $order, string $do, string $text, string $class = '', bool $new_tab = false ): void {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . '&do=' . $do . '&order=' . $order->get_id() ), self::ACTION . '_' . $do . '_' . $order->get_id() );
		printf( '<a class="button %1$s" href="%2$s"%3$s>%4$s</a>', esc_attr( $class ), esc_url( $url ), $new_tab ? ' target="_blank" rel="noopener"' : '', esc_html( $text ) );
	}

	private static function send_label( \WC_Order $order, string $kind ): void {
		$file = Shipment::label( $order, $kind );
		if ( is_wp_error( $file ) ) {
			wp_die( esc_html( $file->get_error_message() ) );
		}
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="' . sanitize_file_name( 'evropochta-' . $kind . '-' . Shipment::number( $order ) . '.pdf' ) . '"' );
		echo $file['body']; // phpcs:ignore WordPress.Security.EscapeOutput -- PDF bytes from the API.
		exit;
	}

	private static function done_text( string $do, \WC_Order $order ): string {
		$texts = array(
			/* translators: %s track number */
			'create'  => __( 'Европочта: отправление создано, трек-номер %s.', 'lovecosmetics-widgets' ),
			/* translators: %s track number */
			'refresh' => __( 'Европочта: статус отправления %s обновлён.', 'lovecosmetics-widgets' ),
			/* translators: %s track number */
			'cancel'  => __( 'Европочта: отправление %s отменено.', 'lovecosmetics-widgets' ),
		);
		return sprintf( $texts[ $do ] ?? '%s', Shipment::number( $order ) );
	}
}
