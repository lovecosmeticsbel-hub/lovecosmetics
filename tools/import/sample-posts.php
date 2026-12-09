<?php
/**
 * Local test only: four journal posts from the design prototype (tagged _lc_sample_post), featured
 * images from the design media (run design-media.php first). Idempotent.
 * Run: tools/wp.sh eval-file /tools/import/sample-posts.php --user=admin
 */

$posts = array(
	array( 'routine', 'Утренний ритуал за 5 минут: что действительно нужно коже', 'Ритуалы', 'l-routine', 'Разбираем базовый корейский уход без 10 шагов: очищение, тонер, сыворотка, крем и SPF.', 9 ),
	array( 'pdrn', 'PDRN: почему все говорят о «лососёвой» сыворотке', 'Ингредиенты', 'l-texture', 'Что такое полинуклеотиды, кому они подходят и как сочетать их с ниацинамидом.', 16 ),
	array( 'sheet-masks', 'Тканевые маски: как часто и зачем', 'Уход', 'l-sheetmask', 'Сколько держать маску, что делать с остатками эссенции и почему не стоит спать в ней.', 23 ),
	array( 'spf-winter', 'SPF зимой: нужен ли он в декабре', 'Защита', 'l-spf', 'UVA-лучи никуда не уходят. Объясняем, какой фильтр выбрать для зимы и города.', 30 ),
);
$made = 0;
foreach ( $posts as [ $key, $title, $cat, $media, $lead, $days ] ) {
	if ( get_posts( array( 'post_type' => 'post', 'meta_key' => '_lc_sample_post', 'meta_value' => $key, 'fields' => 'ids', 'post_status' => 'any' ) ) ) {
		continue;
	}
	$cat_id  = (int) ( term_exists( $cat, 'category' )['term_id'] ?? wp_insert_term( $cat, 'category' )['term_id'] );
	$content = '<p>' . $lead . '</p>' . str_repeat( '<p>' . $lead . ' Подробности — в полной версии статьи.</p>', 12 );
	$id      = wp_insert_post(
		array(
			'post_title'    => $title,
			'post_excerpt'  => $lead,
			'post_content'  => $content,
			'post_status'   => 'publish',
			'post_category' => array( $cat_id ),
			'post_date'     => gmdate( 'Y-m-d H:i:s', strtotime( "-$days days" ) ),
		)
	);
	update_post_meta( $id, '_lc_sample_post', $key );
	$thumb = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_lc_media_key', 'meta_value' => $media, 'fields' => 'ids' ) );
	if ( $thumb ) {
		set_post_thumbnail( $id, $thumb[0] );
	}
	++$made;
}
WP_CLI::success( "Sample posts: $made created." );
