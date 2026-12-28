<?php
/**
 * Product edit screen: «Состав» and «Применение» under the description, «Распределить текст по полям»,
 * «Подобрать характеристики», hints about empty fields and a compact «Атрибуты» tab.
 * Everything is saved by the product's own «Обновить»; one request is made only when a button is pressed.
 */

namespace LoveCosmetics\Widgets\Product_Editor;

use LoveCosmetics\Widgets\Characteristics\Registry;
use LoveCosmetics\Widgets\Characteristics\Suggester;
use LoveCosmetics\Widgets\Characteristics\Terms;
use LoveCosmetics\Widgets\Gift_Cards\Catalog;
use LoveCosmetics\Widgets\Product_Content\Applicability;
use LoveCosmetics\Widgets\Product_Content\Product_Fields;
use LoveCosmetics\Widgets\Product_Content\Review;
use LoveCosmetics\Widgets\Product_Content\Section_Parser;

defined( 'ABSPATH' ) || exit;

final class Product_Editor {

	public const ACTION = 'lcw_product_assist';

	/** Bigger lists keep WooCommerce's own search by request. */
	private const MAX_TERMS = 600;

	public static function register_hooks(): void {
		add_action( 'edit_form_after_editor', array( self::class, 'render' ) );
		add_action( 'woocommerce_process_product_meta', array( self::class, 'save' ) );
		// After the attributes are saved.
		add_action( 'woocommerce_process_product_meta', array( self::class, 'save_review' ), 100 );
		add_action( 'woocommerce_product_options_attributes', array( self::class, 'row_templates' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ), 20 );
		add_action( 'wp_ajax_' . self::ACTION, array( self::class, 'assist' ) );
	}

	/** Field name in the form => editor title and hint. */
	private static function boxes(): array {
		return array(
			Product_Fields::COMPOSITION => array( __( 'Состав', 'lovecosmetics-widgets' ), __( 'Список ингредиентов, как на упаковке. Вкладка «Состав» на сайте.', 'lovecosmetics-widgets' ) ),
			Product_Fields::USAGE       => array( __( 'Способ применения', 'lovecosmetics-widgets' ), __( 'Каждый шаг с новой строки. Вкладка «Применение» на сайте.', 'lovecosmetics-widgets' ) ),
		);
	}

	public static function render( \WP_Post $post ): void {
		if ( 'product' !== $post->post_type ) {
			return;
		}
		echo '<div id="lcw-product" class="lcw-product">';
		echo '<div class="lcw-product__bar"><button type="button" class="button button-primary" data-lcw-split>' . esc_html__( 'Распределить текст по полям', 'lovecosmetics-widgets' ) . '</button> ';
		echo '<button type="button" class="button" data-lcw-suggest>' . esc_html__( 'Подобрать характеристики', 'lovecosmetics-widgets' ) . '</button> ';
		echo '<span class="lcw-product__hint">' . esc_html__( 'Вставьте в описание весь текст с сайта производителя и нажмите «Распределить».', 'lovecosmetics-widgets' ) . '</span></div>';
		echo '<div class="lcw-product__status" data-lcw-status aria-live="polite"></div>';
		self::render_review( $post->ID );
		echo '<div class="lcw-product__fields" data-lcw-cosmetic>';
		$legacy = Section_Parser::parse( $post->post_content )['found'];
		foreach ( self::boxes() as $field => [ $title, $hint ] ) {
			$value = Product_Fields::get( $post->ID, $field );
			echo '<div class="lcw-product__field"><h3><label for="lcw_' . esc_attr( $field ) . '">' . esc_html( $title ) . '</label></h3>';
			wp_editor(
				(string) $value,
				'lcw_' . $field,
				array(
					'textarea_name' => 'lcw_' . $field,
					'textarea_rows' => 7,
					'media_buttons' => false,
					'teeny'         => true,
					'tinymce'       => array( 'toolbar1' => 'bold,italic,bullist,numlist,link,unlink,removeformat', 'toolbar2' => '', 'statusbar' => false ),
					'quicktags'     => array( 'buttons' => 'strong,em,link,ul,ol,li' ),
				)
			);
			if ( null === $value && in_array( $field, $legacy, true ) ) {
				$hint = __( 'Поле ещё не заполнено: на сайте этот раздел берётся из описания. Нажмите «Распределить текст по полям».', 'lovecosmetics-widgets' );
			}
			echo '<p class="description">' . esc_html( $hint ) . '</p></div>';
		}
		echo '</div></div>';
	}

	private static function render_review( int $product_id ): void {
		$reasons = Review::get( $product_id );
		echo '<div class="lcw-product__review">';
		if ( $reasons ) {
			echo '<details><summary>' . esc_html__( 'Нужна ручная проверка', 'lovecosmetics-widgets' ) . ' (' . count( $reasons ) . ')</summary><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $reasons ) ) . '</li></ul>'
				. '<label><input type="checkbox" name="lcw_review_checked" value="1"> ' . esc_html__( 'Проверено, оставить как есть', 'lovecosmetics-widgets' ) . '</label></details>';
		}
		echo '<label><input type="checkbox" name="lcw_not_cosmetic" value="1" data-lcw-not-cosmetic' . checked( '1', get_post_meta( $product_id, Applicability::PRODUCT_META, true ), false ) . '> ' . esc_html__( 'Аксессуар: состав, применение и характеристики косметики не нужны', 'lovecosmetics-widgets' ) . '</label></div>';
	}

