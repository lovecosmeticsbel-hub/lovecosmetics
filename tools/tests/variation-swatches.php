<?php
/**
 * Integration tests: variation choice (swatches) in the product card and on the product page,
 * attribute display settings and value colors/images. Creates a temporary global attribute
 * pa_lc_test_shade with products and deletes everything at the end:
 *   tools/wp.sh eval-file /tools/tests/variation-swatches.php
 * Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Components\Product_Card;
use LoveCosmetics\Widgets\Variations\Attribute_Display;
use LoveCosmetics\Widgets\Variations\Attribute_Display_Field;
use LoveCosmetics\Widgets\Variations\Swatch_Seed;
use LoveCosmetics\Widgets\Variations\Term_Swatch;
use LoveCosmetics\Widgets\Variations\Term_Swatch_Fields;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
wp_set_current_user( $admin ? $admin[0]->ID : 0 );
add_filter( 'pre_wp_mail', '__return_false' );

/* ── fixture: global attribute with ordered values ───────────────────── */

$tax  = 'pa_lc_test_shade';
$old  = wc_attribute_taxonomy_id_by_name( $tax );
if ( $old ) {
	wc_delete_attribute( $old );
}
$attr_id = wc_create_attribute( array( 'name' => 'Тест оттенок', 'slug' => 'lc_test_shade', 'order_by' => 'menu_order' ) );
register_taxonomy( $tax, array( 'product' ), array( 'hierarchical' => false, 'show_ui' => false ) );
// What WooCommerce does for each attribute taxonomy it registers on init.
$GLOBALS['wc_product_attributes'][ $tax ] = (object) array( 'attribute_id' => $attr_id, 'attribute_name' => 'lc_test_shade', 'attribute_label' => 'Тест оттенок', 'attribute_type' => 'select', 'attribute_orderby' => 'menu_order', 'attribute_public' => 0 );
delete_transient( 'wc_attribute_taxonomies' );
WC_Cache_Helper::invalidate_cache_group( 'woocommerce-attributes' );

$values = array(
	'Светлый'                                 => array( 30, null, 'instock' ),
	'Средний'                                 => array( 32, 24, 'instock' ),
	'Тёмный'                                  => array( 34, null, 'outofstock' ),
	'Песочный'                                => array( 36, null, 'instock' ),
	'Розовый "Rosy"'                         => array( 38, null, 'instock' ),
	'Медовый'                                 => array( 40, null, 'instock' ),
	'Кофейный'                                => array( 42, null, 'instock' ),
	'Без вариации'                            => null,
);
$terms = array();
$order = 0;
foreach ( array_keys( $values ) as $name ) {
	$t                = wp_insert_term( $name, $tax );
	$terms[ $name ]   = get_term( $t['term_id'], $tax );
	update_term_meta( $t['term_id'], 'order', $order++ );
}

/** Variable product over pa_lc_test_shade; $use: value names that get a variation, in creation order. */
$make = static function ( array $use, string $default, array $extra_attrs = array() ) use ( $tax, $terms, $values ): WC_Product_Variable {
	$attribute = new WC_Product_Attribute();
	$attribute->set_id( wc_attribute_taxonomy_id_by_name( $tax ) );
	$attribute->set_name( $tax );
	$attribute->set_options( array_map( static fn( $t ) => $t->term_id, array_values( $terms ) ) );
	$attribute->set_visible( true );
	$attribute->set_variation( true );
	$product = new WC_Product_Variable();
	$product->set_name( 'lc test swatches' );
	$product->set_status( 'publish' );
	$product->set_attributes( array_merge( array( $attribute ), $extra_attrs ) );
	$product->set_default_attributes( '' !== $default ? array( $tax => $terms[ $default ]->slug ) : array() );
	$product->save();
	wp_set_object_terms( $product->get_id(), array_map( static fn( $t ) => $t->term_id, array_values( $terms ) ), $tax );
	foreach ( $use as $name ) {
		[ $regular, $sale, $stock ] = $values[ $name ];
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $product->get_id() );
		$variation->set_attributes( array( $tax => $terms[ $name ]->slug ) );
		$variation->set_regular_price( (string) $regular );
		$variation->set_sale_price( null === $sale ? '' : (string) $sale );
		$variation->set_stock_status( $stock );
		$variation->save();
	}
	WC_Product_Variable::sync( $product->get_id() );
	wc_delete_product_transients( $product->get_id() );
	return wc_get_product( $product->get_id() );
};

