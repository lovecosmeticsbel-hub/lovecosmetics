<?php
/**
 * Fills empty alternative texts of all product photos (Seo\Image_Alt): main photo = product name,
 * gallery = «name — фото N». Texts typed by hand are kept; a second run changes nothing.
 * Saves the previous state first: wp-content/uploads/lc-seo-backup/image-alt-<time>.json.
 *   wp eval-file tools/seo/image-alt.php
 */

use LoveCosmetics\Widgets\Seo\Image_Alt;

defined( 'ABSPATH' ) || exit;

$products = wc_get_products( array( 'status' => array( 'publish', 'private', 'draft' ), 'limit' => -1 ) );
$before   = array();
foreach ( $products as $product ) {
	foreach ( array_keys( Image_Alt::texts( $product ) ) as $id ) {
		$before[ $id ] = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
	}
}
$dir = wp_upload_dir()['basedir'] . '/lc-seo-backup';
wp_mkdir_p( $dir );
file_put_contents( "$dir/.htaccess", "Require all denied\n" );
file_put_contents( $dir . '/image-alt-' . gmdate( 'Ymd-His' ) . '.json', wp_json_encode( $before, JSON_UNESCAPED_UNICODE ) );

$written = 0;
foreach ( $products as $product ) {
	$written += Image_Alt::fill( $product );
}
WP_CLI::success( sprintf( 'ALT: товаров %d, фото %d, заполнено пустых %d.', count( $products ), count( $before ), $written ) );
