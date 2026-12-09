<?php
/**
 * One site-wide part (header or footer): where its settings live, which widget it is built
 * from, where it is printed and which theme elements it replaces.
 */

namespace LoveCosmetics\Widgets\Site_Parts;

defined( 'ABSPATH' ) || exit;

final class Part {

	public const TOP    = 'top';
	public const BOTTOM = 'bottom';

	/**
	 * @param string $key              Short id: header, footer.
	 * @param string $option           Option that stores {template, selector}.
	 * @param string $widget           Elementor widget the template is built from (pages that already have it are skipped).
	 * @param string $style            Widget asset slug enqueued with the part.
	 * @param string $position         self::TOP (right after <body>) or self::BOTTOM (before the footer scripts).
	 * @param string $default_selector Theme elements known to the store (Sante, Hello, common ids).
	 * @param string $label            Admin label, e.g. «Шапка».
	 */
	public function __construct(
		public readonly string $key,
		public readonly string $option,
		public readonly string $widget,
		public readonly string $style,
		public readonly string $position,
		public readonly string $default_selector,
		public readonly string $label,
	) {}

	/** Wrapper class around the printed template. */
	public function wrapper(): string {
		return 'lc-site-' . $this->key;
	}
}
