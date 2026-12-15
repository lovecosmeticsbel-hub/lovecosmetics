/**
 * GA4 e-commerce events in the browser. Data comes from the server (includes/analytics):
 * - window.lcwGa.events: this page's events (view_item, view_cart, begin_checkout, purchase, search)
 *   and cart events waiting since the last page;
 * - #lcw-ga-queue: cart events (add_to_cart, remove_from_cart), refreshed with WooCommerce cart fragments;
 * - data-lc-item on product cards: view_item_list (card seen), select_item (card clicked), add_to_wishlist;
 * - #lcw-ga-checkout: add_shipping_info (delivery chosen) and add_payment_info (order placed).
 * Every server event has an id and is sent once per browser tab, even if a cached fragment repeats it.
 * Sends only through gtag(), defined by the Google tag the plugin prints.
 */
(function () {
	'use strict';

	var cfg = window.lcwGa || {};
	if (typeof window.gtag !== 'function') return;

	var SENT_KEY = 'lcw_ga_sent';
	var LIST_BATCH = 20;
	var LIST_DELAY = 800;

	function send(name, params) {
		window.gtag('event', name, params || {});
	}

	/* ── server events, once each ───────────────────────────────── */

	function sentIds() {
		try {
			return JSON.parse(window.sessionStorage.getItem(SENT_KEY) || '[]');
		} catch (e) {
			return [];
		}
	}

	var sentHere = [];

	function markSent(id) {
		sentHere.push(id);
		try {
			window.sessionStorage.setItem(SENT_KEY, JSON.stringify(sentIds().concat([id]).slice(-200)));
		} catch (e) { /* private mode: this page's memory still prevents repeats */ }
	}

	function sendQueued(list) {
		(Array.isArray(list) ? list : []).forEach(function (event) {
			if (!event || !event.name) return;
			if (event.id) {
				if (sentHere.indexOf(event.id) !== -1 || sentIds().indexOf(event.id) !== -1) return;
				markSent(event.id);
			}
			send(event.name, event.params);
		});
	}

	function readJson(id) {
		var el = id && document.getElementById(id);
		if (!el) return null;
		try {
			return JSON.parse(el.textContent || 'null');
		} catch (e) {
			return null;
		}
	}

	function readQueue() {
		sendQueued(readJson(cfg.queueId));
	}

	/* ── product cards ──────────────────────────────────────────── */

	function cardItem(card) {
		try {
			var item = JSON.parse(card.getAttribute('data-lc-item') || 'null');
			if (!item) return null;
			var li = card.closest('li');
			if (li && li.parentNode) item.index = Array.prototype.indexOf.call(li.parentNode.children, li);
			return item;
		} catch (e) {
			return null;
		}
	}

	/** view_item_list / select_item: the list and its items (GA4 takes no value for these). */
	function listParams(items) {
		var params = { items: items };
		if (items[0] && items[0].item_list_name) params.item_list_name = items[0].item_list_name;
		return params;
	}

	var pending = {};
	var pendingTimer = 0;

	function flushLists() {
		pendingTimer = 0;
		Object.keys(pending).forEach(function (name) {
			var items = pending[name];
			for (var i = 0; i < items.length; i += LIST_BATCH) {
				send('view_item_list', listParams(items.slice(i, i + LIST_BATCH)));
			}
		});
		pending = {};
	}

	function seen(card) {
		var item = cardItem(card);
		if (!item) return;
		var name = item.item_list_name || '';
		(pending[name] = pending[name] || []).push(item);
		if (!pendingTimer) pendingTimer = window.setTimeout(flushLists, LIST_DELAY);
	}

	var observer = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
		entries.forEach(function (entry) {
			if (!entry.isIntersecting) return;
			observer.unobserve(entry.target);
			seen(entry.target);
		});
	}, { threshold: 0.5 }) : null;

	function watchCards(root) {
		if (!root.querySelectorAll) return;
		var cards = root.matches && root.matches('[data-lc-item]') ? [root] : root.querySelectorAll('[data-lc-item]');
		Array.prototype.forEach.call(cards, function (card) {
			if (card.hasAttribute('data-lc-item-seen')) return;
			card.setAttribute('data-lc-item-seen', '');
			if (observer) observer.observe(card); else seen(card);
		});
	}

	// select_item: a click on the card's links to the product (not cart, category or brand links).
	document.addEventListener('click', function (event) {
		var link = event.target.closest('a');
		var card = link && link.closest('[data-lc-item]');
		if (!card || link.matches('.ajax_add_to_cart, .lc-card__cat, .lc-card__brand')) return;
		var item = cardItem(card);
		if (item) send('select_item', listParams([item]));
	});

	// add_to_wishlist: capture phase, before the wishlist script flips aria-pressed.
	document.addEventListener('click', function (event) {
		var heart = event.target.closest('[data-lc-wish]');
		if (!heart || heart.getAttribute('aria-pressed') === 'true') return;
		var card = heart.closest('[data-lc-item]');
		var item = card ? cardItem(card) : null;
		var product = cfg.product;
		if (!item && product && String(product.id) === heart.getAttribute('data-lc-wish')) item = product.item;
		if (!item) return;
		var one = {};
		Object.keys(item).forEach(function (key) { if (key !== 'item_list_name' && key !== 'index') one[key] = item[key]; });
		send('add_to_wishlist', { currency: cfg.currency, value: Number(item.price) || 0, items: [one] });
	}, true);

	/* ── checkout: shipping and payment ─────────────────────────── */

	var shippingTouched = false;
	var shippingSent = false;
	var paymentSent = false;

	function checkoutParams(extra) {
		var data = readJson(cfg.checkId);
		if (!data || !data.items) return null;
		var params = { currency: data.currency, value: data.value, items: data.items };
		if (data.coupon) params.coupon = data.coupon;
		Object.keys(extra).forEach(function (key) { if (extra[key]) params[key] = extra[key]; });
		return params;
	}

	function sendShipping() {
		var data = readJson(cfg.checkId) || {};
		var params = checkoutParams({ shipping_tier: data.shipping_tier });
		if (!params) return;
		shippingSent = true;
		send('add_shipping_info', params);
	}

	function chosenPaymentLabel() {
		var input = document.querySelector('input[name="payment_method"]:checked');
		var label = input && document.querySelector('label[for="' + input.id + '"]');
		return label ? label.textContent.replace(/\s+/g, ' ').trim() : '';
	}

	function sendPayment() {
		var data = readJson(cfg.checkId) || {};
		var params = checkoutParams({ payment_type: chosenPaymentLabel() || data.payment_type });
		if (!params) return;
		paymentSent = true;
		send('add_payment_info', params);
	}

	document.addEventListener('change', function (event) {
		var t = event.target;
		if (!t.matches) return;
		if (t.matches('[name^="shipping_method"]')) shippingTouched = true;
		// A visible payment choice is a step of its own; a hidden one is reported with the order.
		if (t.matches('input[name="payment_method"]') && event.isTrusted) sendPayment();
	});

	/* ── boot ───────────────────────────────────────────────────── */

	function boot() {
		sendQueued(cfg.events);
		readQueue();
		watchCards(document);

		if ('MutationObserver' in window) {
			new MutationObserver(function (mutations) {
				mutations.forEach(function (m) {
					Array.prototype.forEach.call(m.addedNodes, function (node) {
						if (node.nodeType === 1) watchCards(node);
					});
				});
			}).observe(document.body, { childList: true, subtree: true });
		}

		var $ = window.jQuery;
		if (!$) return;
		// WooCommerce replaces #lcw-ga-queue with fresh cart fragments, then fires one of these.
		$(document.body).on('added_to_cart removed_from_cart wc_fragments_refreshed wc_fragments_loaded updated_wc_div updated_cart_totals', function () {
			window.setTimeout(readQueue, 0);
		});
		// After the order review refresh, #lcw-ga-checkout holds the newly chosen delivery.
		$(document.body).on('updated_checkout', function () {
			if (!shippingTouched) return;
			shippingTouched = false;
			sendShipping();
		});
		$('form.checkout').on('checkout_place_order', function () {
			if (!shippingSent) sendShipping();
			if (!paymentSent) sendPayment();
			return true;
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
	else boot();
})();
