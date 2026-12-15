/**
 * Variation choice (Swatches_View): keeps the caption with the chosen value's full name,
 * previews the name of a dot under the pointer, and announces the change with the
 * `lc:variant-change` event ({ group, value, variationId }) for whoever owns the price and
 * the cart button (card.js, the product page). The controls themselves are native radios
 * and selects, so selection, arrow keys and form posts need no script.
 * Event delegation: works for cards added later (editor, AJAX, wishlist).
 */
(function () {
	'use strict';

	function caption(group) {
		return group.querySelector('[data-lc-sw-current]');
	}

	function chosenLabel(group) {
		var select = group.querySelector('select');
		if (select) {
			var option = select.options[select.selectedIndex];
			return option && option.value ? option.dataset.lcLabel || option.textContent : '';
		}
		var checked = group.querySelector('input:checked');
		var opt = checked && checked.closest('[data-lc-label]');
		return opt ? opt.dataset.lcLabel : '';
	}

	function showCaption(group, text) {
		var el = caption(group);
		if (el) el.textContent = text || '';
	}

	document.addEventListener('change', function (event) {
		var input = event.target;
		var group = input.closest && input.closest('[data-lc-sw]');
		if (!group || !(input.matches('input[type=radio]') || input.matches('select'))) return;
		showCaption(group, chosenLabel(group));
		group.dispatchEvent(new CustomEvent('lc:variant-change', {
			bubbles: true,
			detail: { group: group, value: input.value, variationId: group.hasAttribute('data-lc-variants') ? input.value : '' }
		}));
	});

	// Pointer preview of a dot's name; the chosen name comes back when the pointer leaves.
	document.addEventListener('mouseover', function (event) {
		var opt = event.target.closest && event.target.closest('.lc-sw--swatch [data-lc-label]');
		if (opt) showCaption(opt.closest('[data-lc-sw]'), opt.dataset.lcLabel);
	});
	document.addEventListener('mouseout', function (event) {
		var opt = event.target.closest && event.target.closest('.lc-sw--swatch [data-lc-label]');
		if (!opt || (event.relatedTarget && opt.contains(event.relatedTarget))) return;
		var group = opt.closest('[data-lc-sw]');
		showCaption(group, chosenLabel(group));
	});
})();
