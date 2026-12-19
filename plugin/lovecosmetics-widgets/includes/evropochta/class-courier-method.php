<?php
/**
 * WooCommerce shipping method «Европочта курьером»: to the door, to the address of the checkout.
 * Always paid (12.94 Br): the shop's "free from 100 Br" does not apply to it, hence one price tier.
 */

namespace LoveCosmetics\Widgets\Evropochta;

use LoveCosmetics\Widgets\Shipping\Tiered_Method;

defined( 'ABSPATH' ) || exit;

class Courier_Method extends Tiered_Method {

	public const ID = 'lc_evropochta_courier';

	protected function label(): string {
		return __( 'LC: Европочта курьером до двери', 'lovecosmetics-widgets' );
	}

	protected function description(): string {
		return __( 'Курьер Европочты по адресу из заказа; менеджер создаёт отправление из заказа. Всегда платная: порог бесплатной доставки не действует.', 'lovecosmetics-widgets' );
	}

	protected function fields(): array {
		$fields                         = parent::fields();
		$fields['title']['default']     = __( 'Европочта (курьер, до двери)', 'lovecosmetics-widgets' );
		$fields['note']['default']      = __( 'Бесплатная доставка от 100 Br не действует', 'lovecosmetics-widgets' );
		$fields['tiers']['default']     = '0 = 12.94';
		$fields['tiers']['description'] = __( 'По строке: «от суммы = стоимость». 0 = 12.94 — 12.94 Br при любой сумме заказа.', 'lovecosmetics-widgets' );
		$fields['postcode']['default']  = 'no';
		return $fields;
	}
}
