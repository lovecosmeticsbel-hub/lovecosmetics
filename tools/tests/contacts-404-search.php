<?php
/**
 * Integration tests: contact form endpoint, map address allow-list, 404 page routing,
 * catalog search (?q=) and the header search target.
 * Local site, after building pages/contacts.json, search.json, not-found.json, site-header.json:
 *   tools/wp.sh eval-file /tools/tests/contacts-404-search.php
 * No e-mail leaves the site (pre_wp_mail). Restores the options and globals it changes.
 * Exits with code 1 on any failure.
 */

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$ns = 'LoveCosmetics\\Widgets\\';
foreach ( array( 'Forms\\Contact_Controller', 'Forms\\Contact_Validator', 'Forms\\Rate_Limit', 'Contacts\\Map_Embed', 'Not_Found\\Not_Found', 'Not_Found\\Settings', 'Catalog\\Catalog_Request', 'Catalog\\Search_Target' ) as $class ) {
	if ( ! class_exists( $ns . $class ) ) {
		$check( "class {$class} exists", false );
		WP_CLI::halt( 1 );
	}
}
$controller = $ns . 'Forms\\Contact_Controller';
$validator  = $ns . 'Forms\\Contact_Validator';
$rate       = $ns . 'Forms\\Rate_Limit';
$map        = $ns . 'Contacts\\Map_Embed';
$nf         = $ns . 'Not_Found\\Not_Found';
$nf_set     = $ns . 'Not_Found\\Settings';
$request_c  = $ns . 'Catalog\\Catalog_Request';
$query_c    = $ns . 'Catalog\\Catalog_Query';
$target_c   = $ns . 'Catalog\\Search_Target';

/* ── Contact form ─────────────────────────────────────────────────── */

WP_CLI::log( 'Contact form: validation' );
$check( 'e-mail recognised', 'email' === $validator::contact_type( 'anna@example.com' ) );
$check( 'phone recognised', 'phone' === $validator::contact_type( '+375 (29) 000-00-00' ) );
$check( 'bad e-mail rejected', '' === $validator::contact_type( 'anna@example' ) );
$check( 'short number rejected', '' === $validator::contact_type( '12-34' ) );
$check( 'letters in a phone rejected', '' === $validator::contact_type( '+375 29 abc 00 00' ) );
$clean = $validator::validate( array( 'name' => "<b>Аня</b>\n", 'contact' => ' anna@example.com ', 'message' => "Привет\n<script>x</script>" ) );
$check( 'fields cleaned (tags, spaces)', 'Аня' === $clean['data']['name'] && 'anna@example.com' === $clean['data']['contact'] && ! str_contains( $clean['data']['message'], '<script' ) && ! $clean['errors'] );

WP_CLI::log( 'Contact form: endpoint' );
$contacts_page = get_page_by_path( 'contacts' );
$check( 'contacts page exists (build pages/contacts.json)', (bool) $contacts_page );
$widget_id = '';
if ( $contacts_page ) {
	$data = json_decode( (string) get_post_meta( $contacts_page->ID, '_elementor_data', true ), true );
	$find = static function ( array $elements ) use ( &$find ) {
		foreach ( $elements as $el ) {
			if ( 'lc-contacts' === ( $el['widgetType'] ?? '' ) ) {
				return (string) $el['id'];
			}
			$id = $find( (array) ( $el['elements'] ?? array() ) );
			if ( '' !== $id ) {
				return $id;
			}
		}
		return '';
	};
	$widget_id = $find( (array) $data );
}
$check( 'contacts widget on the page', '' !== $widget_id );

$mails = array();
$fired = array();
$catch = static function ( $short, $atts ) use ( &$mails ) {
	$mails[] = $atts;
	return true;
};
$on_sent = static function ( $data ) use ( &$fired ) {
	$fired[] = $data;
};
add_filter( 'pre_wp_mail', $catch, 10, 2 );
add_action( 'lcw_contact_form_sent', $on_sent );

