<?php
/**
 * Building blocks of the store emails, all table-based (Outlook ignores padding on <div> and
 * knows no flex): button, highlighted note, quote, section heading, «label — value» facts,
 * status pill, spacer. Text arguments are plain text and get escaped; arguments named *_html are
 * HTML the caller has already escaped. Looks come from Styles (inlined by WooCommerce); colours
 * Outlook needs as attributes are set here from Brand.
 */

namespace LoveCosmetics\Widgets\Emails;

use LoveCosmetics\Widgets\Account\Order_Status;

defined( 'ABSPATH' ) || exit;

final class Components {

	/** Button variant => [cell class, link class, background colour role]. */
	private const BUTTONS = array(
		'primary'   => array( 'lc-em-btn-cell', 'lc-em-btn', 'btn_bg' ),
		'secondary' => array( 'lc-em-btn-cell lc-em-btn-cell--secondary', 'lc-em-btn lc-em-btn--secondary', 'btn2_bg' ),
	);

	public static function button( string $label, string $url, string $variant = 'primary' ): string {
		if ( '' === $url ) {
			return '';
		}
		[ $cell, $link, $color ] = self::BUTTONS[ $variant ] ?? self::BUTTONS['primary'];
		return sprintf(
			'<table role="presentation" border="0" cellpadding="0" cellspacing="0" class="lc-em-btn-table" style="margin:8px 0 22px;"><tr><td class="%1$s" bgcolor="%2$s" align="center"><a class="%3$s" href="%4$s" target="_blank">%5$s</a></td></tr></table>',
			esc_attr( $cell ),
			esc_attr( Brand::colors()[ $color ] ),
			esc_attr( $link ),
			esc_url( $url ),
			esc_html( $label )
		);
	}

	public static function note( string $text_html ): string {
		return '' === $text_html ? '' : self::block( 'lc-em-note', $text_html, Brand::colors()['soft'] ) . self::spacer( 18 );
	}

	public static function quote( string $text_html ): string {
		return '' === $text_html ? '' : self::block( 'lc-em-quote', $text_html ) . self::spacer( 14 );
	}

	/** Soft panel around other components (delivery and contacts block). */
	public static function panel( string $inner_html ): string {
		return self::block( 'lc-em-panel', $inner_html, Brand::colors()['page'] );
	}

	public static function heading( string $text ): string {
		return '<h2 class="lc-em-h2">' . esc_html( $text ) . '</h2>';
	}

	public static function paragraph( string $text_html, string $class = '' ): string {
		return '' === $text_html ? '' : '<p class="lc-em-p' . ( '' !== $class ? ' ' . esc_attr( $class ) : '' ) . '">' . $text_html . '</p>';
	}

	/**
	 * Two-column «label — value» table; rows with an empty value are skipped.
	 *
	 * @param array<int, array{0:string, 1:string}> $rows label (text), value (HTML).
	 */
	public static function facts( array $rows ): string {
		$html = '';
		foreach ( $rows as [ $label, $value_html ] ) {
			if ( '' === trim( (string) $value_html ) ) {
				continue;
			}
			$html .= '<tr><td class="lc-em-fact-label">' . esc_html( $label ) . '</td><td class="lc-em-fact-value">' . $value_html . '</td></tr>';
		}
		return '' === $html ? '' : '<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" class="lc-em-facts">' . $html . '</table>';
	}

	/** Order status in the tones of the account page (Account\Order_Status). */
	public static function status( \WC_Order $order ): string {
		return sprintf(
			'<span class="lc-em-pill lc-em-pill--%1$s">%2$s</span>',
			esc_attr( Order_Status::tone( $order->get_status() ) ),
			esc_html( wc_get_order_status_name( $order->get_status() ) )
		);
	}

	public static function spacer( int $height ): string {
		return sprintf( '<table role="presentation" width="100%%" border="0" cellpadding="0" cellspacing="0"><tr><td height="%1$d" style="height:%1$dpx;font-size:0;line-height:0;">&nbsp;</td></tr></table>', $height );
	}

	private static function block( string $class, string $inner_html, string $bgcolor = '' ): string {
		return sprintf(
			'<table role="presentation" width="100%%" border="0" cellpadding="0" cellspacing="0"><tr><td class="%1$s"%2$s>%3$s</td></tr></table>',
			esc_attr( $class ),
			'' !== $bgcolor ? ' bgcolor="' . esc_attr( $bgcolor ) . '"' : '',
			$inner_html
		);
	}
}
