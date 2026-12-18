<?php
/**
 * Markup of the desktop catalog dropdown (the «Каталог» button of the header): brands, then main
 * categories with icons on the left; on the right the brands with a search field and an A–Z index, or
 * the subcategories of the active category in columns. Brands and categories are WooCommerce terms, the
 * header may add its own items (gift certificates); assets/js/mega-menu.js opens it, switches the panes
 * on hover and filters the brands.
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Mega_Menu {

	/** Product image used as a category icon, kept between requests: the header is on every page. */
	private const ICON_CACHE = 'lcw_mega_icon_';

	/**
	 * @param string     $id     Id prefix (unique on the page).
	 * @param array      $nodes  Category_Tree::nodes(); a node with `icon` (Icons name) shows it instead of a picture.
	 * @param \WP_Term[] $brands Brands in display order; empty — no brands item.
	 * @param array      $texts  {label, see_all, brands, brands_url, search, empty, az}
	 */
	public static function html( string $id, array $nodes, array $brands, array $texts ): string {
		if ( ! $nodes && ! $brands ) {
			return '';
		}
		$side  = '';
		$panes = '';
		if ( $brands ) {
			$pane   = $id . '-mpb';
			$side  .= self::side_item( $pane, $texts['brands_url'], $texts['brands'], '<span class="lc-mega__icon lc-mega__icon--az" aria-hidden="true">A–Z</span>', true );
			$panes .= self::brands_pane( $pane, $brands, $texts, true );
		}
		foreach ( $nodes as $i => $node ) {
			$pane   = $id . '-mp' . $node['id'];
			$active = ! $brands && 0 === $i;
			$icon   = isset( $node['icon'] ) ? '<span class="lc-mega__icon" aria-hidden="true">' . Icons::svg( $node['icon'] ) . '</span>' : self::icon( (int) $node['id'], $node['name'] );
			$side  .= self::side_item( $pane, $node['url'], $node['name'], $icon, $active );
			$panes .= self::category_pane( $pane, $node, $texts, $active );
		}
		return sprintf(
			'<div class="lc-mega" id="%1$s-mega" hidden data-lc-mega><div class="lc-mega__scrim" data-lc-mega-close></div><div class="lc-mega__panel" role="region" aria-label="%2$s"><div class="lc-hdr__in lc-mega__in"><ul class="lc-mega__side">%3$s</ul><div class="lc-mega__body">%4$s</div></div></div></div>',
			esc_attr( $id ),
			esc_attr( $texts['label'] ),
			$side,
			$panes
		);
	}

	/** Left column row: a link to the category (or brands page) that also shows its pane on hover. */
	private static function side_item( string $pane, string $url, string $name, string $icon, bool $active ): string {
		$tag  = '' !== $url ? 'a' : 'button';
		$href = '' !== $url ? ' href="' . esc_url( $url ) . '"' : ' type="button"';
		return sprintf(
			'<li><%1$s class="lc-mega__top%2$s"%3$s data-lc-mega-pane="%4$s"%5$s>%6$s<span class="lc-mega__name">%7$s</span>%8$s</%1$s></li>',
			$tag,
			$active ? ' is-active' : '',
			$href,
			esc_attr( $pane ),
			$active ? ' aria-current="true"' : '',
			$icon,
			esc_html( $name ),
			Icons::svg( 'arrow', 'lc-ico lc-mega__arrow' )
		);
	}

	/** Subcategories in columns: each child is a heading link with its own children under it. */
	private static function category_pane( string $pane, array $node, array $texts, bool $active ): string {
		$groups = '';
		foreach ( $node['children'] as $child ) {
			$items = '';
			foreach ( $child['children'] as $leaf ) {
				$items .= sprintf( '<li><a href="%1$s">%2$s</a></li>', esc_url( $leaf['url'] ), esc_html( $leaf['name'] ) );
			}
			$groups .= sprintf(
				'<div class="lc-mega__group"><a class="lc-mega__head" href="%1$s">%2$s</a>%3$s</div>',
				esc_url( $child['url'] ),
				esc_html( $child['name'] ),
				'' !== $items ? '<ul>' . $items . '</ul>' : ''
			);
		}
		return sprintf(
			'<section class="lc-mega__pane" id="%1$s"%2$s>%3$s%4$s</section>',
			esc_attr( $pane ),
			$active ? '' : ' hidden',
			self::pane_head( $node['name'], $node['url'], $texts['see_all'] ),
			'' !== $groups ? '<div class="lc-mega__cols">' . $groups . '</div>' : ''
		);
	}

	/** @param \WP_Term[] $brands */
	private static function brands_pane( string $pane, array $brands, array $texts, bool $active ): string {
		$by_letter = array();
		foreach ( $brands as $brand ) {
			$letter                 = mb_strtoupper( mb_substr( trim( $brand->name ), 0, 1 ) );
			$by_letter[ $letter ][] = $brand;
		}
		uksort( $by_letter, 'strnatcasecmp' );
		$az     = '';
		$groups = '';
		foreach ( $by_letter as $letter => $list ) {
			$anchor = $pane . '-' . md5( (string) $letter );
			$az    .= sprintf( '<button type="button" data-lc-mega-letter="%1$s">%2$s</button>', esc_attr( $anchor ), esc_html( (string) $letter ) );
			$items  = '';
			foreach ( $list as $brand ) {
				$link   = get_term_link( $brand );
				$items .= sprintf( '<li><a href="%1$s" data-lc-mega-brand="%2$s">%3$s</a></li>', esc_url( is_wp_error( $link ) ? '' : $link ), esc_attr( mb_strtolower( $brand->name ) ), esc_html( $brand->name ) );
			}
			$groups .= sprintf( '<div class="lc-mega__letter" id="%1$s" data-lc-mega-group><span class="lc-mega__char" aria-hidden="true">%2$s</span><ul>%3$s</ul></div>', esc_attr( $anchor ), esc_html( (string) $letter ), $items );
		}
		$all = self::pane_head( $texts['brands'], $texts['brands_url'], $texts['see_all'] );
		return sprintf(
			'<section class="lc-mega__pane lc-mega__pane--brands" id="%1$s"%2$s>%3$s<div class="lc-mega__tools"><label class="lc-mega__search">%4$s<span class="lc-visually-hidden">%5$s</span><input type="search" placeholder="%5$s" autocomplete="off" data-lc-mega-search></label><nav class="lc-mega__az" aria-label="%6$s">%7$s</nav></div><div class="lc-mega__brands">%8$s</div><p class="lc-mega__none" hidden data-lc-mega-none>%9$s</p></section>',
			esc_attr( $pane ),
			$active ? '' : ' hidden',
			$all,
			Icons::svg( 'search' ),
			esc_attr( $texts['search'] ),
			esc_attr( $texts['az'] ),
			$az,
			$groups,
			esc_html( $texts['empty'] )
		);
	}

	/** Pane title (a link when there is a page) and «Смотреть все →» next to it. */
	private static function pane_head( string $name, string $url, string $see_all ): string {
		if ( '' === $url ) {
			return '<div class="lc-mega__title"><span class="lc-mega__cat">' . esc_html( $name ) . '</span></div>';
		}
		return sprintf( '<div class="lc-mega__title"><a class="lc-mega__cat" href="%1$s">%2$s</a><a class="lc-mega__all" href="%1$s">%3$s%4$s</a></div>', esc_url( $url ), esc_html( $name ), esc_html( $see_all ), Icons::svg( 'arrow' ) );
	}

	/** The category's own picture, else the photo of its best seller, else its first letter. */
	private static function icon( int $term_id, string $name ): string {
		$image = (int) get_term_meta( $term_id, 'thumbnail_id', true );
		if ( ! $image ) {
			$image = self::product_image( $term_id );
		}
		$html = $image ? (string) wp_get_attachment_image( $image, 'thumbnail', false, array( 'class' => 'lc-mega__img', 'alt' => '', 'loading' => 'lazy' ) ) : '';
		return '' !== $html
			? '<span class="lc-mega__icon" aria-hidden="true">' . $html . '</span>'
			: '<span class="lc-mega__icon" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $name, 0, 1 ) ) ) . '</span>';
	}

	private static function product_image( int $term_id ): int {
		$cached = get_transient( self::ICON_CACHE . $term_id );
		if ( false !== $cached ) {
			return (int) $cached;
		}
		$term = get_term( $term_id, 'product_cat' );
		$id   = $term instanceof \WP_Term && function_exists( 'wc_get_products' ) ? Term_Query::product_image_id( $term ) : 0;
		set_transient( self::ICON_CACHE . $term_id, (string) $id, 12 * HOUR_IN_SECONDS );
		return $id;
	}
}
