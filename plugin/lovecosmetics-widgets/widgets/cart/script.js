/**
 * LC Корзина — sends WooCommerce's own cart requests (quantity update, remove, coupon) in the
 * background, swaps in the block from the returned page and refreshes WooCommerce fragments
 * (header count, mini cart). Without JavaScript the same form and links work as usual.
 */
(function () {
	'use strict';

	var timers = new WeakMap();

	function swap(root, html) {
		var doc = new DOMParser().parseFromString(html, 'text/html');
		var fresh = doc.getElementById(root.id);
		if (!fresh) { window.location.reload(); return root; }
		root.replaceWith(fresh);
		fresh.classList.add('is-js');
		if (window.jQuery) window.jQuery(document.body).trigger('wc_fragment_refresh').trigger('updated_wc_div');
		return fresh;
	}

	function send(root, url, body) {
		root.classList.add('is-busy');
		return fetch(url, { method: body ? 'POST' : 'GET', body: body, credentials: 'same-origin' })
			.then(function (r) { return r.text(); })
			.then(function (html) { return swap(root, html); })
			.catch(function () { window.location.reload(); });
	}

	function submit(root, extra) {
		var form = root.querySelector('[data-lc-cart-form]');
		if (!form) return;
		var data = new FormData(form);
		Object.keys(extra).forEach(function (k) { data.set(k, extra[k]); });
		send(root, form.action, data);
	}

	function scheduleUpdate(root) {
		clearTimeout(timers.get(root));
		timers.set(root, setTimeout(function () { submit(root, { update_cart: '1' }); }, 600));
	}

	function step(root, btn) {
		var input = btn.parentNode.querySelector('input');
		var max = parseInt(input.max, 10) || Infinity;
		input.value = Math.min(Math.max((parseInt(input.value, 10) || 0) + parseInt(btn.dataset.lcStep, 10), 0), max);
		scheduleUpdate(root);
	}

	document.addEventListener('click', function (e) {
		var root = e.target.closest('[data-lc-cart]');
		if (!root) return;
		var stepBtn = e.target.closest('[data-lc-step]');
		var link = e.target.closest('[data-lc-cart-link]');
		var coupon = e.target.closest('button[name=apply_coupon]');
		if (stepBtn) { step(root, stepBtn); }
		else if (link) { e.preventDefault(); send(root, link.href); }
		else if (coupon) { e.preventDefault(); submit(root, { apply_coupon: '1' }); }
	});

	document.addEventListener('change', function (e) {
		if (e.target.matches('[data-lc-cart] [data-lc-cart-qty]')) scheduleUpdate(e.target.closest('[data-lc-cart]'));
	});

	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Enter' || !e.target.matches('[data-lc-cart] input')) return;
		var root = e.target.closest('[data-lc-cart]');
		e.preventDefault();
		submit(root, e.target.name === 'coupon_code' ? { apply_coupon: '1' } : { update_cart: '1' });
	});

	function boot() {
		document.querySelectorAll('[data-lc-cart]').forEach(function (root) { root.classList.add('is-js'); });
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
	else boot();

	// Cart changed from elsewhere on the page (carousel, header mini cart): reload the block.
	if (window.jQuery) {
		window.jQuery(document.body).on('added_to_cart removed_from_cart', function () {
			document.querySelectorAll('[data-lc-cart]').forEach(function (root) { send(root, window.location.href); });
		});
	}
})();
