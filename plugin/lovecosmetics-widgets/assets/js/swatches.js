/**
 * Variation choice (Swatches_View): keeps the caption with the chosen value's full name,
 * previews the name of a dot under the pointer, and announces the change with the
 * `lc:variant-change` event ({ group, value, variationId }) for whoever owns the price and
 * the cart button (card.js, the product page). The controls themselves are native radios
 * and selects, so selection, arrow keys and form posts need no script.
 * Card chips sit in one row that scrolls sideways: the chosen chip is brought into view, faded
 * edges show where more chips hide, a mouse wheel scrolls the row.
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

	/* ── card chips: one row that scrolls sideways ─────────────────────────── */

	/** Fades the edge(s) behind which more chips hide. */
	function edges(row) {
		var max = row.scrollWidth - row.clientWidth;
		row.classList.toggle('has-more-l', row.scrollLeft > 2);
		row.classList.toggle('has-more-r', max - row.scrollLeft > 2);
	}

	/** The chosen chip in view without scrolling the page (no scrollIntoView). */
	function revealChecked(row) {
		var checked = row.querySelector('input:checked');
		var opt = checked && checked.closest('.lc-sw__opt');
		if (!opt) return;
		var left = opt.offsetLeft - row.offsetLeft;
		if (left < row.scrollLeft || left + opt.offsetWidth > row.scrollLeft + row.clientWidth) {
			row.scrollLeft = Math.max(0, left - 8);
		}
	}

	var sizes = window.ResizeObserver ? new ResizeObserver(function (entries) {
		entries.forEach(function (entry) { edges(entry.target); });
	}) : null;

	function prime(root) {
		var rows = root.querySelectorAll ? root.querySelectorAll('[data-lc-sw-scroll]') : [];
		Array.prototype.forEach.call(rows, function (row) {
			if (row.lcPrimed) {
				edges(row); // fonts loaded since: chip widths changed
				return;
			}
			row.lcPrimed = true;
			revealChecked(row);
			edges(row);
			if (sizes) sizes.observe(row);
		});
	}

	document.addEventListener('scroll', function (event) {
		var row = event.target;
		if (row.nodeType === 1 && row.hasAttribute('data-lc-sw-scroll')) edges(row);
	}, true);

	// A mouse wheel scrolls the row sideways while it can; at its ends the page scrolls on.
	document.addEventListener('wheel', function (event) {
		var row = event.target.closest && event.target.closest('[data-lc-sw-scroll]');
		if (!row || event.ctrlKey || Math.abs(event.deltaX) > Math.abs(event.deltaY)) return;
		var max = row.scrollWidth - row.clientWidth;
		if (max <= 0) return;
		var next = Math.min(max, Math.max(0, row.scrollLeft + event.deltaY));
		if (next === row.scrollLeft) return;
		event.preventDefault();
		row.scrollLeft = next;
	}, { passive: false });

	function primeAll() {
		prime(document);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', primeAll);
	else primeAll();
	window.addEventListener('load', primeAll);
	// Cards added later (catalog filters, «load more», wishlist, the editor).
	if (window.MutationObserver) {
		new MutationObserver(function (records) {
			records.forEach(function (record) {
				Array.prototype.forEach.call(record.addedNodes, function (node) {
					if (node.nodeType === 1 && (node.hasAttribute('data-lc-sw-scroll') || node.querySelector('[data-lc-sw-scroll]'))) {
						prime(node.parentNode || node);
					}
				});
			});
		}).observe(document.documentElement, { childList: true, subtree: true });
	}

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
