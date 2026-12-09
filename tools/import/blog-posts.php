<?php
/**
 * Journal articles from tools/data/blog-posts.json: creates them or fills in the ones created by
 * sample-posts.php (same key). Sets the Latin slug, text, lead, category, cover (design media,
 * run design-media.php first) and «Средства из статьи» (products by slug).
 * A post whose text was edited by hand keeps it; LCW_FORCE=1 overwrites. Idempotent.
 * Run: tools/wp.sh eval-file /tools/import/blog-posts.php --user=admin
 */

use LoveCosmetics\Widgets\Blog\Article_Meta;

defined( 'ABSPATH' ) || exit;

$lc_force = (bool) getenv( 'LCW_FORCE' );
$lc_rows  = json_decode( (string) file_get_contents( __DIR__ . '/../data/blog-posts.json' ), true );
if ( ! is_array( $lc_rows ) ) {
	WP_CLI::error( 'tools/data/blog-posts.json is not valid JSON.' );
}

/** Posts of this importer (or of sample-posts.php) by key. */
$lc_find = static function ( string $key ): int {
	foreach ( array( '_lc_blog_key', '_lc_sample_post' ) as $meta ) {
		$ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'meta_key' => $meta, 'meta_value' => $key, 'fields' => 'ids', 'numberposts' => 1 ) );
		if ( $ids ) {
			return (int) $ids[0];
		}
	}
	return 0;
};

/** The placeholder text of sample-posts.php may always be replaced. */
$lc_is_placeholder = static fn( string $content ): bool => '' === trim( $content ) || str_contains( $content, 'Подробности — в полной версии статьи.' );

$lc_made    = 0;
$lc_updated = 0;
foreach ( $lc_rows as $row ) {
	$id     = $lc_find( $row['key'] );
	$cat_id = (int) ( term_exists( $row['category'], 'category' )['term_id'] ?? wp_insert_term( $row['category'], 'category' )['term_id'] );
	$data   = array(
		'post_title'    => $row['title'],
		'post_name'     => $row['slug'],
		'post_excerpt'  => $row['excerpt'],
		'post_status'   => 'publish',
		'post_category' => array( $cat_id ),
	);
	if ( ! $id ) {
		$data['post_content'] = $row['content'];
		$data['post_date']    = gmdate( 'Y-m-d H:i:s', strtotime( '-' . (int) $row['days'] . ' days' ) );
		$id                   = wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( $row['key'] . ': ' . $id->get_error_message() );
			continue;
		}
		++$lc_made;
	} else {
		if ( $lc_force || $lc_is_placeholder( (string) get_post_field( 'post_content', $id ) ) ) {
			$data['post_content'] = $row['content'];
		}
		$data['ID'] = $id;
		wp_update_post( wp_slash( $data ) );
		++$lc_updated;
	}
	update_post_meta( $id, '_lc_blog_key', $row['key'] );

	$thumb = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_lc_media_key', 'meta_value' => $row['media'], 'fields' => 'ids', 'numberposts' => 1 ) );
	if ( $thumb && ( $lc_force || ! has_post_thumbnail( $id ) ) ) {
		set_post_thumbnail( $id, $thumb[0] );
	}

	if ( $lc_force || ! Article_Meta::products( $id ) ) {
		$products = array();
		foreach ( $row['products'] as $slug ) {
			$found = get_posts( array( 'post_type' => 'product', 'name' => $slug, 'post_status' => 'publish', 'fields' => 'ids', 'numberposts' => 1 ) );
			$found ? $products[] = (int) $found[0] : WP_CLI::warning( "{$row['key']}: product «{$slug}» not found." );
		}
		Article_Meta::save( $id, Article_Meta::byline( $id ), $products );
	}
}
/** Category descriptions (the lead under the category title); filled only when empty. */
$lc_cat_leads = array(
	'Ритуалы'     => 'Простые схемы ухода на каждый день: утро, вечер и выходные.',
	'Ингредиенты' => 'Разбираем компоненты корейской косметики: что они делают и кому подходят.',
	'Уход'        => 'Маски, патчи и другие средства — как пользоваться ими с толком.',
	'Защита'      => 'Солнцезащитные кремы и SPF круглый год: как выбрать и наносить.',
	'Тело'        => 'Уход за кожей тела: очищение, увлажнение и аромат.',
);
foreach ( $lc_cat_leads as $name => $lead ) {
	$term = get_term_by( 'name', $name, 'category' );
	if ( $term && ( $lc_force || '' === trim( $term->description ) ) ) {
		wp_update_term( $term->term_id, 'category', array( 'description' => $lead ) );
	}
}

WP_CLI::success( "Blog posts: {$lc_made} created, {$lc_updated} updated." );
