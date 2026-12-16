<?php
/**
 * «Код для входа» — a WooCommerce email, so it gets the store frame (includes/emails), the
 * sender from WooCommerce → Настройки → Email, and its own subject and heading fields there.
 * The code is passed to the template only; it is never stored on the email object.
 */

namespace LoveCosmetics\Widgets\Passwordless;

defined( 'ABSPATH' ) || exit;

class Code_Email extends \WC_Email {

	public const ID = 'lc_login_code';

	private string $code = '';

	public function __construct() {
		$this->id             = self::ID;
		$this->customer_email = true;
		$this->title          = __( 'Код для входа', 'lovecosmetics-widgets' );
		$this->description    = __( 'Одноразовый код, по которому покупатель входит в личный кабинет. Отправляется сразу, без очереди.', 'lovecosmetics-widgets' );
		$this->template_html  = 'emails/lc-login-code.php';
		$this->template_plain = 'emails/plain/lc-login-code.php';
		$this->template_base  = LCW_DIR . 'templates/woocommerce/';
		$this->placeholders   = array( '{code}' => '' );
		parent::__construct();
	}

	public function get_default_subject() {
		/* translators: {code}: the login code, {site_title}: store name. */
		return __( '{code} — код для входа в {site_title}', 'lovecosmetics-widgets' );
	}

	public function get_default_heading() {
		return __( 'Код для входа', 'lovecosmetics-widgets' );
	}

	public function get_default_additional_content() {
		return '';
	}

	/** Sends the code to the address; false when the email is off or mail failed. */
	public function trigger( string $email, string $code ): bool {
		$this->setup_locale();
		$this->recipient                = $email;
		$this->code                     = $code;
		$this->placeholders['{code}']   = $code;
		$sent                           = $this->is_enabled() && $this->get_recipient()
			&& $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		$this->code                     = '';
		$this->placeholders['{code}']   = '';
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
			'code'               => $this->code,
			'minutes'            => (int) ( Code_Store::TTL / 60 ),
			'sent_to_admin'      => false,
			'plain_text'         => 'plain' === $this->get_email_type(),
			'email'              => $this,
		);
	}
}
