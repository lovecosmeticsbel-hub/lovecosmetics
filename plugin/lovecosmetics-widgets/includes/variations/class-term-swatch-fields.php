<?php
/**
 * «Цвет» and «Изображение» fields on the value screens of every global attribute
 * (Товары → Атрибуты → Настроить значения), plus a preview column in the values list.
 * Uses core's color picker and media library; loads them only on those screens.
 */

namespace LoveCosmetics\Widgets\Variations;

use LoveCosmetics\Widgets\Assets;

defined( 'ABSPATH' ) || exit;

final class Term_Swatch_Fields {

	private const NONCE  = 'lcw_term_swatch';
	private const HANDLE = 'lcw-admin-term-swatch';

	public static function register_hooks(): void {
		add_action( 'admin_init', array( self::class, 'register_taxonomy_hooks' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	public static function register_taxonomy_hooks(): void {
		foreach ( wc_get_attribute_taxonomy_names() as $tax ) {
			add_action( "{$tax}_add_form_fields", array( self::class, 'add_fields' ) );
			add_action( "{$tax}_edit_form_fields", array( self::class, 'edit_fields' ) );
			add_action( "created_{$tax}", array( self::class, 'save' ) );
			add_action( "edited_{$tax}", array( self::class, 'save' ) );
			add_filter( "manage_edit-{$tax}_columns", array( self::class, 'columns' ) );
			add_filter( "manage_{$tax}_custom_column", array( self::class, 'column' ), 10, 3 );
		}
	}

	public static function enqueue(): void {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->base, array( 'edit-tags', 'term' ), true ) || ! str_starts_with( (string) $screen->taxonomy, 'pa_' ) ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_media();
		wp_enqueue_script( self::HANDLE, LCW_URL . 'assets/js/admin-term-swatch.js', array( 'jquery', 'wp-color-picker' ), Assets::ver( 'assets/js/admin-term-swatch.js' ), true );
		wp_localize_script(
			self::HANDLE,
			'lcwTermSwatch',
			array(
				'title'  => __( 'Изображение значения', 'lovecosmetics-widgets' ),
				'button' => __( 'Выбрать', 'lovecosmetics-widgets' ),
			)
		);
	}

	public static function add_fields(): void {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		echo '<div class="form-field"><label for="lcw-swatch-color">' . esc_html__( 'Цвет', 'lovecosmetics-widgets' ) . '</label>';
		self::color_input( 'lcw-swatch-color', 'lcw_swatch_color', '' );
		echo '<p>' . esc_html( self::color_hint() ) . '</p></div>';
		echo '<div class="form-field"><label for="lcw-swatch-color-2">' . esc_html__( 'Второй цвет', 'lovecosmetics-widgets' ) . '</label>';
		self::color_input( 'lcw-swatch-color-2', 'lcw_swatch_color_2', '' );
		echo '<p>' . esc_html( self::color_2_hint() ) . '</p></div>';
		echo '<div class="form-field"><label>' . esc_html__( 'Изображение', 'lovecosmetics-widgets' ) . '</label>';
		self::image_input( 0 );
		echo '<p>' . esc_html( self::image_hint() ) . '</p></div>';
	}

	public static function edit_fields( \WP_Term $term ): void {
		echo '<tr class="form-field"><th scope="row"><label for="lcw-swatch-color">' . esc_html__( 'Цвет', 'lovecosmetics-widgets' ) . '</label></th><td>';
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		self::color_input( 'lcw-swatch-color', 'lcw_swatch_color', Term_Swatch::color( $term->term_id ) );
		echo '<p class="description">' . esc_html( self::color_hint() ) . '</p></td></tr>';
		echo '<tr class="form-field"><th scope="row"><label for="lcw-swatch-color-2">' . esc_html__( 'Второй цвет', 'lovecosmetics-widgets' ) . '</label></th><td>';
		self::color_input( 'lcw-swatch-color-2', 'lcw_swatch_color_2', Term_Swatch::color_2( $term->term_id ) );
		echo '<p class="description">' . esc_html( self::color_2_hint() ) . '</p></td></tr>';
		echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Изображение', 'lovecosmetics-widgets' ) . '</th><td>';
		self::image_input( Term_Swatch::image_id( $term->term_id ) );
		echo '<p class="description">' . esc_html( self::image_hint() ) . '</p></td></tr>';
	}

	public static function save( int $term_id ): void {
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		if ( isset( $_POST['lcw_swatch_color'] ) ) {
			Term_Swatch::save_color( $term_id, sanitize_text_field( wp_unslash( $_POST['lcw_swatch_color'] ) ) );
		}
		if ( isset( $_POST['lcw_swatch_color_2'] ) ) {
			Term_Swatch::save_color_2( $term_id, sanitize_text_field( wp_unslash( $_POST['lcw_swatch_color_2'] ) ) );
		}
		if ( isset( $_POST['lcw_swatch_image'] ) ) {
			Term_Swatch::save_image( $term_id, absint( $_POST['lcw_swatch_image'] ) );
		}
	}

	public static function columns( array $columns ): array {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'cb' === $key ) {
				$out['lcw_swatch'] = '<span class="screen-reader-text">' . esc_html__( 'Вид', 'lovecosmetics-widgets' ) . '</span>';
			}
		}
		return $out;
	}

