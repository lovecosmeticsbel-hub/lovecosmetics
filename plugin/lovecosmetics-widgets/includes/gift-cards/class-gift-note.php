<?php
/**
 * What the buyer writes for the gift: from whom, to whom, the recipient's e-mail (electronic certificate only)
 * and a wish. Cleans and checks the form values; the manager sends the certificate by hand using them.
 */

namespace LoveCosmetics\Widgets\Gift_Cards;

defined( 'ABSPATH' ) || exit;

final class Gift_Note {

	public const MESSAGE_MAX = 300;
	public const NAME_MAX    = 60;

	/** Field => label shown in the cart, the order and the e-mails. */
	public const LABELS = array(
		'from'    => 'От кого',
		'to'      => 'Кому',
		'email'   => 'Почта получателя',
		'message' => 'Пожелание',
	);

	/** @var array<string, string> */
	private array $values;

	/** @param array<string, string> $values */
	private function __construct( array $values ) {
		$this->values = $values;
	}

	/**
	 * Cleans raw form values (lc_gift_from, lc_gift_to, lc_gift_email, lc_gift_message).
	 *
	 * @param array<string, mixed> $raw
	 */
	public static function from_form( array $raw, string $kind ): self {
		$text = static fn( string $key, int $max ): string => mb_substr( sanitize_text_field( wp_unslash( (string) ( $raw[ "lc_gift_$key" ] ?? '' ) ) ), 0, $max );
		return new self(
			array(
				'from'    => $text( 'from', self::NAME_MAX ),
				'to'      => $text( 'to', self::NAME_MAX ),
				'email'   => Catalog::ECERT === $kind ? strtolower( sanitize_email( wp_unslash( (string) ( $raw['lc_gift_email'] ?? '' ) ) ) ) : '',
				'message' => mb_substr( sanitize_textarea_field( wp_unslash( (string) ( $raw['lc_gift_message'] ?? '' ) ) ), 0, self::MESSAGE_MAX ),
			)
		);
	}

	/** @param array<string, string> $stored Values saved in the cart item. */
	public static function from_array( array $stored ): self {
		return new self( array_intersect_key( array_map( 'strval', $stored ), self::LABELS ) );
	}

	/** Error text for the buyer, '' when the note is fine. */
	public function error( string $kind ): string {
		if ( Catalog::ECERT === $kind && ! is_email( $this->values['email'] ?? '' ) ) {
			return 'Укажите почту получателя — на неё придёт электронный сертификат.';
		}
		return '';
	}

	/** @return array<string, string> Non-empty values. */
	public function to_array(): array {
		return array_filter( $this->values, static fn( $v ) => '' !== $v );
	}

	/** @return array<string, string> Label => value, non-empty only. */
	public function labelled(): array {
		$out = array();
		foreach ( $this->to_array() as $key => $value ) {
			$out[ self::LABELS[ $key ] ] = $value;
		}
		return $out;
	}
}
