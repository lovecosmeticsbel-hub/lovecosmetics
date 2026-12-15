<?php
/**
 * Store contacts for the email footer and texts: phone, e-mail, address and social links, read
 * from the «LC Контакты» widget (the contacts page) and the «LC Футер» widget; e-mail and address
 * fall back to the WooCommerce settings. Filter: lcw/emails/store_contacts.
 */

namespace LoveCosmetics\Widgets\Emails;

use LoveCosmetics\Widgets\Contacts\Social_Networks;

defined( 'ABSPATH' ) || exit;

final class Store_Contacts {

	private static ?array $contacts = null;

	/**
	 * @return array{phone:array{text:string, href:string}|null, email:string, address:string, socials:array<string, array{name:string, url:string}>, site:string}
	 */
	public static function get(): array {
		if ( null === self::$contacts ) {
			self::$contacts = (array) apply_filters( 'lcw/emails/store_contacts', self::collect() );
		}
		return self::$contacts;
	}

	/** Forget the memoized contacts (tests, long-running processes). */
	public static function reset(): void {
		self::$contacts = null;
	}

	private static function collect(): array {
		$page  = Widget_Settings::first( 'lc-contacts' );
		$cards = array_filter( (array) ( $page['cards'] ?? array() ), 'is_array' );
		$email = self::link_text( $cards, 'mailto:' );
		return array(
			'phone'   => self::phone( $cards ),
			'email'   => '' !== $email ? $email : sanitize_email( (string) get_option( 'woocommerce_email_from_address', '' ) ),
			'address' => self::address( $cards ),
			'socials' => self::socials( array_merge( (array) ( $page['socials'] ?? array() ), (array) ( Widget_Settings::first( 'lc-footer' )['socials'] ?? array() ) ) ),
			'site'    => home_url( '/' ),
		);
	}

	private static function phone( array $cards ): ?array {
		foreach ( $cards as $card ) {
			if ( preg_match( '/href=["\']tel:([+\d]+)["\']/i', (string) ( $card['value'] ?? '' ), $m ) ) {
				return array( 'text' => trim( wp_strip_all_tags( (string) $card['value'] ) ), 'href' => 'tel:' . $m[1] );
			}
		}
		return null;
	}

	private static function link_text( array $cards, string $scheme ): string {
		foreach ( $cards as $card ) {
			$value = (string) ( $card['value'] ?? '' );
			if ( str_contains( $value, $scheme ) ) {
				return sanitize_email( wp_strip_all_tags( $value ) );
			}
		}
		return '';
	}

	/** The «Адрес» card with its note (city/country), else the store address of WooCommerce. */
	private static function address( array $cards ): string {
		foreach ( $cards as $card ) {
			if ( preg_match( '/адрес/iu', (string) ( $card['label'] ?? '' ) ) ) {
				$parts = array_filter( array( wp_strip_all_tags( (string) ( $card['value'] ?? '' ) ), wp_strip_all_tags( (string) ( $card['note'] ?? '' ) ) ) );
				return implode( ', ', array_map( 'trim', $parts ) );
			}
		}
		$parts = array_filter( array( get_option( 'woocommerce_store_address', '' ), get_option( 'woocommerce_store_city', '' ) ) );
		return implode( ', ', array_map( 'strval', $parts ) );
	}

	/** Real links only (the widgets' «#» placeholders are skipped); one per network. */
	private static function socials( array $rows ): array {
		$out = array();
		foreach ( $rows as $row ) {
			$key = sanitize_key( (string) ( $row['network'] ?? '' ) );
			$url = esc_url_raw( (string) ( $row['url']['url'] ?? '' ), array( 'https', 'http' ) );
			if ( '' === $key || ! preg_match( '#^https?://#i', $url ) || isset( $out[ $key ] ) ) {
				continue;
			}
			$out[ $key ] = array( 'name' => Social_Networks::name( $key ), 'url' => $url );
		}
		return $out;
	}
}
