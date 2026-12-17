<?php
/**
 * Store emails: item rows of the order block (WooCommerce's emails/email-order-items.php). Photo,
 * name, variation and other item data, SKU for staff, quantity × price of one piece; on the right
 * the line amount — for sale items the sale badge, the struck regular amount and the saving
 * (Order_Lines: the same rule as the cart and the product cards). WooCommerce's item filters and
 * hooks stay.
 *
 * @var WC_Order $order
 * @var array    $items
 * @var bool     $show_download_links
 * @var bool     $show_sku
 * @var bool     $show_purchase_note
 * @var bool     $show_image
 * @var array    $image_size
 * @var bool     $plain_text
 * @var bool     $sent_to_admin
 */

use LoveCosmetics\Widgets\Emails\Order_Lines;
use LoveCosmetics\Widgets\Emails\Order_Summary;

defined( 'ABSPATH' ) || exit;

foreach ( $items as $item_id => $item ) :
	/** This filter is documented in WooCommerce's templates/emails/email-order-items.php. */
	if ( ! $item instanceof WC_Order_Item_Product || ! apply_filters( 'woocommerce_order_item_visible', true, $item ) ) {
		continue;
	}
	$lc_product = $item->get_product();
	$lc_price   = Order_Lines::for_item( $order, $item );
	$lc_sku     = $show_sku && $lc_product ? (string) $lc_product->get_sku() : '';
	if ( $show_image ) {
		$lc_img_id  = $lc_product ? (int) $lc_product->get_image_id() : 0;
		$lc_img_src = $lc_img_id ? (string) wp_get_attachment_image_url( $lc_img_id, 'woocommerce_thumbnail' ) : '';
		$lc_img_src = '' !== $lc_img_src ? $lc_img_src : (string) wc_placeholder_img_src( 'woocommerce_thumbnail' );
		$lc_image   = '<img src="' . esc_url( $lc_img_src ) . '" alt="" width="64" height="64" style="width:64px;height:64px;object-fit:cover;" />';
	}
	$lc_meta    = wc_display_item_meta(
		$item,
		array(
			'before'       => '',
			'after'        => '',
			'separator'    => '<br>',
			'echo'         => false,
			'label_before' => '',
			'label_after'  => ': ',
		)
	);
	/** This filter is documented in WooCommerce's templates/emails/email-order-items.php. */
	$lc_row_class = (string) apply_filters( 'woocommerce_order_item_class', 'order_item', $item, $order );
	?>
	<tr class="lc-em-item <?php echo esc_attr( $lc_row_class ); ?>">
		<?php if ( $show_image ) : ?>
			<td class="lc-em-thumb" width="72" valign="top">
				<?php
				/** This filter is documented in WooCommerce's templates/emails/email-order-items.php. */
				echo wp_kses_post( apply_filters( 'woocommerce_order_item_thumbnail', $lc_image, $item ) );
				?>
			</td>
		<?php endif; ?>
		<td class="lc-em-item-info" valign="top">
			<p class="lc-em-name">
				<?php
				/** This filter is documented in WooCommerce's templates/emails/email-order-items.php. */
				echo wp_kses_post( apply_filters( 'woocommerce_order_item_name', $item->get_name(), $item, false ) );
				?>
			</p>
			<?php
			/** This action is documented in WooCommerce's templates/emails/email-order-items.php. */
			do_action( 'woocommerce_order_item_meta_start', $item_id, $item, $order, $plain_text );
			?>
			<?php if ( '' !== trim( wp_strip_all_tags( $lc_meta ) ) ) : ?>
				<p class="lc-em-meta"><?php echo wp_kses( $lc_meta, array( 'br' => array(), 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $lc_sku ) : ?>
				<p class="lc-em-meta"><?php esc_html_e( 'Артикул:', 'lovecosmetics-widgets' ); ?> <b><?php echo esc_html( $lc_sku ); ?></b></p>
			<?php endif; ?>
			<p class="lc-em-meta">
				<?php
				printf(
					/* translators: 1: quantity, 2: price of one piece. */
					esc_html__( '%1$s шт. × %2$s', 'lovecosmetics-widgets' ),
					'<b>' . esc_html( (string) $lc_price['qty'] ) . '</b>',
					wp_kses_post( Order_Summary::money( $order, $lc_price['unit'] ) )
				);
				$lc_refunded = (int) $order->get_qty_refunded_for_item( $item_id );
				if ( $lc_refunded ) {
					/* translators: %d: refunded quantity. */
					echo ' · ' . esc_html( sprintf( __( 'возвращено: %d', 'lovecosmetics-widgets' ), abs( $lc_refunded ) ) );
				}
				?>
			</p>
			<?php
			/** This action is documented in WooCommerce's templates/emails/email-order-items.php. */
			do_action( 'woocommerce_order_item_meta_end', $item_id, $item, $order, $plain_text );
			?>
		</td>
		<td class="lc-em-price" width="120" align="right" valign="top">
			<?php if ( $lc_price['on_sale'] ) : ?>
				<span class="lc-em-badge">−<?php echo (int) $lc_price['percent']; ?>%</span><br>
				<span class="lc-em-now lc-em-now--sale"><?php echo wp_kses_post( Order_Summary::money( $order, $lc_price['line'] ) ); ?></span><br>
				<span class="lc-em-old"><?php echo wp_kses_post( Order_Summary::money( $order, $lc_price['line_regular'] ) ); ?></span><br>
				<span class="lc-em-save"><?php esc_html_e( 'Выгода', 'lovecosmetics-widgets' ); ?> <?php echo wp_kses_post( Order_Summary::money( $order, $lc_price['save'] ) ); ?></span>
			<?php else : ?>
				<span class="lc-em-now"><?php echo wp_kses_post( Order_Summary::money( $order, $lc_price['line'] ) ); ?></span>
			<?php endif; ?>
		</td>
	</tr>
	<?php
	$lc_note = $show_purchase_note && $lc_product ? (string) $lc_product->get_purchase_note() : '';
	if ( '' !== $lc_note ) :
		?>
		<tr>
			<td colspan="<?php echo $show_image ? 3 : 2; ?>" class="lc-em-meta"><?php echo wp_kses_post( wpautop( do_shortcode( $lc_note ) ) ); ?></td>
		</tr>
		<?php
	endif;
endforeach;