$saved_ip               = $_SERVER['REMOTE_ADDR'] ?? null;
$_SERVER['REMOTE_ADDR'] = '203.0.113.77';
$rate::reset( 'contact' );

$send = static function ( array $params, string $nonce ) {
	$request = new WP_REST_Request( 'POST', '/lcw/v1/contact' );
	$request->set_header( 'X-WP-Nonce', $nonce );
	$request->set_body_params( $params );
	return rest_do_request( $request );
};
$nonce = wp_create_nonce( 'wp_rest' );
$valid = array( 'name' => 'Аня', 'contact' => 'anna@example.com', 'message' => 'Есть ли SPF для детей?', 'post_id' => $contacts_page ? $contacts_page->ID : 0, 'widget_id' => $widget_id );

$check( 'route registered', isset( rest_get_server()->get_routes()['/lcw/v1/contact'] ) );
$check( 'bad nonce: 403, nothing sent', 403 === $send( $valid, 'nope' )->get_status() && ! $mails );
$res = $send( $valid + array( 'website' => 'http://spam.example' ), $nonce );
$check( 'honeypot: 200 for the bot, nothing sent', 200 === $res->get_status() && ! $mails && ! $fired );
$res    = $send( array( 'name' => ' ', 'contact' => '' ), $nonce );
$fields = $res->as_error() ? ( $res->as_error()->get_error_data()['fields'] ?? array() ) : array();
$check( 'empty fields: 400 with both fields required', 400 === $res->get_status() && array( 'name' => 'required', 'contact' => 'required' ) === $fields, wp_json_encode( $fields ) );
$res    = $send( array( 'name' => 'Аня', 'contact' => 'anna@' ), $nonce );
$fields = $res->as_error() ? ( $res->as_error()->get_error_data()['fields'] ?? array() ) : array();
$check( 'invalid e-mail: 400 contact invalid', 400 === $res->get_status() && array( 'contact' => 'invalid' ) === $fields );
$res = $send( array( 'name' => 'Аня', 'contact' => '12 ab 34' ), $nonce );
$check( 'invalid phone: 400', 400 === $res->get_status() && ! $mails );

$res = $send( $valid, $nonce );
$check( 'valid: 200', 200 === $res->get_status(), (string) $res->get_status() );
$mail = $mails[0] ?? array();
$check( 'one e-mail to the admin address (recipient left empty)', 1 === count( $mails ) && array( get_option( 'admin_email' ) ) === (array) $mail['to'], wp_json_encode( $mail['to'] ?? null ) );
$check( 'subject from the widget default', 'Сообщение с сайта LoveCosmetics' === ( $mail['subject'] ?? '' ), (string) ( $mail['subject'] ?? '' ) );
$check( 'body has name, contact, message and page', str_contains( (string) ( $mail['message'] ?? '' ), 'Аня' ) && str_contains( $mail['message'], 'anna@example.com' ) && str_contains( $mail['message'], 'SPF для детей' ) && str_contains( $mail['message'], '/contacts/' ) );
$check( 'Reply-To the visitor', in_array( 'Reply-To: Аня <anna@example.com>', (array) ( $mail['headers'] ?? array() ), true ) );
$check( 'action lcw_contact_form_sent fired with the data', 1 === count( $fired ) && 'anna@example.com' === $fired[0]['contact'] );
$check( 'nothing stored as a post or comment', ! get_posts( array( 'post_type' => 'any', 's' => 'SPF для детей', 'post_status' => 'any', 'fields' => 'ids' ) ) );

$recipients = $ns . 'Forms\\Contact_Mail';
$check( 'recipient list: valid addresses only', array( 'shop@example.com', 'b@example.com' ) === $recipients::recipients( 'shop@example.com, nope, b@example.com' ) );
$check( 'recipient list: fallback to admin e-mail', array( get_option( 'admin_email' ) ) === $recipients::recipients( 'nope' ) );

for ( $i = 0; $i < 5; $i++ ) {
	$last = $send( $valid, $nonce );
}
$check( 'rate limit: 429 after 5 messages from one IP', 429 === $last->get_status(), (string) $last->get_status() );
$rate::reset( 'contact' );

