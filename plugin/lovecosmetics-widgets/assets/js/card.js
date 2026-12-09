/**
 * Product card behaviour: variation chips switch the shown price and the variation
 * that WooCommerce's native AJAX add-to-cart (wc-add-to-cart) will add.
 * The sale badge follows the chosen variation.
 * Event delegation: works for any number of cards and for cards added later (editor, AJAX).
 * Prices arrive as plain text and are written with textContent.
 */
(function () {
	'use strict';

	function setText(el, text) {
		if (el) el.textContent = text || '';
	}

	function setPrice(card, price) {
		var wrap = card.querySelector('[data-lc-price]');
		var regular = card.querySelector('[data-lc-regular]');
		var save = card.querySelector('[data-lc-save]');
		setText(card.querySelector('[data-lc-current]'), price.current);
		if (wrap) wrap.classList.toggle('lc-card__price--sale', !!price.regular);
		if (regular) {
			regular.hidden = !price.regular;
			setText(regular.querySelector('[data-lc-regular-amount]'), price.regular);
		}
		if (save) {
			save.hidden = !price.save;
			setText(save.querySelector('span'), price.save);
		}
	}

	/** Sale badge of the chosen variation: shown only when that variation is discounted. */
	function setDiscount(card, percent) {
		var badge = card.querySelector('[data-lc-sale-badge]');
		if (!badge) return;
		var value = parseInt(percent, 10) || 0;
		badge.hidden = value <= 0;
		setText(badge, value > 0 ? '−' + value + '%' : '');
	}

	document.addEventListener('click', function (event) {
		var chip = event.target.closest('.lc-card__chips button');
		if (!chip || chip.disabled) return;
		var card = chip.closest('[data-lc-card]');
		chip.parentNode.querySelectorAll('button').forEach(function (b) {
			b.setAttribute('aria-pressed', String(b === chip));
		});
		try {
			setPrice(card, JSON.parse(chip.dataset.price));
		} catch (e) { /* malformed data: keep the old price */ }
		setDiscount(card, chip.dataset.discount);

		var add = card.querySelector('.lc-card__add.ajax_add_to_cart');
		if (add) {
			add.dataset.product_id = chip.dataset.variationId;
			add.classList.remove('added');
			// wc-add-to-cart reads the button via jQuery .data(), which caches the first value.
			if (window.jQuery) window.jQuery(add).removeData('product_id');
			var url = new URL(add.href, window.location.href);
			url.searchParams.set('add-to-cart', chip.dataset.variationId);
			add.href = url.toString();
		}
	});
})();