	/** Same save as below, after WooCommerce has stored the attributes. */
	public static function save_review( int $post_id ): void {
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked by WooCommerce.
		if ( isset( $_POST['lcw_composition'] ) ) { // The form has our fields.
			if ( isset( $_POST['lcw_not_cosmetic'] ) ) {
				update_post_meta( $post_id, Applicability::PRODUCT_META, '1' );
			} else {
				delete_post_meta( $post_id, Applicability::PRODUCT_META );
			}
		}
		if ( isset( $_POST['lcw_review_checked'] ) ) {
			Review::mark_checked( $post_id );
		} else {
			Review::refresh( $post_id );
		}
		// phpcs:enable
	}

	/** Runs inside WooCommerce's product save: its nonce and capability are already checked. */
	public static function save( int $post_id ): void {
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( array_keys( Product_Fields::META ) as $field ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- see above; sanitized in Product_Fields.
			if ( isset( $_POST[ 'lcw_' . $field ] ) && is_string( $_POST[ 'lcw_' . $field ] ) ) {
				Product_Fields::save( $post_id, $field, wp_unslash( $_POST[ 'lcw_' . $field ] ) );
			}
			// phpcs:enable
		}
	}

	/** Empty rows of the store's attributes, so adding one needs no request. */
	public static function row_templates(): void {
		$view = WC()->plugin_path() . '/includes/admin/meta-boxes/views/html-product-attribute.php';
		if ( ! is_readable( $view ) ) {
			return;
		}
		foreach ( self::offered_taxonomies() as $taxonomy ) {
			$attribute = new \WC_Product_Attribute();
			$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
			$attribute->set_name( $taxonomy );
			$attribute->set_visible( true );
			$i             = '__lcw__'; // Used by the view.
			$metabox_class = array( 'taxonomy', $taxonomy );
			echo '<script type="text/template" data-lcw-row="' . esc_attr( $taxonomy ) . '">';
			include $view;
			echo '</script>';
		}
	}

