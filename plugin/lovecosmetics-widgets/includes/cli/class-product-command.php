<?php
/**
 * WP-CLI: move product texts to their fields and text attributes to global ones.
 *
 *   wp lcw product sections preview [--ids=1,2] [--report=/path/file.html]
 *   wp lcw product sections apply --ids=1,2 | --all
 *   wp lcw product sections rollback --ids=1,2 | --all [--force]
 *   wp lcw product attributes create            (global attributes that are missing)
 *   wp lcw product attributes preview|apply|rollback …
 *
 * Make a database backup before apply. Preview changes nothing.
 */

namespace LoveCosmetics\Widgets\Cli;

use LoveCosmetics\Widgets\Characteristics\Attribute_Migration;
use LoveCosmetics\Widgets\Characteristics\Registry;
use LoveCosmetics\Widgets\Product_Content\Section_Migration;

defined( 'ABSPATH' ) || exit;

final class Product_Command {

	public static function register(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'lcw product', self::class );
		}
	}

	/**
	 * Состав и применение: из описания в поля товара.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : preview, apply или rollback.
	 *
	 * [--ids=<ids>]
	 * : ID товаров через запятую.
	 *
	 * [--all]
	 * : Весь каталог (для apply и rollback без --ids).
	 *
	 * [--report=<file>]
	 * : HTML-отчёт.
	 *
	 * [--force]
	 * : rollback: вернуть старый текст, даже если товар правили после переноса.
	 *
	 * @when after_wp_load
	 */
	public function sections( array $args, array $assoc ): void {
		$ids    = self::ids( $args[0], $assoc );
		$report = new Product_Report( 'Состав и применение: перенос из описания в поля' );
		switch ( $args[0] ) {
			case 'preview':
			case 'apply':
				foreach ( $ids as $id ) {
					$plan   = Section_Migration::plan( $id );
					$source = (string) get_post_field( 'post_content', $id, 'raw' );
					$status = $plan['status'];
					try {
						if ( 'apply' === $args[0] && Section_Migration::apply( $id ) ) {
							$status = 'moved';
						}
					} catch ( \RuntimeException $e ) {
						$status            = 'error';
						$plan['reasons'][] = $e->getMessage();
					}
					$report->section_row( $id, $status, $plan, $source );
				}
				break;
			case 'rollback':
				self::rollback( $ids, $assoc, array( Section_Migration::class, 'rollback' ), Section_Migration::BACKUP );
				return;
			default:
				\WP_CLI::error( 'Действие: preview, apply или rollback' );
		}
		self::finish( $report, $assoc );
	}

	/**
	 * Характеристики: текстовые атрибуты в глобальные.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : create, preview, apply или rollback.
	 *
	 * [--ids=<ids>]
	 * : ID товаров через запятую.
	 *
	 * [--all]
	 * : Весь каталог (для apply и rollback без --ids).
	 *
	 * [--report=<file>]
	 * : HTML-отчёт с таблицей соответствий.
	 *
	 * [--force]
	 * : rollback: вернуть атрибуты, даже если товар правили после переноса.
	 *
	 * @when after_wp_load
	 */
	public function attributes( array $args, array $assoc ): void {
		if ( 'create' === $args[0] ) {
			$created = Registry::create_missing();
			\WP_CLI::success( $created ? 'Созданы атрибуты: ' . implode( ', ', $created ) : 'Все атрибуты уже есть' );
			return;
		}
		$ids    = self::ids( $args[0], $assoc );
		$report = new Product_Report( 'Характеристики: текстовые атрибуты в глобальные' );
		switch ( $args[0] ) {
			case 'preview':
			case 'apply':
				if ( 'apply' === $args[0] && count( Registry::existing() ) < count( Registry::all() ) ) {
					\WP_CLI::error( 'Не все глобальные атрибуты созданы. Сначала: wp lcw product attributes create' );
				}
				foreach ( $ids as $id ) {
					$product = wc_get_product( $id );
					$plan    = Attribute_Migration::plan( $product );
					$error   = '';
					try {
						if ( 'apply' === $args[0] ) {
							Attribute_Migration::apply( $product );
						}
					} catch ( \RuntimeException $e ) {
						$error = $e->getMessage();
					}
					$report->attribute_row( $id, $plan, $error );
				}
				break;
			case 'rollback':
				self::rollback( $ids, $assoc, array( Attribute_Migration::class, 'rollback' ), Attribute_Migration::BACKUP );
				return;
			default:
				\WP_CLI::error( 'Действие: create, preview, apply или rollback' );
		}
		self::finish( $report, $assoc );
	}

	private static function rollback( array $ids, array $assoc, callable $undo, string $backup ): void {
		$done = 0;
		foreach ( $ids as $id ) {
			if ( ! metadata_exists( 'post', $id, $backup ) ) {
				continue;
			}
			$reason = $undo( $id, isset( $assoc['force'] ) );
			if ( '' === $reason ) {
				++$done;
			} else {
				\WP_CLI::warning( "Товар {$id}: {$reason}" );
			}
		}
		\WP_CLI::success( "Возвращено товаров: {$done}" );
	}

	private static function finish( Product_Report $report, array $assoc ): void {
		foreach ( $report->totals() as $label => $count ) {
			\WP_CLI::log( sprintf( '%5d  %s', $count, $label ) );
		}
		foreach ( $report->manual_lines() as $line ) {
			\WP_CLI::log( '  ! ' . $line );
		}
		if ( ! empty( $assoc['report'] ) ) {
			if ( false === file_put_contents( $assoc['report'], $report->html() ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- WP-CLI.
				\WP_CLI::error( 'Не удалось записать отчёт: ' . $assoc['report'] );
			}
			\WP_CLI::success( 'Отчёт: ' . $assoc['report'] );
		}
	}

	/** @return int[] */
	private static function ids( string $action, array $assoc ): array {
		if ( ! empty( $assoc['ids'] ) ) {
			$ids = array_filter( wp_parse_id_list( $assoc['ids'] ), static fn( $id ) => 'product' === get_post_type( $id ) );
			return array_values( $ids );
		}
		if ( 'preview' !== $action && ! isset( $assoc['all'] ) ) {
			\WP_CLI::error( 'Укажите --ids=… или --all' );
		}
		return array_map( 'intval', get_posts( array( 'post_type' => 'product', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'fields' => 'ids', 'posts_per_page' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => true ) ) );
	}
}
