<?php
/**
 * Markup of the drill-down catalog in the mobile menu: one screen per level ("‹ Каталог", then
 * "‹ Уход за лицом" …). A category with subcategories opens its own screen, which starts with a
 * link to the whole category; one without them is a plain link. The header script switches screens.
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Catalog_Menu {

	/**
	 * @param string $id    Id prefix of the screens (unique on the page).
	 * @param array  $nodes Category_Tree::nodes().
	 * @param array  $texts {title, all, all_url, see_all, back}
	 */
	public static function html( string $id, array $nodes, array $texts ): string {
		if ( ! $nodes ) {
			return '';
		}
		$all = '' !== $texts['all_url'] ? array( 'name' => $texts['all'], 'url' => $texts['all_url'] ) : null;
		return self::screen( $id . '-cat', $texts['title'], $nodes, $all, $id, $texts );
	}

	/** The entry row of the root menu screen that opens the catalog. */
	public static function opener( string $id, string $title ): string {
		return sprintf( '<button type="button" class="lc-hdr__crow lc-hdr__crow--top" data-lc-go="%1$s-cat">%2$s%3$s</button>', esc_attr( $id ), esc_html( $title ), Icons::svg( 'arrow' ) );
	}

	/** @param array|null $first {name, url}: the link above the list ("Весь каталог", "Смотреть все"). */
	private static function screen( string $screen_id, string $title, array $nodes, ?array $first, string $id, array $texts ): string {
		$rows = $first ? sprintf( '<li><a class="lc-hdr__crow lc-hdr__crow--all" href="%1$s">%2$s</a></li>', esc_url( $first['url'] ), esc_html( $first['name'] ) ) : '';
		$subs = '';
		foreach ( $nodes as $node ) {
			if ( $node['children'] ) {
				$child = $id . '-c' . $node['id'];
				$rows .= sprintf( '<li><button type="button" class="lc-hdr__crow" data-lc-go="%1$s">%2$s%3$s</button></li>', esc_attr( $child ), esc_html( $node['name'] ), Icons::svg( 'arrow' ) );
				$subs .= self::screen( $child, $node['name'], $node['children'], array( 'name' => $texts['see_all'], 'url' => $node['url'] ), $id, $texts );
			} else {
				$rows .= sprintf( '<li><a class="lc-hdr__crow" href="%1$s">%2$s%3$s</a></li>', esc_url( $node['url'] ), esc_html( $node['name'] ), Icons::svg( 'arrow' ) );
			}
		}
		$head = sprintf( '<button type="button" class="lc-hdr__cback" data-lc-back>%2$s<span><span class="lc-visually-hidden">%1$s: </span>%3$s</span></button>', esc_html( $texts['back'] ), Icons::svg( 'arrow-l' ), esc_html( $title ) );
		return sprintf( '<div class="lc-hdr__screen" id="%1$s" hidden data-lc-screen>%2$s<ul class="lc-hdr__clist">%3$s</ul></div>', esc_attr( $screen_id ), $head, $rows ) . $subs;
	}
}
