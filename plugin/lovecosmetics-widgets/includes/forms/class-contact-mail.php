<?php
/**
 * The e-mail sent for a contact form message: recipients from the widget (comma list,
 * default the site admin address), plain-text body, Reply-To when the visitor left an e-mail.
 */

namespace LoveCosmetics\Widgets\Forms;

defined( 'ABSPATH' ) || exit;

final class Contact_Mail {

	/** @return string[] Valid addresses from a comma list, or the admin e-mail. */
	public static function recipients( string $raw ): array {
		$list = array_values( array_filter( array_map( 'trim', explode( ',', $raw ) ), 'is_email' ) );
		return $list ?: array( (string) get_option( 'admin_email' ) );
	}

	/**
	 * @param array    $data       Clean submission (Contact_Validator data).
	 * @param string[] $recipients
	 */
	public static function send( array $data, array $recipients, string $subject, string $page_url ): bool {
		$subject = '' !== trim( $subject ) ? sanitize_text_field( $subject ) : __( 'Сообщение с сайта', 'lovecosmetics-widgets' );
		$headers = array();
		if ( 'email' === $data['contact_type'] ) {
			$headers[] = 'Reply-To: ' . str_replace( array( '"', '<', '>' ), '', $data['name'] ) . ' <' . $data['contact'] . '>';
		}
		return (bool) wp_mail( $recipients, $subject, self::body( $data, $page_url ), $headers );
	}

	private static function body( array $data, string $page_url ): string {
		$lines = array(
			__( 'Имя', 'lovecosmetics-widgets' ) . ': ' . $data['name'],
			__( 'Телефон или e-mail', 'lovecosmetics-widgets' ) . ': ' . $data['contact'],
			'',
			__( 'Сообщение', 'lovecosmetics-widgets' ) . ':',
			'' !== $data['message'] ? $data['message'] : '—',
		);
		if ( '' !== $page_url ) {
			$lines[] = '';
			$lines[] = __( 'Страница', 'lovecosmetics-widgets' ) . ': ' . $page_url;
		}
		return implode( "\n", $lines );
	}
}
