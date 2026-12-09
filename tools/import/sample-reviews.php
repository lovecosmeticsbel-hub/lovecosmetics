<?php
/**
 * LOCAL TEST DATA ONLY. Adds approved reviews with ratings to the products that got sample
 * variations (and to any product ids passed), so the reviews block has something to show.
 * Every review is marked with the comment meta _lc_sample and can be removed:
 *   tools/wp.sh eval-file /tools/import/sample-reviews.php [ids…] --user=admin
 *   tools/wp.sh eval-file /tools/import/sample-reviews.php revert --user=admin
 */

defined( 'ABSPATH' ) || exit;

if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) && ! str_contains( home_url(), 'localhost' ) ) {
	WP_CLI::error( 'Только для локальной копии.' );
}

const LC_REVIEW_MARK = '_lc_sample';
/** [author, rating, text] */
const LC_REVIEWS = array(
	array( 'Анна', 5, 'Пользуюсь вторую неделю: кожа заметно ровнее и не стягивает после умывания. Текстура лёгкая, впитывается быстро.' ),
	array( 'Марина', 5, 'Беру уже второй раз. Отлично ложится под SPF и макияж, не скатывается.' ),
	array( 'Ольга', 4, 'Хорошее средство, но запах на любителя. Эффект увлажнения держится весь день.' ),
	array( 'Екатерина', 5, 'Чувствительная кожа — никаких покраснений. Доставили на следующий день, упаковано аккуратно.' ),
	array( 'Татьяна', 3, 'Мне не хватило питания зимой, летом думаю будет идеально.' ),
);

$args   = (array) ( $args ?? array() );
$revert = in_array( 'revert', $args, true );
$revert ? lc_reviews_revert() : lc_reviews_apply( array_filter( array_map( 'absint', $args ) ) );

function lc_reviews_apply( array $ids ): void {
	if ( ! $ids ) {
		$ids = get_posts( array( 'post_type' => 'product', 'meta_key' => '_lc_sample_orig', 'fields' => 'ids', 'posts_per_page' => -1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$ids = array_filter( $ids, static fn( $id ) => wc_get_product( $id ) instanceof WC_Product_Variable );
	}
	foreach ( $ids as $n => $product_id ) {
		$set = array_slice( LC_REVIEWS, 0, 3 + $n % 3 );
		foreach ( $set as $i => [ $author, $rating, $text ] ) {
			$id = wp_insert_comment(
				array(
					'comment_post_ID'  => $product_id,
					'comment_author'   => $author,
					'comment_content'  => $text,
					'comment_type'     => 'review',
					'comment_approved' => 1,
					'comment_date'     => gmdate( 'Y-m-d H:i:s', strtotime( '-' . ( 3 + $i * 9 ) . ' days' ) ),
				)
			);
			update_comment_meta( $id, 'rating', $rating );
			update_comment_meta( $id, 'verified', $i % 2 ? 0 : 1 );
			update_comment_meta( $id, LC_REVIEW_MARK, 1 );
		}
		WC_Comments::clear_transients( $product_id );
		WP_CLI::log( count( $set ) . ' отзывов: ' . get_the_title( $product_id ) );
	}
	WP_CLI::success( 'Готово.' );
}

function lc_reviews_revert(): void {
	$comments = get_comments( array( 'meta_key' => LC_REVIEW_MARK, 'type' => 'review', 'status' => 'all' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$products = array();
	foreach ( $comments as $comment ) {
		$products[] = (int) $comment->comment_post_ID;
		wp_delete_comment( $comment->comment_ID, true );
	}
	foreach ( array_unique( $products ) as $product_id ) {
		WC_Comments::clear_transients( $product_id );
	}
	WP_CLI::success( count( $comments ) . ' тестовых отзывов удалено.' );
}
