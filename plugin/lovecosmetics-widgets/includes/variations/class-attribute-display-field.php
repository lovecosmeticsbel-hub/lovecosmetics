<?php
/**
 * «Вид на сайте» and «Единица» fields on Товары → Атрибуты (add and edit screens).
 * Saved together with the attribute through WooCommerce's own attribute hooks.
 */

namespace LoveCosmetics\Widgets\Variations;

defined( 'ABSPATH' ) || exit;

final class Attribute_Display_Field {

	private const NONCE = 'lcw_attribute_display';

	public static function register_hooks(): void {
		add_action( 'woocommerce_after_add_attribute_fields', array( self::class, 'add_fields' ) );
		add_action( 'woocommerce_after_edit_attribute_fields', array( self::class, 'edit_fields' ) );
		add_action( 'woocommerce_attribute_added', array( self::class, 'save' ) );
		add_action( 'woocommerce_attribute_updated', array( self::class, 'save' ) );
		add_action( 'woocommerce_attribute_deleted', array( Attribute_Display::class, 'delete' ) );
	}

	public static function add_fields(): void {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		echo '<div class="form-field"><label for="lcw-attr-display">' . esc_html__( 'Вид на сайте', 'lovecosmetics-widgets' ) . '</label>';
		self::select( 'auto' );
		echo '<p class="description">' . esc_html( self::display_hint() ) . '</p></div>';
		echo '<div class="form-field"><label for="lcw-attr-unit">' . esc_html__( 'Единица у значений', 'lovecosmetics-widgets' ) . '</label>';
		self::unit_input( '' );
		echo '<p class="description">' . esc_html( self::unit_hint() ) . '</p></div>';
	}

	public static function edit_fields(): void {
		$id      = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- read-only screen parameter.
		$current = Attribute_Display::get( $id );
		echo '<tr class="form-field"><th scope="row" valign="top"><label for="lcw-attr-display">' . esc_html__( 'Вид на сайте', 'lovecosmetics-widgets' ) . '</label></th><td>';
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		self::select( $current['display'] );
		echo '<p class="description">' . esc_html( self::display_hint() ) . '</p></td></tr>';
		echo '<tr class="form-field"><th scope="row" valign="top"><label for="lcw-attr-unit">' . esc_html__( 'Единица у значений', 'lovecosmetics-widgets' ) . '</label></th><td>';
		self::unit_input( $current['unit'] );
		echo '<p class="description">' . esc_html( self::unit_hint() ) . '</p></td></tr>';
	}

	public static function save( int $attribute_id ): void {
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( ! isset( $_POST['lcw_attr_display'] ) || ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		Attribute_Display::save(
			$attribute_id,
			sanitize_key( wp_unslash( $_POST['lcw_attr_display'] ) ),
			isset( $_POST['lcw_attr_unit'] ) ? sanitize_text_field( wp_unslash( $_POST['lcw_attr_unit'] ) ) : ''
		);
	}

	private static function select( string $current ): void {
		echo '<select id="lcw-attr-display" name="lcw_attr_display">';
		foreach ( Attribute_Display::choices() as $value => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	private static function unit_input( string $current ): void {
		printf( '<input type="text" id="lcw-attr-unit" name="lcw_attr_unit" value="%s" maxlength="12" placeholder="мл">', esc_attr( $current ) );
	}

	private static function display_hint(): string {
		return __( 'Как выбирать значение в карточке и на странице товара. «Автоматически»: кружки, если у значений задан цвет или изображение, иначе кнопки или список по длине и числу значений. Цвет задаётся у каждого значения («Настроить значения»).', 'lovecosmetics-widgets' );
	}

	private static function unit_hint(): string {
		return __( 'Дописывается к значению только на кнопках и в списке: «30» → «30 мл». Пусто — без единицы.', 'lovecosmetics-widgets' );
	}
}
