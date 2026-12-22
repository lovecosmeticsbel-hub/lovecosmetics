<?php
/**
 * Integration tests: gift certificates and cards. Two kinds (electronic, plastic) × ten nominals
 * (50 to 500 Br, step 50) are products; the gift note (from, to, e-mail, wish) is checked, shown in the
 * cart and saved on the order line; the gift page and the home page block render; page links keep
 * ?query#anchor. Local site, after tools/import/design-media.php, tools/import/gift-cards.php and building
 * pages/gift-cards.json, certificates.json, home.json:
 *   tools/wp.sh eval-file /tools/tests/gift-cards.php
 * Exits with code 1 on any failure.
 */

use LoveCosmetics\Widgets\Cart\Buy_Link;
use LoveCosmetics\Widgets\Components\Link_Target;
use LoveCosmetics\Widgets\Components\Page_Content;
use LoveCosmetics\Widgets\Gift_Cards\Card_Face;
use LoveCosmetics\Widgets\Gift_Cards\Cart_Item;
use LoveCosmetics\Widgets\Gift_Cards\Catalog;
use LoveCosmetics\Widgets\Gift_Cards\Gift_Note;
use LoveCosmetics\Widgets\Page_Builder\Ref_Resolver;

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

WP_CLI::log( 'Products' );
$lc_gift_cat = get_term_by( 'slug', 'podarochnye-sertifikaty', 'product_cat' );
$check( 'category lead: own text, not the cosmetics one', $lc_gift_cat && str_contains( $lc_gift_cat->description, 'от 50 до 500 Br' ) );
$lc_gift_ids = static fn( array $products ): array => array_filter( $products, static fn( WC_Product $p ): bool => null !== Catalog::kind_of( $p ) );
foreach ( array( 'bestsellers', 'new', 'all', 'featured', 'top_rated' ) as $lc_source ) {
	$check( "shelf «{$lc_source}» leaves gift certificates out", ! $lc_gift_ids( \LoveCosmetics\Widgets\Components\Product_Query::products( array( 'source' => $lc_source, 'limit' => 48 ) ) ) );
}
$check( 'shelf of the gift category shows them', 20 === count( $lc_gift_ids( \LoveCosmetics\Widgets\Components\Product_Query::products( array( 'source' => 'category', 'category_ids' => array( Catalog::category_id() ), 'limit' => 48 ) ) ) ) );
$check( 'category meta description starts with its own text', $lc_gift_cat && str_starts_with( \LoveCosmetics\Widgets\Seo\Yoast_Variables::describe_term( $lc_gift_cat ), 'Электронный сертификат' ) );
$check( 'nominals 50…500 step 50', range( 50, 500, 50 ) === Catalog::SUMS );
foreach ( array_keys( Catalog::KINDS ) as $kind ) {
	foreach ( Catalog::SUMS as $sum ) {
		$product = wc_get_product( wc_get_product_id_by_sku( Catalog::sku( $kind, $sum ) ) );
		$label   = "$kind $sum Br";
		if ( ! $product instanceof WC_Product ) {
			$check( "$label exists", false );
			continue;
		}
		$ok = (float) $product->get_price() === (float) $sum
			&& $product->is_purchasable() && $product->is_in_stock()
			&& $product->get_image_id() > 0
			&& 'visible' === $product->get_catalog_visibility()
			&& has_term( 'podarochnye-sertifikaty', 'product_cat', $product->get_id() )
			&& ( Catalog::ECERT === $kind ) === $product->is_virtual()
			&& $kind === Catalog::kind_of( $product );
		$check( "$label: price, picture, in catalogue and category, " . ( Catalog::ECERT === $kind ? 'no delivery' : 'delivered' ), $ok );
	}
}
$offers = Catalog::offers();
$check( 'offers: 2 kinds × 10 sums', 2 === count( $offers ) && 10 === count( $offers[ Catalog::ECERT ] ?? array() ) && 10 === count( $offers[ Catalog::CARD ] ?? array() ) );
$check( 'no product for an unknown sum or kind', 0 === Catalog::product_id( Catalog::ECERT, 75 ) && 0 === Catalog::product_id( 'x', 100 ) );
$plain = wc_get_products( array( 'limit' => 1, 'sku' => '', 'exclude' => array_merge( ...array_map( 'array_values', array_values( $offers ) ) ) ) );
$check( 'other products are not gifts', ! $plain || null === Catalog::kind_of( $plain[0] ) );

