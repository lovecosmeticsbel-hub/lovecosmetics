/**
 * Wishlist: heart toggles on product cards, the header count and the LC Избранное page.
 * Guests: the list lives in localStorage. Signed-in customers: the list from the server
 * (window.lcwWishlist.ids) is the source; a guest list found in the browser is merged into
 * it once, and every change is saved through the REST endpoint (nonce-protected).
 * Event delegation, so cards added later (catalog AJAX, wishlist page) work too.
 */
(function () {
	'use strict';

	var cfg = window.lcwWishlist || {};
	var KEY = 'lcw_wishlist';
	var MAX = 100;
	var ids = [];
	var syncSeq = 0;

	function clean(list) {
		var out = [];
		(Array.isArray(list) ? list : []).forEach(function (v) {
			var n = parseInt(v, 10);
			if (n > 0 && out.indexOf(n) === -1) out.push(n);
		});
		return out.slice(0, MAX);
	}

	function readLocal() {
		try {
			return clean(JSON.parse(window.localStorage.getItem(KEY) || '[]'));
		} catch (e) {
			return [];
		}
	}

	function writeLocal(list) {
		try {
			window.localStorage.setItem(KEY, JSON.stringify(list));
		} catch (e) { /* private mode: keep the list for this page only */ }
	}

	function sync() {
		var seq = ++syncSeq;
		return window.fetch(cfg.sync, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
			body: JSON.stringify({ ids: ids })
		}).then(function (r) {
			return r.ok ? r.json() : null;
		}).then(function (data) {
			if (seq === syncSeq && data && Array.isArray(data.ids)) {
				ids = clean(data.ids);
				render();
			}
		}).catch(function () {});
	}

	function save() {
		if (cfg.user) {
			sync();
		} else {
			writeLocal(ids);
		}
	}

	function render() {
		document.querySelectorAll('[data-lc-wish]').forEach(function (btn) {
			var on = ids.indexOf(parseInt(btn.getAttribute('data-lc-wish'), 10)) !== -1;
			btn.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
		document.querySelectorAll('[data-lc-wish-count]').forEach(function (el) {
			el.textContent = ids.length ? String(ids.length) : '';
			el.hidden = !ids.length;
		});
	}

	/* ── wishlist page ─────────────────────────────────────────── */

	function setPageState(page, state) {
		['loading', 'empty', 'list'].forEach(function (name) {
			var el = page.querySelector('[data-lc-wish-' + name + ']');
			if (el) el.hidden = name !== state;
		});
	}

	function loadPage(page) {
		var list = page.querySelector('[data-lc-wish-list]');
		if (!list) return;
		if (!ids.length) {
			list.innerHTML = '';
			setPageState(page, 'empty');
			return;
		}
		setPageState(page, 'loading');
		var url = cfg.cards + (cfg.cards.indexOf('?') === -1 ? '?' : '&') + 'ids=' + encodeURIComponent(ids.join(','));
		window.fetch(url, { credentials: 'same-origin' })
			.then(function (r) { return r.ok ? r.json() : { html: '' }; })
			.then(function (data) {
				list.innerHTML = (data && data.html) || ''; // card markup rendered and escaped by the server
				setPageState(page, list.children.length ? 'list' : 'empty');
				render();
				document.body.dispatchEvent(new CustomEvent('lcw:wishlist-cards', { bubbles: true }));
			})
			.catch(function () { setPageState(page, 'empty'); });
	}

	function removeFromPage(btn) {
		var page = btn.closest('[data-lc-wishlist]');
		var item = page && btn.closest('.lc-track__item');
		if (!item) return;
		var list = item.parentNode;
		item.remove();
		if (!list.children.length) setPageState(page, 'empty');
	}

	/* ── init ──────────────────────────────────────────────────── */

	if (cfg.user) {
		var server = clean(cfg.ids);
		var guest = readLocal();
		ids = clean(server.concat(guest));
		if (guest.length) {
			try { window.localStorage.removeItem(KEY); } catch (e) { /* ignore */ }
		}
		if (ids.length !== server.length) sync();
	} else {
		ids = readLocal();
	}

	document.addEventListener('click', function (event) {
		var btn = event.target.closest('[data-lc-wish]');
		if (!btn) return;
		event.preventDefault();
		var id = parseInt(btn.getAttribute('data-lc-wish'), 10);
		if (!(id > 0)) return;
		var at = ids.indexOf(id);
		if (at === -1) {
			ids.unshift(id);
			ids = ids.slice(0, MAX);
		} else {
			ids.splice(at, 1);
			removeFromPage(btn);
		}
		save();
		render();
	});

	// Another tab changed the guest list.
	window.addEventListener('storage', function (event) {
		if (event.key === KEY && !cfg.user) {
			ids = readLocal();
			render();
		}
	});

	function boot() {
		render();
		document.querySelectorAll('[data-lc-wishlist]').forEach(loadPage);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
