<?php
/**
 * Resolves portable references in page specs to ids of the current site, so one spec
 * builds the same page locally, on staging and in production (ids differ, slugs do not).
 *
 *   "@product_cat:uhod-za-liczom"  → term id
 *   "@product_brand:klairs"        → term id
 *   "@product:some-product-slug"   → post id
 *   "@page:contacts"               → page permalink (for URL fields); "@page:gifts?lc-sum=50#lc-gift" keeps the tail
 *   "@term_link:product_cat:slug"  → term permalink
 *   "@media:p-hero-serum-cut"      → {id, url} for MEDIA controls (attachment tagged with _lc_media_key)
 */

namespace LoveCosmetics\Widgets\Page_Builder;

defined( 'ABSPATH' ) || exit;

final class Ref_Resolver {

	/** @var string[] Unresolved references, reported back to the caller. */
	private array $missing = array();

	public function resolve( $value ) {
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $k => $v ) {
				$resolved = $this->resolve( $v );
				if ( null !== $resolved ) {
					$out[ $k ] = $resolved;
				}
			}
			return array_is_list( $value ) ? array_values( $out ) : $out;
		}
		if ( ! is_string( $value ) || ! str_starts_with( $value, '@' ) ) {
			return $value;
		}
		$parts = explode( ':', substr( $value, 1 ) );
		$found = match ( $parts[0] ) {
			'product'   => $this->post_id( 'product', $parts[1] ?? '' ),
			'page'      => $this->page_link( $parts[1] ?? '' ),
			'term_link' => $this->term_link( $parts[1] ?? '', $parts[2] ?? '' ),
			'media'     => $this->media( $parts[1] ?? '' ),
			default     => taxonomy_exists( $parts[0] ) ? $this->term_id( $parts[0], $parts[1] ?? '' ) : null,
		};
		if ( null === $found ) {
			$this->missing[] = $value;
		}
		return $found;
	}

	public function missing(): array {
		return array_values( array_unique( $this->missing ) );
	}

	private function term_id( string $taxonomy, string $slug ): ?string {
		$term = get_term_by( 'slug', $slug, $taxonomy );
		return $term ? (string) $term->term_id : null;
	}

	private function term_link( string $taxonomy, string $slug ): ?string {
		$term = get_term_by( 'slug', $slug, $taxonomy );
		$link = $term ? get_term_link( $term ) : null;
		return is_string( $link ) ? $link : null;
	}

	private function post_id( string $type, string $slug ): ?string {
		$post = get_page_by_path( $slug, OBJECT, $type );
		return $post ? (string) $post->ID : null;
	}

	/** "slug" or "slug?query#anchor": the tail after the slug is added to the permalink. */
	private function page_link( string $ref ): ?string {
		$slug = strtok( $ref, '?#' );
		$tail = substr( $ref, strlen( (string) $slug ) );
		$post = get_page_by_path( (string) $slug, OBJECT, 'page' );
		if ( ! $post ) {
			return null;
		}
		$url = (string) get_permalink( $post );
		if ( '' === $tail ) {
			return $url;
		}
		[ $query, $anchor ] = array_pad( explode( '#', $tail, 2 ), 2, '' );
		$args = array();
		wp_parse_str( ltrim( $query, '?' ), $args );
		return add_query_arg( $args, $url ) . ( '' !== $anchor ? '#' . $anchor : '' );
	}

	private function media( string $key ): ?array {
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_lc_media_key', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $ids ? array( 'id' => (int) $ids[0], 'url' => (string) wp_get_attachment_url( $ids[0] ) ) : null;
	}
}
