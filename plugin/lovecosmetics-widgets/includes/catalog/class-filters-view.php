<?php
/**
 * Renders the catalog filter panel: a plain GET form, so filtering works without JavaScript;
 * the widget script only adds the mobile drawer, auto-apply and tidy comma URLs.
 */

namespace LoveCosmetics\Widgets\Catalog;

defined( 'ABSPATH' ) || exit;

final class Filters_View {

	/** More options than this, with no «Показать все» limit, scroll inside the group. */
	private const SCROLL_AFTER = 12;

	/** Group type => renderer method. */
	private const RENDERERS = array(
		'taxonomy' => 'taxonomy_group',
		'price'    => 'price_group',
		'status'   => 'status_group',
	);

	/**
	 * @param array $groups Each: type (taxonomy|price|status), taxonomy, label, open, limit.
	 * @param array $t      Texts: title, close, apply, reset, more, from, to, in_stock, on_sale.
	 * @param array $opts   form_id, action (URL), reset_url, counts (bool), sort_in_form (bool), panel_id.
	 */
	public static function render( array $groups, Catalog_Facets $facets, Catalog_Request $request, array $t, array $opts ): string {
		$body = '';
		foreach ( $groups as $group ) {
			$method = self::RENDERERS[ $group['type'] ] ?? null;
			$inner  = $method ? self::$method( $group, $facets, $request, $t, ! empty( $opts['counts'] ) ) : '';
			if ( '' !== $inner ) {
				$body .= sprintf(
					'<details class="lc-fgroup"%1$s><summary class="lc-fgroup__head">%2$s</summary><div class="lc-fgroup__body">%3$s</div></details>',
					$group['open'] || self::group_active( $group, $request ) ? ' open' : '',
					esc_html( $group['label'] ),
					$inner
				);
			}
		}

		$hidden = empty( $opts['sort_in_form'] ) ? sprintf( '<input type="hidden" name="orderby" value="%s">', esc_attr( $request->orderby ) ) : '';
		if ( '' !== $request->search ) {
			$hidden .= sprintf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( Catalog_Request::SEARCH_VAR ), esc_attr( $request->search ) );
		}
		$title_id = $opts['panel_id'] . '-title';

