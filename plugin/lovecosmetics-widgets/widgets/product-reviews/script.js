/**
 * LC Товар: отзывы — "Написать отзыв" opens the form, "Показать ещё" reveals the next batch.
 * Opening via #lc-rev-form-… in the URL (e.g. after a failed submit) also shows the form.
 */
(function () {
	'use strict';

	function openForm(root, link) {
		var form = root.querySelector('[data-lc-form]');
		if (!form) return;
		form.hidden = false;
		if (link) link.setAttribute('aria-expanded', 'true');
		var field = form.querySelector('input:not([type=hidden]), textarea');
		form.scrollIntoView({ behavior: 'smooth', block: 'start' });
		if (field) setTimeout(function () { field.focus({ preventScroll: true }); }, 300);
	}

	function showMore(root, btn) {
		var step = parseInt(btn.dataset.lcMore, 10) || 3;
		var rest = root.querySelectorAll('[data-lc-more-item][hidden]');
		Array.prototype.slice.call(rest, 0, step).forEach(function (item, i) {
			item.hidden = false;
			if (i === 0) { item.tabIndex = -1; item.focus(); }
		});
		if (rest.length <= step) btn.remove();
	}

	function init(root) {
		if (root.dataset.lcReady) return;
		root.dataset.lcReady = '1';
		root.addEventListener('click', function (e) {
			var write = e.target.closest('[data-lc-write]');
			var more = e.target.closest('[data-lc-more]');
			if (write) { e.preventDefault(); openForm(root, write); }
			else if (more) showMore(root, more);
		});
		var form = root.querySelector('[data-lc-form]');
		if (form && (location.hash === '#' + form.id || location.hash === '#respond')) openForm(root, root.querySelector('[data-lc-write]'));
	}

	function boot(scope) {
		(scope || document).querySelectorAll('[data-lc-reviews]').forEach(init);
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { boot(); });
	else boot();

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/lc-product-reviews.default', function ($el) { boot($el[0]); });
		}
	});
})();
