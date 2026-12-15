/**
 * LC Оформление заказа: with the payment step hidden the buyer cannot pick a method, so after every
 * checkout refresh the "pay after the manager's call" method stays chosen (WooCommerce's own script
 * would bring back whatever was checked before the refresh).
 */
(function () {
	'use strict';

	function keepManagerMethod() {
		var form = document.querySelector('form.lc-co__form');
		if (!form || !form.querySelector('input[name="lc_pay_hidden"]')) return;
		var manager = form.querySelector('#payment_method_lc_manager');
		if (manager && !manager.checked) {
			manager.checked = true;
			if (window.jQuery) window.jQuery(manager).trigger('change');
		}
	}

	function bind() {
		if (!window.jQuery) return;
		window.jQuery(document.body).on('updated_checkout', keepManagerMethod);
		keepManagerMethod();
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bind);
	else bind();
})();
