<?php
/**
 * Alternative text of product photos in the media library: the product name for the main photo,
 * «name — фото N» for gallery photos. Only empty texts are filled, so a text typed by hand stays.
 * Runs when a product is saved; existing products: tools/seo/image-alt.php.
 * Pages already print the product name for the main photo; this fills the library itself,
 * which Yoast uses for image sitemaps and sharing previews.
 */

namespace LoveCosmetics\Widgets\Seo;

defined( 'ABSPATH' ) || exit;

final class Image_Alt {

	private const META = '_wp_attachment_image_alt';

	public static function register_hooks(): void {
		add_action( 'woocommerce_new_product', array( self::class, 'on_save' ) );
		add_action( 'woocommerce_update_product', array( self::class, 'on_save' ) );
	}

	/** @param mixed $product_id */
	public static function on_save( $product_id ): void {
		$product = wc_get_product( (int) $product_id );
		if ( $product instanceof \WC_Product ) {
			self::fill( $product );
		}
	}

	/** Attachment id => text for the product's photos; the main photo first. */
	public static function texts( \WC_Product $product ): array {
		$name  = trim( wp_strip_all_tags( $product->get_name() ) );
		$ids   = array_values( array_unique( array_filter( array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) ) ) ) );
		$texts = array();
		foreach ( $ids as $i => $id ) {
			$texts[ $id ] = 0 === $i ? $name : sprintf( '%s — фото %d', $name, $i + 1 );
		}
		return $texts;
	}

	/** Fills empty texts; returns how many were written. */
	public static function fill( \WC_Product $product ): int {
		$written = 0;
		foreach ( '' !== $product->get_name() ? self::texts( $product ) : array() as $id => $text ) {
			if ( '' === trim( (string) get_post_meta( $id, self::META, true ) ) && 'attachment' === get_post_type( $id ) ) {
				update_post_meta( $id, self::META, $text );
				++$written;
			}
		}
		return $written;
	}
}
