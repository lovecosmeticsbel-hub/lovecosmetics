<?php
/**
 * Admin page "LoveCosmetics → Шапка и подвал": for each site part choose the Elementor
 * template printed on every page and the theme elements to hide.
 */

namespace LoveCosmetics\Widgets\Site_Parts;

defined( 'ABSPATH' ) || exit;

final class Settings_Page {

	private const SLUG       = 'lcw-site-parts';
	private const PARENT     = 'lcw-design';
	private const CAPABILITY = 'manage_options';
	private const ACTION     = 'lcw_save_site_parts';
	private const FIELD      = 'lcw_site_parts';

	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ), 20 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle_save' ) );
	}

	public static function add_menu(): void {
		$title = __( 'Шапка и подвал', 'lovecosmetics-widgets' );
		add_submenu_page( self::PARENT, $title, $title, self::CAPABILITY, self::SLUG, array( self::class, 'render' ) );
	}

	public static function handle_save(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Недостаточно прав.', 'lovecosmetics-widgets' ) );
		}
		check_admin_referer( self::ACTION );
		$raw = isset( $_POST[ self::FIELD ] ) ? wp_unslash( (array) $_POST[ self::FIELD ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized by Settings.
		foreach ( Parts::all() as $key => $part ) {
			update_option( $part->option, Settings::sanitize( (array) ( $raw[ $key ] ?? array() ) ) );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'updated' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render(): void {
		echo '<div class="wrap"><h1>' . esc_html__( 'Шапка и подвал', 'lovecosmetics-widgets' ) . '</h1>';
		if ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Сохранено.', 'lovecosmetics-widgets' ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'Шаблоны Elementor (виджеты «LC Хедер» и «LC Футер») выводятся на каждой странице вместо шапки и подвала темы. Править их — в Шаблоны → Сохранённые шаблоны. Страницы, где такой виджет уже стоит, и страницы с шаблоном Elementor Canvas не меняются.', 'lovecosmetics-widgets' ) . '</p>';
		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( self::ACTION ) );
		wp_nonce_field( self::ACTION );
		$templates = self::templates();
		foreach ( Parts::all() as $key => $part ) {
			self::render_part( $key, $part, $templates );
		}
		submit_button( __( 'Сохранить', 'lovecosmetics-widgets' ) );
		echo '</form></div>';
	}

	/** @param \WP_Post[] $templates */
	private static function render_part( string $key, Part $part, array $templates ): void {
		$value = Settings::get( $part );
		$name  = self::FIELD . '[' . $key . ']';
		$id    = 'lcw-sp-' . $key;
		echo '<h2>' . esc_html( $part->label ) . '</h2><table class="form-table" role="presentation"><tbody>';
		printf( '<tr><th scope="row"><label for="%1$s-template">%2$s</label></th><td><select id="%1$s-template" name="%3$s[template]">', esc_attr( $id ), esc_html__( 'Шаблон', 'lovecosmetics-widgets' ), esc_attr( $name ) );
		printf( '<option value="0">%s</option>', esc_html__( '— Выключено: как в теме —', 'lovecosmetics-widgets' ) );
		foreach ( $templates as $post ) {
			printf( '<option value="%1$d"%2$s>%3$s</option>', (int) $post->ID, selected( $value['template'], (int) $post->ID, false ), esc_html( $post->post_title ) );
		}
		echo '</select></td></tr>';
		printf(
			'<tr><th scope="row"><label for="%1$s-selector">%2$s</label></th><td><textarea id="%1$s-selector" name="%3$s[selector]" rows="3" class="large-text code">%4$s</textarea><p class="description">%5$s<br><code>%6$s</code></p></td></tr>',
			esc_attr( $id ),
			esc_html__( 'Скрыть элементы темы (CSS-селекторы)', 'lovecosmetics-widgets' ),
			esc_attr( $name ),
			esc_textarea( $value['selector'] ),
			esc_html__( 'Пусто — элементы темы остаются. Для Sante и Hello:', 'lovecosmetics-widgets' ),
			esc_html( $part->default_selector )
		);
		echo '</tbody></table>';
	}

	/** @return \WP_Post[] Published Elementor templates (containers and sections). */
	private static function templates(): array {
		return get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'meta_query'     => array( array( 'key' => '_elementor_template_type', 'value' => array( 'container', 'section' ), 'compare' => 'IN' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}
}
