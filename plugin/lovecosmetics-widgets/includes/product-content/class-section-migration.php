<?php
/**
 * Moves «Состав» and «Применение» of existing products from the description to their fields.
 * Safe to repeat: a product is changed once, doubtful ones are left for a person. Every change can be
 * undone: the original description is kept in post meta until the owner removes it.
 * The description is written directly, so the date of modification and other product data stay as they are.
 */

namespace LoveCosmetics\Widgets\Product_Content;

defined( 'ABSPATH' ) || exit;

final class Section_Migration {

	public const BACKUP = '_lcw_sections_backup';

	public const READY  = 'ready';   // Can be moved.
	public const MANUAL = 'manual';  // Needs a person, see reasons.
	public const NONE   = 'none';    // No such sections in the text.
	public const DONE   = 'done';    // Moved before.
	public const SKIP   = 'skip';    // Gift certificate.

	/** @return array{status:string, reasons:string[], parsed:?array} */
	public static function plan( int $product_id ): array {
		if ( ! Product_Fields::is_cosmetic( $product_id ) ) {
			return self::result( self::SKIP );
		}
		if ( metadata_exists( 'post', $product_id, self::BACKUP ) ) {
			return self::result( self::DONE );
		}
		$parsed = Section_Parser::parse( (string) get_post_field( 'post_content', $product_id, 'raw' ) );
		if ( ! $parsed['found'] ) {
			return $parsed['issues'] ? self::result( self::MANUAL, array_map( array( Section_Parser::class, 'issue_label' ), $parsed['issues'] ), $parsed ) : self::result( self::NONE );
		}
		$reasons = Section_Parser::is_safe( $parsed ) ? array() : array_map( array( Section_Parser::class, 'issue_label' ), $parsed['issues'] );
		foreach ( $parsed['found'] as $field ) {
			if ( null !== Product_Fields::get( $product_id, $field ) ) {
				/* translators: %s: field name. */
				$reasons[] = sprintf( __( 'поле «%s» уже заполнено вручную', 'lovecosmetics-widgets' ), self::field_label( $field ) );
			}
		}
		return self::result( $reasons ? self::MANUAL : self::READY, $reasons, $parsed );
	}

	/** True when the product was changed. */
	public static function apply( int $product_id ): bool {
		$plan = self::plan( $product_id );
		if ( self::READY !== $plan['status'] ) {
			return false;
		}
		$parsed = $plan['parsed'];
		$backup = array(
			'description' => (string) get_post_field( 'post_content', $product_id, 'raw' ),
			'hash'        => md5( $parsed['description'] ),
			'fields'      => array(),
			'date'        => current_time( 'mysql' ),
		);
		foreach ( $parsed['found'] as $field ) {
			$backup['fields'][ $field ] = md5( trim( wp_kses_post( $parsed[ $field ] ) ) );
		}
		// The backup is written first: nothing is cut from the description without it.
		if ( ! add_post_meta( $product_id, self::BACKUP, wp_slash( $backup ), true ) ) {
			throw new \RuntimeException( "Товар {$product_id}: не удалось сохранить копию описания" );
		}
		foreach ( $parsed['found'] as $field ) {
			Product_Fields::save( $product_id, $field, $parsed[ $field ] );
		}
		self::write_description( $product_id, $parsed['description'] );
		return true;
	}

	/**
	 * Puts the original description back. Refuses when the texts were edited after the migration,
	 * unless forced, so that newer work is not lost.
	 *
	 * @return string '' on success, otherwise the reason.
	 */
	public static function rollback( int $product_id, bool $force = false ): string {
		$backup = get_post_meta( $product_id, self::BACKUP, true );
		if ( ! is_array( $backup ) ) {
			return __( 'не переносился', 'lovecosmetics-widgets' );
		}
		$edited = md5( (string) get_post_field( 'post_content', $product_id, 'raw' ) ) !== $backup['hash'];
		foreach ( $backup['fields'] as $field => $hash ) {
			$edited = $edited || md5( (string) Product_Fields::get( $product_id, $field ) ) !== $hash;
		}
		if ( $edited && ! $force ) {
			return __( 'тексты меняли после переноса', 'lovecosmetics-widgets' );
		}
		self::write_description( $product_id, $backup['description'] );
		foreach ( array_keys( $backup['fields'] ) as $field ) {
			delete_post_meta( $product_id, Product_Fields::META[ $field ] );
		}
		delete_post_meta( $product_id, self::BACKUP );
		return '';
	}

	public static function field_label( string $field ): string {
		return Product_Fields::COMPOSITION === $field ? __( 'Состав', 'lovecosmetics-widgets' ) : __( 'Применение', 'lovecosmetics-widgets' );
	}

	private static function write_description( int $product_id, string $html ): void {
		global $wpdb;
		if ( false === $wpdb->update( $wpdb->posts, array( 'post_content' => $html ), array( 'ID' => $product_id ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- keeps post_modified, no kses in WP-CLI.
			throw new \RuntimeException( "Товар {$product_id}: " . $wpdb->last_error );
		}
		clean_post_cache( $product_id );
		wc_delete_product_transients( $product_id );
	}

	private static function result( string $status, array $reasons = array(), ?array $parsed = null ): array {
		return array( 'status' => $status, 'reasons' => $reasons, 'parsed' => $parsed );
	}
}
