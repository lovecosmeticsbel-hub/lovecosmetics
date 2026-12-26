<?php
/**
 * The checkout phone: a country picker (Belarus by default) in front of the number, a hint under
 * the field (the shop calls back to confirm the order), and the server side of it: the posted
 * national number plus the country become the international form (+375291234567) that the order
 * stores, and a number that does not fit the country's rules stops the order. The classic checkout
 * posts `lc_phone_country`; the Checkout block (Store API) sends one string, read as Belarusian
 * unless it starts with «+». Whether the field is required stays WooCommerce's own setting
 * (Customize → WooCommerce → Checkout → Phone field); both checkouts follow it.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Phone_Field {

	public const KEY          = 'billing_phone';
	public const COUNTRY_KEY  = 'lc_phone_country';
	public const SCRIPT       = 'lcw-phone-input';
	public const DEFAULT_NOTE = 'Перезвоним, чтобы уточнить детали заказа';

	/** Digits in a number that can be dialled: «29 123-45-67» (9) up to E.164's 15. */
	private const DIGITS = array( 9, 15 );

	public static function register_hooks(): void {
		add_action( 'init', array( self::class, 'register_script' ) );
		add_filter( 'woocommerce_billing_fields', array( self::class, 'decorate' ), 20 );
		add_filter( 'woocommerce_form_field_tel', array( self::class, 'render' ), 10, 4 );
		add_filter( 'woocommerce_checkout_posted_data', array( self::class, 'normalize_posted' ) );
		add_action( 'woocommerce_after_checkout_validation', array( self::class, 'validate' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( self::class, 'validate_block' ), 10, 2 );
	}

	public static function register_script(): void {
		$file = 'assets/js/phone-input.js';
		wp_register_script( self::SCRIPT, LCW_URL . $file, array(), (string) filemtime( LCW_DIR . $file ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}

	/** Checkout: the field takes the national part only (the code is picked beside it); hint under a required one. */
	public static function decorate( array $fields ): array {
		if ( ! isset( $fields[ self::KEY ] ) || ! ( Context::active() || is_checkout() ) ) {
			return $fields;
		}
		$fields[ self::KEY ]['placeholder']  = Phone_Number::example( Phone_Countries::DEFAULT );
		$fields[ self::KEY ]['autocomplete'] = 'tel-national';
		if ( ! empty( $fields[ self::KEY ]['required'] ) ) {
			$fields[ self::KEY ]['description'] = Context::text( 'phone_note', self::DEFAULT_NOTE );
		}
		return $fields;
	}

	/**
	 * Markup of the checkout phone: the country picker before WooCommerce's own input, whose value
	 * becomes the national part of the saved number.
	 *
	 * @param string $field WooCommerce's markup of the field.
	 * @param mixed  $value Saved or posted number.
	 */
	public static function render( $field, $key, $args, $value ) {
		if ( self::KEY !== $key || ! is_string( $field ) || ! ( Context::active() || is_checkout() ) ) {
			return $field;
		}
		$parts = Phone_Number::split( (string) $value );
		if ( ! preg_match( '/<input[^>]*\bname="' . self::KEY . '"[^>]*>/', $field, $match ) ) {
			return $field;
		}
		$input = (string) preg_replace( '/\svalue="[^"]*"/', ' value="' . esc_attr( Phone_Number::format( $parts['national'], $parts['iso'] ) ) . '"', $match[0], 1 );
		$input = str_replace( '<input', '<input inputmode="tel" aria-describedby="' . esc_attr( self::KEY ) . '-error"', $input );
		wp_enqueue_script( self::SCRIPT );
		return str_replace( $match[0], self::picker( $parts['iso'] ) . $input . '</span><span class="lc-tel__error" id="' . esc_attr( self::KEY ) . '-error" role="alert" hidden></span>', $field );
	}

	/** Opening wrapper with the country <select>; a face with flag and code is drawn over it. */
	private static function picker( string $chosen ): string {
		$current = Phone_Countries::get( $chosen ) ?? Phone_Countries::get( Phone_Countries::DEFAULT );
		$rules   = array();
		$options = '';
		foreach ( Phone_Countries::all() as $iso => $country ) {
			$rules[ $iso ] = array(
				'dial'    => $country['dial'],
				'min'     => $country['min'],
				'max'     => $country['max'],
				'lead'    => $country['lead'],
				'trunk'   => $country['trunk'],
				'groups'  => $country['groups'],
				'name'    => $country['name'],
				'example' => Phone_Number::example( $iso ),
				'flag'    => Phone_Countries::flag( $iso ),
			);
			$options .= sprintf(
				'<option value="%1$s"%2$s>%3$s %4$s +%5$s</option>',
				esc_attr( $iso ),
				selected( $iso, $current['iso'], false ),
				Phone_Countries::flag( $iso ), // phpcs:ignore WordPress.Security.EscapeOutput -- two regional indicator symbols.
				esc_html( $country['name'] ),
				esc_html( $country['dial'] )
			);
		}
		return sprintf(
			'<span class="lc-tel" data-lc-tel="%1$s"><span class="lc-tel__cc"><span class="lc-tel__face" aria-hidden="true"><span class="lc-tel__flag">%2$s</span><span class="lc-tel__dial">+%3$s</span></span><select class="lc-tel__select" name="%4$s" aria-label="%5$s" autocomplete="tel-country-code">%6$s</select></span>',
			esc_attr( (string) wp_json_encode( $rules, JSON_UNESCAPED_UNICODE ) ),
			Phone_Countries::flag( $current['iso'] ), // phpcs:ignore WordPress.Security.EscapeOutput -- two regional indicator symbols.
			esc_html( $current['dial'] ),
			esc_attr( self::COUNTRY_KEY ),
			esc_attr__( 'Код страны', 'lovecosmetics-widgets' ),
			$options // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		);
	}

	/** Classic checkout: the posted national number + country → the international form stored in the order. */
	public static function normalize_posted( $data ) {
		if ( ! is_array( $data ) || '' === (string) ( $data[ self::KEY ] ?? '' ) ) {
			return $data;
		}
		$normal = Phone_Number::normalize( (string) $data[ self::KEY ], self::posted_country() );
		if ( null !== $normal ) {
			$data[ self::KEY ] = $normal;
		}
		return $data;
	}

	public static function validate( array $data, \WP_Error $errors ): void {
		$phone = (string) ( $data[ self::KEY ] ?? '' );
		// WooCommerce's own «not a valid phone number» already stopped the order.
		if ( '' === $phone || in_array( self::KEY . '_validation', $errors->get_error_codes(), true ) ) {
			return;
		}
		$country = self::posted_country();
		if ( null === Phone_Number::normalize( $phone, $country ) ) {
			$errors->add( self::KEY . '_invalid', self::message( $country ), array( 'id' => self::KEY ) );
		}
	}

	/**
	 * Checkout block: the order is placed by a POST to the Store API; the phone is the billing one,
	 * or the shipping one when the buyer filled only the delivery address. A good number is saved
	 * in the international form.
	 *
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException Stops the order with a message.
	 */
	public static function validate_block( \WC_Order $order, \WP_REST_Request $request ): void {
		if ( 'POST' !== $request->get_method() ) {
			return;
		}
		$billing = '' !== trim( $order->get_billing_phone() );
		$phone   = trim( $billing ? $order->get_billing_phone() : $order->get_shipping_phone() );
		if ( '' === $phone ) {
			return;
		}
		$normal = Phone_Number::normalize( $phone );
		if ( null === $normal ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( self::KEY . '_invalid', self::message( Phone_Countries::DEFAULT ), 400 ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in message().
		}
		$billing ? $order->set_billing_phone( $normal ) : $order->set_shipping_phone( $normal );
	}

	/** Country picked beside the phone in the posted checkout form; Belarus when none or unknown. */
	private static function posted_country(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the checkout nonce.
		$iso = isset( $_POST[ self::COUNTRY_KEY ] ) ? strtoupper( sanitize_key( wp_unslash( $_POST[ self::COUNTRY_KEY ] ) ) ) : '';
		return Phone_Countries::get( $iso ) ? $iso : Phone_Countries::DEFAULT;
	}

	private static function message( string $iso ): string {
		$country = Phone_Countries::get( $iso ) ?? Phone_Countries::get( Phone_Countries::DEFAULT );
		$length  = $country['min'] === $country['max'] ? (string) $country['min'] : $country['min'] . '–' . $country['max'];
		return esc_html(
			sprintf(
				/* translators: 1: country, 2: dialling code, 3: number of digits, 4: example. */
				__( 'Проверьте номер телефона: для страны «%1$s» (+%2$s) нужно %3$s цифр после кода, например %4$s.', 'lovecosmetics-widgets' ),
				$country['name'],
				$country['dial'],
				$length,
				Phone_Number::example( $country['iso'] )
			)
		);
	}

	/** A loose check for numbers typed outside the checkout (profile): 9–15 digits and phone punctuation. */
	public static function dialable( string $phone ): bool {
		$digits = strlen( (string) preg_replace( '/\D/', '', $phone ) );
		return 1 === preg_match( '/^\+?[\d\s().-]+$/', trim( $phone ) ) && $digits >= self::DIGITS[0] && $digits <= self::DIGITS[1];
	}
}
