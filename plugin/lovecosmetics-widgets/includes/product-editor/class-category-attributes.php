<?php
/**
 * «Характеристики новых товаров» on the product category screens: which attributes a new product of
 * the category gets. Without an own list the category uses the list of its parent, then the common one.
 * «Не требуется заполнять»: what the filter and the hints do not ask for in this category.
 */

namespace LoveCosmetics\Widgets\Product_Editor;

use LoveCosmetics\Widgets\Characteristics\Registry;
use LoveCosmetics\Widgets\Product_Content\Applicability;

defined( 'ABSPATH' ) || exit;

final class Category_Attributes {

	private const NONCE = 'lcw_category_attributes';

	public static function register_hooks(): void {
		add_action( 'product_cat_edit_form_fields', array( self::class, 'field' ), 20 );
		add_action( 'edited_product_cat', array( self::class, 'save' ) );
	}

	public static function field( \WP_Term $term ): void {
		$chosen = (array) get_term_meta( $term->term_id, Registry::CATEGORY_META, true );
		echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Характеристики новых товаров', 'lovecosmetics-widgets' ) . '</th><td>';
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
			printf(
				'<label style="display:inline-block;margin:0 16px 6px 0"><input type="checkbox" name="lcw_category_attributes[]" value="%1$s"%2$s> %3$s</label>',
				esc_attr( $taxonomy ),
				checked( in_array( $taxonomy, $chosen, true ), true, false ),
				esc_html( $attribute->attribute_label )
			);
		}
		$common = implode( ', ', array_map( 'wc_attribute_label', Registry::default_taxonomies() ) );
		/* translators: %s: attribute names. */
		echo '<p class="description">' . esc_html( sprintf( __( 'Появятся в новом товаре, когда выбрана эта категория. Ничего не отмечено — как у родительской категории, иначе общий список: %s.', 'lovecosmetics-widgets' ), $common ) ) . '</p></td></tr>';

		$free = Applicability::for_term( $term );
		echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Не требуется заполнять', 'lovecosmetics-widgets' ) . '</th><td>';
		foreach ( Applicability::keys() as $key => $label ) {
			printf( '<label style="display:inline-block;margin:0 16px 6px 0"><input type="checkbox" name="lcw_not_required[]" value="%1$s"%2$s> %3$s</label>', esc_attr( $key ), checked( in_array( $key, $free, true ), true, false ), esc_html( $label ) );
		}
		echo '<p class="description">' . esc_html__( 'Для товаров категории и её подкатегорий эти поля не считаются пропущенными. На сайт не влияет.', 'lovecosmetics-widgets' ) . '</p></td></tr>';
	}

	public static function save( int $term_id ): void {
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$list = array_map( 'sanitize_key', (array) wp_unslash( $_POST['lcw_category_attributes'] ?? array() ) );
		$list = array_values( array_intersect( $list, wc_get_attribute_taxonomy_names() ) );
		if ( $list ) {
			update_term_meta( $term_id, Registry::CATEGORY_META, $list );
		} else {
			delete_term_meta( $term_id, Registry::CATEGORY_META );
		}
		$free = array_map( 'sanitize_key', (array) wp_unslash( $_POST['lcw_not_required'] ?? array() ) );
		update_term_meta( $term_id, Applicability::CATEGORY_META, array_values( array_intersect( $free, array_keys( Applicability::keys() ) ) ) );
	}
}
