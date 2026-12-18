/**
 * Back-in-stock alerts: a click on [data-lc-alert="<product id>"] subscribes to that product.
 * Signed-in buyer: one request with the account's address, then a notice. Guest: a dialog asks
 * for the address first. Config and texts come in window.lcwStockAlert.
 * Event delegation, so cards added later work too. The product page changes the button's id with
 * the variation and fires `lc:alert-refresh` to have its state redrawn.
 */
(function () {
	'use strict';

	var cfg = window.lcwStockAlert || {};
	var texts = cfg.texts || {};
	var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
	var NOTICE_MS = 6000;
	var subscribed = (cfg.ids || []).map(String);
	var dialog = null;
	var notice = null;
	var noticeTimer = 0;

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (text) node.textContent = text;
		return node;
	}

	/* ── state of the buttons ────────────────────────────────────── */

	function isOn(btn) {
		return subscribed.indexOf(btn.dataset.lcAlert) !== -1;
	}

	function render() {
		document.querySelectorAll('[data-lc-alert]').forEach(function (btn) {
			var on = isOn(btn);
			var label = btn.querySelector('[data-lc-alert-label]');
			btn.setAttribute('aria-pressed', on ? 'true' : 'false');
			btn.classList.toggle('added', on);
			if (label) label.textContent = on ? btn.dataset.lcAlertDone : btn.dataset.lcAlertText;
		});
	}

	/* ── notice ──────────────────────────────────────────────────── */

	function showNotice(text) {
		if (!notice) {
			notice = el('div', 'lc lc-alert-note');
			notice.setAttribute('role', 'status');
			document.body.appendChild(notice);
		}
		window.clearTimeout(noticeTimer);
		// The live region has to be in the page before its text changes, or it is not announced.
		window.setTimeout(function () {
			notice.textContent = text;
			notice.classList.add('is-visible');
		}, 30);
		noticeTimer = window.setTimeout(function () {
			notice.classList.remove('is-visible');
		}, NOTICE_MS);
	}

	/* ── request ─────────────────────────────────────────────────── */

	function subscribe(id, email, website) {
		var headers = { 'Content-Type': 'application/json' };
		if (cfg.user) headers['X-WP-Nonce'] = cfg.nonce;
		return window.fetch(cfg.url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: headers,
			body: JSON.stringify({ product_id: parseInt(id, 10), email: email || '', website: website || '' })
		}).then(function (response) {
			if (response.ok) return;
			return response.json().catch(function () { return {}; }).then(function (data) {
				throw new Error(texts[data.code] || texts.error);
			});
		}, function () {
			throw new Error(texts.error);
		}).then(function () {
			if (subscribed.indexOf(id) === -1) subscribed.push(id);
			render();
			showNotice(texts.done);
		});
	}

	function subscribeUser(btn) {
		btn.disabled = true;
		subscribe(btn.dataset.lcAlert).catch(function (error) {
			showNotice(error.message);
		}).then(function () {
			btn.disabled = false;
		});
	}

	/* ── guest dialog ────────────────────────────────────────────── */

	function buildDialog() {
		var node = el('dialog', 'lc lc-alert');
		var close = el('button', 'lc-alert__close', '×');
		var title = el('h2', 'lc-h3 lc-alert__title', texts.title);
		var product = el('p', 'lc-alert__product');
		var form = el('form', 'lc-alert__form');
		var field = el('div', 'lc-field');
		var label = el('label', '', texts.email);
		var input = el('input', 'lc-input');
		var error = el('p', 'lc-field__err');
		var trap = el('input', 'lc-visually-hidden');
		var submit = el('button', 'lc-btn lc-btn--primary', texts.submit);

		close.type = 'button';
		close.setAttribute('aria-label', texts.close);
		title.id = 'lc-alert-title';
		node.setAttribute('aria-labelledby', title.id);
		form.noValidate = true;
		input.type = 'email';
		input.name = 'email';
		input.id = 'lc-alert-email';
		input.autocomplete = 'email';
		input.required = true;
		label.htmlFor = input.id;
		error.id = 'lc-alert-error';
		error.setAttribute('role', 'alert');
		input.setAttribute('aria-describedby', error.id);
		trap.type = 'text';
		trap.name = 'website';
		trap.tabIndex = -1;
		trap.autocomplete = 'off';
		trap.setAttribute('aria-hidden', 'true');
		submit.type = 'submit';

		field.append(label, input, error);
		form.append(field, trap, submit);
		node.append(close, title, product, el('p', 'lc-alert__lead', texts.lead), form, el('p', 'lc-field__hint', texts.note));
		document.body.appendChild(node);

		close.addEventListener('click', function () { node.close(); });
		node.addEventListener('click', function (event) {
			// A click on the backdrop also targets the dialog, but lands outside its box.
			var box = node.getBoundingClientRect();
			var inside = event.clientX >= box.left && event.clientX <= box.right && event.clientY >= box.top && event.clientY <= box.bottom;
			if (event.target === node && !inside) node.close();
		});
		form.addEventListener('submit', submitGuest);
		return { node: node, product: product, form: form, input: input, error: error, trap: trap, submit: submit, id: '' };
	}

	function showError(text) {
		dialog.error.textContent = text;
		if (text) dialog.input.setAttribute('aria-invalid', 'true');
		else dialog.input.removeAttribute('aria-invalid');
	}

	function openDialog(btn) {
		if (!dialog) dialog = buildDialog();
		dialog.id = btn.dataset.lcAlert;
		dialog.product.textContent = btn.dataset.lcAlertName || '';
		showError('');
		dialog.node.showModal();
		dialog.input.focus();
	}

	function submitGuest(event) {
		event.preventDefault();
		var email = dialog.input.value.trim();
		if (!EMAIL.test(email)) {
			showError(texts.lcw_email);
			dialog.input.focus();
			return;
		}
		showError('');
		dialog.submit.disabled = true;
		subscribe(dialog.id, email, dialog.trap.value).then(function () {
			dialog.node.close();
		}).catch(function (error) {
			showError(error.message);
		}).then(function () {
			dialog.submit.disabled = false;
		});
	}

	/* ── init ────────────────────────────────────────────────────── */

	document.addEventListener('click', function (event) {
		var btn = event.target.closest('[data-lc-alert]');
		if (!btn || !btn.dataset.lcAlert) return;
		event.preventDefault();
		if (isOn(btn)) showNotice(texts.already);
		else if (cfg.user) subscribeUser(btn);
		else openDialog(btn);
	});
	document.addEventListener('lc:alert-refresh', render);
})();