$fieldset = static function ( string $html ): string {
	return preg_match( '~<fieldset class="lc-sw.*?</fieldset>~s', $html, $m ) ? $m[0] : '';
};
$labels = static function ( string $html ): array {
	preg_match_all( '~data-lc-label="([^"]*)"~', $html, $m );
	return array_map( static fn( $l ) => html_entity_decode( $l, ENT_QUOTES, 'UTF-8' ), $m[1] );
};
$variants = static function ( string $html ): array {
	return preg_match( '~data-lc-variants="([^"]*)"~', $html, $m ) ? (array) json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true ) : array();
};

$created = array();

/* ── 1. data ─────────────────────────────────────────────────────────── */

WP_CLI::log( 'Data: order, used values, stock, default' );
// Created out of order on purpose: the card follows the term order, not get_children().
$product   = $make( array( 'Тёмный', 'Светлый', 'Средний' ), 'Средний' );
$created[] = $product->get_id();
$html      = Product_Card::render( $product );
$group     = $fieldset( $html );
$check( 'choice rendered for a one-attribute product', '' !== $group );
$check( 'values in term order, values without variation left out', array( 'Светлый', 'Средний', 'Тёмный' ) === array_map( static fn( $l ) => preg_replace( '~ — .*$~u', '', $l ), $labels( $group ) ), implode( ',', $labels( $group ) ) );
$check( 'sold-out variation: disabled radio / option', (bool) preg_match( '~(<input[^>]*value="\d+"[^>]* disabled|<option[^>]* disabled[^>]*>Тёмный)~u', $group ) );
$dark  = 0;
foreach ( $product->get_children() as $child ) {
	$dark = 'outofstock' === wc_get_product( $child )->get_stock_status() ? $child : $dark;
}
$v = $variants( $group );
$check( 'variant JSON: sold-out one not buyable', isset( $v[ $dark ] ) && false === $v[ $dark ]['buyable'] );
$mid = array_search( 'Средний', array_column( $v, 'label' ), true );
$mid_id = array_keys( $v )[ $mid ];
$check( 'default variation is chosen and goes to the cart button', str_contains( $html, 'data-product_id="' . $mid_id . '"' ) );
$check( 'variant JSON: plain-text price, discount and save', '' !== $v[ $mid_id ]['price']['current'] && 25 === $v[ $mid_id ]['discount'] && ! str_contains( $v[ $mid_id ]['price']['current'], '<' ) );

$product->set_default_attributes( array( $tax => $terms['Тёмный']->slug ) );
$product->save();
$html = Product_Card::render( wc_get_product( $product->get_id() ) );
$check( 'default sold out → first in stock is chosen', str_contains( $html, 'data-product_id="' . array_keys( $v )[0] . '"' ) );

$local = new WC_Product_Attribute();
$local->set_name( 'Размер' );
$local->set_options( array( 'S', 'M' ) );
$local->set_variation( true );
$two       = $make( array( 'Светлый' ), '', array( $local ) );
$created[] = $two->get_id();
$html      = Product_Card::render( $two );
$check( 'two variation attributes → no choice on the card, link to the product', '' === $fieldset( $html ) && ! str_contains( $html, 'ajax_add_to_cart' ) );

$any = $make( array( 'Светлый' ), '' );
$created[] = $any->get_id();
$anyv = new WC_Product_Variation();
$anyv->set_parent_id( $any->get_id() );
$anyv->set_attributes( array( $tax => '' ) );
$anyv->set_regular_price( '50' );
$anyv->save();
WC_Product_Variable::sync( $any->get_id() );
$html = Product_Card::render( wc_get_product( $any->get_id() ) );
$check( '"any value" variation → no choice on the card', '' === $fieldset( $html ) );

