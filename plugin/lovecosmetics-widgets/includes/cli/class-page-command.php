<?php
/**
 * WP-CLI: build Elementor pages from JSON specs.
 *
 *   wp lcw page build pages/home.json --user=admin [--overwrite]
 */

namespace LoveCosmetics\Widgets\Cli;

use LoveCosmetics\Widgets\Page_Builder\Page_Writer;

defined( 'ABSPATH' ) || exit;

final class Page_Command {

	public static function register(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'lcw page', self::class );
		}
	}

	/**
	 * Build a page from a JSON spec.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the JSON spec.
	 *
	 * [--overwrite]
	 * : Replace the content of an existing page with the same slug.
	 *
	 * @when after_wp_load
	 */
	public function build( array $args, array $assoc ): void {
		$file = $args[0];
		if ( ! is_readable( $file ) ) {
			\WP_CLI::error( "Файл не найден: $file" );
		}
		$spec = json_decode( (string) file_get_contents( $file ), true );
		if ( ! is_array( $spec ) ) {
			\WP_CLI::error( 'Некорректный JSON: ' . json_last_error_msg() );
		}
		if ( ! current_user_can( 'edit_pages' ) ) {
			\WP_CLI::error( 'Запустите от имени редактора или администратора: --user=<логин>' );
		}
		$result = Page_Writer::write( $spec, (bool) \WP_CLI\Utils\get_flag_value( $assoc, 'overwrite', false ) );
		if ( is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
		}
		foreach ( $result['missing'] as $ref ) {
			\WP_CLI::warning( "Не найдено на сайте: $ref" );
		}
		\WP_CLI::success( sprintf( 'Страница %d: %s', $result['id'], get_permalink( $result['id'] ) ) );
	}
}
