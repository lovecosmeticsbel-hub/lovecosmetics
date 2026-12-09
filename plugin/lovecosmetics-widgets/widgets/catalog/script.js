/**
 * LC Catalog enhancements. The catalog works without this script (plain GET form, links);
 * here we add: mobile filter drawer, "show all" options, submit on sort change,
 * optional auto-apply and tidy URLs (filter_cat=a,b instead of filter_cat[]=a&filter_cat[]=b).
 */
(function () {
	'use strict';

	var MOBILE = '(max-width: 1024px)';
	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select, summary, [tabindex]:not([tabindex="-1"])';

	/** Builds the target URL from the form, joining repeated values with commas and dropping empties. */
	function formUrl(form) {
		var groups = {};
		var order = [];
		new FormData(form).forEach(function (value, key) {
			var name = key.replace(/\[\]$/, '');
			value = String(value).trim();
			if (!value) {
				return;
			}
			if (!groups[name]) {
				groups[name] = [];
				order.push(name);
			}
			groups[name].push(value);
		});
		var params = new URLSearchParams();
		order.forEach(function (name) {
			params.set(name, groups[name].join(','));
		});
		var url = new URL(form.action, window.location.href);
		url.search = params.toString().replace(/%2C/g, ',');
		return url.toString();
	}

	function submit(form) {
		window.location.assign(formUrl(form));
	}

	function initDrawer(root) {
		var panel = root.querySelector('[data-lc-filters]');
		var toggle = root.querySelector('[data-lc-filters-open]');
		var backdrop = root.querySelector('.lc-cat__backdrop');
		if (!panel || !toggle) {
			return;
		}
		var mq = window.matchMedia(MOBILE);

		function setOpen(open) {
			panel.classList.toggle('is-open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (backdrop) {
				backdrop.hidden = !open;
			}
			if (open) {
				panel.setAttribute('role', 'dialog');
				panel.setAttribute('aria-modal', 'true');
				document.documentElement.style.overflow = 'hidden';
				// The visibility transition makes the drawer focusable a moment after opening.
				window.setTimeout(function () {
					var first = panel.querySelector(FOCUSABLE);
					if (first) {
						first.focus();
					}
				}, 50);
			} else {
				panel.removeAttribute('role');
				panel.removeAttribute('aria-modal');
				document.documentElement.style.overflow = '';
			}
		}

		toggle.addEventListener('click', function () {
			setOpen(true);
		});
		root.querySelectorAll('[data-lc-filters-close]').forEach(function (el) {
			el.addEventListener('click', function () {
				setOpen(false);
				toggle.focus();
			});
		});
		document.addEventListener('keydown', function (e) {
			if (!panel.classList.contains('is-open')) {
				return;
			}
			if (e.key === 'Escape') {
				setOpen(false);
				toggle.focus();
				return;
			}
			if (e.key !== 'Tab') {
				return;
			}
			// Keep focus inside the open drawer.
			var items = Array.prototype.filter.call(panel.querySelectorAll(FOCUSABLE), function (el) {
				return el.offsetParent !== null;
			});
			if (!items.length) {
				return;
			}
			var first = items[0];
			var last = items[items.length - 1];
			if (e.shiftKey && document.activeElement === first) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && document.activeElement === last) {
				e.preventDefault();
				first.focus();
			}
		});
		mq.addEventListener('change', function () {
			if (!mq.matches) {
				setOpen(false);
			}
		});
	}

	function initMore(root) {
		root.querySelectorAll('[data-lc-more]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var extra = document.getElementById(btn.getAttribute('aria-controls'));
				if (!extra) {
					return;
				}
				extra.hidden = false;
				btn.setAttribute('aria-expanded', 'true');
				btn.hidden = true;
				var next = extra.querySelector('input');
				if (next) {
					next.focus();
				}
			});
		});
	}

	function initForms(root) {
		var auto = root.hasAttribute('data-lc-auto');
		var form = root.querySelector('.lc-cat__form');
		if (form) {
			form.addEventListener('submit', function (e) {
				e.preventDefault();
				submit(form);
			});
			if (auto) {
				form.addEventListener('change', function (e) {
					var inDrawer = window.matchMedia(MOBILE).matches;
					if (!inDrawer && e.target.type === 'checkbox') {
						submit(form);
					}
				});
			}
		}
		var sort = root.querySelector('[data-lc-sort]');
		if (sort && sort.form) {
			sort.addEventListener('change', function () {
				submit(sort.form);
			});
		}
	}

	function init(root) {
		if (!root || root.dataset.lcCatReady) {
			return;
		}
		root.dataset.lcCatReady = '1';
		initDrawer(root);
		initMore(root);
		initForms(root);
	}

	function initAll(scope) {
		(scope || document).querySelectorAll('.lc-cat').forEach(init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			initAll();
		});
	} else {
		initAll();
	}
	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/lc-catalog.default', function ($el) {
				initAll($el[0]);
			});
		}
	});
})();
