/**
 * LC Товар: вкладки — WAI-ARIA tabs (automatic activation, arrows/Home/End).
 * Until this runs the tab list stays hidden and every panel is shown with its heading.
 */
(function () {
	'use strict';

	function select(tabs, tab, focus) {
		tabs.forEach(function (t) {
			var on = t === tab;
			t.setAttribute('aria-selected', String(on));
			t.tabIndex = on ? 0 : -1;
			document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
		});
		if (focus) tab.focus();
	}

	var KEYS = {
		ArrowRight: function (i, n) { return (i + 1) % n; },
		ArrowLeft: function (i, n) { return (i - 1 + n) % n; },
		Home: function () { return 0; },
		End: function (i, n) { return n - 1; }
	};

	function init(root) {
		if (root.classList.contains('is-ready')) return;
		var list = root.querySelector('[role=tablist]');
		var tabs = Array.prototype.slice.call(root.querySelectorAll('[role=tab]'));
		if (!list || !tabs.length) return;
		list.hidden = false;
		root.classList.add('is-ready');
		select(tabs, tabs[0], false);
		list.addEventListener('click', function (e) {
			var tab = e.target.closest('[role=tab]');
			if (tab) select(tabs, tab, false);
		});
		list.addEventListener('keydown', function (e) {
			var move = KEYS[e.key];
			if (!move) return;
			e.preventDefault();
			select(tabs, tabs[move(tabs.indexOf(document.activeElement), tabs.length)], true);
		});
	}

	function boot(scope) {
		(scope || document).querySelectorAll('[data-lc-tabs]').forEach(init);
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { boot(); });
	else boot();

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/lc-product-tabs.default', function ($el) { boot($el[0]); });
		}
	});
})();
