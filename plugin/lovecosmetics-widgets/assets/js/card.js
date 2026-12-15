/**
 * Product card behaviour: when a variation is chosen (swatches.js → `lc:variant-change`),
 * the card shows that variation — photo, price, old price, «Выгода», sale badge, stock —
 * and WooCommerce's native AJAX add-to-cart (wc-add-to-cart) adds exactly it.
 * Variation data comes once per card as JSON in data-lc-variants; prices are plain text
 * written with textContent. Event delegation: works for cards added later (editor, AJAX).
 */
(function () {
	'use strict';

	function setText(el, text) {
		if (el) el.textContent = text || '';
	}

	function variants(group) {
		if (!group.lcVariants) {
			try {
				group.lcVariants = JSON.parse(group.dataset.lcVariants || '{}');
			} catch (e) {
				group.lcVariants = {};
			}
		}
		return group.lcVariants;
	}

	function setPrice(card, price) {
		var wrap = card.querySelector('[data-lc-price]');
		var regular = card.querySelector('[data-lc-regular]');
		var save = card.querySelector('[data-lc-save]');
		var from = wrap && wrap.querySelector('small');
		if (from) from.remove();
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

	/** Variation photo in place of the product's; the hover photo pauses while it is shown. */
	function setImage(card, image) {
		var img = card.querySelector('.lc-card__img:not(.lc-card__img--hover)');
		if (!img) return;
		if (!img.dataset.lcSrc) {
			img.dataset.lcSrc = img.getAttribute('src') || '';
			img.dataset.lcSrcset = img.getAttribute('srcset') || '';
			img.dataset.lcHover = card.classList.contains('lc-card--has-hover') ? '1' : '';
		}
		var src = image ? image.src : img.dataset.lcSrc;
		var srcset = image ? image.srcset : img.dataset.lcSrcset;
		img.removeAttribute('loading');
		img.src = src;
		if (srcset) img.srcset = srcset; else img.removeAttribute('srcset');
		card.classList.toggle('lc-card--has-hover', !image && img.dataset.lcHover === '1');
	}

	function setStock(card, variant) {
		setText(card.querySelector('.lc-card__stock'), variant.stock);
		card.classList.toggle('lc-card--oos', !variant.in_stock);
	}

	function setCart(card, id) {
		var add = card.querySelector('.lc-card__add.ajax_add_to_cart');
		if (!add) return;
		add.dataset.product_id = id;
		add.classList.remove('added');
		// wc-add-to-cart reads the button via jQuery .data(), which caches the first value.
		if (window.jQuery) window.jQuery(add).removeData('product_id');
		var url = new URL(add.href, window.location.href);
		url.searchParams.set('add-to-cart', id);
		add.href = url.toString();
	}

	document.addEventListener('lc:variant-change', function (event) {
		var group = event.detail && event.detail.group;
		var card = group && group.hasAttribute('data-lc-variants') && group.closest('[data-lc-card]');
		var variant = card && variants(group)[event.detail.variationId];
		if (!variant) return;
		setPrice(card, variant.price);
		setDiscount(card, variant.discount);
		setImage(card, variant.image);
		setStock(card, variant);
		if (variant.buyable) setCart(card, event.detail.variationId);
	});
})();
