<?php
/**
 * Local test only: uploads the design prototype images (tools/data/design-img/*.webp) to the media
 * library, tagged with _lc_media_key = file name without extension, so specs can use "@media:key".
 * Idempotent. Run: tools/wp.sh eval-file /tools/import/design-media.php
 */

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$dir   = '/tools/data/design-img';
$added = 0;
foreach ( glob( $dir . '/*.webp' ) as $file ) {
	$key    = pathinfo( $file, PATHINFO_FILENAME );
	$exists = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids', 'meta_key' => '_lc_media_key', 'meta_value' => $key, 'posts_per_page' => 1 ) );
	if ( $exists ) {
		continue;
	}
	$tmp = wp_tempnam( basename( $file ) );
	copy( $file, $tmp );
	$id = media_handle_sideload( array( 'name' => basename( $file ), 'tmp_name' => $tmp ), 0, $key );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( "$key: " . $id->get_error_message() );
		continue;
	}
	update_post_meta( $id, '_lc_media_key', $key );
	++$added;
}
WP_CLI::success( "Design media: $added added." );
