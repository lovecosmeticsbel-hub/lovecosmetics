<?php
/**
 * Tests: vertical rhythm of pages built from JSON (Page_Builder\Spec_Compiler).
 *   tools/wp.sh eval-file /tools/tests/page-builder.php
 * Writes only a temporary page, deleted at the end. Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

use LoveCosmetics\Widgets\Page_Builder\Spec_Compiler;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

/** "top/bottom" per device of each compiled section. */
$rhythm = static function ( array $sections ): array {
	return array_map(
		static fn( $el ) => implode(
			' ',
			array_map(
				static fn( $key ) => $el['settings'][ $key ]['top'] . '/' . $el['settings'][ $key ]['bottom'],
				array( 'padding', 'padding_tablet', 'padding_mobile' )
			)
		),
		Spec_Compiler::compile( array( 'sections' => $sections ) )
	);
};

WP_CLI::log( 'Page with a title' );
$r = $rhythm( array( array( 'widget' => 'lc-page-head' ), array( 'widget' => 'lc-faq' ), array( 'widget' => 'lc-split' ) ) );
$check( 'title: small gap under the site header, nothing under itself', '16/0 12/0 10/0' === $r[0], $r[0] );
$check( 'first block under the title: title gap', '30/50 24/32 20/28' === $r[1], $r[1] );
$check( 'last block: section gap above, 0 below (the footer has its own gap)', '50/0 32/0 28/0' === $r[2], $r[2] );

WP_CLI::log( 'Page without a title, old draft starting with the header' );
$r = $rhythm( array( array( 'widget' => 'lc-header', 'container' => array( 'padding' => 0, 'padding_tablet' => 0, 'padding_mobile' => 0, 'padding_x' => 0 ) ), array( 'widget' => 'lc-hero' ), array( 'widget' => 'lc-categories' ), array( 'widget' => 'lc-posts' ) ) );
$check( 'header keeps its own zero padding', '0/0 0/0 0/0' === $r[0], $r[0] );
$check( 'first content block: small gap under the header', '16/50 12/32 10/28' === $r[1], $r[1] );
$check( 'middle block: half a section gap on both sides', '50/50 32/32 28/28' === $r[2], $r[2] );
$check( 'last block ends at 0', '50/0 32/0 28/0' === $r[3], $r[3] );

WP_CLI::log( 'Overrides' );
$r = $rhythm( array( array( 'widget' => 'lc-hero', 'container' => array( 'padding_top' => 0, 'padding_bottom_mobile' => 8 ) ), array( 'widget' => 'lc-posts', 'container' => array( 'padding' => 40 ) ) ) );
$check( 'padding_top (desktop) and padding_bottom_mobile override one side on their device', '0/50 12/32 10/8' === $r[0], $r[0] );
$check( 'padding overrides both sides on that device only', '40/40 32/0 28/0' === $r[1], $r[1] );
$single = Spec_Compiler::compile( array( 'sections' => array( array( 'widget' => 'lc-hero', 'container' => array( 'padding_x' => 0 ) ) ) ) )[0]['settings']['padding'];
$check( 'single section: top gap, 0 below, side padding kept', '16' === $single['top'] && '0' === $single['bottom'] && '0' === $single['left'] );

WP_CLI::log( 'Pages in pages/*.json' );
$manual = array();
$files  = (array) glob( '/pages/*.json' );
$check( 'page specs found', count( $files ) > 10, (string) count( $files ) );
foreach ( $files as $file ) {
	foreach ( (array) ( json_decode( (string) file_get_contents( $file ), true )['sections'] ?? array() ) as $section ) {
		$keys = array_filter( array_keys( (array) ( $section['container'] ?? array() ) ), static fn( $k ) => str_starts_with( $k, 'padding' ) && 'padding_x' !== $k );
		if ( $keys && ! in_array( $section['widget'] ?? '', array( 'lc-header', 'lc-footer' ), true ) ) {
			$manual[] = basename( $file ) . ':' . $section['widget'];
		}
	}
}
$check( 'content sections use the shared rhythm (no hand-set vertical padding)', ! $manual, implode( ', ', $manual ) );

$core = (string) file_get_contents( LCW_DIR . 'assets/css/core.css' );
$check( 'page background from the token «Фон страницы» (sites without the Elementor kit background too)', str_contains( $core, 'body{background-color:var(--lc-color-bg)}' ) );
$check( 'empty sections take no room', str_contains( $core, '.e-con.e-parent:not(:has(.elementor-widget)){display:none}' ) );

// Without WP_DEBUG too: a fixed ?ver= keeps the old CSS in visitors' browsers after a deploy.
$assets = 'LoveCosmetics\Widgets\Assets';
$check( 'asset version is the file mtime', (string) filemtime( LCW_DIR . 'widgets/header/style.css' ) === $assets::ver( 'widgets/header/style.css' ) );
$check( 'missing file falls back to the plugin version', LCW_VERSION === $assets::ver( 'no/such/file.css' ) );
wp_styles();
do_action( 'wp_enqueue_scripts' );
$src = wp_styles()->registered[ $assets::widget_handle( 'header' ) ]->ver ?? '';
$check( 'widget styles are registered with it', (string) filemtime( LCW_DIR . 'widgets/header/style.css' ) === (string) $src, (string) $src );

WP_CLI::log( 'Rebuilding an existing page' );
wp_set_current_user( (int) ( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] ?? 0 ) );
$writer = 'LoveCosmetics\Widgets\Page_Builder\Page_Writer';
$spec   = array( 'title' => 'LC тест даты', 'slug' => 'lc-test-page-date', 'status' => 'publish', 'sections' => array( array( 'widget' => 'lc-page-head' ) ) );
$first  = $writer::write( $spec, true );
$tid    = is_array( $first ) ? $first['id'] : 0;
wp_update_post( array( 'ID' => $tid, 'post_date' => '2026-01-10 12:00:00', 'post_date_gmt' => '2026-01-10 09:00:00' ) );
$again  = $writer::write( $spec, true );
$after  = get_post( $tid );
$check( 'same page rebuilt', $tid && is_array( $again ) && $tid === $again['id'] );
$check( 'publication date kept', $after && '2026-01-10 12:00:00' === $after->post_date && '2026-01-10 09:00:00' === $after->post_date_gmt, $after ? $after->post_date . ' / ' . $after->post_date_gmt : '' );
$check( 'modified date is now', $after && strtotime( $after->post_modified_gmt . ' UTC' ) > time() - 300 );
wp_delete_post( $tid, true );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
