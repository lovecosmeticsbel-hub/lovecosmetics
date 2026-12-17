/* LC Подарочные сертификаты: live card preview, sums available for the chosen kind,
   e-mail field only for the electronic certificate, wish counter, e-mail check before sending. */
(function () {
	'use strict';

	function init(root) {
		if (root.dataset.lcReady) return;
		root.dataset.lcReady = '1';
		var form = root.querySelector('form');
		var card = root.querySelector('.lc-gcard');
		var offers = {};
		try { offers = JSON.parse(root.dataset.offers || '{}'); } catch (e) { offers = {}; }

		var emailBox = root.querySelector('[data-lc-gift-email]');
		var email = root.querySelector('#lc-gift-email');
		var emailErr = root.querySelector('[data-lc-gift-email-err]');
		var total = root.querySelector('[data-lc-gift-total]');
		var number = card && card.querySelector('[data-lc-gcard-sum]');

		function checked(name) {
			var el = form.querySelector('input[name="' + name + '"]:checked');
			return el ? el.value : '';
		}

		function replay(cls) {
			if (!card) return;
			card.classList.remove(cls);
			void card.offsetWidth;
			card.classList.add(cls);
		}

		function applyKind() {
			var kind = checked('lc_gift_kind');
			var sums = (offers[kind] || []).map(String);
			var current = checked('lc_gift_sum');
			form.querySelectorAll('input[name="lc_gift_sum"]').forEach(function (input) {
				input.disabled = sums.indexOf(input.value) === -1;
			});
			if (sums.length && sums.indexOf(current) === -1) {
				form.querySelector('input[name="lc_gift_sum"][value="' + sums[0] + '"]').checked = true;
				applySum();
			}
			var electronic = kind === 'ecert';
			emailBox.hidden = !electronic;
			email.disabled = !electronic;
			email.required = electronic;
			root.querySelectorAll('.lc-gift__stage-note').forEach(function (note) {
				note.hidden = note.dataset.for !== kind;
			});
			if (card && card.dataset.kind !== kind) {
				card.dataset.kind = kind;
				replay('is-flip');
			}
		}

		function applySum() {
			var sum = checked('lc_gift_sum');
			if (number) number.textContent = sum;
			if (total) total.textContent = sum;
			replay('is-shine');
		}

		function validEmail() {
			var ok = email.disabled || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim());
			email.setAttribute('aria-invalid', ok ? 'false' : 'true');
			emailErr.hidden = ok;
			return ok;
		}

		form.addEventListener('change', function (e) {
			if (e.target.name === 'lc_gift_kind') applyKind();
			if (e.target.name === 'lc_gift_sum') applySum();
		});
		email.addEventListener('input', function () {
			if (email.getAttribute('aria-invalid') === 'true') validEmail();
		});
		var message = root.querySelector('[data-lc-gift-message]');
		var count = root.querySelector('[data-lc-gift-count]');
		message.addEventListener('input', function () { count.textContent = message.value.length; });
		form.addEventListener('submit', function (e) {
			if (!validEmail()) {
				e.preventDefault();
				email.focus();
			}
		});
		applyKind();
	}

	function boot() {
		document.querySelectorAll('[data-lc-gift]').forEach(init);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/lc-gift-cards.default', function ($el) {
				var root = $el[0].querySelector('[data-lc-gift]');
				if (root) init(root);
			});
		}
	});
})();
