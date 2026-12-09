<?php
/**
 * Integration tests: content page widgets (split, stats, FAQ, info cards, table, certificates)
 * and the About / Delivery / FAQ / Certificates drafts built from pages/*.json.
 *   tools/wp.sh eval-file /tools/tests/content-widgets.php
 * Read-only: renders widgets in memory, changes nothing. Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$elementor = \Elementor\Plugin::$instance;
$check( 'Elementor loaded', (bool) $elementor );
if ( ! $elementor ) {
	WP_CLI::halt( 1 );
}

WP_CLI::log( 'Widgets registered' );
$widgets = array( 'lc-split', 'lc-stats', 'lc-faq', 'lc-info-cards', 'lc-table', 'lc-certificates' );
$types   = $elementor->widgets_manager->get_widget_types();
foreach ( $widgets as $name ) {
	$check( $name, isset( $types[ $name ] ) );
}
$check( 'icon "pin" in the icon set', '' !== \LoveCosmetics\Widgets\Components\Icons::svg( 'pin' ) );

/** Renders one widget with the given settings, as on the front end. */
$render = static function ( string $type, array $settings ) use ( $elementor ): string {
	$widget = $elementor->elements_manager->create_element_instance(
		array(
			'id'         => substr( md5( $type . wp_json_encode( $settings ) ), 0, 7 ),
			'elType'     => 'widget',
			'widgetType' => $type,
			'settings'   => $settings,
		)
	);
	if ( ! $widget ) {
		return '';
	}
	ob_start();
	$widget->render_content();
	return (string) ob_get_clean();
};

$faq_json = static function ( string $html ): ?array {
	if ( ! preg_match( '#<script type="application/ld\+json">(.*?)</script>#s', $html, $m ) ) {
		return null;
	}
	$data = json_decode( $m[1], true );
	return is_array( $data ) ? $data : null;
};

WP_CLI::log( 'FAQ data' );
$groups = \LoveCosmetics\Widgets\Content\Faq_Data::groups(
	array(
		array( 'group' => 'A', 'question' => 'q1', 'answer' => 'a1' ),
		array( 'group' => '', 'question' => 'q2', 'answer' => 'a2' ),
		array( 'group' => 'B', 'question' => 'q3', 'answer' => 'a3' ),
		array( 'group' => 'B', 'question' => 'q4', 'answer' => 'a4' ),
		array( 'group' => 'C', 'question' => '', 'answer' => 'skipped' ),
	)
);
$check( 'grouping: empty group continues the previous one', 2 === count( $groups ) && 2 === count( $groups[0]['items'] ) && 2 === count( $groups[1]['items'] ), wp_json_encode( $groups ) );

WP_CLI::log( 'Escaping' );
$xss = '<script>alert(1)</script>';
$html = $render(
	'lc-faq',
	array(
		'items'  => array(
			array( '_id' => 'a1', 'group' => 'G ' . $xss, 'question' => 'Q ' . $xss, 'answer' => 'A <b>bold</b> ' . $xss ),
			array( '_id' => 'a2', 'group' => 'H', 'question' => 'Q2 </script><script>x()</script>', 'answer' => 'A2' ),
		),
		'schema' => 'yes',
	)
);
$check( 'faq: question and group escaped', str_contains( $html, 'Q &lt;script&gt;' ) && str_contains( $html, 'G &lt;script&gt;' ) );
$check( 'faq: answer keeps allowed tags, drops script', str_contains( $html, '<b>bold</b>' ) && ! str_contains( $html, '<script>alert' ) );
$check( 'faq: only the JSON-LD script tag in the output', 1 === substr_count( $html, '<script' ), (string) substr_count( $html, '<script' ) );
$data = $faq_json( $html );
$check( 'faq: JSON-LD valid with 2 questions', $data && 'FAQPage' === $data['@type'] && 2 === count( $data['mainEntity'] ) );
$check( 'faq: JSON-LD answer is plain text', $data && ! str_contains( $data['mainEntity'][0]['acceptedAnswer']['text'], '<' ) );
$check( 'faq: schema off — no JSON-LD', ! str_contains( $render( 'lc-faq', array( 'schema' => '', 'items' => array( array( 'question' => 'q', 'answer' => 'a' ) ) ) ), 'ld+json' ) );

$html = $render( 'lc-split', array( 'title' => 'T ' . $xss, 'text' => '<p>ok</p>' . $xss, 'chips' => array( array( 'text' => 'C ' . $xss, 'link_type' => 'url', 'link' => array( 'url' => 'javascript:alert(1)' ) ) ) ) );
$check( 'split: title and chip escaped, script dropped', str_contains( $html, 'T &lt;script&gt;' ) && str_contains( $html, 'C &lt;script&gt;' ) && ! str_contains( $html, '<script' ) );
$check( 'split: javascript: link not printed', ! str_contains( $html, 'javascript:' ) );