/* ── 2. display modes ────────────────────────────────────────────────── */

WP_CLI::log( 'Display modes' );
$seven     = $make( array( 'Светлый', 'Средний', 'Тёмный', 'Песочный', 'Розовый "Rosy"', 'Медовый', 'Кофейный' ), 'Кофейный' );
$created[] = $seven->get_id();
$group     = $fieldset( Product_Card::render( $seven ) );
$check( 'names without colors → dropdown only', str_contains( $group, 'lc-sw--select' ) && ! str_contains( $group, 'type="radio"' ) && ! str_contains( $group, 'lc-sw--fit-' ) );
$check( 'dropdown: every value is an option', 7 === substr_count( $group, 'data-lc-label=' ) );
$check( 'dropdown: chosen value selected and shown in the field', (bool) preg_match( '~data-lc-label="Кофейный" selected~u', preg_replace( '~\s+~', ' ', str_replace( "selected='selected'", 'selected', $group ) ) ) && str_contains( $group, 'data-lc-sw-val>Кофейный<' ) );
$check( 'dropdown: number of values that can be bought', str_contains( $group, '>6<span class="lc-sw__count-word"> вариантов</span>' ) );
$check( 'dropdown: chevron, nothing scrolls sideways', str_contains( $group, 'lc-sw__chev' ) && ! str_contains( $group, 'data-lc-sw-scroll' ) );
$names = $labels( $group );
$check( 'dropdown: sold-out value last and disabled', 'Тёмный' === end( $names ) && 'Светлый' === $names[0] && (bool) preg_match( '~<option[^>]*data-lc-label="Тёмный"[^>]* disabled~u', $group ), implode( ',', $names ) );
$check( 'quotes in a value name are escaped in attributes', str_contains( $group, 'Розовый &quot;Rosy&quot;' ) && ! str_contains( $group, '"Rosy"' ) );
$xss = static fn() => 'Оттенок <script>alert(1)</script>';
add_filter( 'woocommerce_attribute_label', $xss );
$check( 'attribute name with <script> is escaped', ! str_contains( Product_Card::render( wc_get_product( $seven->get_id() ) ), '<script>' ) );
remove_filter( 'woocommerce_attribute_label', $xss );

$check( 'invalid HEX rejected', false === Term_Swatch::save_color( $terms['Светлый']->term_id, 'red;}body{x' ) && '' === Term_Swatch::color( $terms['Светлый']->term_id ) );
foreach ( array( 'Светлый' => '#F2D3C2', 'Средний' => '#d9a982', 'Тёмный' => '#7a4b3a', 'Песочный' => '#e0c097', 'Медовый' => '#c68e3f' ) as $name => $hex ) {
	Term_Swatch::save_color( $terms[ $name ]->term_id, $hex );
}
$group = $fieldset( Product_Card::render( wc_get_product( $seven->get_id() ) ) );
$check( 'colors set → dots', str_contains( $group, 'lc-sw--swatch' ) && str_contains( $group, 'style="--lc-sw-color:#f2d3c2"' ) );
preg_match_all( '~style="([^"]*)"~', $group, $styles );
$check( 'dot styles only from sanitized HEX', count( $styles[1] ) > 0 && ! array_filter( $styles[1], static fn( $s ) => ! preg_match( '~^--lc-sw-color:#[0-9a-f]{3,6}$~', $s ) ) );
$check( 'value without color → plain dot, name kept', str_contains( $group, 'lc-sw__dot--none' ) );
preg_match_all( '~<label class="lc-sw__opt~', $group, $dots );
$check( 'card renders every dot, no «+N»', 7 === count( $dots[0] ) && ! str_contains( $group, 'lc-sw__more' ) );
$check( 'dots that need 214px: dropdown takes over below 220px', str_contains( $group, 'lc-sw--fit-220' ) && str_contains( $group, 'lc-sw__native' ) );
$check( 'dropdown options carry the color for the list', str_contains( $group, 'data-lc-dot="--lc-sw-color:#f2d3c2"' ) );
$check( 'full names in hidden text', str_contains( $group, '<span class="lc-visually-hidden">Песочный</span>' ) );
$check( 'caption shows the chosen value', str_contains( $group, 'data-lc-sw-current>Кофейный</p>' ) );
$check( 'legend with the attribute name', str_contains( $group, '<legend class="lc-visually-hidden">Тест оттенок</legend>' ), preg_match( '~<legend[^>]*>[^<]*~u', $group, $lg ) ? $lg[0] : '' );
$a = $fieldset( Product_Card::render( wc_get_product( $seven->get_id() ) ) );
preg_match( '~name="([^"]+)"~', $group, $n1 );
preg_match( '~name="([^"]+)"~', $a, $n2 );
$check( 'radio name unique per rendered card', $n1 && $n2 && $n1[1] !== $n2[1] );

