<?php
/**
 * Tests: a category/brand description with H2 sections drawn as a guide by «LC Текстовый блок»
 * (Content\Guide_Parser, Content\Guide_View): steps, recommendation cards, FAQ accordion.
 *   tools/wp.sh eval-file /tools/tests/category-guide.php
 * Exits with code 1 on any failure.
 */

use LoveCosmetics\Widgets\Content\Guide_Parser;
use LoveCosmetics\Widgets\Content\Guide_View;

defined( 'ABSPATH' ) || exit;

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

// The live description of «Уход за лицом» (product-category/uhod-za-liczom).
$face = '<p>Здесь собран корейский уход за лицом на каждый день: от умывания до защиты от солнца.</p>
<h2>С чего начать уход</h2>
<ol>
<li><a href="/product-category/uhod-za-liczom/ochishhenie/">Очищение</a>. Утром и вечером, мягким средством без трения.</li>
<li><a href="/product-category/uhod-za-liczom/uvlazhnenie/krema-dlya-licza/">Крем</a>. Для сухой кожи плотнее, для жирной лёгкий гель-крем.</li>
<li><a href="/product-category/uhod-za-liczom/zashhita-ot-solncza/">SPF</a>. Утром, последним шагом перед макияжем.</li>
</ol>
<h2>Что добавить под задачу</h2>
<ul>
<li>Не хватает увлажнения: <a href="/product-category/uhod-za-liczom/tonizirovanie/tonery-i-essenczii/">тонер</a> и <a href="/product-category/uhod-za-liczom/maski/tkanevye-maski/">тканевые маски</a>.</li>
<li>Шероховатость: <a href="/product-category/uhod-za-liczom/pilingi/">пилинг</a>, начиная с одного раза в неделю.</li>
</ul>
<h2>Частые вопросы</h2>
<h3>В каком порядке наносить средства?</h3>
<p>От лёгких текстур к плотным.</p>
<h3>Как вводить новое средство?</h3>
<p>По одному.</p>
<p>Если появились жжение или сыпь, смойте средство.</p>';

WP_CLI::log( 'Parser' );
$blocks = Guide_Parser::parse( wpautop( $face ) );
$check( 'blocks: intro, steps, tips, faq', array( 'intro', 'steps', 'tips', 'faq' ) === array_column( $blocks, 'type' ), implode( ',', array_column( $blocks, 'type' ) ) );
$check( 'intro keeps its text', str_contains( $blocks[0]['html'], 'Здесь собран корейский уход' ) );
$check( 'steps: section title', 'С чего начать уход' === $blocks[1]['title'] );
$check( 'steps: three items', 3 === count( $blocks[1]['items'] ) );
$check( 'step title is the category link', '<a href="/product-category/uhod-za-liczom/ochishhenie/">Очищение</a>' === $blocks[1]['items'][0]['title'], $blocks[1]['items'][0]['title'] );
$check( 'step body after the full stop', 'Утром и вечером, мягким средством без трения.' === $blocks[1]['items'][0]['body'], $blocks[1]['items'][0]['body'] );
$check( 'tip title is the label before «:»', 'Не хватает увлажнения' === $blocks[2]['items'][0]['title'] );
$check( 'tip body keeps both links', 2 === substr_count( $blocks[2]['items'][0]['body'], '<a href=' ) && str_contains( $blocks[2]['items'][0]['body'], 'тканевые маски</a>.' ), $blocks[2]['items'][0]['body'] );
$check( 'faq: two questions', 2 === count( $blocks[3]['items'] ) && 'Как вводить новое средство?' === $blocks[3]['items'][1]['question'] );
$check( 'faq: an answer of two paragraphs stays whole', 2 === substr_count( $blocks[3]['items'][1]['answer'], '<p>' ) );

// «Очищение»: link titles before «:», steps without a title, numbered list after a tip list.
$clean = Guide_Parser::parse(
	'<p>Вступление.</p><h2>Что выбрать</h2><ul><li><a href="/a/">Гидрофильное масло</a>: для макияжа и SPF.</li></ul>'
	. '<h2>Двухэтапное очищение</h2><ol><li>Добавьте немного воды, чтобы масло побелело, и смойте.</li></ol>'
);
$check( 'link before «:» is the title, body capitalised', '<a href="/a/">Гидрофильное масло</a>' === $clean[1]['items'][0]['title'] && 'Для макияжа и SPF.' === $clean[1]['items'][0]['body'], $clean[1]['items'][0]['body'] );
$check( 'step without a label: no title, whole text in the body', '' === $clean[2]['items'][0]['title'] && str_starts_with( $clean[2]['items'][0]['body'], 'Добавьте немного воды' ) );