	public static function enqueue( string $hook ): void {
		$screen = get_current_screen();
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'product' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'lcw-product-editor', LCW_URL . 'assets/css/product-editor.css', array( 'woocommerce_admin_styles' ), (string) filemtime( LCW_DIR . 'assets/css/product-editor.css' ) );
		wp_enqueue_script( 'lcw-product-editor', LCW_URL . 'assets/js/product-editor.js', array( 'jquery', 'wc-enhanced-select', 'wc-admin-product-meta-boxes', 'editor' ), (string) filemtime( LCW_DIR . 'assets/js/product-editor.js' ), true );
		wp_localize_script(
			'lcw-product-editor',
			'lcwProduct',
			array(
				'url'        => admin_url( 'admin-ajax.php' ),
				'action'     => self::ACTION,
				'nonce'      => wp_create_nonce( self::ACTION ),
				'isNew'      => 'post-new.php' === $hook,
				'gift'       => Catalog::category_id(),
				'basic'      => Registry::default_taxonomies(),
				'groups'     => (object) self::groups(),
				'free'       => (object) Applicability::categories(),
				'categories' => (object) Registry::category_lists(),
				'terms'      => (object) self::term_lists(),
				'labels'     => (object) self::labels(),
				'canCreate'  => current_user_can( 'manage_product_terms' ),
				'i18n'       => self::i18n(),
			)
		);
	}

	/** Splits the text and offers characteristics; reads nothing from the product and saves nothing. */
	public static function assist(): void {
		check_ajax_referer( self::ACTION, 'nonce' );
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_send_json_error( array( 'message' => __( 'Недостаточно прав.', 'lovecosmetics-widgets' ) ), 403 );
		}
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- HTML, sanitized by wp_kses_post.
		$read = static fn( string $name ): string => isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? wp_kses_post( wp_unslash( $_POST[ $name ] ) ) : '';
		// phpcs:enable
		$texts = array( 'title' => $read( 'title' ), 'description' => $read( 'description' ), 'composition' => $read( 'composition' ), 'usage' => $read( 'usage' ) );
		$out   = array();
		if ( 'split' === sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) ) ) {
			$parsed       = Section_Parser::parse( $texts['description'] );
			$out['split'] = array(
				'found'       => $parsed['found'],
				'description' => $parsed['description'],
				'composition' => $parsed['composition'],
				'usage'       => $parsed['usage'],
				'notes'       => array_map( array( Section_Parser::class, 'issue_label' ), array_merge( $parsed['issues'], $parsed['notes'] ) ),
			);
			foreach ( $parsed['found'] as $field ) {
				$texts[ $field ] = $parsed[ $field ];
			}
			$texts['description'] = $parsed['description'];
		} else {
			// The composition may still be inside the description.
			$parsed = Section_Parser::parse( $texts['description'] );
			if ( '' === Section_Parser::text( $texts['composition'] ) ) {
				$texts['composition'] = $parsed['composition'];
			}
			$texts['description'] = $parsed['description'];
		}
		wp_send_json_success( $out + array( 'suggest' => Suggester::suggest( $texts ) ) );
	}

	/** Attributes that stand for one another: any size, skin or hair type. @return array<string, string[]> */
	private static function groups(): array {
		$existing = Registry::existing();
		$keys     = array( 'size' => Registry::SIZE, 'actives' => array( 'actives' ), 'type' => array( 'skin', 'hair' ), 'country' => array( 'country' ) );
		return array_map( static fn( $list ) => array_values( array_intersect_key( $existing, array_flip( $list ) ) ), $keys );
	}

	/** @return string[] */
	private static function offered_taxonomies(): array {
		return array_values( array_unique( array_merge( array_values( Registry::existing() ), ...array_values( Registry::category_lists() ) ) ) );
	}

	/** Values of every global attribute for the search without requests: [id, name, other spellings]. */
	private static function term_lists(): array {
		$out     = array();
		$words   = Terms::search_words();
		$actives = Registry::taxonomy( 'actives' );
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => self::MAX_TERMS + 1 ) );
			if ( is_wp_error( $terms ) || count( $terms ) > self::MAX_TERMS ) {
				continue;
			}
			$out[ $taxonomy ] = array_map(
				static function ( \WP_Term $term ) use ( $taxonomy, $actives, $words ): array {
					$name = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
					return array( (int) $term->term_id, $name, $taxonomy === $actives ? ( $words[ Registry::key( $name ) ] ?? '' ) : '' );
				},
				$terms
			);
		}
		return $out;
	}

	private static function labels(): array {
		$out = array();
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			$out[ $taxonomy ] = wc_attribute_label( $taxonomy );
		}
		return $out;
	}

	private static function i18n(): array {
		return array(
			'description'  => __( 'Описание', 'lovecosmetics-widgets' ),
			'short'        => __( 'Краткое описание', 'lovecosmetics-widgets' ),
			'composition'  => __( 'Состав', 'lovecosmetics-widgets' ),
			'usage'        => __( 'Способ применения', 'lovecosmetics-widgets' ),
			'brand'        => __( 'Бренд', 'lovecosmetics-widgets' ),
			'local'        => __( 'Текстовые атрибуты', 'lovecosmetics-widgets' ),
			'missing'      => __( 'Не заполнено:', 'lovecosmetics-widgets' ),
			'complete'     => __( 'Все основные поля заполнены', 'lovecosmetics-widgets' ),
			'splitTitle'   => __( 'Распределить текст по полям', 'lovecosmetics-widgets' ),
			'suggestTitle' => __( 'Характеристики из текста', 'lovecosmetics-widgets' ),
			'apply'        => __( 'Применить', 'lovecosmetics-widgets' ),
			'applyAll'     => __( 'Принять все', 'lovecosmetics-widgets' ),
			'cancel'       => __( 'Отмена', 'lovecosmetics-widgets' ),
			'filled'       => __( 'Поле уже заполнено. Отметьте, чтобы заменить.', 'lovecosmetics-widgets' ),
			'shortened'    => __( 'Найденные разделы будут убраны из описания.', 'lovecosmetics-widgets' ),
			'nothing'      => __( 'В описании не найдены заголовки «Состав» и «Применение». Добавьте их перед нужным текстом и повторите.', 'lovecosmetics-widgets' ),
			'noDesc'       => __( 'Сначала вставьте текст в описание.', 'lovecosmetics-widgets' ),
			'noSuggest'    => __( 'Новых характеристик в тексте не найдено.', 'lovecosmetics-widgets' ),
			'unknown'      => __( 'Есть в тексте, но нет в списках значений (добавьте вручную, если нужно):', 'lovecosmetics-widgets' ),
			'check'        => __( 'Проверьте:', 'lovecosmetics-widgets' ),
			'empty'        => __( 'пусто', 'lovecosmetics-widgets' ),
			'done'         => __( 'Готово. Проверьте и нажмите «Обновить» или «Опубликовать».', 'lovecosmetics-widgets' ),
			'undo'         => __( 'Вернуть тексты', 'lovecosmetics-widgets' ),
			'error'        => __( 'Не получилось. Обновите страницу и попробуйте ещё раз.', 'lovecosmetics-widgets' ),
			'create'       => __( 'Создать значение', 'lovecosmetics-widgets' ),
			'select'       => __( 'Выберите значения', 'lovecosmetics-widgets' ),
			'noResults'    => __( 'Ничего не найдено', 'lovecosmetics-widgets' ),
		);
	}
}
