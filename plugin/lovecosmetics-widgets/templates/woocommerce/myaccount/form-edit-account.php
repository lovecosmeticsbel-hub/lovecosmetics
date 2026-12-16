<?php
/**
 * My account → «Профиль» (WooCommerce's myaccount/form-edit-account.php, see Account\Profile_Form):
 * first and last name, phone, the login e-mail read-only. No password: buyers sign in with a code.
 * WooCommerce's hooks and its save handler stay.
 *
 * @var WP_User $user
 */

use LoveCosmetics\Widgets\Account\Profile_Form;

defined( 'ABSPATH' ) || exit;

$lc_phone = (string) get_user_meta( $user->ID, 'billing_phone', true );

do_action( 'woocommerce_before_edit_account_form' );
?>

<form class="woocommerce-EditAccountForm edit-account" action="" method="post" <?php do_action( 'woocommerce_edit_account_form_tag' ); ?> >

	<?php do_action( 'woocommerce_edit_account_form_start' ); ?>

	<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
		<label for="account_first_name"><?php esc_html_e( 'Имя', 'lovecosmetics-widgets' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
		<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_first_name" id="account_first_name" autocomplete="given-name" value="<?php echo esc_attr( $user->first_name ); ?>" aria-required="true" />
	</p>
	<p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last">
		<label for="account_last_name"><?php esc_html_e( 'Фамилия', 'lovecosmetics-widgets' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
		<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_last_name" id="account_last_name" autocomplete="family-name" value="<?php echo esc_attr( $user->last_name ); ?>" aria-required="true" />
	</p>

	<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
		<label for="<?php echo esc_attr( Profile_Form::PHONE ); ?>"><?php esc_html_e( 'Телефон', 'lovecosmetics-widgets' ); ?></label>
		<input type="tel" class="woocommerce-Input woocommerce-Input--tel input-text" name="<?php echo esc_attr( Profile_Form::PHONE ); ?>" id="<?php echo esc_attr( Profile_Form::PHONE ); ?>" autocomplete="tel" placeholder="+375 29 123-45-67" value="<?php echo esc_attr( $lc_phone ); ?>" aria-describedby="account_phone_description" />
		<span id="account_phone_description"><em><?php esc_html_e( 'Подставим в заказ. В заказе номер можно поменять — профиль от этого не изменится.', 'lovecosmetics-widgets' ); ?></em></span>
	</p>

	<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
		<label for="account_email_view"><?php esc_html_e( 'Почта для входа', 'lovecosmetics-widgets' ); ?></label>
		<input type="email" class="woocommerce-Input woocommerce-Input--email input-text" id="account_email_view" value="<?php echo esc_attr( $user->user_email ); ?>" readonly aria-describedby="account_email_description" />
		<span id="account_email_description"><em><?php esc_html_e( 'На неё приходит код для входа и письма о заказах.', 'lovecosmetics-widgets' ); ?></em></span>
	</p>

	<?php do_action( 'woocommerce_edit_account_form_fields' ); ?>

	<?php do_action( 'woocommerce_edit_account_form' ); ?>

	<p>
		<?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
		<button type="submit" class="woocommerce-Button button" name="save_account_details" value="<?php esc_attr_e( 'Сохранить', 'lovecosmetics-widgets' ); ?>"><?php esc_html_e( 'Сохранить', 'lovecosmetics-widgets' ); ?></button>
		<input type="hidden" name="action" value="save_account_details" />
	</p>

	<?php do_action( 'woocommerce_edit_account_form_end' ); ?>
</form>

<?php do_action( 'woocommerce_after_edit_account_form' ); ?>
