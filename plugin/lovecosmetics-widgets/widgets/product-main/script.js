/**
 * LC Товар: галерея и покупка.
 * - gallery: thumbnails swap the main photo;
 * - variations: the choice itself is native radios/selects (swatches.js announces it with
 *   `lc:variant-change`); price, «Выгода», stock, badge, photo and data-product_id of
 *   WooCommerce's AJAX add-to-cart button follow the matching variation;
 * - quantity stepper keeps data-quantity and the "buy in one click" link in sync;
 * - sticky mobile bar appears once the main button has scrolled out of view.
 * Without JS the form still posts to WooCommerce (first variation pre-selected server-side).
 */
(function () {
	'use strict';

	function setText(el, text) {
		if (el) el.textContent = text || '';
	}

	/** wc-add-to-cart reads the button through jQuery .data(), which caches: drop the cache. */
	function forgetJqData(el) {
		if (window.jQuery) window.jQuery(el).removeData(['product_id', 'quantity']);
	}

	function parse(json, fallback) {
		try {
			return JSON.parse(json || '');
		} catch (e) {
			return fallback;
		}
	}

	/* ── gallery ─────────────────────────────────────────────────── */

	function showImage(root, src, srcset) {
		var img = root.querySelector('[data-lc-main]');
		if (!img || !src) return;
		img.src = src;
		if (srcset) img.srcset = srcset; else img.removeAttribute('srcset');
	}

	function selectThumb(root, thumb) {
		root.querySelectorAll('[data-lc-thumb]').forEach(function (t) {
			if (t === thumb) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current');
		});
		showImage(root, thumb.dataset.src, thumb.dataset.srcset);
	}

	/* ── variations ──────────────────────────────────────────────── */

	function matches(variation, chosen) {
		return Object.keys(chosen).every(function (key) {
			var value = variation.attrs[key];
			return !chosen[key] || value === '' || value === chosen[key];
		});
	}

	function chosenAttrs(root) {
		var chosen = {};
		root.querySelectorAll('.lc-pdp__form [data-lc-sw-key]').forEach(function (group) {
			var key = group.dataset.lcSwKey;
			var control = group.querySelector('select') || group.querySelector('input:checked');
			chosen[key] = control ? control.value : '';
		});
		return chosen;
	}

	function isComplete(chosen) {
		return Object.keys(chosen).every(function (key) { return chosen[key] !== ''; });
	}

	/** Strike out options that no in-stock variation has together with the other choices. */
	function markAvailability(root, variations, chosen) {
		root.querySelectorAll('.lc-pdp__form [data-lc-sw-key] input[type=radio]').forEach(function (input) {
			var probe = Object.assign({}, chosen);
			probe[input.name] = input.value;
			var ok = variations.some(function (v) { return v.buyable && matches(v, probe); });
			var opt = input.closest('.lc-sw__opt');
			if (opt) opt.classList.toggle('is-unavailable', !ok);
		});
	}

	function renderPrice(state, view) {
		var price = view ? view.price : state.initial.price;
		var discount = view ? view.discount : state.initial.discount;
		setText(state.current, view ? price.current : state.initial.currentText);
		if (state.regular) {
			state.regular.hidden = !price.regular;
			setText(state.regular.querySelector('[data-lc-regular-amount]'), price.regular);
		}
		[state.discount, state.badge].forEach(function (el) {
			if (!el) return;
			el.hidden = !(discount > 0);
			setText(el, discount > 0 ? '−' + discount + '%' : '');
		});
		if (state.save) {
			state.save.hidden = !(view && price.save);
			setText(state.save.querySelector('span'), view ? price.save : '');
		}
		setText(state.stickyPrice, view ? price.current : state.initial.currentText);
	}

	function renderStock(state, view) {
		if (!state.stock) return;
		var stock = view ? view.stock : state.initial.stock;
		setText(state.stock, stock.text);
		state.stock.className = state.stock.className.replace(/\bis-\w+/g, '').trim() + ' is-' + stock.state;
	}

	function renderCart(state, view, complete) {
		var buyable = !!(view && view.buyable);
		var texts = state.texts;
		state.add.disabled = !buyable;
		state.add.dataset.product_id = buyable ? String(view.id) : '';
		// An "any value" variation needs the chosen values posted with it: the plain form does that, AJAX by id does not.
		var anyValue = !!(view && Object.keys(view.attrs || {}).some(function (k) { return view.attrs[k] === ''; }));
		state.add.classList.toggle('ajax_add_to_cart', !anyValue);
		setText(state.add, buyable ? texts.add : (complete ? texts.oos : texts.choose));
		if (state.variationInput) state.variationInput.value = view ? String(view.id) : '0';
		if (state.qty && view && view.max) state.qty.max = view.max; else if (state.qty) state.qty.removeAttribute('max');
		renderAlert(state, view, complete);
		syncQuantity(state);
	}

	/** Sold out: «Сообщить о поступлении» takes the place of the quantity and the cart button. */
	function renderAlert(state, view, complete) {
		if (!state.notify) return;
		var id = '';
		if (view && view.stock.state === 'out') id = String(view.id);
		else if (!view && !complete) id = state.initial.alert;
		state.notify.dataset.lcAlert = id;
		state.notify.hidden = !id;
		state.add.hidden = !!id;
		if (state.qtyBox) state.qtyBox.hidden = !!id;
		if (state.stickyAdd) setText(state.stickyAdd, id ? state.stickyAdd.dataset.notify : state.stickyAdd.dataset.text);
		document.dispatchEvent(new CustomEvent('lc:alert-refresh'));
	}

	function applyVariation(state) {
		var chosen = chosenAttrs(state.root);
		var complete = isComplete(chosen);
		var view = complete ? state.variations.filter(function (v) { return matches(v, chosen); })[0] || null : null;
		markAvailability(state.root, state.variations, chosen);
		renderPrice(state, view);
		renderStock(state, view);
		renderCart(state, view, complete);
		var own = view && view.image && state.root.querySelector('[data-lc-thumb][data-id="' + view.image.id + '"]');
		if (own) selectThumb(state.root, own);
		else if (view && view.image) {
			state.root.querySelectorAll('[data-lc-thumb]').forEach(function (t) { t.removeAttribute('aria-current'); });
			showImage(state.root, view.image.src, view.image.srcset);
		} else if (state.firstThumb) selectThumb(state.root, state.firstThumb);
		else showImage(state.root, state.initial.src, state.initial.srcset);
	}

	/* ── quantity, buy now ───────────────────────────────────────── */

	function syncQuantity(state) {
		var qty = 1;
		if (state.qty) {
			var max = parseInt(state.qty.max, 10) || Infinity;
			qty = Math.min(Math.max(parseInt(state.qty.value, 10) || 1, 1), max);
			if (String(qty) !== state.qty.value) state.qty.value = qty;
		}
		state.add.dataset.quantity = String(qty);
		state.add.classList.remove('added');
		forgetJqData(state.add);
		if (state.now) {
			var id = state.add.dataset.product_id;
			state.now.hidden = !id;
			if (id) {
				var url = new URL(state.now.href, window.location.href);
				url.searchParams.set('add-to-cart', id);
				url.searchParams.set('quantity', String(qty));
				state.now.href = url.toString();
			}
		}
	}

	function step(state, delta) {
		if (!state.qty) return;
		state.qty.value = (parseInt(state.qty.value, 10) || 1) + delta;
		syncQuantity(state);
	}

	/* ── sticky bar ──────────────────────────────────────────────── */

	function initSticky(state) {
		var bar = state.root.querySelector('[data-lc-sticky]');
		if (!bar || !('IntersectionObserver' in window)) return;
		bar.hidden = false;
		new IntersectionObserver(function (entries) {
			var e = entries[0];
			bar.classList.toggle('is-visible', !e.isIntersecting && e.boundingClientRect.top < 0);
		}).observe(state.add.parentNode);
		state.stickyAdd.addEventListener('click', function () {
			if (state.notify && !state.notify.hidden) state.notify.click();
			else if (!state.add.disabled) state.add.click();
			else state.form.scrollIntoView({ behavior: 'smooth', block: 'center' });
		});
	}

	/* ── init ────────────────────────────────────────────────────── */

	function init(root) {
		if (root.dataset.lcReady) return;
		root.dataset.lcReady = '1';
		var add = root.querySelector('[data-lc-add]');
		if (!add) return;
		var img = root.querySelector('[data-lc-main]');
		var current = root.querySelector('[data-lc-current]');
		var stock = root.querySelector('[data-lc-stock]');
		var state = {
			root: root,
			form: root.querySelector('.lc-pdp__form'),
			add: add,
			qty: root.querySelector('input[data-lc-qty][type=number]'),
			now: root.querySelector('[data-lc-now]'),
			notify: root.querySelector('.lc-pdp__notify'),
			qtyBox: root.querySelector('[data-lc-qty-box]'),
			stickyAdd: root.querySelector('[data-lc-sticky-add]'),
			current: current,
			regular: root.querySelector('.lc-pdp__price [data-lc-regular]'),
			discount: root.querySelector('[data-lc-discount]'),
			save: root.querySelector('.lc-pdp__save'),
			badge: root.querySelector('[data-lc-badge]'),
			stock: stock,
			stickyPrice: root.querySelector('[data-lc-sticky-price]'),
			variationInput: root.querySelector('[data-lc-variation]'),
			firstThumb: root.querySelector('[data-lc-thumb]'),
			variations: parse(root.dataset.lcVariations, []),
			texts: parse(root.dataset.lcTexts, {}),
			initial: {
				// The whole product to wait for while no variation is chosen: only when every variation is sold out.
				alert: root.dataset.lcSoldOut || '',
				currentText: current ? current.textContent : '',
				price: { regular: '' },
				discount: 0,
				stock: stock ? { text: stock.textContent, state: (stock.className.match(/is-(\w+)/) || [])[1] || 'in' } : null,
				src: img ? img.currentSrc || img.src : '',
				srcset: img ? img.getAttribute('srcset') : ''
			}
		};

		root.addEventListener('click', function (event) {
			var thumb = event.target.closest('[data-lc-thumb]');
			var stepBtn = event.target.closest('[data-lc-step]');
			if (thumb) selectThumb(root, thumb);
			else if (stepBtn) step(state, parseInt(stepBtn.dataset.lcStep, 10));
		});
		root.addEventListener('lc:variant-change', function () { applyVariation(state); });
		if (state.qty) state.qty.addEventListener('change', function () { syncQuantity(state); });
		if (state.variations.length) markAvailability(root, state.variations, chosenAttrs(root));
		syncQuantity(state);
		initSticky(state);
	}

	function boot(scope) {
		(scope || document).querySelectorAll('[data-lc-pdp]').forEach(init);
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { boot(); });
	else boot();

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/lc-product-main.default', function ($el) { boot($el[0]); });
		}
	});
})();
