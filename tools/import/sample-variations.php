<?php
/**
 * LOCAL TEST DATA ONLY. Makes the catalog show variations and discounts:
 *  - 6 recent face-care products become variable by volume (pa_obem: 30 / 50 / 100 ml),
 *    each volume with its own price, some volumes on sale;
 *  - 8 other face-care products get a sale price (20–30% off).
 * Originals are kept in _lc_sample_orig, so the change can be undone:
 *   tools/wp.sh eval-file /tools/import/sample-variations.php --user=admin
 *   tools/wp.sh eval-file /tools/import/sample-variations.php revert --user=admin
 */

defined( 'ABSPATH' ) || exit;

if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) && ! str_contains( home_url(), 'localhost' ) ) {
	WP_CLI::error( 'Только для локальной копии.' );
}

const LC_ORIG      = '_lc_sample_orig';
const LC_ATTRIBUTE = 'pa_obem';
/** Volume slug => price multiplier and sale percent (0 = no sale). */
const LC_VOLUMES = array(
	'30'  => array( 1.0, 0 ),
	'50'  => array( 1.45, 15 ),
	'100' => array( 2.3, 0 ),
);

$revert = in_array( 'revert', (array) ( $args ?? array() ), true );
$revert ? lc_revert() : lc_apply();

function lc_apply(): void {
	if ( get_posts( array( 'post_type' => 'product', 'meta_key' => LC_ORIG, 'fields' => 'ids', 'posts_per_page' => 1 ) ) ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		WP_CLI::error( 'Тестовые данные уже применены. Сначала: … sample-variations.php revert' );
	}
	$candidates = lc_candidates();
	$variable   = array_slice( $candidates, 0, 6 );
	$sale       = array_slice( $candidates, 6, 8 );

	foreach ( $variable as $i => $product ) {
		lc_make_variable( $product, 1 === $i % 2 );
		WP_CLI::log( 'Вариативный: ' . $product->get_name() );
	}
	foreach ( $sale as $i => $product ) {
		lc_remember( $product );
		$off = array( 20, 25, 30 )[ $i % 3 ];
		$product->set_sale_price( (string) round( (float) $product->get_regular_price() * ( 100 - $off ) / 100 ) );
		$product->save();
		WP_CLI::log( "Скидка {$off}%: " . $product->get_name() );
	}
	WP_CLI::success( count( $variable ) . ' вариативных, ' . count( $sale ) . ' со скидкой.' );
}

/** Recent in-stock face-care products with a price, not on sale, not sold by weight or count. */
function lc_candidates(): array {
	$products = wc_get_products(
		array(
			'type'         => 'simple',
			'status'       => 'publish',
			'stock_status' => 'instock',
			'limit'        => 200,
			'category'     => array( 'syvorotki-i-ampuly', 'tonizirovanie', 'uvlazhnenie', 'ochishhenie', 'krema-dlya-licza', 'tonery-i-essenczii' ),
			'orderby'      => 'date',
			'order'        => 'DESC',
		)
	);
	return array_values(
		array_filter(
			$products,
			static fn( WC_Product $p ) => (float) $p->get_regular_price() > 0 && ! $p->is_on_sale() && ! preg_match( '/\d\s*(г|шт)\b/ui', $p->get_name() )
		)
	);
}

function lc_remember( WC_Product $product ): void {
	update_post_meta(
		$product->get_id(),
		LC_ORIG,
		wp_json_encode(
			array(
				'type'       => $product->get_type(),
				'regular'    => $product->get_regular_price(),
				'sale'       => $product->get_sale_price(),
				'attributes' => get_post_meta( $product->get_id(), '_product_attributes', true ),
			)
		)
	);
}

function lc_make_variable( WC_Product $simple, bool $with_sale ): void {
	lc_remember( $simple );
	$id   = $simple->get_id();
	$base = (float) $simple->get_regular_price();

	$term_ids = array();
	foreach ( array_keys( LC_VOLUMES ) as $slug ) {
		$term = get_term_by( 'slug', (string) $slug, LC_ATTRIBUTE ) ?: get_term( wp_insert_term( (string) $slug, LC_ATTRIBUTE, array( 'slug' => (string) $slug ) )['term_id'], LC_ATTRIBUTE );
		$term_ids[] = $term->term_id;
	}

	wp_set_object_terms( $id, 'variable', 'product_type' );
	$product = new WC_Product_Variable( $id );

	$attribute = new WC_Product_Attribute();
	$attribute->set_id( wc_attribute_taxonomy_id_by_name( LC_ATTRIBUTE ) );
	$attribute->set_name( LC_ATTRIBUTE );
	$attribute->set_options( $term_ids );
	$attribute->set_visible( true );
	$attribute->set_variation( true );

	$attributes                 = $product->get_attributes();
	$attributes[ LC_ATTRIBUTE ] = $attribute;
	$product->set_attributes( $attributes );
	$product->set_default_attributes( array( LC_ATTRIBUTE => (string) array_key_first( LC_VOLUMES ) ) );
	$product->set_regular_price( '' );
	$product->set_sale_price( '' );
	$product->save();

	foreach ( LC_VOLUMES as $slug => [ $factor, $off ] ) {
		$price     = round( $base * $factor );
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $id );
		$variation->set_attributes( array( LC_ATTRIBUTE => (string) $slug ) );
		$variation->set_regular_price( (string) $price );
		if ( $with_sale && $off ) {
			$variation->set_sale_price( (string) round( $price * ( 100 - $off ) / 100 ) );
		}
		$variation->set_stock_status( 'instock' );
		$variation->save();
	}
	WC_Product_Variable::sync( $id );
	wc_delete_product_transients( $id );
}

function lc_revert(): void {
	$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'meta_key' => LC_ORIG, 'fields' => 'ids', 'posts_per_page' => -1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	foreach ( $ids as $id ) {
		$orig = json_decode( (string) get_post_meta( $id, LC_ORIG, true ), true );
		if ( 'simple' === ( $orig['type'] ?? '' ) ) {
			$product = wc_get_product( $id );
			if ( $product instanceof WC_Product_Variable ) {
				foreach ( $product->get_children() as $child ) {
					wp_delete_post( $child, true );
				}
				wp_set_object_terms( $id, 'simple', 'product_type' );
				wp_set_object_terms( $id, array(), LC_ATTRIBUTE );
				update_post_meta( $id, '_product_attributes', $orig['attributes'] );
				delete_post_meta( $id, '_default_attributes' );
			}
			$product = new WC_Product_Simple( $id );
			$product->set_regular_price( (string) $orig['regular'] );
			$product->set_sale_price( (string) $orig['sale'] );
			$product->save();
			wc_delete_product_transients( $id );
		}
		delete_post_meta( $id, LC_ORIG );
		WP_CLI::log( 'Восстановлен: ' . get_the_title( $id ) );
	}
	WP_CLI::success( count( $ids ) . ' товаров восстановлено.' );
}