remove_filter( 'pre_wp_mail', $catch, 10 );
remove_action( 'lcw_contact_form_sent', $on_sent );
if ( null === $saved_ip ) {
	unset( $_SERVER['REMOTE_ADDR'] );
} else {
	$_SERVER['REMOTE_ADDR'] = $saved_ip;
}

/* ── Map address ─────────────────────────────────────────────────── */

WP_CLI::log( 'Map embed address' );
$cases = array(
	'https://yandex.ru/map-widget/v1/?um=constructor%3Aabc&source=constructor' => 'https://yandex.ru/map-widget/v1/?um=constructor%3Aabc&source=constructor',
	'http://yandex.by/map-widget/v1/?ll=27.5,53.9'                         => 'https://yandex.by/map-widget/v1/?ll=27.5,53.9',
	'<iframe src="https://www.google.com/maps/embed?pb=!1m18" width="600"></iframe>' => 'https://www.google.com/maps/embed?pb=!1m18',
	'https://www.openstreetmap.org/export/embed.html?bbox=27.5'           => 'https://www.openstreetmap.org/export/embed.html?bbox=27.5',
	'//maps.google.com/maps?q=minsk&output=embed'                          => 'https://maps.google.com/maps?q=minsk&output=embed',
	'https://evilgoogle.com/maps'                                         => '',
	'https://google.com.evil.example/maps'                                => '',
	'javascript:alert(1)//yandex.ru'                                      => '',
	'https://user:pass@yandex.ru/map'                                     => '',
	'ftp://yandex.ru/map'                                                 => '',
	'<iframe src="https://evil.example/x"></iframe>'                      => '',
	''                                                                    => '',
);
foreach ( $cases as $in => $out ) {
	$got = $map::sanitize( $in );
	$check( 'map: ' . ( '' === $in ? '(empty)' : mb_substr( $in, 0, 50 ) ) . ' → ' . ( '' === $out ? 'rejected' : 'kept' ), $out === $got, $got );
}

$spec     = json_decode( (string) file_get_contents( '/pages/contacts.json' ), true );
$contacts = array_column( $spec['sections'] ?? array(), 'settings', 'widget' )['lc-contacts'] ?? array();
$embed    = (string) ( $contacts['map_embed'] ?? '' );
$check( 'contacts page: map embed is on and its address is kept', 'embed' === ( $contacts['map_mode'] ?? '' ) && '' !== $embed && $embed === $map::sanitize( $embed ), $embed );

/* ── 404 page ────────────────────────────────────────────────────── */

WP_CLI::log( '404 page routing' );
global $wp_query;
$saved_404  = get_option( $nf_set::OPTION, null );
$nf_page    = get_page_by_path( 'lc-not-found-draft' );
$theme_tpl  = '/theme/404.php';
$plugin_tpl = LCW_DIR . $nf::TEMPLATE;
$check( '404 page exists (build pages/not-found.json)', (bool) $nf_page );

$wp_query->init();
$wp_query->set_404();
update_option( $nf_set::OPTION, 0 );
$check( 'no page set: theme 404 template kept', $theme_tpl === $nf::template( $theme_tpl ) && 0 === $nf::current_page() );
$check( 'no page set: robots untouched', array() === $nf::robots( array() ) );
if ( $nf_page ) {
	update_option( $nf_set::OPTION, $nf_page->ID );
	$check( 'page set + 404: plugin template', $plugin_tpl === $nf::template( $theme_tpl ) && $nf_page->ID === $nf::current_page() );
	$check( 'page set + 404: noindex', ! empty( $nf::robots( array() )['noindex'] ) );
	$check( 'page set + 404: content has the 404 widget', str_contains( $nf::html(), 'lc-e404' ) );
	$wp_query->init();
	$check( 'page set, not a 404: template untouched', $theme_tpl === $nf::template( $theme_tpl ) && 0 === $nf::current_page() );
	$wp_query->set_404();
	$draft = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'lc test 404 draft', 'post_status' => 'draft' ) );
	update_option( $nf_set::OPTION, $draft );
	$check( 'unpublished page: ignored', $theme_tpl === $nf::template( $theme_tpl ) );
	wp_delete_post( $draft, true );
}
$check( 'setting sanitised to an id', 12 === $nf_set::sanitize( '12abc' ) && 0 === $nf_set::sanitize( array( 1 ) ) && 0 === $nf_set::sanitize( -5 ) );
null === $saved_404 ? delete_option( $nf_set::OPTION ) : update_option( $nf_set::OPTION, $saved_404 );
$wp_query->init();

