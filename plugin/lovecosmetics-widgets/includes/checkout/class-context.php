<?php
/**
 * Is WooCommerce rendering the checkout of the LC widget? True while the widget prints the
 * checkout and on WooCommerce's checkout AJAX requests sent from that form (the form carries a
 * hidden "lc_checkout" field, which WooCommerce posts back in "post_data"). Elsewhere WooCommerce
 * keeps its own templates.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Context {

	public const FIELD = 'lc_checkout';

	/** Posted by the form when the payment step is hidden, so checkout AJAX knows it too. */
	public const PAY_HIDDEN = 'lc_pay_hidden';

	private static bool $rendering = false;

	/** @var array<string,string> Texts of the widget (step titles etc.); empty on AJAX requests. */
	private static array $texts = array();

	public static function begin( array $texts ): void {
		self::$rendering = true;
		self::$texts     = $texts;
	}

	public static function end(): void {
		self::$rendering = false;
		self::$texts     = array();
	}

	public static function active(): bool {
		return self::$rendering || self::from_request();
	}

	/** A widget text, or the default (AJAX requests carry no widget settings). */
	public static function text( string $key, string $fallback ): string {
		$value = trim( (string) ( self::$texts[ $key ] ?? '' ) );
		return '' !== $value ? $value : $fallback;
	}

	/** The widget hides the payment step (the buyer does not pick a method). */
	public static function payment_hidden(): bool {
		return self::$rendering ? 'hide' === ( self::$texts['payment_step'] ?? '' ) : self::posted( self::PAY_HIDDEN );
	}

	private static function from_request(): bool {
		return self::posted( self::FIELD );
	}

	/** A flag of the LC checkout form: in the order POST or in the "post_data" of checkout AJAX. */
	private static function posted( string $key ): bool {
		// phpcs:disable WordPress.Security.NonceVerification -- read-only flag; WooCommerce verifies its own requests.
		if ( ! empty( $_POST[ $key ] ) ) {
			return true;
		}
		if ( empty( $_POST['post_data'] ) || ! is_string( $_POST['post_data'] ) ) {
			return false;
		}
		parse_str( wp_unslash( $_POST['post_data'] ), $data ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only flags are read.
		// phpcs:enable
		return ! empty( $data[ $key ] );
	}
}
