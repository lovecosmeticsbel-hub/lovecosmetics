<?php
/**
 * Admin page "LoveCosmetics → Дизайн-система": edits tokens rendered generically from the schema.
 */

namespace LoveCosmetics\Widgets\Design_System;

defined( 'ABSPATH' ) || exit;

final class Settings_Page {

	private const SLUG       = 'lcw-design';
	private const CAPABILITY = 'manage_options';

	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ) );
		add_action( 'admin_post_lcw_save_tokens', array( self::class, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	public static function add_menu(): void {
		add_menu_page(
			__( 'LoveCosmetics: дизайн-система', 'lovecosmetics-widgets' ),
			__( 'LoveCosmetics', 'lovecosmetics-widgets' ),
			self::CAPABILITY,
			self::SLUG,
			array( self::class, 'render' ),
			'dashicons-heart',
			59
		);
	}

	public static function enqueue( string $hook ): void {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".lcw-color").wpColorPicker();});' );
		wp_add_inline_style(
			'wp-color-picker',
			'.lcw-grid th{width:320px}.lcw-resp{display:flex;gap:8px;align-items:center}.lcw-resp label{display:flex;flex-direction:column;font-size:11px;color:#646970}.lcw-resp input{width:80px}.lcw-kit{color:#646970;font-size:12px;margin-left:6px}'
		);
	}

	public static function handle_save(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Недостаточно прав.', 'lovecosmetics-widgets' ) );
		}
		check_admin_referer( 'lcw_save_tokens' );

		if ( isset( $_POST['lcw_reset'] ) ) {
			delete_option( Token_Schema::OPTION );
		} else {
			$raw = isset( $_POST['lcw'] ) ? wp_unslash( (array) $_POST['lcw'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized below.
			update_option( Token_Schema::OPTION, Token_Sanitizer::sanitize_all( $raw ) );
		}
		Kit_Sync::push_to_kit();

		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'updated' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render(): void {
		$values = Token_Schema::values();
		echo '<div class="wrap"><h1>' . esc_html__( 'LoveCosmetics: дизайн-система', 'lovecosmetics-widgets' ) . '</h1>';
		if ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Сохранено. Все виджеты LoveCosmetics используют новые значения.', 'lovecosmetics-widgets' ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'Цвета и шрифты с пометкой «Elementor» также доступны как глобальные в Elementor → Настройки сайта, правка в любом месте синхронизируется. Значения по устройствам: компьютер / планшет / телефон.', 'lovecosmetics-widgets' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="lcw_save_tokens">';
		wp_nonce_field( 'lcw_save_tokens' );

		foreach ( Token_Schema::groups() as $group ) {
			echo '<h2>' . esc_html( $group['label'] ) . '</h2><table class="form-table lcw-grid" role="presentation"><tbody>';
			foreach ( $group['fields'] as $key => $field ) {
				self::render_row( $key, $field, $values[ $key ] );
			}
			echo '</tbody></table>';
		}

		submit_button( __( 'Сохранить', 'lovecosmetics-widgets' ), 'primary', 'submit', false );
		echo ' ';
		submit_button( __( 'Сбросить к значениям дизайна', 'lovecosmetics-widgets' ), 'secondary', 'lcw_reset', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Вернуть все значения из дизайна?', 'lovecosmetics-widgets' ) ) . "')" ) );
		echo '</form></div>';
	}

	private static function render_row( string $key, array $field, $value ): void {
		$id   = 'lcw-' . $key;
		$name = 'lcw[' . $key . ']';
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';
		if ( ! empty( $field['kit'] ) ) {
			echo '<span class="lcw-kit">Elementor</span>';
		}
		echo '</th><td>';

		if ( Token_Schema::is_responsive( $field ) ) {
			$labels = array( __( 'Компьютер', 'lovecosmetics-widgets' ), __( 'Планшет', 'lovecosmetics-widgets' ), __( 'Телефон', 'lovecosmetics-widgets' ) );
			echo '<div class="lcw-resp">';
			foreach ( $labels as $i => $label ) {
				printf(
					'<label>%1$s<input type="number" step="any" id="%2$s" name="%3$s[%4$d]" value="%5$s"></label>',
					esc_html( $label ),
					esc_attr( $id . ( $i ? '-' . $i : '' ) ),
					esc_attr( $name ),
					(int) $i,
					esc_attr( $value[ $i ] ?? '' )
				);
			}
			echo esc_html( $field['unit'] ?? '' ) . '</div></td></tr>';
			return;
		}

		switch ( $field['type'] ) {
			case 'color':
				printf( '<input type="text" class="lcw-color" id="%s" name="%s" value="%s" data-default-color="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), esc_attr( $field['default'] ) );
				break;
			case 'select':
				printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['options'] as $opt => $label ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'number':
				printf( '<input type="number" step="any" id="%s" name="%s" value="%s" class="small-text"> %s', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), esc_html( $field['unit'] ?? '' ) );
				break;
			default:
				printf( '<input type="text" id="%s" name="%s" value="%s" class="regular-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
		}
		echo '</td></tr>';
	}
}