/* ── Catalog search ──────────────────────────────────────────────── */

WP_CLI::log( 'Catalog search' );
$saved_get = $_GET;
$_GET      = array( 'q' => " сыворотка <b>\n", 'orderby' => 'price' );
$r         = $request_c::from_globals( array(), $query_c::orders(), 'popularity', true );
$check( 'request reads ?q= (cleaned)', 'сыворотка' === $r->search, $r->search );
$check( 'search ignored when the widget does not use it', '' === $request_c::from_globals( array(), $query_c::orders(), 'popularity' )->search );
$args = $r->query_args();
$check( 'links keep the query (URL-encoded)', rawurlencode( 'сыворотка' ) === ( $args['q'] ?? '' ) && 'price' === $args['orderby'] );
$check( 'hidden form fields keep the plain query', 'сыворотка' === ( $r->form_args()['q'] ?? '' ) );
$check( 'search is not a filter chip', ! $r->is_filtered() );

$base  = array( 'category' => array(), 'brand' => array(), 'sale' => false, 'hide_oos' => false );
$all   = $query_c::run( $base, $r, 12 );
$found = $query_c::run( $base + array( 'search' => $r->search ), $r, 12 );
$check( 'query runs WP search with the term', 'сыворотка' === $found->get( 's' ) );
$check( 'search narrows the products', $found->found_posts > 0 && $found->found_posts < $all->found_posts, $found->found_posts . ' of ' . $all->found_posts );
$titles_ok = true;
foreach ( $found->posts as $post ) {
	$hay = mb_strtolower( $post->post_title . ' ' . $post->post_excerpt . ' ' . $post->post_content );
	$titles_ok = $titles_ok && str_contains( $hay, 'сыворотк' );
}
$check( 'every result mentions the term', $titles_ok );
$_GET = array( 'q' => 'zzqqxx-nothing' );
$none = $query_c::run( $base + array( 'search' => 'zzqqxx-nothing' ), $request_c::from_globals( array(), $query_c::orders(), 'popularity', true ), 12 );
$check( 'nonsense query: nothing found', 0 === (int) $none->found_posts );
$_GET = $saved_get;

$search_page = get_page_by_path( 'lc-search-draft' );
$check( 'search page exists (build pages/search.json)', (bool) $search_page );

/* ── Header search target ────────────────────────────────────────── */

WP_CLI::log( 'Header search target' );
$default = $target_c::for_page( '' );
$check( 'no page: WooCommerce product search on the home URL', home_url( '/' ) === $default->action && 's' === $default->field && array( 'post_type' => 'product' ) === $default->hidden );
$page = $target_c::for_page( 'https://shop.example/poisk/?lang=ru&q=old' );
$check( 'page set: form goes to the page with ?q=', 'https://shop.example/poisk/' === $page->action && 'q' === $page->field && array( 'lang' => 'ru' ) === $page->hidden );
$check( 'hint link to the page', 'https://shop.example/poisk/?lang=ru&q=SPF%2050' === $page->url( 'SPF 50' ), $page->url( 'SPF 50' ) );

$template = get_page_by_path( 'lc-site-header', OBJECT, 'elementor_library' );
if ( $template && $search_page ) {
	$html = (string) \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template->ID );
	$check( 'site header form posts to the search page with q', str_contains( $html, 'action="' . get_permalink( $search_page ) . '"' ) && str_contains( $html, 'name="q"' ), 'header not rendered or other action' );
} else {
	$check( 'site header template and search page exist', false );
}

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
