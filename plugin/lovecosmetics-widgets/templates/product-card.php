<?php
/**
 * Product card markup.
 *
 * Override: copy to <theme>/lovecosmetics-widgets/product-card.php.
 *
 * @var array  $card    View model from Card_Data::from_product().
 * @var array  $show    Feature toggles.
 * @var array  $labels  Texts.
 * @var array  $extras  Integration HTML (wishlist, quick view) and card attributes (attrs) — already escaped by the integration.
 * @var string $tag     Heading tag for the product name.
 */

use LoveCosmetics\Widgets\Components\Icons;

defined( 'ABSPATH' ) || exit;

$lc_badges = array();
if ( $show['badges'] ) {
	// With variation chips the sale badge follows the chosen variation (card.js), so it is kept hidden when that one has no discount.
	if ( $show['discount'] && ( $card['discount'] > 0 || $card['chips'] ) ) {
		$lc_badges[] = array( 'sale', $card['discount'] > 0 ? '−' . $card['discount'] . '%' : '', 'data-lc-sale-badge' );
	}
	if ( $card['is_new'] && '' !== $labels['new'] ) {
		$lc_badges[] = array( 'new', $labels['new'] );
	}
	if ( $card['is_featured'] && '' !== $labels['featured'] ) {
		$lc_badges[] = array( 'featured', $labels['featured'] );
	}
	if ( ! $card['in_stock'] ) {
		$lc_badges[] = array( 'oos', $labels['oos'] );
	}
}
$lc_price   = $card['price'];
$lc_classes = 'lc-card' . ( $card['in_stock'] ? '' : ' lc-card--oos' ) . ( $show['hover_image'] && $card['image_hover'] ? ' lc-card--has-hover' : '' );
?>
<article class="<?php echo esc_attr( $lc_classes ); ?>" data-lc-card data-product-id="<?php echo esc_attr( $card['id'] ); ?>"<?php echo $extras['attrs'] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the integration. ?>>
	<?php if ( $show['image'] ) : ?>
		<div class="lc-card__media">
			<?php
			echo $card['image']; // phpcs:ignore WordPress.Security.EscapeOutput -- core attachment markup.
			if ( $show['hover_image'] ) {
				echo $card['image_hover']; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
			<?php if ( $lc_badges ) : ?>
				<div class="lc-card__badges">
					<?php foreach ( $lc_badges as $lc_badge ) : ?>
						<?php [ $lc_type, $lc_text ] = $lc_badge; ?>
						<span class="lc-tag lc-tag--<?php echo esc_attr( $lc_type ); ?>"<?php echo isset( $lc_badge[2] ) ? ' ' . esc_attr( $lc_badge[2] ) : ''; ?><?php echo '' === $lc_text ? ' hidden' : ''; ?>><?php echo esc_html( $lc_text ); ?></span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php echo $extras['quick_view']; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	<?php endif; ?>

	<?php echo $extras['wishlist']; // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="lc-card__info">
		<?php if ( ( $show['category'] && $card['category'] ) || ( $show['brand'] && $card['brand'] ) ) : ?>
			<p class="lc-card__tax">
				<?php if ( $show['category'] && $card['category'] ) : ?>
					<a class="lc-card__cat" href="<?php echo esc_url( $card['category']['url'] ); ?>"><?php echo esc_html( $card['category']['name'] ); ?></a>
				<?php endif; ?>
				<?php if ( $show['category'] && $card['category'] && $show['brand'] && $card['brand'] ) : ?>
					<span aria-hidden="true">·</span>
				<?php endif; ?>
				<?php if ( $show['brand'] && $card['brand'] ) : ?>
					<a class="lc-card__brand" href="<?php echo esc_url( $card['brand']['url'] ); ?>"><?php echo esc_html( $card['brand']['name'] ); ?></a>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<?php if ( $show['title'] ) : ?>
			<<?php echo tag_escape( $tag ); ?> class="lc-card__title">
				<a class="lc-card__link" href="<?php echo esc_url( $card['url'] ); ?>"><?php echo esc_html( $card['name'] ); ?></a>
			</<?php echo tag_escape( $tag ); ?>>
		<?php else : ?>
			<a class="lc-card__link" href="<?php echo esc_url( $card['url'] ); ?>"><span class="lc-visually-hidden"><?php echo esc_html( $card['name'] ); ?></span></a>
		<?php endif; ?>

		<?php if ( $show['subtitle'] && '' !== $card['subtitle'] ) : ?>
			<p class="lc-card__subtitle"><?php echo esc_html( $card['subtitle'] ); ?></p>
		<?php endif; ?>

		<?php if ( $show['rating'] && $card['rating'] > 0 ) : ?>
			<p class="lc-card__rating">
				<?php echo Icons::svg( 'star', 'lc-card__star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<b><?php echo esc_html( number_format_i18n( $card['rating'], 1 ) ); ?></b>
				<span class="lc-visually-hidden"><?php esc_html_e( 'из 5,', 'lovecosmetics-widgets' ); ?></span>
				<span class="lc-card__reviews">
					<?php
					/* translators: %s: number of reviews */
					echo esc_html( sprintf( _n( '(%s отзыв)', '(%s отзывов)', $card['review_count'], 'lovecosmetics-widgets' ), number_format_i18n( $card['review_count'] ) ) );
					?>
				</span>
			</p>
		<?php endif; ?>

		<?php if ( $show['stock'] && $card['stock_text'] ) : ?>
			<p class="lc-card__stock"><?php echo esc_html( $card['stock_text'] ); ?></p>
		<?php endif; ?>

		<?php if ( $show['chips'] && $card['chips'] ) : ?>
			<div class="lc-card__chips" role="group" aria-label="<?php esc_attr_e( 'Вариант', 'lovecosmetics-widgets' ); ?>">
				<?php foreach ( $card['chips'] as $lc_chip ) : ?>
					<button type="button"
						aria-pressed="<?php echo $lc_chip['selected'] ? 'true' : 'false'; ?>"
						data-variation-id="<?php echo esc_attr( $lc_chip['variation_id'] ); ?>"
						data-price="<?php echo esc_attr( wp_json_encode( array_map( 'LoveCosmetics\\Widgets\\Components\\Card_Data::plain', $lc_chip['price'] ) ) ); ?>"
						data-discount="<?php echo esc_attr( (string) $lc_chip['discount'] ); ?>"
						<?php disabled( ! $lc_chip['available'] ); ?>><?php echo esc_html( $lc_chip['label'] ); ?></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="lc-card__foot">
			<?php if ( $show['price'] && '' !== $lc_price['current'] ) : ?>
				<div class="lc-card__prices">
					<p class="lc-card__price<?php echo $lc_price['regular'] ? ' lc-card__price--sale' : ''; ?>" data-lc-price>
						<?php if ( $lc_price['from'] ) : ?>
							<small><?php echo esc_html( $labels['from'] ); ?></small>
						<?php endif; ?>
						<?php if ( $lc_price['regular'] ) : ?>
							<span class="lc-visually-hidden"><?php esc_html_e( 'Цена по акции:', 'lovecosmetics-widgets' ); ?></span>
						<?php endif; ?>
						<span data-lc-current><?php echo wp_kses_post( $lc_price['current'] ); ?></span>
						<?php if ( $show['regular_price'] ) : ?>
							<s data-lc-regular<?php echo $lc_price['regular'] ? '' : ' hidden'; ?>><span class="lc-visually-hidden"><?php esc_html_e( 'Старая цена:', 'lovecosmetics-widgets' ); ?></span><span data-lc-regular-amount><?php echo wp_kses_post( $lc_price['regular'] ); ?></span></s>
						<?php endif; ?>
					</p>
					<?php if ( $show['save'] ) : ?>
						<p class="lc-card__save" data-lc-save<?php echo $lc_price['save'] ? '' : ' hidden'; ?>>
							<?php esc_html_e( 'Выгода', 'lovecosmetics-widgets' ); ?> <span><?php echo wp_kses_post( $lc_price['save'] ); ?></span>
						</p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $show['add_to_cart'] ) : ?>
				<?php if ( 'add' === $card['cart']['mode'] ) : ?>
					<a class="lc-card__add add_to_cart_button ajax_add_to_cart"
						href="<?php echo esc_url( $card['cart']['url'] ); ?>"
						rel="nofollow"
						role="button"
						data-product_id="<?php echo esc_attr( $card['cart']['product_id'] ); ?>"
						data-quantity="1"
						aria-label="<?php echo esc_attr( sprintf( /* translators: %s product name */ __( 'Добавить «%s» в корзину', 'lovecosmetics-widgets' ), $card['name'] ) ); ?>">
						<?php echo Icons::svg( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<span class="lc-card__ok" aria-hidden="true"><?php echo Icons::svg( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					</a>
				<?php elseif ( 'choose' === $card['cart']['mode'] ) : ?>
					<a class="lc-card__add" href="<?php echo esc_url( $card['cart']['url'] ); ?>"
						aria-label="<?php echo esc_attr( sprintf( /* translators: %s product name */ __( 'Выбрать вариант «%s»', 'lovecosmetics-widgets' ), $card['name'] ) ); ?>">
						<?php echo Icons::svg( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
				<?php else : ?>
					<a class="lc-card__add lc-card__add--notify" href="<?php echo esc_url( $card['cart']['url'] ); ?>"
						aria-label="<?php echo esc_attr( sprintf( /* translators: %s product name */ __( '«%s» нет в наличии — подробнее', 'lovecosmetics-widgets' ), $card['name'] ) ); ?>">
						<?php echo Icons::svg( 'bell' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</article>
