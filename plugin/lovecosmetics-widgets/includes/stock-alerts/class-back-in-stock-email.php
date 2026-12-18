<?php
/**
 * «Товар снова в наличии» — a WooCommerce email (store frame, sender, on/off switch, subject and
 * heading in WooCommerce → Настройки → Email), sent once to everyone who waited for the product.
 */

namespace LoveCosmetics\Widgets\Stock_Alerts;

defined( 'ABSPATH' ) || exit;

class Back_In_Stock_Email extends \WC_Email {

	public const ID = 'lc_back_in_stock';

	public function __construct() {
		$this->id             = self::ID;
		$this->customer_email = true;
		$this->title          = __( 'Товар снова в наличии', 'lovecosmetics-widgets' );
		$this->description    = __( 'Одно письмо каждому, кто подписался на поступление товара. Отправляется автоматически, когда товар появляется в наличии.', 'lovecosmetics-widgets' );
		$this->template_html  = 'emails/lc-back-in-stock.php';
		$this->template_plain = 'emails/plain/lc-back-in-stock.php';
		$this->template_base  = LCW_DIR . 'templates/woocommerce/';
		$this->placeholders   = array( '{product}' => '' );
		parent::__construct();
	}

	public function get_default_subject() {
		/* translators: {product}: product name. */
		return __( 'Снова в наличии: {product}', 'lovecosmetics-widgets' );
	}

	public function get_default_heading() {
		return __( 'Товар снова в наличии', 'lovecosmetics-widgets' );
	}

	public function get_default_additional_content() {
		return '';
	}

	/** False when the email is off or mail failed. */
	public function trigger( string $email, \WC_Product $product ): bool {
		$this->setup_locale();
		$this->object                    = $product;
		$this->recipient                 = $email;
		$this->placeholders['{product}'] = wp_strip_all_tags( $product->get_name() );
		$sent                            = $this->is_enabled() && $this->get_recipient()
			&& $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		$this->restore_locale();
		return (bool) $sent;
	}

	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->template_args(), '', $this->template_base );
	}

	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->template_args(), '', $this->template_base );
	}

	private function template_args(): array {
		return array(
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'product'            => $this->object,
			'sent_to_admin'      => false,
			'plain_text'         => 'plain' === $this->get_email_type(),
			'email'              => $this,
		);
	}
}
