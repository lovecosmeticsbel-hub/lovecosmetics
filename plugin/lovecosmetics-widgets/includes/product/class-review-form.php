<?php
/**
 * The native WordPress review form for a product, with WooCommerce's rating field
 * (WooCommerce validates and saves "rating" itself). Respects "verified owners only".
 */

namespace LoveCosmetics\Widgets\Product;

defined( 'ABSPATH' ) || exit;

final class Review_Form {

	/**
	 * @param array $texts rating_label, text_label, submit_text, only_buyers.
	 */
	public static function render( \WC_Product $product, array $texts, string $id ): string {
		if ( ! comments_open( $product->get_id() ) ) {
			return '';
		}
		$only_owners = 'yes' === get_option( 'woocommerce_review_rating_verification_required' );
		if ( $only_owners && ! wc_customer_bought_product( '', get_current_user_id(), $product->get_id() ) ) {
			return sprintf( '<div class="lc-rev__form" id="%1$s" hidden data-lc-form><p class="lc-rev__note">%2$s</p></div>', esc_attr( $id ), esc_html( $texts['only_buyers'] ) );
		}
		ob_start();
		comment_form( self::args( $texts ), $product->get_id() );
		return sprintf( '<div class="lc-rev__form" id="%1$s" hidden data-lc-form>%2$s</div>', esc_attr( $id ), ob_get_clean() );
	}

	private static function args( array $texts ): array {
		return array(
			'title_reply'         => '',
			'title_reply_before'  => '',
			'title_reply_after'   => '',
			'label_submit'        => (string) $texts['submit_text'],
			'class_submit'        => 'lc-btn lc-btn--primary',
			'comment_notes_after' => '',
			'logged_in_as'        => '',
			'comment_field'       => self::rating_field( $texts ) . sprintf(
				'<p class="comment-form-comment"><label for="comment">%1$s&nbsp;<span class="required">*</span></label><textarea id="comment" name="comment" rows="5" required></textarea></p>',
				esc_html( $texts['text_label'] )
			),
		);
	}

	private static function rating_field( array $texts ): string {
		if ( ! wc_review_ratings_enabled() ) {
			return '';
		}
		$required = wc_review_ratings_required();
		$options  = '';
		for ( $i = 5; $i >= 1; $i-- ) {
			$options .= sprintf(
				'<input type="radio" id="lc-rating-%1$d" name="rating" value="%1$d"%2$s><label for="lc-rating-%1$d" title="%1$d"><span class="lc-visually-hidden">%1$d</span></label>',
				$i,
				$required && 5 === $i ? ' required' : ''
			);
		}
		return sprintf( '<fieldset class="lc-rev__rate"><legend>%1$s%2$s</legend><div class="lc-rev__rate-stars">%3$s</div></fieldset>', esc_html( $texts['rating_label'] ), $required ? '&nbsp;<span class="required">*</span>' : '', $options );
	}
}