$long = Guide_Parser::parse( '<h2>Советы</h2><ul><li>Если кожа сухая и стянутая после умывания, а крем не помогает: смените очищение.</li></ul>' );
$check( 'a long sentence with «:» is not a title', '' === $long[0]['items'][0]['title'] );
$prose = Guide_Parser::parse( '<h2>О бренде</h2><p>Абзац.</p><ul><li>Пункт</li></ul><p>Ещё абзац.</p>' );
$check( 'mixed section stays prose', 'prose' === $prose[0]['type'] && str_contains( $prose[0]['html'], 'Ещё абзац' ) );
$lead = Guide_Parser::parse( '<h2>Шаги</h2><p>Коротко.</p><ol><li>Раз</li></ol>' );
$check( 'paragraph before a list is the section lead', 'steps' === $lead[0]['type'] && '<p>Коротко.</p>' === $lead[0]['lead'] );
$check( 'text without H2: nothing to structure', array() === Guide_Parser::parse( '<p>Просто текст.</p><ul><li>a</li></ul>' ) && array() === Guide_Parser::parse( '' ) );

WP_CLI::log( 'View' );
$html = Guide_View::render( $blocks );
$check( 'H2 titles kept for search engines', 4 > substr_count( $html, '<h2' ) && 3 === substr_count( $html, '<h2 class="lc-guide__title">' ) );
$check( 'steps are an ordered list with numbers', str_contains( $html, '<ol class="lc-guide__steps"' ) && str_contains( $html, '<span class="lc-guide__num" aria-hidden="true">3</span>' ) );
$check( 'tips are cards', 2 === substr_count( $html, '<li class="lc-guide__tip">' ) );
$check( 'faq is an accordion, first open, questions are H3', 2 === substr_count( $html, '<details class="lc-faq__item"' ) && 1 === substr_count( $html, '<details class="lc-faq__item" open>' ) && str_contains( $html, '<h3 class="lc-faq__q-text">В каком порядке наносить средства?</h3>' ) );
$check( 'every category link kept', 6 === substr_count( $html, '<a href="/product-category/' ) );
$evil = Guide_View::render( Guide_Parser::parse( '<h2>Х</h2><ul><li><a href="/x/" onclick="alert(1)">A</a>: <script>alert(2)</script>текст</li></ul><h2>В</h2><h3>Q<img src=x onerror=alert(3)></h3><p>A</p>' ) );
$check( 'scripts and handlers stripped', ! str_contains( $evil, '<script' ) && ! str_contains( $evil, 'onclick' ) && ! str_contains( $evil, 'onerror' ) );

WP_CLI::log( 'Widget' );
$term = get_term_by( 'slug', 'uhod-za-liczom', 'product_cat' );
if ( $term ) {
	$saved = $term->description;
	global $wpdb;
	$wpdb->update( $wpdb->term_taxonomy, array( 'description' => $face ), array( 'term_id' => $term->term_id, 'taxonomy' => 'product_cat' ) );
	clean_term_cache( $term->term_id, 'product_cat' );
	$render = static function ( array $settings ) {
		$widget = \Elementor\Plugin::$instance->elements_manager->create_element_instance(
			array( 'id' => 'lctest1', 'elType' => 'widget', 'widgetType' => 'lc-text', 'settings' => $settings ),
			array()
		);
		ob_start();
		$widget->render_content();
		return (string) ob_get_clean();
	};
	$term_settings = array( 'source' => 'term', 'term_source' => 'product_cat', 'term_product_cat' => (string) $term->term_id );
	$auto  = $render( $term_settings );
	$plain = $render( $term_settings + array( 'layout' => 'prose' ) );
	$typed = $render( array( 'source' => 'manual', 'content' => $face ) );
	$check( 'category description → guide by default', str_contains( $auto, 'lc-guide__steps' ), substr( wp_strip_all_tags( $auto ), 0, 120 ) );
	$check( '«Обычный текст» keeps the prose', str_contains( $plain, 'lc-prose' ) && ! str_contains( $plain, 'lc-guide' ) );
	$check( 'typed text stays prose (delivery, about pages)', str_contains( $typed, 'lc-prose' ) && ! str_contains( $typed, 'lc-guide' ) );
	$check( 'widget loads the FAQ accordion styles', in_array( 'lcw-w-faq', \Elementor\Plugin::$instance->widgets_manager->get_widget_types( 'lc-text' )->get_style_depends(), true ) );
	$wpdb->update( $wpdb->term_taxonomy, array( 'description' => $saved ), array( 'term_id' => $term->term_id, 'taxonomy' => 'product_cat' ) );
	clean_term_cache( $term->term_id, 'product_cat' );
} else {
	$check( 'category uhod-za-liczom exists locally', false );
}

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