	public static function column( $content, string $column, int $term_id ): string {
		if ( 'lcw_swatch' !== $column ) {
			return (string) $content;
		}
		return self::preview( Term_Swatch::color( $term_id ), Term_Swatch::color_2( $term_id ), Term_Swatch::image_url( $term_id ) );
	}

	private static function preview( string $color, string $color_2, string $image ): string {
		if ( '' === $color && '' === $image ) {
			return '';
		}
		$fill  = '' !== $color_2 ? "linear-gradient(135deg,{$color} 0 50%,{$color_2} 50% 100%)" : $color;
		$style = '' !== $image ? "background:center/cover url('" . esc_url( $image ) . "')" : 'background:' . $fill;
		return '<span style="display:inline-block;width:24px;height:24px;border-radius:50%;box-shadow:inset 0 0 0 1px rgba(0,0,0,.15);' . esc_attr( $style ) . '"></span>';
	}

	private static function color_input( string $id, string $name, string $value ): void {
		printf( '<input type="text" id="%1$s" class="lcw-swatch-color" name="%2$s" value="%3$s" maxlength="7" placeholder="#E8B4B8">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
	}

	private static function image_input( int $id ): void {
		$url = $id ? (string) wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
		printf(
			'<div class="lcw-swatch-image"><input type="hidden" name="lcw_swatch_image" value="%1$s"><img src="%2$s" alt="" width="48" height="48" style="border-radius:50%%;object-fit:cover;vertical-align:middle;margin-right:8px;%3$s"><button type="button" class="button lcw-swatch-image__pick">%4$s</button> <button type="button" class="button-link lcw-swatch-image__clear"%5$s>%6$s</button></div>',
			esc_attr( $id ? (string) $id : '' ),
			esc_url( $url ),
			$url ? '' : 'display:none',
			esc_html__( 'Выбрать изображение', 'lovecosmetics-widgets' ),
			$url ? '' : ' hidden',
			esc_html__( 'Убрать', 'lovecosmetics-widgets' )
		);
	}

	private static function color_hint(): string {
		return __( 'HEX оттенка, например #E8B4B8. Пусто — значение показывается текстом. Цвет по названию не подбирается.', 'lovecosmetics-widgets' );
	}

	private static function color_2_hint(): string {
		return __( 'Для двухцветных товаров, например расчёска и её зубчики: кружок делится по диагонали. Пусто — один цвет.', 'lovecosmetics-widgets' );
	}

	private static function image_hint(): string {
		return __( 'Фото текстуры или мазка (квадрат от 64 px). Если задано, показывается вместо цвета, например для двухцветных расчёсок.', 'lovecosmetics-widgets' );
	}
}
