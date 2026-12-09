<?php
/**
 * Is WooCommerce rendering My account inside the LC widget? While true, Account\Hooks adds
 * the LC parts (customer card, icons, status pills, dashboard stats); elsewhere WooCommerce
 * output stays untouched. Also carries the widget texts for those hooks.
 */

namespace LoveCosmetics\Widgets\Account;

defined( 'ABSPATH' ) || exit;

final class Context {

	private static bool $rendering = false;

	/** @var array<string,mixed> */
	private static array $texts = array();

	private static string $page_url = '';

	public static function begin( array $texts, string $page_url ): void {
		self::$rendering = true;
		self::$texts     = $texts;
		self::$page_url  = $page_url;
	}

	public static function end(): void {
		self::$rendering = false;
		self::$texts     = array();
		self::$page_url  = '';
	}

	public static function active(): bool {
		return self::$rendering;
	}

	/** URL of the page the widget is on (My account links stay there). */
	public static function page_url(): string {
		return self::$page_url;
	}

	/** A widget text, or the fallback when empty. */
	public static function text( string $key, string $fallback = '' ): string {
		$value = self::$texts[ $key ] ?? '';
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		return '' !== $value ? $value : $fallback;
	}

	/** @return mixed Raw setting (switchers, numbers, URL arrays). */
	public static function setting( string $key ) {
		return self::$texts[ $key ] ?? null;
	}
}
