<?php
/**
 * «Статья LoveCosmetics» box on the post edit screen: the byline and the products of the article,
 * picked with WooCommerce's own product search.
 */

namespace LoveCosmetics\Widgets\Blog;

defined( 'ABSPATH' ) || exit;

final class Article_Box {

	private const NONCE = 'lcw_article_box';

	public static function register_hooks(): void {
		add_action( 'add_meta_boxes_post', array( self::class, 'add' ) );
		add_action( 'save_post_post', array( self::class, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	public static function add(): void {
		add_meta_box( 'lcw-article', __( 'Статья LoveCosmetics', 'lovecosmetics-widgets' ), array( self::class, 'render' ), 'post', 'side' );
	}

	public static function enqueue( string $hook ): void {
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'post' === get_current_screen()->post_type && wp_script_is( 'wc-enhanced-select', 'registered' ) ) {
			wp_enqueue_script( 'wc-enhanced-select' );
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	}

	public static function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		printf(
			'<p><label for="lcw-byline"><b>%1$s</b></label><input type="text" class="widefat" id="lcw-byline" name="%2$s" value="%3$s" maxlength="%4$d" placeholder="%5$s"></p>',
			esc_html__( 'Автор', 'lovecosmetics-widgets' ),
			esc_attr( Article_Meta::BYLINE ),
			esc_attr( Article_Meta::byline( $post->ID ) ),
			(int) Article_Meta::MAX_BYLINE,
			esc_attr__( 'например, косметолог Анна С.', 'lovecosmetics-widgets' )
		);
		printf( '<p><label for="lcw-products"><b>%s</b></label>', esc_html__( 'Средства из статьи', 'lovecosmetics-widgets' ) );
		printf(
			'<select class="wc-product-search" multiple style="width:100%%" id="lcw-products" name="%1$s[]" data-placeholder="%2$s" data-action="woocommerce_json_search_products_and_variations" data-limit="%3$d">',
			esc_attr( Article_Meta::PRODUCTS ),
			esc_attr__( 'Найти товар…', 'lovecosmetics-widgets' ),
			(int) Article_Meta::MAX_PRODUCTS
		);
		foreach ( (array) get_post_meta( $post->ID, Article_Meta::PRODUCTS, true ) as $id ) {
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $id ) : null;
			if ( $product ) {
				printf( '<option value="%1$d" selected>%2$s</option>', (int) $id, esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) );
			}
		}
		echo '</select></p>';
		printf( '<p class="description">%s</p>', esc_html( sprintf( /* translators: %d: max products. */ __( 'До %d товаров — карточки справа от текста статьи. Пустой «Автор» — подпись из настроек виджета «LC Статья».', 'lovecosmetics-widgets' ), Article_Meta::MAX_PRODUCTS ) ) );
	}

	public static function save( int $post_id ): void {
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		Article_Meta::save(
			$post_id,
			(string) wp_unslash( $_POST[ Article_Meta::BYLINE ] ?? '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized by Article_Meta.
			(array) wp_unslash( $_POST[ Article_Meta::PRODUCTS ] ?? array() ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized by Article_Meta.
		);
	}
}