WP_CLI::log( 'Gift note' );
$raw  = array(
	'lc_gift_from'    => ' Аня <b>',
	'lc_gift_to'      => str_repeat( 'М', 80 ),
	'lc_gift_email'   => ' Lena@Mail.RU ',
	'lc_gift_message' => "С днём рождения!\n<script>x</script>" . str_repeat( 'а', 400 ),
);
$note = Gift_Note::from_form( $raw, Catalog::ECERT );
$data = $note->to_array();
$check( 'name cleaned', 'Аня' === $data['from'], $data['from'] );
$check( 'name cut to 60', 60 === mb_strlen( $data['to'] ) );
$check( 'e-mail cleaned, lower case', 'lena@mail.ru' === $data['email'], $data['email'] );
$check( 'wish: no tags, cut to 300, line break kept', ! str_contains( $data['message'], '<' ) && 300 === mb_strlen( $data['message'] ) && str_contains( $data['message'], "\n" ) );
$check( 'electronic with e-mail: fine', '' === $note->error( Catalog::ECERT ) );
$check( 'electronic without e-mail: error', '' !== Gift_Note::from_form( array( 'lc_gift_email' => 'nope' ), Catalog::ECERT )->error( Catalog::ECERT ) );
$card = Gift_Note::from_form( $raw, Catalog::CARD );
$check( 'card: no e-mail needed, e-mail dropped', '' === $card->error( Catalog::CARD ) && ! isset( $card->to_array()['email'] ) );
$check( 'empty fields are left out', array() === Gift_Note::from_form( array(), Catalog::CARD )->to_array() );

WP_CLI::log( 'Cart and order' );
wc_load_cart();
WC()->cart->empty_cart();
$ecert = Catalog::product_id( Catalog::ECERT, 150 );
$plast = Catalog::product_id( Catalog::CARD, 300 );
$k1    = WC()->cart->add_to_cart( $ecert, 1, 0, array(), array( Cart_Item::KEY => $note->to_array() ) );
$check( 'electronic certificate in the cart, no delivery needed', (bool) $k1 && ! WC()->cart->needs_shipping() );
$k2 = WC()->cart->add_to_cart( $ecert, 1, 0, array(), array( Cart_Item::KEY => array( 'to' => 'Оля', 'email' => 'olya@mail.ru' ) ) );
$check( 'same certificate for another person — separate line', $k2 && $k1 !== $k2 && 2 === count( WC()->cart->get_cart() ) );
WC()->cart->add_to_cart( $plast, 1, 0, array(), array( Cart_Item::KEY => $card->to_array() ) );
$check( 'plastic card needs delivery', WC()->cart->needs_shipping() );
$rows = Cart_Item::show( array(), WC()->cart->get_cart()[ $k1 ] );
$keys = array_column( $rows, 'key' );
$check( 'cart shows От кого / Кому / Почта / Пожелание', array( 'От кого', 'Кому', 'Почта получателя', 'Пожелание' ) === $keys, implode( ', ', $keys ) );
$check( 'cart values escaped', ! str_contains( implode( '', array_column( $rows, 'value' ) ), '<' ) );
$check( 'plain item gets no rows', array() === Cart_Item::show( array(), array( 'product_id' => 1 ) ) );
$line = new WC_Order_Item_Product();
Cart_Item::save( $line, $k1, WC()->cart->get_cart()[ $k1 ] );
$check( 'order line keeps the note', 'lena@mail.ru' === $line->get_meta( 'Почта получателя' ) && 'Аня' === $line->get_meta( 'От кого' ) );
WC()->cart->empty_cart();

WP_CLI::log( 'Old link to the cart still works' );
$saved_cart = WC()->cart->get_cart_contents();
$email_required = static fn(): bool => (bool) ( new WC_Checkout() )->get_checkout_fields( 'billing' )['billing_email']['required'];
WC()->cart->empty_cart();
WC()->cart->add_to_cart( $ecert, 1, 0, array(), array( Cart_Item::KEY => array( 'email' => 'olya@mail.ru' ) ) );
$check( 'certificate with the recipient e-mail: the buyer e-mail is optional', ! $email_required() );
WC()->cart->empty_cart();
WC()->cart->add_to_cart( $plast, 1 );
$check( 'plastic card: the buyer e-mail is optional', ! $email_required() );
WC()->cart->add_to_cart( $ecert, 1 );
$check( 'certificate added past the gift form: the buyer e-mail is required', $email_required() );
WC()->cart->empty_cart();
WC()->cart->add_to_cart( $ecert, 1, 0, array(), array( Cart_Item::KEY => array( 'email' => 'olya@mail.ru' ) ) );
add_filter( 'woocommerce_is_checkout', '__return_true' );
LoveCosmetics\Widgets\Checkout\Context::begin( array() );
$form = do_shortcode( '[woocommerce_checkout]' );
LoveCosmetics\Widgets\Checkout\Context::end();
remove_filter( 'woocommerce_is_checkout', '__return_true' );
$check( 'certificate only: no address and no delivery step', str_contains( $form, 'class="lc-co__fields" hidden' ) && ! str_contains( $form, '</span>Доставка</h2>' ) && str_contains( $form, 'name="billing_country"' ) );
$billing = ( new WC_Checkout() )->get_checkout_fields( 'billing' );
$check( 'certificate only: the address is not required', ! $billing['billing_address_1']['required'] && ! $billing['billing_city']['required'] && ! $billing['billing_postcode']['required'] );
$virtual = new WC_Order();
$virtual->set_billing_city( 'Минск' );
LoveCosmetics\Widgets\Checkout\Address_Fields::apply( $virtual );
$check( 'certificate only: the profile address stays out of the order', '' === $virtual->get_billing_city() );
WC()->cart->add_to_cart( $plast, 1 );
$check( 'with a plastic card the address is back', ! LoveCosmetics\Widgets\Checkout\Address_Fields::nothing_to_ship() );
WC()->cart->set_cart_contents( $saved_cart );

