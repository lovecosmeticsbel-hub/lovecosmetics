<?php
/**
 * Store emails: end of the frame (WooCommerce's emails/email-footer.php). Closes the card, then the
 * store footer: contacts and social links (Store_Contacts), the site link and a line on why the
 * email came — customers may answer it (Reply-To is the shop), for staff a reply goes to the buyer.
 *
 * @var WC_Email|null $email  Not passed by WooCommerce itself: see Current_Email.
 */

use LoveCosmetics\Widgets\Emails\Brand;
use LoveCosmetics\Widgets\Emails\Current_Email;
use LoveCosmetics\Widgets\Emails\Store_Contacts;

defined( 'ABSPATH' ) || exit;

$lc_email    = isset( $email ) && $email instanceof WC_Email ? $email : Current_Email::get();
$lc_contacts = Store_Contacts::get();
$lc_staff    = $lc_email && ! $lc_email->is_customer_email();
$lc_fine     = array(
	'customer' => __( 'Письмо отправлено автоматически. Если есть вопросы — просто ответьте на него, мы поможем.', 'lovecosmetics-widgets' ),
	'staff'    => __( 'Служебное письмо для сотрудников магазина. Ответ на него уйдёт покупателю.', 'lovecosmetics-widgets' ),
);
$lc_links = array_filter(
	array(
		! empty( $lc_contacts['phone'] ) ? '<a href="' . esc_url( $lc_contacts['phone']['href'], array( 'tel' ) ) . '">' . esc_html( $lc_contacts['phone']['text'] ) . '</a>' : '',
		! empty( $lc_contacts['email'] ) ? '<a href="' . esc_url( 'mailto:' . $lc_contacts['email'], array( 'mailto' ) ) . '">' . esc_html( $lc_contacts['email'] ) . '</a>' : '',
	)
);
$lc_host = (string) wp_parse_url( (string) $lc_contacts['site'], PHP_URL_HOST );
?>
										</td>
									</tr>
								</table>
							</td>
						</tr>
						<tr>
							<td class="lc-em-footer" align="center">
								<p><a href="<?php echo esc_url( (string) $lc_contacts['site'] ); ?>" target="_blank" class="lc-em-wordmark" style="font-size:18px;"><?php echo esc_html( Brand::name() ); ?></a></p>
								<?php if ( $lc_links ) : ?>
									<p><?php echo implode( ' &nbsp;·&nbsp; ', $lc_links ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></p>
								<?php endif; ?>
								<?php if ( ! empty( $lc_contacts['address'] ) ) : ?>
									<p><?php echo esc_html( $lc_contacts['address'] ); ?></p>
								<?php endif; ?>
								<?php if ( ! empty( $lc_contacts['socials'] ) ) : ?>
									<p class="lc-em-socials">
										<?php foreach ( $lc_contacts['socials'] as $lc_social ) : ?>
											<a href="<?php echo esc_url( $lc_social['url'] ); ?>" target="_blank"><?php echo esc_html( $lc_social['name'] ); ?></a>
										<?php endforeach; ?>
									</p>
								<?php endif; ?>
								<p><a href="<?php echo esc_url( (string) $lc_contacts['site'] ); ?>" target="_blank"><?php echo esc_html( '' !== $lc_host ? $lc_host : (string) $lc_contacts['site'] ); ?></a></p>
								<p class="lc-em-fine"><?php echo esc_html( $lc_fine[ $lc_staff ? 'staff' : 'customer' ] ); ?></p>
							</td>
						</tr>
					</table>
					<!--[if mso]></td></tr></table><![endif]-->
				</td>
			</tr>
		</table>
	</body>
</html>
