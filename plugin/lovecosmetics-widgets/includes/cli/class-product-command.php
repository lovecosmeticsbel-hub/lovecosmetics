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
 *   wp lcw product audit [--report=/path/file.html]   (numbers and problems, changes nothing)
 *   wp lcw product review [--ids=1,2]                 (recount «Нужна ручная проверка»)
 *
 * apply asks for a database backup: --backup=file.sql or --skip-backup. Preview changes nothing.
 * An interrupted apply is simply started again: finished products are skipped.
 */

namespace LoveCosmetics\Widgets\Cli;

use LoveCosmetics\Widgets\Characteristics\Attribute_Migration;
use LoveCosmetics\Widgets\Characteristics\Registry;
use LoveCosmetics\Widgets\Product_Content\Review;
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
	 * [--limit=<n>]
	 * : apply: изменить не больше n товаров. Следующий запуск продолжит с оставшихся.
	 *
	 * [--backup=<file>]
	 * : apply: сначала сохранить копию базы в файл.
	 *
	 * [--skip-backup]
	 * : apply: копия базы уже сделана.
	 *
	 * [--force]
	 * : rollback: вернуть старый текст, даже если товар правили после переноса.
	 *
	 * @when after_wp_load
	 */
	public function sections( array $args, array $assoc ): void {
		$ids    = self::ids( $args[0], $assoc );
		$report = new Product_Report( 'Состав и применение: перенос из описания в поля' );
		$limit   = max( 0, (int) ( $assoc['limit'] ?? 0 ) ) ?: PHP_INT_MAX;
		$changed = 0;
		if ( 'apply' === $args[0] ) {
			self::backup( $assoc );
		}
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
							self::log( $id, 'тексты перенесены: ' . implode( ', ', $plan['parsed']['found'] ) );
							++$changed;
						}
					} catch ( \RuntimeException $e ) {
						$status            = 'error';
						$plan['reasons'][] = $e->getMessage();
						self::log( $id, $e->getMessage(), 'error' );
					}
					$report->section_row( $id, $status, $plan, $source );
					if ( 'apply' === $args[0] ) {
						Review::refresh( $id );
						if ( $changed >= $limit ) {
							\WP_CLI::log( "Остановлено после {$changed} товаров (--limit), последний {$id}. Запустите ещё раз, чтобы продолжить." );
							break;
						}
					}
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
	 * [--limit=<n>]
	 * : apply: изменить не больше n товаров. Следующий запуск продолжит с оставшихся.
	 *
	 * [--backup=<file>]
	 * : apply: сначала сохранить копию базы в файл.
	 *
	 * [--skip-backup]
	 * : apply: копия базы уже сделана.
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
		$limit   = max( 0, (int) ( $assoc['limit'] ?? 0 ) ) ?: PHP_INT_MAX;
		$changed = 0;
		if ( 'apply' === $args[0] ) {
			self::backup( $assoc );
		}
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
							$count = Attribute_Migration::apply( $product );
							if ( $count ) {
								self::log( $id, "атрибутов изменено: {$count}" );
								++$changed;
							}
						}
					} catch ( \RuntimeException $e ) {
						$error = $e->getMessage();
						self::log( $id, $error, 'error' );
					}
					$report->attribute_row( $id, $plan, $error );
					if ( 'apply' === $args[0] ) {
						Review::refresh( $id );
						if ( $changed >= $limit ) {
							\WP_CLI::log( "Остановлено после {$changed} товаров (--limit), последний {$id}. Запустите ещё раз, чтобы продолжить." );
							break;
						}
					}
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

	/**
	 * Состояние каталога: до → после, незаполненное, дубли значений, ошибки вариаций. Ничего не меняет.
	 *
	 * ## OPTIONS
	 *
	 * [--report=<file>]
	 * : HTML-отчёт.
	 *
	 * @when after_wp_load
	 */
	public function audit( array $args, array $assoc ): void {
		$audit = Product_Audit::run( self::ids( 'preview', array() ) );
		$html  = '<!DOCTYPE html><html lang="ru"><meta charset="utf-8"><title>Каталог: до → после</title><style>body{font:14px/1.5 sans-serif;margin:24px}td,th{border:1px solid #ddd;padding:6px 10px;text-align:left}table{border-collapse:collapse}</style><h1>Каталог: до → после</h1><p>' . esc_html( wp_date( 'd.m.Y H:i' ) ) . '</p><table><tr><th>Показатель</th><th>До</th><th>После</th></tr>';
		foreach ( $audit['rows'] as [ $label, $before, $after ] ) {
			\WP_CLI::log( sprintf( '%6s → %6s  %s', '' === $before ? '' : $before, $after, $label ) );
			$html .= '<tr><td>' . esc_html( $label ) . '</td><td>' . esc_html( $before ) . '</td><td>' . esc_html( $after ) . '</td></tr>';
		}
		$html .= '</table><h2>Проблемы: ' . count( $audit['problems'] ) . '</h2><ul>';
		foreach ( $audit['problems'] as $problem ) {
			\WP_CLI::log( '  ! ' . $problem );
			$html .= '<li>' . esc_html( $problem ) . '</li>';
		}
		self::write( $html . '</ul></html>', $assoc );
	}

	/**
	 * Пересчитать отметки «Нужна ручная проверка».
	 *
	 * ## OPTIONS
	 *
	 * [--ids=<ids>]
	 * : ID товаров через запятую, без них — весь каталог.
	 *
	 * @when after_wp_load
	 */
	public function review( array $args, array $assoc ): void {
		$count = 0;
		foreach ( self::ids( 'preview', $assoc ) as $id ) {
			$count += Review::refresh( $id ) ? 1 : 0;
		}
		\WP_CLI::success( "Нужна ручная проверка: {$count}" );
	}

	private static function backup( array $assoc ): void {
		if ( ! empty( $assoc['backup'] ) ) {
			\WP_CLI::runcommand( 'db export ' . escapeshellarg( $assoc['backup'] ), array( 'exit_error' => true ) );
			chmod( $assoc['backup'], 0600 ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- holds customers' data.
		} elseif ( ! isset( $assoc['skip-backup'] ) ) {
			\WP_CLI::error( 'Нужна копия базы: --backup=/путь/файл.sql или --skip-backup, если она уже сделана' );
		}
	}

	/** WooCommerce → Статус → Журналы, источник lcw-migration. */
	private static function log( int $id, string $text, string $level = 'info' ): void {
		wc_get_logger()->log( $level, "Товар {$id}: {$text}", array( 'source' => 'lcw-migration' ) );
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
				Review::refresh( $id );
				self::log( $id, 'возвращено исходное: ' . $backup );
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
		self::write( $report->html(), $assoc );
	}

	private static function write( string $html, array $assoc ): void {
		if ( ! empty( $assoc['report'] ) ) {
			if ( false === file_put_contents( $assoc['report'], $html ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- WP-CLI.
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