$fake = wp_insert_attachment( array( 'post_mime_type' => 'text/plain', 'post_title' => 'lc test not image', 'post_status' => 'inherit' ) );
$check( 'non-image attachment rejected as swatch image', false === Term_Swatch::save_image( $terms['Медовый']->term_id, (int) $fake ) );
wp_delete_attachment( (int) $fake, true );

Attribute_Display::save( $attr_id, 'select', '' );
$check( 'setting «список» → dropdown even with colors', str_contains( $fieldset( Product_Card::render( wc_get_product( $seven->get_id() ) ) ), '<select' ) );
Attribute_Display::save( $attr_id, 'button', 'мл' );
$small     = $make( array( 'Светлый', 'Средний' ), 'Светлый' );
$created[] = $small->get_id();
$group     = $fieldset( Product_Card::render( $small ) );
$check( 'chips that need 200px or less keep a dropdown for narrow cards', (bool) preg_match( '~lc-sw--fit-\d+~', $group ) && str_contains( $group, 'lc-sw__native' ) );
$check( 'setting «кнопки» + unit → text buttons with «мл»', str_contains( $group, 'lc-sw--button' ) && str_contains( $group, '<span class="lc-sw__text-in">Светлый мл</span>' ) );
Attribute_Display::save( $attr_id, 'auto', '' );
$check( 'auto without unit removes the setting', ! isset( get_option( Attribute_Display::OPTION, array() )[ $attr_id ] ) );
$check( 'auto, volume → chips in the card', 'button' === Attribute_Display::resolve( 'auto', false, 'card', Attribute_Display::is_size( 'Объем (мл)', 'мл' ) ) );
$check( 'auto, aroma → dropdown in the card, chips on the page', 'select' === Attribute_Display::resolve( 'auto', false, 'card', Attribute_Display::is_size( 'Аромат', '' ) ) && 'button' === Attribute_Display::resolve( 'auto', false, 'page' ) );
$check( 'size-like names: «Вес (г)», «Размер», not «Цвет»', Attribute_Display::is_size( 'Вес (г)', '' ) && Attribute_Display::is_size( 'Размер', '' ) && ! Attribute_Display::is_size( 'Цвет', '' ) );
$check( '«список» in the admin → dropdown on the page too', 'select' === Attribute_Display::resolve( 'select', true, 'page' ) );
$check( 'with unit: «30» → «30 мл», «30 мл» stays', '30 мл' === Attribute_Display::with_unit( '30', 'мл' ) && '30 мл' === Attribute_Display::with_unit( '30 мл', 'мл' ) );

/* ── 3. admin saves ──────────────────────────────────────────────────── */

