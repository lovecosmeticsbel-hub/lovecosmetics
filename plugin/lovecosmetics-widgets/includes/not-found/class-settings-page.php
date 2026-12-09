<?php
/**
 * Admin page "LoveCosmetics → Страница 404": choose the page shown for missing URLs.
 */

namespace LoveCosmetics\Widgets\Not_Found;

defined( 'ABSPATH' ) || exit;

final class Settings_Page {

	private const SLUG       = 'lcw-not-found';
	private const PARENT     = 'lcw-design';
	private const CAPABILITY = 'manage_options';
	private const ACTION     = 'lcw_save_not_found';

	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ), 20 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle_save' ) );
	}

	public static function add_menu(): void {
		$title = __( 'Страница 404', 'lovecosmetics-widgets' );
		add_submenu_page( self::PARENT, $title, $title, self::CAPABILITY, self::SLUG, array( self::class, 'render' ) );
	}

	public static function handle_save(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Недостаточно прав.', 'lovecosmetics-widgets' ) );
		}
		check_admin_referer( self::ACTION );
		update_option( Settings::OPTION, Settings::sanitize( wp_unslash( $_POST['lcw_not_found'] ?? 0 ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized by Settings.
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'updated' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render(): void {
		$current = Settings::sanitize( get_option( Settings::OPTION, 0 ) );
		echo '<div class="wrap"><h1>' . esc_html__( 'Страница 404', 'lovecosmetics-widgets' ) . '</h1>';
		if ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Сохранено.', 'lovecosmetics-widgets' ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'Для несуществующих адресов показывается содержимое выбранной страницы (собранной в Elementor, например с виджетом «LC Страница 404») с шапкой и подвалом сайта. Ответ остаётся «404 Not Found», страница закрыта от индексации.', 'lovecosmetics-widgets' ) . '</p>';
		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( self::ACTION ) );
		wp_nonce_field( self::ACTION );
		echo '<table class="form-table" role="presentation"><tbody>';
		echo '<tr><th scope="row"><label for="lcw-404-page">' . esc_html__( 'Страница', 'lovecosmetics-widgets' ) . '</label></th><td>';
		wp_dropdown_pages(
			array(
				'name'              => 'lcw_not_found',
				'id'                => 'lcw-404-page',
				'selected'          => $current, // phpcs:ignore WordPress.Security.EscapeOutput -- core escapes.
				'post_status'       => 'publish',
				'show_option_none'  => esc_html__( '— Выключено: 404 темы —', 'lovecosmetics-widgets' ),
				'option_none_value' => '0',
			)
		);
		echo '</td></tr></tbody></table>';
		submit_button( __( 'Сохранить', 'lovecosmetics-widgets' ) );
		echo '</form></div>';
	}
}
