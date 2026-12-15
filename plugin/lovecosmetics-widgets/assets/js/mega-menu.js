/**
 * Desktop catalog dropdown of LC Хедер: the «Каталог» button opens it (burger turns into a cross),
 * the page under the header dims; a second press, a click outside or Escape closes it.
 * Hover or focus on a main category shows its pane; the brands pane filters by name and jumps by letter.
 */
(function () {
	'use strict';

	var DESKTOP = window.matchMedia('(min-width: 1025px)');
	var current = null; // { mega, button }

	function headerBottom(root) {
		var bar = root.querySelector('.lc-hdr__bar');
		return Math.max(0, Math.round((bar || root).getBoundingClientRect().bottom));
	}

	function open(root, button) {
		var mega = root.querySelector('[data-lc-mega]');
		if (!mega) return;
		if (current) close(false);
		root.style.setProperty('--lc-mega-top', headerBottom(root) + 'px');
		mega.hidden = false;
		button.setAttribute('aria-expanded', 'true');
		document.documentElement.classList.add('lc-mega-open');
		requestAnimationFrame(function () { mega.classList.add('is-open'); });
		current = { mega: mega, button: button };
	}

	function close(restoreFocus) {
		if (!current) return;
		var c = current;
		current = null;
		c.mega.classList.remove('is-open');
		c.mega.hidden = true;
		c.button.setAttribute('aria-expanded', 'false');
		document.documentElement.classList.remove('lc-mega-open');
		if (restoreFocus) c.button.focus();
	}

	function showPane(mega, top) {
		var id = top.getAttribute('data-lc-mega-pane');
		mega.querySelectorAll('[data-lc-mega-pane]').forEach(function (el) {
			var on = el === top;
			el.classList.toggle('is-active', on);
			if (on) el.setAttribute('aria-current', 'true'); else el.removeAttribute('aria-current');
		});
		mega.querySelectorAll('.lc-mega__pane').forEach(function (pane) { pane.hidden = pane.id !== id; });
	}

	function filterBrands(pane, query) {
		var q = query.trim().toLowerCase();
		var found = 0;
		pane.querySelectorAll('[data-lc-mega-group]').forEach(function (group) {
			var shown = 0;
			group.querySelectorAll('[data-lc-mega-brand]').forEach(function (a) {
				var hit = !q || a.getAttribute('data-lc-mega-brand').indexOf(q) !== -1;
				a.parentNode.hidden = !hit;
				if (hit) shown++;
			});
			group.hidden = !shown;
			found += shown;
		});
		var none = pane.querySelector('[data-lc-mega-none]');
		if (none) none.hidden = found > 0;
	}

	function jumpToLetter(pane, button) {
		var input = pane.querySelector('[data-lc-mega-search]');
		if (input && input.value) { input.value = ''; filterBrands(pane, ''); }
		var group = document.getElementById(button.getAttribute('data-lc-mega-letter'));
		var list = pane.querySelector('.lc-mega__brands');
		if (group && list) list.scrollTop = group.offsetTop; // the list is the offset parent
		pane.querySelectorAll('[data-lc-mega-letter]').forEach(function (b) { b.classList.toggle('is-active', b === button); });
	}

	function init(root) {
		var button = root.querySelector('[data-lc-mega-toggle]');
		var mega = root.querySelector('[data-lc-mega]');
		if (!button || !mega || root.dataset.lcMegaReady) return;
		root.dataset.lcMegaReady = '1';

		button.addEventListener('click', function () {
			if (current && current.mega === mega) close(false); else open(root, button);
		});
		mega.addEventListener('click', function (e) {
			if (e.target.closest('[data-lc-mega-close]')) { close(false); return; }
			var letter = e.target.closest('[data-lc-mega-letter]');
			if (letter) jumpToLetter(letter.closest('.lc-mega__pane'), letter);
		});
		mega.querySelectorAll('[data-lc-mega-pane]').forEach(function (top) {
			top.addEventListener('mouseenter', function () { showPane(mega, top); });
			top.addEventListener('focus', function () { showPane(mega, top); });
		});
		mega.querySelectorAll('[data-lc-mega-search]').forEach(function (input) {
			input.addEventListener('input', function () { filterBrands(input.closest('.lc-mega__pane'), input.value); });
		});
	}

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && current) close(true);
	});
	// a click anywhere outside the dropdown (header icons, the dimmed page) closes it
	document.addEventListener('click', function (e) {
		if (current && !current.mega.contains(e.target) && !current.button.contains(e.target)) close(false);
	});
	// tablets and phones use the menu drawer instead
	var onChange = function () { if (!DESKTOP.matches) close(false); };
	if (DESKTOP.addEventListener) DESKTOP.addEventListener('change', onChange); else DESKTOP.addListener(onChange);

	function boot(scope) {
		(scope || document).querySelectorAll('[data-lc-header]').forEach(init);
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { boot(); });
	else boot();

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/lc-header.default', function ($el) { boot($el[0]); });
		}
	});
})();
