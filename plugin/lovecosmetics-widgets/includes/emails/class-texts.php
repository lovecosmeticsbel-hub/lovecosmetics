<?php
/**
 * Subjects and headings of the store emails in the words of Copy, instead of WooCommerce's
 * defaults. What the shop typed in WooCommerce → Настройки → Email for an email still wins.
 * WooCommerce's default «additional content» lines («Thanks for using…») are dropped: the LC
 * templates say it themselves; a custom text stays.
 */

namespace LoveCosmetics\Widgets\Emails;

defined( 'ABSPATH' ) || exit;

final class Texts {

	/** WooCommerce email setting => what Copy gives for it. */
	private const FIELDS = array(
		'subject' => array( Copy::class, 'subject' ),
		'heading' => array( Copy::class, 'heading' ),
	);

	/** Emails whose texts WooCommerce keeps under other setting keys: email id => field => keys. */
	private const SETTING_KEYS = array(
		'customer_refunded_order'           => array( 'subject' => array( 'subject_full', 'subject_partial' ), 'heading' => array( 'heading_full', 'heading_partial' ) ),
		'customer_partially_refunded_order' => array( 'subject' => array( 'subject_full', 'subject_partial' ), 'heading' => array( 'heading_full', 'heading_partial' ) ),
		'customer_invoice'                  => array( 'subject' => array( 'subject', 'subject_paid' ), 'heading' => array( 'heading', 'heading_paid' ) ),
	);

	/** Filter suffixes WooCommerce uses besides the email ids (invoice of a processing order, partial refund). */
	private const EXTRA_FILTERS = array( 'customer_invoice_paid', 'customer_partially_refunded_order' );

	public static function register_hooks(): void {
		add_action( 'woocommerce_email', array( self::class, 'hook_emails' ) );
	}

	/** Per-email filters: WooCommerce names them after the email id. */
	public static function hook_emails( $mailer ): void {
		$ids = self::EXTRA_FILTERS;
		foreach ( (array) $mailer->get_emails() as $email ) {
			if ( $email instanceof \WC_Email ) {
				$ids[] = $email->id;
			}
		}
		foreach ( array_unique( $ids ) as $id ) {
			add_filter( 'woocommerce_email_subject_' . $id, array( self::class, 'subject' ), 10, 3 );
			add_filter( 'woocommerce_email_heading_' . $id, array( self::class, 'heading' ), 10, 3 );
			add_filter( 'woocommerce_email_additional_content_' . $id, array( self::class, 'additional_content' ), 10, 3 );
		}
	}

	public static function subject( $value, $object = null, $email = null ): string {
		return self::text( 'subject', (string) $value, $email );
	}

	public static function heading( $value, $object = null, $email = null ): string {
		return self::text( 'heading', (string) $value, $email );
	}

	/** WooCommerce's default line is dropped; a text the shop wrote stays. */
	public static function additional_content( $value, $object = null, $email = null ): string {
		$value = (string) $value;
		if ( ! $email instanceof \WC_Email || ! Copy::has( $email ) ) {
			return $value;
		}
		$default = trim( $email->format_string( $email->get_default_additional_content() ) );
		return trim( $value ) === $default ? '' : $value;
	}

	private static function text( string $field, string $value, $email ): string {
		if ( ! $email instanceof \WC_Email || self::customized( $email, $field ) ) {
			return $value;
		}
		$text = call_user_func( self::FIELDS[ $field ], $email );
		if ( '' === $text ) {
			return $value;
		}
		$order = $email->object instanceof \WC_Order ? $email->object : null;
		$text  = $email->format_string( $text );
		return str_replace( '{customer}', $order ? trim( $order->get_formatted_billing_full_name() ) : '', $text );
	}

	/**
	 * The shop typed its own text for this email (or for its variant) in the WooCommerce settings.
	 * WooCommerce writes its default into the loaded settings once it has read an empty one, so
	 * a value equal to a WooCommerce default does not count.
	 */
	private static function customized( \WC_Email $email, string $field ): bool {
		$getter   = 'get_default_' . $field;
		$defaults = array( trim( (string) $email->$getter() ), trim( (string) $email->$getter( true ) ) );
		foreach ( self::SETTING_KEYS[ $email->id ][ $field ] ?? array( $field ) as $key ) {
			$value = trim( (string) $email->get_option( $key, '' ) );
			if ( '' !== $value && ! in_array( $value, $defaults, true ) ) {
				return true;
			}
		}
		return false;
	}
}