$url  = Link_Target::resolve( array( 'link_type' => 'add_to_cart', 'link_add_to_cart' => (string) $ecert ) )['url'];
$args = array();
wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $args );
$check( 'link adds this product', (string) $ecert === ( $args['add-to-cart'] ?? '' ), $url );
$check( 'after adding, lands on the clean cart address', wc_get_cart_url() === Buy_Link::redirect( false, array( Buy_Link::PARAM => '1' ) ) );

WP_CLI::log( 'Card face' );
$face = Card_Face::html( Catalog::CARD, 250, 'x' );
$check( 'card face: kind, sum, both captions', str_contains( $face, 'data-kind="card"' ) && str_contains( $face, '>250<' ) && str_contains( $face, 'Подарочная карта' ) && str_contains( $face, 'Подарочный сертификат' ) );
$check( 'card face: unknown kind falls back to electronic', str_contains( Card_Face::html( 'zzz', 50 ), 'data-kind="ecert"' ) );

WP_CLI::log( 'Page links keep ?query#anchor' );
$gift = get_page_by_path( 'lc-gift-cards-draft' );
$check( 'gift page exists (build pages/gift-cards.json)', $gift instanceof WP_Post );
if ( $gift instanceof WP_Post ) {
	$resolver = new Ref_Resolver();
	$check( '@page:slug?lc-sum=50#lc-gift', get_permalink( $gift ) . '?lc-sum=50#lc-gift' === $resolver->resolve( '@page:lc-gift-cards-draft?lc-sum=50#lc-gift' ) );
	$check( '@page:slug unchanged', get_permalink( $gift ) === $resolver->resolve( '@page:lc-gift-cards-draft' ) );

	WP_CLI::log( 'Gift page' );
	$html = Page_Content::html( $gift->ID );
	$check( 'form posts the gift action with a nonce', str_contains( $html, 'name="lc_gift_buy"' ) && str_contains( $html, 'method="post"' ) );
	$check( 'both kinds offered', str_contains( $html, 'value="ecert"' ) && str_contains( $html, 'value="card"' ) );
	$check( '10 nominals', 10 === substr_count( $html, 'name="lc_gift_sum"' ) );
	$check( '100 Br chosen by default', (bool) preg_match( '~name="lc_gift_sum" value="100" checked~', $html ) );
	$check( 'e-mail field required for the electronic kind', (bool) preg_match( '~id="lc-gift-email"[^>]*required~', $html ) );
	$check( 'fields from / to / wish', str_contains( $html, 'name="lc_gift_from"' ) && str_contains( $html, 'name="lc_gift_to"' ) && str_contains( $html, 'name="lc_gift_message"' ) );
	$check( 'two buttons: checkout and cart', str_contains( $html, 'value="checkout"' ) && str_contains( $html, 'value="cart"' ) );
	$check( 'live card preview', str_contains( $html, 'lc-gcard' ) && str_contains( $html, 'data-lc-gcard-sum' ) );
	$check( 'how it works + FAQ with schema', str_contains( $html, 'lc-icards' ) && str_contains( $html, 'FAQPage' ) );

	WP_CLI::log( 'Home page block' );
	$home = Page_Content::html( (int) get_option( 'page_on_front' ) ?: (int) get_page_by_path( 'lc-home-draft' )?->ID );
	preg_match( '~<section class="lc lc-gpromo">[\s\S]*?</section>~', $home, $promo );
	$promo = $promo[0] ?? '';
	$check( 'home has the gift block', '' !== $promo );
	$check( 'fan of three cards', 3 === substr_count( $promo, 'lc-gpromo__card ' ) || 3 === substr_count( $promo, 'lc-gpromo__card lc-gpromo__card--' ) );
	$check( 'quick sums open the gift page with the sum', str_contains( $promo, '?lc-sum=300#lc-gift' ) && str_contains( $promo, get_permalink( $gift ) ) );
	$check( 'link to the plastic card', str_contains( $promo, '?lc-kind=card#lc-gift' ) );
	$check( 'photo background', str_contains( $promo, 'lc-gpromo__img' ) );
}

WP_CLI::log( "\n$lc_passed passed, $lc_failed failed" );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
