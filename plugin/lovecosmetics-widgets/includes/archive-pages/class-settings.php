<?php
/**
 * Which page is the template of each archive type. A page counts only while it exists and is
 * published or private (private keeps the template itself out of the site and search engines).
 */

namespace LoveCosmetics\Widgets\Archive_Pages;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'lcw_archive_pages';

	/** @return array<string,int> Taxonomy => page id (0 = theme archive). */
	public static function get(): array {
		return self::sanitize( (array) get_option( self::OPTION, array() ) );
	}

	/** @return array<string,int> */
	public static function sanitize( array $raw ): array {
		$out = array();
		foreach ( array_keys( Types::all() ) as $taxonomy ) {
			$out[ $taxonomy ] = max( 0, (int) ( $raw[ $taxonomy ] ?? 0 ) );
		}
		return $out;
	}

	public static function page_for( string $taxonomy ): int {
		$id = self::get()[ $taxonomy ] ?? 0;
		return $id > 0 && 'page' === get_post_type( $id ) && in_array( get_post_status( $id ), array( 'publish', 'private' ), true ) ? $id : 0;
	}
}
