<?php
/**
 * Category thumbnails from the design media (tools/data/design-img/c-cat-*.webp, cut-out photos of
 * the shop's own products). Sets only categories without a thumbnail, so one chosen in the admin
 * stays. Run design-media.php first. Idempotent.
 *   tools/wp.sh eval-file /tools/import/category-images.php
 */

defined( 'ABSPATH' ) || exit;

/** Category slug => design media key. */
const LCI_CATEGORY_IMAGES = array(
	'ochishhenie'         => 'c-cat-ochishhenie',
	'tonery-i-essenczii'  => 'c-cat-tonery',
	'tonizirovanie'       => 'c-cat-tonery',
	'uvlazhnenie'         => 'c-cat-kremy',
	'syvorotki-i-ampuly'  => 'c-cat-syvorotki',
	'krema-dlya-licza'    => 'c-cat-kremy',
	'maski'               => 'c-cat-maski',
	'zashhita-ot-solncza' => 'c-cat-spf',
	'volosy'              => 'c-cat-volosy',
	'makiyazh'            => 'c-cat-makiyazh',
	'uhod-za-liczom'      => 'c-cat-syvorotki',
);

function lci_media_id( string $key ): int {
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids', 'meta_key' => '_lc_media_key', 'meta_value' => $key, 'posts_per_page' => 1 ) );
	return $ids ? (int) $ids[0] : 0;
}

$lci_done = 0;
foreach ( LCI_CATEGORY_IMAGES as $slug => $key ) {
	$term  = get_term_by( 'slug', $slug, 'product_cat' );
	$media = lci_media_id( $key );
	if ( ! $term || ! $media ) {
		WP_CLI::warning( "{$slug}: " . ( $term ? "нет картинки {$key}" : 'нет категории' ) );
		continue;
	}
	if ( ! (int) get_term_meta( $term->term_id, 'thumbnail_id', true ) ) {
		update_term_meta( $term->term_id, 'thumbnail_id', $media );
		++$lci_done;
	}
}
WP_CLI::success( "Картинки категорий: {$lci_done}" );
