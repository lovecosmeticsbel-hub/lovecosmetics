<?php
/**
 * Product gallery markup: the main image (LCP, not lazy) and thumbnail buttons that swap it.
 * Images are the product's WooCommerce image and gallery; variation images are swapped in by
 * the buy-box script.
 */

namespace LoveCosmetics\Widgets\Product;

defined( 'ABSPATH' ) || exit;

final class Gallery_View {

	/**
	 * @param array $opts thumbs (bool), badge (int discount %), labels: photo ("Фото {n}"), group.
	 */
	public static function render( \WC_Product $product, array $opts ): string {
		$ids = array_values( array_unique( array_filter( array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) ) ) ) );
		$alt = $product->get_name();

		$main = $ids
			? wp_get_attachment_image( $ids[0], 'woocommerce_single', false, array( 'class' => 'lc-pdp__img', 'alt' => $alt, 'fetchpriority' => 'high', 'loading' => 'eager', 'data-lc-main' => '' ) )
			: wc_placeholder_img( 'woocommerce_single', array( 'class' => 'lc-pdp__img', 'data-lc-main' => '' ) );

		$badge = $opts['badge'] > 0 ? '−' . $opts['badge'] . '%' : '';
		$html  = '<div class="lc-pdp__gallery' . ( $opts['thumbs'] && count( $ids ) > 1 ? ' lc-pdp__gallery--thumbs' : '' ) . '">';
		if ( $opts['thumbs'] && count( $ids ) > 1 ) {
			$html .= self::thumbs( $ids, $opts['labels'] );
		}
		$html .= sprintf(
			'<div class="lc-pdp__main"><span class="lc-tag lc-tag--sale lc-pdp__badge" data-lc-badge%1$s>%2$s</span>%3$s</div>',
			'' === $badge ? ' hidden' : '',
			esc_html( $badge ),
			$main
		);
		return $html . '</div>';
	}

	private static function thumbs( array $ids, array $labels ): string {
		$items = '';
		foreach ( $ids as $i => $id ) {
			$full = wp_get_attachment_image_src( $id, 'woocommerce_single' );
			if ( ! $full ) {
				continue;
			}
			$items .= sprintf(
				'<button type="button" class="lc-pdp__thumb" data-lc-thumb data-id="%1$d" data-src="%2$s" data-srcset="%3$s" aria-label="%4$s"%5$s>%6$s</button>',
				$id,
				esc_url( $full[0] ),
				esc_attr( (string) wp_get_attachment_image_srcset( $id, 'woocommerce_single' ) ),
				esc_attr( str_replace( '{n}', (string) ( $i + 1 ), $labels['photo'] ) ),
				0 === $i ? ' aria-current="true"' : '',
				wp_get_attachment_image( $id, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) )
			);
		}
		return '<div class="lc-pdp__thumbs" role="group" aria-label="' . esc_attr( $labels['group'] ) . '">' . $items . '</div>';
	}
}
