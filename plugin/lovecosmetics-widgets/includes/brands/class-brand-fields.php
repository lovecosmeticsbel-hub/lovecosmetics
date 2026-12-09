<?php
/**
 * «Подпись» field on the WooCommerce brand add/edit screens (Товары → Бренды).
 */

namespace LoveCosmetics\Widgets\Brands;

defined( 'ABSPATH' ) || exit;

final class Brand_Fields {

	private const FIELD = 'lcw_tagline';
	private const NONCE = 'lcw_brand_tagline';

	public static function register_hooks(): void {
		$tax = Brand_Profile::TAXONOMY;
		add_action( "{$tax}_add_form_fields", array( self::class, 'add_field' ) );
		add_action( "{$tax}_edit_form_fields", array( self::class, 'edit_field' ) );
		add_action( "created_{$tax}", array( self::class, 'save' ) );
		add_action( "edited_{$tax}", array( self::class, 'save' ) );
	}

	public static function add_field(): void {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		printf(
			'<div class="form-field"><label for="lcw-tagline">%1$s</label><input type="text" id="lcw-tagline" name="%2$s" maxlength="%3$d"><p>%4$s</p></div>',
			esc_html__( 'Подпись', 'lovecosmetics-widgets' ),
			esc_attr( self::FIELD ),
			(int) Brand_Profile::MAX_LENGTH,
			esc_html__( 'Одна строка на карточке бренда и на его странице, например «Корея · центелла и барьер».', 'lovecosmetics-widgets' )
		);
	}

	public static function edit_field( \WP_Term $term ): void {
		echo '<tr class="form-field"><th scope="row"><label for="lcw-tagline">' . esc_html__( 'Подпись', 'lovecosmetics-widgets' ) . '</label></th><td>';
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		printf(
			'<input type="text" id="lcw-tagline" name="%1$s" value="%2$s" maxlength="%3$d"><p class="description">%4$s</p></td></tr>',
			esc_attr( self::FIELD ),
			esc_attr( Brand_Profile::tagline( $term ) ),
			(int) Brand_Profile::MAX_LENGTH,
			esc_html__( 'Одна строка на карточке бренда и на его странице, например «Корея · центелла и барьер».', 'lovecosmetics-widgets' )
		);
	}

	public static function save( int $term_id ): void {
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( ! isset( $_POST[ self::FIELD ] ) || ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		Brand_Profile::save_tagline( $term_id, (string) wp_unslash( $_POST[ self::FIELD ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized by Brand_Profile.
	}
}
