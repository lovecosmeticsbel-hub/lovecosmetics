<?php
/**
 * Admin page "LoveCosmetics → Шаблоны страниц": for each page kind (category, brand, blog
 * category, blog post) choose the page built in Elementor that is shown instead of the theme's template.
 */

namespace LoveCosmetics\Widgets\Archive_Pages;

defined( 'ABSPATH' ) || exit;

final class Settings_Page {

	private const SLUG       = 'lcw-archive-pages';
	private const PARENT     = 'lcw-design';
	private const CAPABILITY = 'manage_options';
	private const ACTION     = 'lcw_save_archive_pages';

	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ), 20 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle_save' ) );
	}

	public static function add_menu(): void {
		$title = __( 'Шаблоны страниц', 'lovecosmetics-widgets' );
		add_submenu_page( self::PARENT, $title, $title, self::CAPABILITY, self::SLUG, array( self::class, 'render' ) );
	}

	public static function handle_save(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Недостаточно прав.', 'lovecosmetics-widgets' ) );
		}
		check_admin_referer( self::ACTION );
		update_option( Settings::OPTION, Settings::sanitize( (array) wp_unslash( $_POST[ Settings::OPTION ] ?? array() ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized by Settings.
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'updated' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render(): void {
		$current = Settings::get();
		echo '<div class="wrap"><h1>' . esc_html__( 'Шаблоны страниц', 'lovecosmetics-widgets' ) . '</h1>';
		if ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Сохранено.', 'lovecosmetics-widgets' ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'Категории товаров, бренды, рубрики блога и статьи показывают содержимое выбранной страницы Elementor с шапкой и подвалом сайта. Виджеты на ней в режиме «Авто» подставляют то, что открыто: категорию, бренд, рубрику или статью. Страницу-шаблон удобно держать личной — тогда её саму не видно на сайте.', 'lovecosmetics-widgets' ) . '</p>';
		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( self::ACTION ) );
		wp_nonce_field( self::ACTION );
		echo '<table class="form-table" role="presentation"><tbody>';
		foreach ( Types::all() as $taxonomy => $label ) {
			$id = 'lcw-archive-' . $taxonomy;
			printf( '<tr><th scope="row"><label for="%1$s">%2$s</label></th><td>', esc_attr( $id ), esc_html( $label ) );
			wp_dropdown_pages(
				array(
					'name'              => Settings::OPTION . '[' . $taxonomy . ']', // phpcs:ignore WordPress.Security.EscapeOutput -- core escapes.
					'id'                => $id, // phpcs:ignore WordPress.Security.EscapeOutput -- core escapes.
					'selected'          => $current[ $taxonomy ], // phpcs:ignore WordPress.Security.EscapeOutput -- core escapes.
					'post_status'       => array( 'publish', 'private' ), // phpcs:ignore WordPress.Security.EscapeOutput -- not output.
					'show_option_none'  => esc_html__( '— Выключено: архив темы —', 'lovecosmetics-widgets' ),
					'option_none_value' => '0',
				)
			);
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		submit_button( __( 'Сохранить', 'lovecosmetics-widgets' ) );
		echo '</form></div>';
	}
}
