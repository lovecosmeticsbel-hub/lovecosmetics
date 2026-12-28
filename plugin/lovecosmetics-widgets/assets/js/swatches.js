/**
 * Variation choice (Swatches_View): keeps the captions with the chosen value's full name,
 * previews the name of a dot under the pointer, and announces the change with the
 * `lc:variant-change` event ({ group, value, variationId }) for whoever owns the price and
 * the cart button (card.js, the product page). The controls themselves are native radios
 * and selects, so selection, arrow keys and form posts need no script.
 * Card dropdown: the native select stays the source of the value. Touch opens the system list;
 * with a mouse or keyboard the drawn button takes the select's place and opens a list placed
 * in <body> (carousels do not cut it), following the ARIA select-only combobox pattern.
 * Event delegation: works for cards added later (editor, AJAX, wishlist).
 */
(function () {
	'use strict';

	/* ── captions and the change event ─────────────────────────────────────── */

	function chosenLabel(group) {
		var checked = group.querySelector('input:checked');
		var opt = checked && checked.closest('[data-lc-label]');
		if (opt) return opt.dataset.lcLabel;
		var select = group.querySelector('select');
		var option = select && select.options[select.selectedIndex];
		return option && option.value ? option.dataset.lcLabel || option.textContent : '';
	}

	function showCaption(group, text) {
		var el = group.querySelector('[data-lc-sw-current]');
		if (el) el.textContent = text || '';
	}

	function paintDot(dot, style) {
		dot.style.cssText = style || '';
		dot.classList.toggle('lc-sw__dot--none', !style);
		dot.classList.toggle('lc-sw__dot--two', !!style && style.indexOf('--lc-sw-color-2') !== -1);
	}

	/** A card may hold both a row of radios and a select (one is hidden by its width): keep them equal. */
	function syncControls(group, input) {
		var select = group.querySelector('select');
		if (select && select !== input) select.value = input.value;
		if (input === select) {
			group.querySelectorAll('input[type=radio]').forEach(function (radio) { radio.checked = radio.value === input.value; });
		}
		var option = select && select.options[select.selectedIndex];
		var text = group.querySelector('[data-lc-sw-val]');
		var dot = group.querySelector('[data-lc-sw-dot]');
		if (option && text) text.textContent = option.dataset.lcLabel || option.textContent;
		if (option && dot) paintDot(dot, option.dataset.lcDot);
	}

	document.addEventListener('change', function (event) {
		var input = event.target;
		var group = input.closest && input.closest('[data-lc-sw]');
		if (!group || !(input.matches('input[type=radio]') || input.matches('select'))) return;
		syncControls(group, input);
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

	/* ── card dropdown: own list for mouse and keyboard ────────────────────── */

	var GAP = 6;
	var EDGE = 8;
	var MAX_HEIGHT = 300;
	var MIN_WIDTH = 220;
	var SHIFT = 12; // more than the card's own lift on hover
	var pop = null;
	var open = null; // { btn, select, active, top, left }
	var typed = '';
	var typedAt = 0;

	/** Puts the drawn button in place of the native select. */
	function upgrade(field) {
		var btn = field.querySelector('.lc-sw__btn');
		var select = field.querySelector('.lc-sw__native');
		if (!select.hidden) {
			select.hidden = true;
			btn.removeAttribute('tabindex');
			btn.removeAttribute('aria-hidden');
			btn.setAttribute('role', 'combobox');
			btn.setAttribute('aria-haspopup', 'listbox');
			btn.setAttribute('aria-expanded', 'false');
		}
		return btn;
	}

	function fieldOf(target) {
		return target.closest ? target.closest('[data-lc-sw-field]') : null;
	}

	function span(className, text) {
		var el = document.createElement('span');
		el.className = className;
		if (text) el.textContent = text;
		return el;
	}

	function buildOption(option, index, dots) {
		var el = document.createElement('div');
		el.className = 'lc-sw-pop__opt';
		el.id = 'lc-sw-pop-' + index;
		el.dataset.index = index;
		el.setAttribute('role', 'option');
		el.setAttribute('aria-selected', String(option.selected));
		if (dots) {
			var dot = span('lc-sw__dot');
			dot.setAttribute('aria-hidden', 'true');
			paintDot(dot, option.dataset.lcDot);
			el.appendChild(dot);
		}
		el.appendChild(span('lc-sw-pop__text', option.dataset.lcLabel || option.textContent));
		if (option.disabled) {
			el.setAttribute('aria-disabled', 'true');
			el.appendChild(span('lc-sw-pop__note', 'нет в наличии'));
		} else if (option.selected) {
			el.appendChild(span('lc-sw-pop__tick'));
		}
		return el;
	}

	/** Under the field, or above it when there is more room; always inside the screen. */
	function place() {
		var rect = open.btn.getBoundingClientRect();
		var screenW = document.documentElement.clientWidth;
		var width = Math.min(Math.max(rect.width, MIN_WIDTH), screenW - EDGE * 2);
		pop.style.width = width + 'px';
		pop.style.maxHeight = MAX_HEIGHT + 'px';
		var below = window.innerHeight - rect.bottom - GAP - EDGE;
		var above = rect.top - GAP - EDGE;
		var up = below < Math.min(pop.offsetHeight, MAX_HEIGHT) && above > below;
		pop.style.maxHeight = Math.max(80, Math.min(MAX_HEIGHT, up ? above : below)) + 'px';
		pop.style.left = Math.max(EDGE, Math.min(rect.left, screenW - EDGE - width)) + 'px';
		pop.style.top = (up ? rect.top - GAP - pop.offsetHeight : rect.bottom + GAP) + 'px';
	}

	function setActive(index) {
		var before = pop.querySelector('.is-active');
		var el = pop.querySelector('[data-index="' + index + '"]');
		if (before) before.classList.remove('is-active');
		if (!el) return;
		open.active = index;
		el.classList.add('is-active');
		open.btn.setAttribute('aria-activedescendant', el.id);
		if (el.offsetTop < pop.scrollTop) pop.scrollTop = el.offsetTop - GAP;
		else if (el.offsetTop + el.offsetHeight > pop.scrollTop + pop.clientHeight) pop.scrollTop = el.offsetTop + el.offsetHeight - pop.clientHeight + GAP;
	}

	function openList(btn) {
		var select = btn.parentNode.querySelector('.lc-sw__native');
		if (open) closeList();
		open = { btn: btn, select: select, active: -1, top: 0, left: 0 };
		if (!pop) {
			pop = document.createElement('div');
			pop.className = 'lc lc-sw-pop';
			pop.id = 'lc-sw-pop';
			pop.setAttribute('role', 'listbox');
			pop.addEventListener('mousedown', function (event) { event.preventDefault(); }); // focus stays on the field
			pop.addEventListener('click', function (event) {
				var el = event.target.closest('[data-index]');
				if (el) choose(parseInt(el.dataset.index, 10));
			});
			pop.addEventListener('mousemove', function (event) {
				var el = event.target.closest('[data-index]');
				if (el && open && !el.hasAttribute('aria-disabled') && !el.classList.contains('is-active')) setActive(parseInt(el.dataset.index, 10));
			});
		}
		pop.textContent = '';
		pop.setAttribute('aria-label', btn.getAttribute('aria-label') || '');
		var options = Array.prototype.slice.call(select.options);
		var dots = options.some(function (o) { return o.dataset.lcDot; });
		options.forEach(function (option, index) {
			if (option.value) pop.appendChild(buildOption(option, index, dots));
		});
		document.body.appendChild(pop);
		btn.focus({ preventScroll: true }); // Safari does not focus a clicked button
		btn.setAttribute('aria-expanded', 'true');
		btn.setAttribute('aria-controls', pop.id);
		var rect = btn.getBoundingClientRect();
		open.top = rect.top;
		open.left = rect.left;
		place();
		var current = options[select.selectedIndex];
		setActive(current && current.value && !current.disabled ? select.selectedIndex : next(-1, 1));
	}

	function closeList() {
		if (!open) return;
		open.btn.setAttribute('aria-expanded', 'false');
		open.btn.removeAttribute('aria-activedescendant');
		open.btn.removeAttribute('aria-controls');
		open = null;
		pop.remove();
	}

	function choose(index) {
		var select = open.select;
		var option = select.options[index];
		if (!option || option.disabled) return;
		var changed = select.selectedIndex !== index;
		closeList();
		if (!changed) return;
		select.selectedIndex = index;
		select.dispatchEvent(new Event('change', { bubbles: true }));
	}

	/** Nearest value that can be chosen from `from` in direction `dir`, else -1. */
	function next(from, dir) {
		var options = open.select.options;
		for (var i = from + dir; i >= 0 && i < options.length; i += dir) {
			if (!options[i].disabled && options[i].value) return i;
		}
		return -1;
	}

	function typeAhead(key) {
		var now = Date.now();
		typed = now - typedAt > 700 ? key : typed + key;
		typedAt = now;
		var found = Array.prototype.findIndex.call(open.select.options, function (o) {
			return !o.disabled && o.value && (o.dataset.lcLabel || '').toLowerCase().indexOf(typed.toLowerCase()) === 0;
		});
		if (found >= 0) setActive(found);
	}

	function onKey(event, btn) {
		var key = event.key;
		var isChar = key.length === 1 && key !== ' ' && !event.ctrlKey && !event.metaKey && !event.altKey;
		if (!open) {
			if (['Enter', ' ', 'ArrowDown', 'ArrowUp'].indexOf(key) === -1 && !isChar) return;
			event.preventDefault();
			openList(btn);
			if (isChar) typeAhead(key);
			return;
		}
		if (key === 'Tab') return closeList();
		var last = open.select.options.length;
		var target = { ArrowDown: [open.active, 1], ArrowUp: [open.active, -1], Home: [-1, 1], End: [last, -1] }[key];
		if (target) {
			var index = next(target[0], target[1]);
			if (index >= 0) setActive(index);
		} else if (key === 'Enter' || key === ' ') choose(open.active);
		else if (key === 'Escape') {
			event.stopPropagation(); // only the list closes, not a dialog around it
			closeList();
		} else if (isChar) typeAhead(key);
		else return;
		event.preventDefault();
	}

	document.addEventListener('pointerover', function (event) {
		var field = event.pointerType === 'mouse' && fieldOf(event.target);
		if (field) upgrade(field);
	});
	document.addEventListener('focusin', function (event) {
		var target = event.target;
		if (!target.matches || !target.matches('.lc-sw__native') || !window.matchMedia('(hover:hover) and (pointer:fine)').matches) return;
		upgrade(fieldOf(target)).focus({ preventScroll: true });
	});
	document.addEventListener('click', function (event) {
		var btn = event.target.closest && event.target.closest('[data-lc-sw-field] .lc-sw__btn');
		if (!btn) return;
		event.preventDefault();
		if (open && open.btn === btn) closeList();
		else openList(btn);
	});
	document.addEventListener('keydown', function (event) {
		var btn = event.target.closest && event.target.closest('.lc-sw__btn[role=combobox]');
		if (btn) onKey(event, btn);
	}, true);
	document.addEventListener('pointerdown', function (event) {
		if (open && !pop.contains(event.target) && !open.btn.contains(event.target)) closeList();
	}, true);
	document.addEventListener('focusout', function (event) {
		if (open && event.target === open.btn) closeList();
	});
	// Like a native list, it does not follow a page or a carousel that scrolls away.
	document.addEventListener('scroll', function (event) {
		if (!open || event.target === pop) return;
		var rect = open.btn.getBoundingClientRect();
		// Late events of a scroll that has already ended do not move the field: ignore them.
		if (Math.abs(rect.top - open.top) > SHIFT || Math.abs(rect.left - open.left) > SHIFT) closeList();
	}, true);
	window.addEventListener('resize', closeList);
	// The card rises on hover and focus: follow the field when it stops.
	document.addEventListener('transitionend', function (event) {
		if (open && event.propertyName === 'transform' && event.target.contains(open.btn)) place();
	});
})();
