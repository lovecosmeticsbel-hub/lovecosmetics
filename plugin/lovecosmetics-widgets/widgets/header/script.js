/**
 * LC Хедер: search panel toggle, side drawers (menu, mini cart) with focus trap, Escape and
 * scroll lock; screens of the mobile catalog (forward and back); the mini cart opens after WooCommerce's AJAX "add to cart" when enabled.
 */
(function () {
	'use strict';

	var FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type=hidden]),select,textarea,[tabindex]:not([tabindex="-1"])';
	var openDrawer = null;
	var opener = null;

	function setOpenerState(id, open) {
		document.querySelectorAll('[data-lc-open="' + id + '"]').forEach(function (btn) {
			btn.setAttribute('aria-expanded', String(open));
		});
	}

	function open(drawer, trigger) {
		if (openDrawer) close(openDrawer, false);
		opener = trigger || document.activeElement;
		drawer.hidden = false;
		document.documentElement.style.overflow = 'hidden';
		setOpenerState(drawer.id, true);
		requestAnimationFrame(function () {
			drawer.classList.add('is-open');
			var target = drawer.querySelector('[data-lc-close]:not(.lc-hdr__scrim)');
			window.setTimeout(function () { if (target) target.focus(); }, 50);
		});
		openDrawer = drawer;
	}

	/* drill-down screens of the mobile menu (catalog → category → subcategory) */
	function showScreen(drawer, screen, back) {
		drawer.querySelectorAll('[data-lc-screen]').forEach(function (el) { el.hidden = el !== screen; });
		screen.classList.toggle('is-back', !!back);
		screen.classList.remove('is-in');
		void screen.offsetWidth;
		screen.classList.add('is-in');
		var panel = drawer.querySelector('.lc-hdr__panel');
		if (panel) panel.scrollTop = 0;
		var focus = screen.querySelector('[data-lc-back]') || screen.querySelector(FOCUSABLE);
		if (focus) focus.focus();
	}

	function goTo(drawer, id) {
		var target = document.getElementById(id);
		if (!target) return;
		var stack = drawer.lcStack || (drawer.lcStack = []);
		var current = Array.prototype.find.call(drawer.querySelectorAll('[data-lc-screen]'), function (el) { return !el.hidden; });
		if (current) stack.push(current);
		showScreen(drawer, target, false);
	}

	function goBack(drawer) {
		var prev = (drawer.lcStack || []).pop();
		if (prev) showScreen(drawer, prev, true);
	}

	function resetScreens(drawer) {
		var root = drawer.querySelector('[data-lc-screen].is-root');
		if (!root) return;
		drawer.lcStack = [];
		drawer.querySelectorAll('[data-lc-screen]').forEach(function (el) { el.hidden = el !== root; el.classList.remove('is-in', 'is-back'); });
	}

	function close(drawer, restoreFocus) {
		drawer.classList.remove('is-open');
		setOpenerState(drawer.id, false);
		document.documentElement.style.overflow = '';
		openDrawer = null;
		window.setTimeout(function () { if (!drawer.classList.contains('is-open')) { drawer.hidden = true; resetScreens(drawer); } }, 350);
		if (restoreFocus !== false && opener && opener.focus) opener.focus();
	}

	function trap(e) {
		if (!openDrawer) return;
		if (e.key === 'Escape') { close(openDrawer); return; }
		if (e.key !== 'Tab') return;
		var items = Array.prototype.filter.call(openDrawer.querySelectorAll(FOCUSABLE), function (el) { return el.offsetParent !== null; });
		if (!items.length) return;
		var first = items[0], last = items[items.length - 1];
		if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
		else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
	}

	function toggleSearch(root, btn) {
		var panel = root.querySelector('.lc-hdr__search');
		if (!panel) return;
		var show = panel.hidden;
		panel.hidden = !show;
		btn.setAttribute('aria-expanded', String(show));
		if (show) panel.querySelector('input[type=search]').focus();
	}

	function init(root) {
		if (root.dataset.lcReady) return;
		root.dataset.lcReady = '1';
		root.addEventListener('click', function (e) {
			var trigger = e.target.closest('[data-lc-open]');
			var closer = e.target.closest('[data-lc-close]');
			var search = e.target.closest('[data-lc-search-toggle]');
			var go = e.target.closest('[data-lc-go]');
			var back = e.target.closest('[data-lc-back]');
			if (go || back) {
				var host = (go || back).closest('[data-lc-drawer]');
				if (go) goTo(host, go.dataset.lcGo); else goBack(host);
			} else if (trigger) {
				var drawer = document.getElementById(trigger.dataset.lcOpen);
				if (drawer) { e.preventDefault(); open(drawer, trigger); }
			} else if (closer && openDrawer) {
				close(openDrawer);
			} else if (search) {
				toggleSearch(root, search);
			}
		});
		var cart = root.querySelector('[data-lc-cart-drawer]');
		if (cart && root.hasAttribute('data-lc-open-on-add') && window.jQuery) {
			window.jQuery(document.body).on('added_to_cart', function () { open(cart, null); });
		}
	}

	document.addEventListener('keydown', trap);
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape' || openDrawer) return;
		document.querySelectorAll('[data-lc-search-toggle][aria-expanded="true"]').forEach(function (btn) {
			var root = btn.closest('[data-lc-header]');
			toggleSearch(root, btn);
			btn.focus();
		});
	});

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
