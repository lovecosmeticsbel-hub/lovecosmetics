<?php
/**
 * Admin page "LoveCosmetics → Аналитика": the GA4 Measurement ID and tracking options.
 * Warns when another plugin already sends Google Analytics (then this one stays silent).
 */

namespace LoveCosmetics\Widgets\Analytics;

defined( 'ABSPATH' ) || exit;

final class Settings_Page {

	private const SLUG       = 'lcw-analytics';
	private const PARENT     = 'lcw-design';
	private const CAPABILITY = 'manage_options';
	private const ACTION     = 'lcw_save_analytics';

	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ), 20 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle_save' ) );
	}

	public static function add_menu(): void {
		$title = __( 'Аналитика', 'lovecosmetics-widgets' );
		add_submenu_page( self::PARENT, $title, $title, self::CAPABILITY, self::SLUG, array( self::class, 'render' ) );
	}

	public static function handle_save(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Недостаточно прав.', 'lovecosmetics-widgets' ) );
		}
		check_admin_referer( self::ACTION );
		$raw = array(
			'measurement_id' => sanitize_text_field( wp_unslash( $_POST['measurement_id'] ?? '' ) ),
			'exclude_staff'  => ! empty( $_POST['exclude_staff'] ),
			'debug'          => ! empty( $_POST['debug'] ),
		);
		$clean = Settings::sanitize( $raw );
		update_option( Settings::OPTION, $clean );
		$invalid = '' !== trim( $raw['measurement_id'] ) && '' === $clean['measurement_id'];
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, $invalid ? 'invalid' : 'updated' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render(): void {
		$s = Settings::all();
		echo '<div class="wrap"><h1>' . esc_html__( 'Аналитика', 'lovecosmetics-widgets' ) . '</h1>';
		self::notices();
		echo '<p>' . esc_html__( 'Google Analytics 4 на всех страницах сайта и события магазина: просмотры списков и товаров, выбор товара, корзина, избранное, оформление, покупка, поиск. Пустой идентификатор — аналитика выключена.', 'lovecosmetics-widgets' ) . '</p>';
		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( self::ACTION ) );
		wp_nonce_field( self::ACTION );
		echo '<table class="form-table" role="presentation"><tbody>';
		printf(
			'<tr><th scope="row"><label for="lcw-ga-id">%1$s</label></th><td><input class="regular-text code" id="lcw-ga-id" name="measurement_id" value="%2$s" placeholder="G-XXXXXXXXXX" pattern="[Gg]-[A-Za-z0-9]{4,20}" autocomplete="off"><p class="description">%3$s</p></td></tr>',
			esc_html__( 'Идентификатор потока данных', 'lovecosmetics-widgets' ),
			esc_attr( $s['measurement_id'] ),
			esc_html__( 'Google Analytics → Администратор → Потоки данных → веб-поток → «Идентификатор потока» (G-…).', 'lovecosmetics-widgets' )
		);
		self::checkbox( 'exclude_staff', $s['exclude_staff'], __( 'Не учитывать сотрудников', 'lovecosmetics-widgets' ), __( 'Администраторы, менеджеры магазина и редакторы, вошедшие на сайт, не попадают в статистику.', 'lovecosmetics-widgets' ) );
		self::checkbox( 'debug', $s['debug'], __( 'Режим отладки', 'lovecosmetics-widgets' ), __( 'События видны в Google Analytics → Администратор → DebugView. Включайте на время проверки.', 'lovecosmetics-widgets' ) );
		echo '</tbody></table>';
		submit_button( __( 'Сохранить', 'lovecosmetics-widgets' ) );
		echo '</form></div>';
	}

	private static function notices(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		if ( isset( $_GET['updated'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Сохранено.', 'lovecosmetics-widgets' ) . '</p></div>';
		}
		if ( isset( $_GET['invalid'] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Идентификатор не похож на идентификатор GA4 (G-XXXXXXXXXX), аналитика выключена.', 'lovecosmetics-widgets' ) . '</p></div>';
		}
		// phpcs:enable
		$conflicts = Tracker::conflicts();
		if ( $conflicts ) {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s: plugin names */
						__( 'Google Analytics уже подключает плагин: %s. Чтобы события не считались дважды, эта аналитика не выводится, пока он включён.', 'lovecosmetics-widgets' ),
						implode( ', ', $conflicts )
					)
				)
			);
		}
	}

	private static function checkbox( string $name, bool $checked, string $label, string $help ): void {
		printf(
			'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="%2$s" value="1"%3$s> %1$s</label><p class="description">%4$s</p></td></tr>',
			esc_html( $label ),
			esc_attr( $name ),
			checked( $checked, true, false ),
			esc_html( $help )
		);
	}
}