		return sprintf(
			'<aside class="lc-cat__filters" id="%1$s" aria-labelledby="%2$s" data-lc-filters>
				<form class="lc-cat__form" id="%3$s" method="get" action="%4$s">
					<div class="lc-cat__fhead"><h2 class="lc-cat__ftitle" id="%2$s">%5$s</h2>
						<button class="lc-cat__close" type="button" data-lc-filters-close aria-label="%6$s"><svg class="lc-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></button></div>
					%7$s%8$s
					<div class="lc-cat__factions">
						<button class="lc-btn lc-btn--primary lc-cat__apply" type="submit">%9$s</button>
						<a class="lc-btn lc-btn--outline lc-cat__reset" href="%10$s">%11$s</a>
					</div>
				</form>
			</aside>',
			esc_attr( $opts['panel_id'] ),
			esc_attr( $title_id ),
			esc_attr( $opts['form_id'] ),
			esc_url( $opts['action'] ),
			esc_html( $t['title'] ),
			esc_attr( $t['close'] ),
			$body,
			$hidden,
			esc_html( $t['apply'] ),
			esc_url( $opts['reset_url'] ),
			esc_html( $t['reset'] )
		);
	}

	private static function group_active( array $group, Catalog_Request $r ): bool {
		$map = array(
			'taxonomy' => static fn() => ! empty( $r->terms[ $group['taxonomy'] ?? '' ] ),
			'price'    => static fn() => null !== $r->min_price || null !== $r->max_price,
			'status'   => static fn() => $r->in_stock || $r->on_sale,
		);
		return isset( $map[ $group['type'] ] ) && $map[ $group['type'] ]();
	}

	private static function taxonomy_group( array $group, Catalog_Facets $facets, Catalog_Request $r, array $t, bool $counts ): string {
		$taxonomy = (string) ( $group['taxonomy'] ?? '' );
		$options  = $facets->terms( $taxonomy );
		if ( ! $options ) {
			return '';
		}
		$name  = Catalog_Request::var_for( $taxonomy ) . '[]';
		$limit = max( 0, (int) ( $group['limit'] ?? 0 ) );
		$shown = '';
		$extra = '';
		foreach ( $options as $i => $o ) {
			$checked = $r->has_term( $taxonomy, $o['slug'] );
			$html    = self::check( $name, $o['slug'], $o['name'], $counts ? $o['count'] : null, $checked, (int) ( $o['depth'] ?? 0 ) );
			// Checked options always stay visible.
			if ( $limit && $i >= $limit && ! $checked ) {
				$extra .= $html;
			} else {
				$shown .= $html;
			}
		}
		// A long list (all categories as a tree) scrolls inside the group.
		$long = count( $options ) > self::SCROLL_AFTER && ! $limit;
		$out  = '<div class="lc-fgroup__opts' . ( $long ? ' lc-fgroup__opts--scroll' : '' ) . '">' . $shown . '</div>';
		if ( '' !== $extra ) {
			$more_id = wp_unique_id( 'lc-fmore-' );
			$out    .= '<div class="lc-fgroup__opts lc-fgroup__extra" id="' . esc_attr( $more_id ) . '" hidden>' . $extra . '</div>';
			$out    .= sprintf(
				'<button class="lc-fgroup__more" type="button" aria-expanded="false" aria-controls="%1$s" data-lc-more>%2$s</button>',
				esc_attr( $more_id ),
				esc_html( str_replace( '{count}', (string) count( $options ), $t['more'] ) )
			);
		}
		return $out;
	}

	private static function price_group( array $group, Catalog_Facets $facets, Catalog_Request $r, array $t ): string {
		$range = $facets->price_range();
		if ( ! $range ) {
			return '';
		}
		$field = static function ( string $name, string $label, ?float $value, float $hint ): string {
			$id = wp_unique_id( 'lc-price-' );
			return sprintf(
				'<label class="lc-visually-hidden" for="%1$s">%2$s</label><input class="lc-input" id="%1$s" type="number" name="%3$s" min="0" step="any" inputmode="decimal" value="%4$s" placeholder="%5$s">',
				esc_attr( $id ),
				esc_html( $label ),
				esc_attr( $name ),
				null === $value ? '' : esc_attr( rtrim( rtrim( number_format( $value, 2, '.', '' ), '0' ), '.' ) ),
				esc_attr( $label . ' ' . wc_format_localized_decimal( $hint ) )
			);
		};
		return '<div class="lc-fgroup__price">'
			. $field( 'min_price', $t['from'], $r->min_price, floor( $range[0] ) )
			. $field( 'max_price', $t['to'], $r->max_price, ceil( $range[1] ) )
			. '</div>';
	}

	private static function status_group( array $group, Catalog_Facets $facets, Catalog_Request $r, array $t, bool $counts ): string {
		$out = '';
		if ( '' !== $t['in_stock'] ) {
			$out .= self::check( Catalog_Request::STOCK_VAR, 'instock', $t['in_stock'], $counts ? $facets->in_stock_count() : null, $r->in_stock );
		}
		$sale = $facets->on_sale_count();
		if ( '' !== $t['on_sale'] && $sale > 0 ) {
			$out .= self::check( Catalog_Request::SALE_VAR, '1', $t['on_sale'], $counts ? $sale : null, $r->on_sale );
		}
		return '' === $out ? '' : '<div class="lc-fgroup__opts">' . $out . '</div>';
	}

	/** Subcategories are indented by their depth in the tree (0 = top shown level). */
	private static function check( string $name, string $value, string $label, ?int $count, bool $checked, int $depth = 0 ): string {
		return sprintf(
			'<label class="lc-check%6$s"%7$s><input type="checkbox" name="%1$s" value="%2$s"%3$s><span class="lc-check__label">%4$s</span>%5$s</label>',
			esc_attr( $name ),
			esc_attr( $value ),
			checked( $checked, true, false ),
			esc_html( $label ),
			null === $count ? '' : '<span class="lc-check__count">' . esc_html( number_format_i18n( $count ) ) . '</span>',
			$depth > 0 ? ' lc-check--sub' : '',
			$depth > 0 ? ' style="--lc-depth:' . (int) $depth . '"' : ''
		);
	}
}