$html = $render( 'lc-table', array( 'cols' => '2', 'head_1' => 'H"' . $xss, 'head_2' => 'B', 'rows' => array( array( 'col1' => $xss, 'col2' => 'x' ) ) ) );
$check( 'table: cells and data-label escaped', ! str_contains( $html, '<script' ) && str_contains( $html, 'data-label="H&quot;&lt;script&gt;' ) );
$check( 'table: 2 columns', 2 === substr_count( $html, '<th ' ) );

$html = $render( 'lc-certificates', array( 'seal' => 'A <x>', 'items' => array( array( 'brand' => $xss, 'source' => 'url', 'url' => array( 'url' => 'https://example.com/doc.pdf' ) ), array( 'brand' => 'NoLink', 'source' => 'none' ) ) ) );
$check( 'certificates: brand and seal escaped', ! str_contains( $html, '<script' ) && ! str_contains( $html, '<x>' ) && str_contains( $html, 'A<br>&lt;x&gt;' ) );
$check( 'certificates: link opens in a new tab', str_contains( $html, 'href="https://example.com/doc.pdf" target="_blank" rel="noopener"' ) );
$check( 'certificates: no link — not an anchor', 1 === substr_count( $html, '<a ' ) );

foreach ( array( 'lc-stats' => array( 'items' => array( array( 'value' => $xss, 'label' => $xss ) ) ), 'lc-info-cards' => array( 'items' => array( array( 'icon' => 'pin', 'title' => $xss, 'text' => $xss, 'note' => $xss ) ) ) ) as $type => $settings ) {
	$html = $render( $type, $settings );
	$check( $type . ': escaped', '' !== $html && ! str_contains( $html, '<script' ) && str_contains( $html, '&lt;script&gt;' ) );
}

WP_CLI::log( 'Pages (build pages/about, delivery, faq, certificates .json)' );
$pages = array(
	'lc-about-draft'        => array( 'lc-ph--band', 'lc-split', 'lc-split__panel--white', 'lc-stats__value', 'lc-feat--cards', 'lc-feat--strip' ),
	'lc-delivery-draft'     => array( 'lc-ph', 'lc-icards__card', 'lc-icards__note', 'lc-table__table', 'lc-split__panel--blush', 'lc-split__btn' ),
	'lc-faq-draft'          => array( 'lc-ph', 'lc-faq__nav', 'lc-faq__group', 'lc-faq__item', 'lc-faq__ico' ),
	'lc-certificates-draft' => array( 'lc-ph', 'lc-cert__doc', 'lc-cert__seal', 'lc-split__chips', 'lc-chip--soft is-active', 'lc-split__btn' ),
);
$built = array();
foreach ( $pages as $slug => $classes ) {
	$page = get_page_by_path( $slug );
	$check( $slug . ': exists and published', $page && 'publish' === $page->post_status );
	if ( ! $page ) {
		continue;
	}
	$html            = (string) $elementor->frontend->get_builder_content_for_display( $page->ID );
	$built[ $slug ]  = $html;
	$missing         = array_values( array_filter( $classes, static fn( $c ) => ! str_contains( $html, $c ) ) );
	$check( $slug . ': key markup', ! $missing, implode( ', ', $missing ) );
}
if ( isset( $built['lc-faq-draft'] ) ) {
	$data = $faq_json( $built['lc-faq-draft'] );
	$check( 'faq page: JSON-LD valid with 11 questions', $data && 'FAQPage' === $data['@type'] && 11 === count( $data['mainEntity'] ), $data ? (string) count( $data['mainEntity'] ) : 'no JSON' );
	$check( 'faq page: 5 groups in the nav', 5 === preg_match_all( '#<a href="\#lc-faq-#', $built['lc-faq-draft'] ) );
}
if ( isset( $built['lc-certificates-draft'] ) ) {
	$check( 'certificates page: 8 brands', 8 === substr_count( $built['lc-certificates-draft'], 'lc-cert__brand' ) );
	$cart = get_page_by_path( 'lc-cart-draft' );
	$check( 'certificates page: button leads to the cart draft', $cart && str_contains( $built['lc-certificates-draft'], 'href="' . get_permalink( $cart ) . '" class="lc-btn lc-btn--primary lc-split__btn"' ) );
}
if ( isset( $built['lc-delivery-draft'] ) ) {
	$faq = get_page_by_path( 'lc-faq-draft' );
	$check( 'delivery page: button leads to the FAQ draft', $faq && str_contains( $built['lc-delivery-draft'], 'href="' . get_permalink( $faq ) . '"' ) );
	$check( 'delivery page: 4 payment rows', 4 === substr_count( $built['lc-delivery-draft'], 'lc-table__row' ) );
}

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