WP_CLI::log( 'Admin fields' );
$_POST = array( 'lcw_attr_display' => 'color', 'lcw_attr_unit' => 'мл', 'lcw_attribute_display_nonce' => wp_create_nonce( 'lcw_attribute_display' ) );
Attribute_Display_Field::save( $attr_id );
$check( 'attribute setting saved with nonce', array( 'display' => 'color', 'unit' => 'мл' ) === Attribute_Display::get( $attr_id ) );
$_POST = array( 'lcw_attr_display' => 'select', 'lcw_attribute_display_nonce' => 'bad' );
Attribute_Display_Field::save( $attr_id );
$check( 'bad nonce → not saved', 'color' === Attribute_Display::get( $attr_id )['display'] );
$_POST = array( 'lcw_swatch_color' => '#ABCDEF', 'lcw_swatch_image' => '0', 'lcw_term_swatch_nonce' => wp_create_nonce( 'lcw_term_swatch' ) );
Term_Swatch_Fields::save( $terms['Кофейный']->term_id );
$check( 'term color saved from the form (lower case)', '#abcdef' === Term_Swatch::color( $terms['Кофейный']->term_id ) );
$subscriber = wp_insert_user( array( 'user_login' => 'lc_sw_sub_' . wp_rand(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
wp_set_current_user( $subscriber );
$_POST = array( 'lcw_swatch_color' => '#000000', 'lcw_term_swatch_nonce' => wp_create_nonce( 'lcw_term_swatch' ) );
Term_Swatch_Fields::save( $terms['Кофейный']->term_id );
$check( 'user without manage_product_terms cannot change the color', '#abcdef' === Term_Swatch::color( $terms['Кофейный']->term_id ) );
wp_set_current_user( $admin ? $admin[0]->ID : 0 );
wp_delete_user( $subscriber );
$_POST = array();
Attribute_Display::save( $attr_id, 'auto', '' );

/* ── 4. product page ─────────────────────────────────────────────────── */

WP_CLI::log( 'Product page' );
$elementor = \Elementor\Plugin::$instance;
$widget    = $elementor->elements_manager->create_element_instance(
	array(
		'id'         => 'lcswtst',
		'elType'     => 'widget',
		'widgetType' => 'lc-product-main',
		'settings'   => array( 'product_source' => 'pick', 'product_id' => (string) $seven->get_id() ),
	)
);
ob_start();
$widget->render_content();
$page = (string) ob_get_clean();
$form = preg_match( '~<form class="lc-pdp__form cart".*?</form>~s', $page, $m ) ? $m[0] : '';
$check( 'page group inside form.cart', str_contains( $form, 'lc-sw--page' ) );
$check( 'radios named attribute_pa_… with slug values', (bool) preg_match( '~<input class="lc-sw__input" type="radio" name="attribute_pa_lc_test_shade" value="' . preg_quote( $terms['Кофейный']->slug, '~' ) . '" checked~', $form ) );
$check( 'page shows every value (no «+N»)', 7 === substr_count( $form, 'class="lc-sw__opt' ) && ! str_contains( $form, 'lc-sw__more' ) );
$check( 'page: sold-out value marked, still selectable', (bool) preg_match( '~lc-sw__opt[^"]*is-unavailable[^>]*><input(?![^>]*disabled)~', $form ) );
$check( 'legend shows the chosen value', str_contains( $form, 'data-lc-sw-current aria-live="polite">Кофейный</span>' ) );
$check( 'old hidden attribute inputs are gone', ! str_contains( $form, 'type="hidden" name="attribute_' ) && ! str_contains( $form, 'data-lc-opt' ) );
$check( '«Выгода» line present', str_contains( $page, 'data-lc-save' ) );

/* ── 5. cart and order keep the chosen value ─────────────────────────── */

WP_CLI::log( 'Cart and order' );
wc_load_cart();
WC()->cart->empty_cart();
$v      = $variants( $fieldset( Product_Card::render( wc_get_product( $seven->get_id() ) ) ) );
$honey  = (int) array_keys( $v )[ array_search( 'Медовый', array_column( $v, 'label' ), true ) ];
$hv     = wc_get_product( $honey );
// What WC_AJAX::add_to_cart does with a variation id from the card button.
$key    = WC()->cart->add_to_cart( $seven->get_id(), 1, $honey, $hv->get_variation_attributes() );
$item   = $key ? WC()->cart->get_cart_item( $key ) : array();
$check( 'cart line has the chosen variation and its value', $honey === (int) ( $item['variation_id'] ?? 0 ) && $terms['Медовый']->slug === ( $item['variation'][ 'attribute_' . $tax ] ?? '' ) );
$shown = $key ? wp_strip_all_tags( wc_get_formatted_cart_item_data( $item, true ) . ' ' . $item['data']->get_name() ) : '';
$check( 'cart shows the value (name or attribute line)', str_contains( $shown, 'Медовый' ), $shown );
$order = wc_create_order();
$order->add_product( $hv, 1 );
$order->save();
$line  = current( $order->get_items() );
$meta  = wp_strip_all_tags( wc_display_item_meta( $line, array( 'echo' => false ) ) . ' ' . $line->get_name() );
$check( 'order line shows the value', str_contains( $meta, 'Медовый' ), $meta );
$order->delete( true );
WC()->cart->empty_cart();

/* ── assets ──────────────────────────────────────────────────────────── */

$js = (string) file_get_contents( LCW_DIR . 'assets/js/swatches.js' );
$check( 'swatches.js announces lc:variant-change', str_contains( $js, 'lc:variant-change' ) );
$check( 'card.css no longer scrolls variants sideways', ! str_contains( (string) file_get_contents( LCW_DIR . 'assets/css/card.css' ), 'lc-card__chips' ) );
$check( 'card.css depends on swatches.css', in_array( 'lcw-swatches', wp_styles()->registered['lcw-card']->deps ?? array(), true ) );

/* ── 6. palette seed and two-tone dots ───────────────────────────────── */

WP_CLI::log( 'Palette seed' );
Term_Swatch::save_color( $terms['Песочный']->term_id, '' );
Term_Swatch::save_color( $terms['Кофейный']->term_id, '#123456' );
$seeded = Swatch_Seed::apply_palette(
	$tax,
	array(
		'песочный'  => array( '#e0c097', '#ffffff' ),
		'Кофейный'  => '#000000',
		'Неизвестный' => '#ff0000',
	)
);
$check( 'seed fills an empty value (name match ignores case)', 1 === $seeded && '#e0c097' === Term_Swatch::color( $terms['Песочный']->term_id ) && '#ffffff' === Term_Swatch::color_2( $terms['Песочный']->term_id ) );
$check( 'seed never overwrites a color set in the admin', '#123456' === Term_Swatch::color( $terms['Кофейный']->term_id ) );
$check( 'name key ignores ё, dash kind and spaces', Swatch_Seed::normalize( 'N00 Cream  Тёплый 13−17' ) === Swatch_Seed::normalize( 'n00 cream теплый 13-17' ) );
$group = $fieldset( Product_Card::render( wc_get_product( $seven->get_id() ) ) );
$check( 'two-tone value → split dot with both colors', (bool) preg_match( '~lc-sw__dot lc-sw__dot--two" style="--lc-sw-color:#e0c097;--lc-sw-color-2:#ffffff"~', $group ) );
$palette = require LCW_DIR . 'includes/variations/swatch-palette.php';
$bad     = array();
foreach ( $palette as $list ) {
	foreach ( $list as $name => $hex ) {
		foreach ( (array) $hex as $h ) {
			if ( ! sanitize_hex_color( $h ) ) {
				$bad[] = $name;
			}
		}
	}
}
$check( 'palette: every color is a valid HEX', ! $bad && count( $palette['pa_czvet'] ) >= 30 && count( $palette['pa_ottenok'] ) >= 66, implode( ',', $bad ) );
Attribute_Display::save( $attr_id, 'select', '' );
Swatch_Seed::apply_settings();
$check( 'seed keeps a display setting chosen in the admin', 'select' === Attribute_Display::get( $attr_id )['display'] );
Attribute_Display::save( $attr_id, 'auto', '' );

/* ── cleanup ─────────────────────────────────────────────────────────── */

foreach ( $created as $id ) {
	$p = wc_get_product( $id );
	if ( $p ) {
		foreach ( $p->get_children() as $child ) {
			wp_delete_post( $child, true );
		}
		$p->delete( true );
	}
}
foreach ( $terms as $term ) {
	wp_delete_term( $term->term_id, $tax );
}
wc_delete_attribute( $attr_id );
$check( 'attribute setting removed with the attribute', ! isset( get_option( Attribute_Display::OPTION, array() )[ $attr_id ] ) );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
