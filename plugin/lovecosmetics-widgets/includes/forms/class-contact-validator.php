<?php
/**
 * Checks and cleans a contact form submission: name and "phone or e-mail" are required,
 * the contact must look like an e-mail or a phone number, the message is optional.
 */

namespace LoveCosmetics\Widgets\Forms;

defined( 'ABSPATH' ) || exit;

final class Contact_Validator {

	private const MAX_NAME    = 100;
	private const MAX_CONTACT = 120;
	private const MAX_MESSAGE = 5000;

	/** Digits in a phone number (E.164 allows up to 15). */
	private const PHONE_DIGITS = array( 7, 15 );

	/**
	 * @return array{data: array{name:string, contact:string, contact_type:string, message:string}, errors: array<string,string>}
	 *         errors: field => required|invalid.
	 */
	public static function validate( array $raw ): array {
		$name    = self::line( $raw['name'] ?? '', self::MAX_NAME );
		$contact = self::line( $raw['contact'] ?? '', self::MAX_CONTACT );
		$message = mb_substr( sanitize_textarea_field( is_scalar( $raw['message'] ?? '' ) ? (string) ( $raw['message'] ?? '' ) : '' ), 0, self::MAX_MESSAGE );
		$type    = self::contact_type( $contact );

		$errors = array();
		if ( '' === $name ) {
			$errors['name'] = 'required';
		}
		if ( '' === $contact ) {
			$errors['contact'] = 'required';
		} elseif ( '' === $type ) {
			$errors['contact'] = 'invalid';
		}

		return array(
			'data'   => array(
				'name'         => $name,
				'contact'      => $contact,
				'contact_type' => $type,
				'message'      => trim( $message ),
			),
			'errors' => $errors,
		);
	}

	/** "email", "phone" or "" when the value is neither. */
	public static function contact_type( string $value ): string {
		if ( str_contains( $value, '@' ) ) {
			return is_email( $value ) ? 'email' : '';
		}
		$digits = strlen( (string) preg_replace( '/\D/', '', $value ) );
		$shape  = 1 === preg_match( '/^\+?[\d\s().-]+$/', $value );
		return $shape && $digits >= self::PHONE_DIGITS[0] && $digits <= self::PHONE_DIGITS[1] ? 'phone' : '';
	}

	/** One line of plain text (no tags, no line breaks), cut to a length. */
	private static function line( $value, int $max ): string {
		return mb_substr( sanitize_text_field( is_scalar( $value ) ? (string) $value : '' ), 0, $max );
	}
}
