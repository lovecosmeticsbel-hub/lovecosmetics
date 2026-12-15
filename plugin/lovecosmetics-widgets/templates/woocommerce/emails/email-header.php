<?php
/**
 * Store emails: start of the frame (WooCommerce's emails/email-header.php). Milk page, the logo,
 * a white card with the heading; the email body follows inside the card. Table layout with a
 * fixed 600 px column for Outlook (conditional comments) and a fluid one for phones.
 *
 * @var string        $email_heading
 * @var WC_Email|null $email  Not passed by WooCommerce itself: see Current_Email.
 */

use LoveCosmetics\Widgets\Emails\Brand;
use LoveCosmetics\Widgets\Emails\Copy;
use LoveCosmetics\Widgets\Emails\Current_Email;

defined( 'ABSPATH' ) || exit;

$lc_email   = isset( $email ) && $email instanceof WC_Email ? $email : Current_Email::get();
$lc_order   = $lc_email && $lc_email->object instanceof WC_Order ? $lc_email->object : null;
$lc_colors  = Brand::colors();
$lc_fonts   = Brand::fonts_url();
$lc_logo    = Brand::logo_url();
$lc_preview = $lc_email ? Copy::preview( $lc_email ) : '';
/** This filter is documented in WooCommerce's templates/emails/email-header.php. */
$lc_home = (string) apply_filters( 'woocommerce_email_header_image_url', home_url( '/' ) );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo( 'charset' ); ?>" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
		<meta name="x-apple-disable-message-reformatting" />
		<meta name="color-scheme" content="light" />
		<meta name="supported-color-schemes" content="light" />
		<title><?php echo esc_html( Brand::name() ); ?></title>
		<?php if ( '' !== $lc_fonts ) : ?>
			<link href="<?php echo esc_url( $lc_fonts ); ?>" rel="stylesheet" type="text/css" />
		<?php endif; ?>
		<!--[if mso]><style>body, table, td, p, a, span, h1, h2, h3 { font-family: Arial, Helvetica, sans-serif !important; }</style><![endif]-->
	</head>
	<body class="lc-em-body" bgcolor="<?php echo esc_attr( $lc_colors['page'] ); ?>" style="margin:0;padding:0;">
		<?php if ( '' !== $lc_preview ) : ?>
			<div class="lc-em-preview"><?php echo esc_html( $lc_preview ); ?><?php echo str_repeat( '&#8204;&nbsp;', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput -- static filler that keeps the inbox preview short. ?></div>
		<?php endif; ?>
		<table role="presentation" class="lc-em-page" width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="<?php echo esc_attr( $lc_colors['page'] ); ?>">
			<tr>
				<td align="center" valign="top">
					<!--[if mso]><table role="presentation" width="600" align="center" border="0" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
					<table role="presentation" class="lc-em-container" width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:600px;" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
						<tr>
							<td class="lc-em-logo" align="center">
								<?php
								$lc_mark = '' !== $lc_logo
									? '<img src="' . esc_url( $lc_logo ) . '" alt="' . esc_attr( Brand::name() ) . '" width="180" style="width:180px;max-width:100%;height:auto;" />'
									: '<span class="lc-em-wordmark">' . esc_html( Brand::name() ) . '</span>';
								echo '' !== $lc_home ? '<a href="' . esc_url( $lc_home ) . '" target="_blank">' . $lc_mark . '</a>' : $lc_mark; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
								?>
							</td>
						</tr>
						<tr>
							<td class="lc-em-card" bgcolor="<?php echo esc_attr( $lc_colors['surface'] ); ?>">
								<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0">
									<tr>
										<td class="lc-em-hero">
											<?php if ( $lc_order ) : ?>
												<p class="lc-em-eyebrow">
													<?php
													/* translators: %s: order number. */
													echo esc_html( sprintf( __( 'Заказ №%s', 'lovecosmetics-widgets' ), $lc_order->get_order_number() ) );
													echo $lc_order->get_date_created() ? ' · ' . esc_html( wc_format_datetime( $lc_order->get_date_created() ) ) : '';
													?>
												</p>
											<?php endif; ?>
											<h1 class="lc-em-h1"><?php echo esc_html( (string) $email_heading ); ?></h1>
										</td>
									</tr>
									<tr>
										<td class="lc-em-content" valign="top">
