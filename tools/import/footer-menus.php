<?php
/**
 * Footer link menus (one per footer column), pointing to the built pages by slug.
 * Idempotent: an existing menu is emptied and filled again. Missing pages are skipped with a warning.
 *   tools/wp.sh eval-file /tools/import/footer-menus.php
 */

defined( 'ABSPATH' ) || exit;

$lc_menus = array(
	'lc-footer-shop'  => array(
		'name'  => 'LC Футер: Магазин',
		'items' => array( 'Каталог' => 'lc-catalog-draft', 'Бренды' => 'lc-brands-draft', 'Акции' => 'lc-sale-draft', 'Избранное' => 'lc-wishlist-draft' ),
	),
	'lc-footer-help'  => array(
		'name'  => 'LC Футер: Покупателям',
		'items' => array( 'Оплата и доставка' => 'lc-delivery-draft', 'FAQ' => 'lc-faq-draft', 'Декларации' => 'lc-certificates-draft', 'Подарочные сертификаты' => 'lc-gift-cards-draft', 'Личный кабинет' => 'my-account' ),
	),
	'lc-footer-about' => array(
		'name'  => 'LC Футер: LoveCosmetics',
		'items' => array( 'О нас' => 'lc-about-draft', 'Блог' => 'blog', 'Контакты' => 'contacts' ),
	),
);

foreach ( $lc_menus as $slug => $menu ) {
	$term = get_term_by( 'slug', $slug, 'nav_menu' );
	$id   = $term ? (int) $term->term_id : (int) wp_create_nav_menu( $menu['name'] );
	if ( ! $term ) {
		wp_update_term( $id, 'nav_menu', array( 'slug' => $slug ) );
	}
	foreach ( (array) wp_get_nav_menu_items( $id ) as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach ( $menu['items'] as $title => $page_slug ) {
		$page = get_page_by_path( $page_slug );
		if ( ! $page ) {
			WP_CLI::warning( "{$slug}: page {$page_slug} not found, skipped" );
			continue;
		}
		wp_update_nav_menu_item(
			$id,
			0,
			array(
				'menu-item-title'     => $title,
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $page->ID,
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
			)
		);
	}
	WP_CLI::log( "{$slug}: " . count( (array) wp_get_nav_menu_items( $id ) ) . ' items' );
}
