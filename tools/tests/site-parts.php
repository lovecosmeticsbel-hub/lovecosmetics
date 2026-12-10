<?php
/**
 * Integration tests: the LC header and footer on every page instead of the theme's, and the
 * footer newsletter endpoint. Local site, after building pages/site-header.json and
 * pages/site-footer.json:
 *   tools/wp.sh eval-file /tools/tests/site-parts.php
 * Restores the settings it changes. Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$ns = 'LoveCosmetics\Widgets\Site_Parts\\';
foreach ( array( 'Parts', 'Settings', 'Visibility', 'Output' ) as $class ) {
	$check( "class {$class} exists", class_exists( $ns . $class ) );
}
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
$parts      = $ns . 'Parts';
$settings   = $ns . 'Settings';
$visibility = $ns . 'Visibility';
$output     = $ns . 'Output';

$header = $parts::get( 'header' );
$footer = $parts::get( 'footer' );
$check( 'parts: header on top, footer at the bottom', $header && $footer && 'top' === $header->position && 'bottom' === $footer->position );
$check( 'parts: unknown key gives null', null === $parts::get( 'sidebar' ) );

WP_CLI::log( 'Settings' );
$clean = $settings::sanitize( array( 'template' => '12abc', 'selector' => "#qodef-page-header, .x > .y{}<script>@import;\n#b" ) );
$check( 'template id is an integer', 12 === $clean['template'] );
$check( 'selector: no characters that end the rule or the style tag', '#qodef-page-header, .x > .y script> import #b' === $clean['selector'] && ! str_contains( $clean['selector'], '<' ), $clean['selector'] );
$check( 'empty settings: part off', 0 === $settings::sanitize( array() )['template'] );

$saved = array(
	'header' => get_option( $header->option, null ),
	'footer' => get_option( $footer->option, null ),
);
$templates = array(
	'header' => get_page_by_path( 'lc-site-header', OBJECT, 'elementor_library' ),
	'footer' => get_page_by_path( 'lc-site-footer', OBJECT, 'elementor_library' ),
);
$markers = array(
	'header' => array( 'lc-hdr', 'lc-hdr__nav' ),
	'footer' => array( 'lc-ftr', 'lc-ftr__links' ),
);
$shop      = (int) wc_get_page_id( 'shop' );
$with_lc   = get_page_by_path( 'lc-cart-draft' );
$canvas_id = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'lc test canvas', 'post_status' => 'draft' ) );
update_post_meta( $canvas_id, '_wp_page_template', 'elementor_canvas' );

foreach ( array( 'header' => $header, 'footer' => $footer ) as $key => $part ) {
	WP_CLI::log( "Where the {$key} is printed" );
	$template = $templates[ $key ];
	$check( "{$key} template exists (build pages/site-{$key}.json)", (bool) $template );

	update_option( $part->option, array( 'template' => 0, 'selector' => '' ) );
	$check( "{$key} off: not printed", ! $visibility::enabled( $part ) && ! $visibility::applies( $part, $shop ) );
	if ( ! $template ) {
		continue;
	}
	update_option( $part->option, array( 'template' => $template->ID, 'selector' => '#theme-' . $key ) );
	$check( "{$key} on: shop page", $visibility::enabled( $part ) && $visibility::applies( $part, $shop ) );
	$check( "{$key} on: archives and other non-page views", $visibility::applies( $part, 0 ) );
	$check( "{$key}: Elementor Canvas page skipped", ! $visibility::applies( $part, $canvas_id ) );
	$check( "{$key}: the template itself skipped", ! $visibility::applies( $part, $template->ID ) );

	$html = $output::html( $part );
	$check( "{$key} html: wrapper and widget", str_contains( $html, 'class="lc-site-' . $key . '"' ) && str_contains( $html, $markers[ $key ][0] ), substr( wp_strip_all_tags( $html ), 0, 80 ) );
	$check( "{$key} html: links printed", str_contains( $html, $markers[ $key ][1] ) );
	$check( "{$key}: hide css for the theme element", "#theme-{$key}{display:none!important}" === $output::hide_css( $part ) );

	update_option( $part->option, array( 'template' => $template->ID, 'selector' => '' ) );
	$check( "{$key} no selector: nothing hidden", '' === $output::hide_css( $part ) );

	update_option( $part->option, array( 'template' => 999999, 'selector' => '#x' ) );
	$check( "{$key} missing template: not printed", ! $visibility::applies( $part, $shop ) && '' === $output::html( $part ) );
}
$check( 'page that already has the LC header widget: header skipped', $with_lc && $templates['header'] && ( update_option( $header->option, array( 'template' => $templates['header']->ID ) ) || true ) && ! $visibility::applies( $header, $with_lc->ID ) );

if ( $templates['footer'] ) {
	update_option( $footer->option, array( 'template' => $templates['footer']->ID, 'selector' => '' ) );
	$html = $output::html( $footer );
	$check( 'footer: subscribe form with endpoint and nonce', str_contains( $html, 'data-lc-subscribe' ) && str_contains( $html, 'data-nonce="' ) && str_contains( $html, '/lcw/v1/subscribe' ) );
	$check( 'footer: honeypot field', str_contains( $html, 'name="website"' ) );
	$check( 'footer: socials with labels', str_contains( $html, 'aria-label="LoveCosmetics в Instagram"' ) );
	$check( 'footer: three link columns', 3 === substr_count( $html, 'class="lc-ftr__col"' ) );
	$check( 'footer: year in copyright', str_contains( $html, '© ' . wp_date( 'Y' ) ) );
	$check( 'footer: no theme-green or outline in its css', ! preg_match( '/#4F7A5A|green|outline:\s*[1-9]/i', (string) file_get_contents( LCW_DIR . 'widgets/footer/style.css' ) ) );
}

wp_delete_post( $canvas_id, true );
foreach ( $saved as $key => $value ) {
	null === $value ? delete_option( $parts::get( $key )->option ) : update_option( $parts::get( $key )->option, $value );
}

WP_CLI::log( 'Newsletter endpoint' );
$mails = array();
$fired = array();
add_filter( 'pre_wp_mail', static function ( $null, $atts ) use ( &$mails ) {
	$mails[] = $atts;
	return true;
}, 10, 2 );
add_action( 'lcw_newsletter_subscribe', static function ( $email ) use ( &$fired ) {
	$fired[] = $email;
} );
$send = static function ( array $body, string $nonce ) {
	$request = new WP_REST_Request( 'POST', '/lcw/v1/subscribe' );
	$request->set_header( 'X-WP-Nonce', $nonce );
	$request->set_body_params( $body );
	return rest_do_request( $request );
};
LoveCosmetics\Widgets\Forms\Rate_Limit::reset( LoveCosmetics\Widgets\Newsletter\Subscribe_Controller::IP_SCOPE );
$nonce  = wp_create_nonce( 'wp_rest' );
$unique = strtolower( 'lc-test-' . wp_generate_password( 6, false ) . '@example.com' );

$check( 'bad nonce: 403', 403 === $send( array( 'email' => $unique ), 'nope' )->get_status() );
$res = $send( array( 'email' => $unique, 'website' => 'http://spam' ), $nonce );
$check( 'honeypot: looks fine to the bot, nothing sent', 200 === $res->get_status() && ! $mails && ! $fired );
$check( 'invalid e-mail: 400', 400 === $send( array( 'email' => 'not-an-email' ), $nonce )->get_status() );
$res = $send( array( 'email' => strtoupper( $unique ) ), $nonce );
$check( 'valid e-mail: 200', 200 === $res->get_status(), (string) $res->get_status() );
$check( 'action fired with normalised e-mail', array( $unique ) === $fired, implode( ',', $fired ) );
$check( 'site e-mail notified', 1 === count( $mails ) && get_option( 'admin_email' ) === $mails[0]['to'] && str_contains( $mails[0]['message'], $unique ) );
$check( 'same address again within a minute: 429', 429 === $send( array( 'email' => $unique ), $nonce )->get_status() );
delete_transient( 'lcw_sub_' . md5( $unique . '|' ) );
$statuses = array();
for ( $i = 0; $i < 6; $i++ ) {
	$statuses[] = $send( array( 'email' => "lc-test-ip-{$i}-" . wp_generate_password( 4, false ) . '@example.com' ), $nonce )->get_status();
}
$check( 'new addresses from one IP: limited after a few per hour', in_array( 429, $statuses, true ) && 200 === $statuses[0], implode( ',', $statuses ) );
LoveCosmetics\Widgets\Forms\Rate_Limit::reset( LoveCosmetics\Widgets\Newsletter\Subscribe_Controller::IP_SCOPE );

WP_CLI::log( 'Editor search' );
$prev_user = get_current_user_id();
$author    = wp_insert_user( array( 'user_login' => 'lc_test_author_' . wp_generate_password( 5, false ), 'user_pass' => wp_generate_password(), 'role' => 'author' ) );
$hidden    = wp_insert_post( array( 'post_type' => 'post', 'post_title' => 'lc test hidden draft', 'post_status' => 'draft', 'post_author' => 1 ) );
$own       = wp_insert_post( array( 'post_type' => 'post', 'post_title' => 'lc test own draft', 'post_status' => 'draft', 'post_author' => $author ) );
$search    = static function () use ( $hidden, $own ): array {
	$request = new WP_REST_Request( 'GET', '/lcw/v1/search' );
	$request->set_query_params( array( 'type' => 'post', 'ids' => $hidden . ',' . $own ) );
	$res = rest_do_request( $request );
	return 200 === $res->get_status() ? wp_list_pluck( $res->get_data(), 'id' ) : array( 'status ' . $res->get_status() );
};
wp_set_current_user( $author );
$check( 'author: own draft found, other people\'s draft not shown', array( $own ) === $search(), wp_json_encode( $search() ) );
wp_set_current_user( 1 );
$check( 'editor: both drafts', array( $hidden, $own ) === $search(), wp_json_encode( $search() ) );
wp_set_current_user( 0 );
$check( 'guest: no access', array( 'status 401' ) === $search(), wp_json_encode( $search() ) );
wp_set_current_user( $prev_user );
wp_delete_post( $hidden, true );
wp_delete_post( $own, true );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $author );

WP_CLI::log( 'Home page at the site root' );
$home_page = get_page_by_path( 'lc-home-draft' );
$check( 'site root shows the home page (Settings → Reading)', $home_page && 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $home_page->ID );
$check( 'home page address is the root, no path', $home_page && trailingslashit( home_url( '/' ) ) === get_permalink( $home_page ) );
$home_html = $home_page ? (string) \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $home_page->ID ) : '';
$check( 'header logo: the Lc mark before the visible site name', str_contains( $home_html, '<svg class="lc-hdr__mark"' ) && (bool) preg_match( '~lc-hdr__mark.*?</svg><span>[^<]+</span></a>~s', $home_html ) );
$home_items = array_filter( (array) wp_get_nav_menu_items( 'lc-main' ), static fn( $i ) => 'Главная' === $i->title );
$check( 'menu «Главная» leads to the root', 1 === count( $home_items ) && trailingslashit( home_url( '/' ) ) === trailingslashit( reset( $home_items )->url ) );
$header_tpl = get_page_by_path( 'lc-site-header', OBJECT, 'elementor_library' );
$header_out = $header_tpl ? LoveCosmetics\Widgets\Components\Page_Content::html( $header_tpl->ID ) : '';
$check( 'logo leads to the root', (bool) preg_match( '~<a class="lc-hdr__logo" href="' . preg_quote( esc_url( home_url( '/' ) ), '~' ) . '"~', $header_out ) );

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
