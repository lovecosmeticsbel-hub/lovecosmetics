<?php
/**
 * Writes compiled Elementor data into a WordPress page, or into an Elementor template when the
 * spec says "post_type": "elementor_library" (with "template_type", e.g. "container"). New pages
 * are created as drafts by default; an existing one (matched by slug) is only overwritten when
 * explicitly allowed, so working pages of the shop are never replaced by accident.
 * Optional "content": the page's text to keep (e.g. a WooCommerce shortcode).
 */

namespace LoveCosmetics\Widgets\Page_Builder;

defined( 'ABSPATH' ) || exit;

final class Page_Writer {

	/**
	 * @return array{id:int,missing:string[]}|\WP_Error Page id and references that did not resolve.
	 */
	public static function write( array $spec, bool $overwrite = false ) {
		$title = sanitize_text_field( $spec['title'] ?? '' );
		$slug  = sanitize_title( $spec['slug'] ?? $title );
		if ( '' === $title || '' === $slug ) {
			return new \WP_Error( 'lcw_spec', __( 'В описании страницы нет title/slug.', 'lovecosmetics-widgets' ) );
		}

		$type     = 'elementor_library' === ( $spec['post_type'] ?? 'page' ) ? 'elementor_library' : 'page';
		$existing = get_page_by_path( $slug, OBJECT, $type );
		if ( $existing && ! $overwrite ) {
			return new \WP_Error( 'lcw_exists', sprintf( /* translators: %s slug */ __( 'Страница «%s» уже есть. Нужен явный флаг перезаписи.', 'lovecosmetics-widgets' ), $slug ) );
		}

		$status = in_array( $spec['status'] ?? 'draft', array( 'draft', 'publish', 'private' ), true ) ? $spec['status'] : 'draft';
		$postarr = array(
			'post_type'   => $type,
			'post_title'  => $title,
			'post_name'   => $slug,
			'post_status' => $status,
		);
		if ( $existing ) {
			// wp_insert_post() sets an empty date to now: a rebuild keeps the page's publication date.
			$postarr += array( 'ID' => $existing->ID, 'post_date' => $existing->post_date, 'post_date_gmt' => $existing->post_date_gmt );
		}
		$id = $existing || 'page' === $type ? wp_insert_post( wp_slash( $postarr ), true ) : self::create_template( $postarr, (string) ( $spec['template_type'] ?? 'container' ) );
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		$document = \Elementor\Plugin::$instance->documents->get( $id, false );
		if ( ! $document ) {
			return new \WP_Error( 'lcw_document', __( 'Elementor не открыл документ.', 'lovecosmetics-widgets' ) );
		}
		// Document::save() stores _elementor_data, edit mode, version and regenerates CSS like the editor does.
		$document->set_is_built_with_elementor( true );
		$resolver         = new Ref_Resolver();
		$spec['sections'] = $resolver->resolve( (array) ( $spec['sections'] ?? array() ) );
		$settings = 'page' === $type
			? array( 'template' => $spec['template'] ?? 'elementor_header_footer', 'hide_title' => 'yes', 'post_status' => $status )
			: array( 'post_status' => $status );
		$document->save(
			array(
				'elements' => Spec_Compiler::compile( $spec ),
				'settings' => $settings,
			)
		);
		self::keep_content( (int) $id, $spec );
		return array( 'id' => (int) $id, 'missing' => $resolver->missing() );
	}

	/**
	 * "content" in the spec: the page's own text after the build (Elementor's save replaces it with
	 * a rendered copy). WooCommerce pages keep their shortcode, so they still work without Elementor.
	 */
	private static function keep_content( int $id, array $spec ): void {
		if ( isset( $spec['content'] ) ) {
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => (string) $spec['content'] ) ) );
		}
	}

	/** A new Elementor template through Elementor (sets its type and library taxonomy). */
	private static function create_template( array $postarr, string $template_type ) {
		$document = \Elementor\Plugin::$instance->documents->create( $template_type, $postarr );
		if ( is_wp_error( $document ) ) {
			return $document;
		}
		return $document ? (int) $document->get_main_id() : new \WP_Error( 'lcw_template', __( 'Elementor не создал шаблон.', 'lovecosmetics-widgets' ) );
	}
}
