/**
 * LC Контакты: «Напишите нам» — checks the required fields in the browser, sends the form to
 * the REST endpoint and reports the result in the form's live region.
 */
(function () {
	'use strict';

	var PHONE = /^\+?[\d\s().-]+$/;
	var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

	function contactError(value) {
		if (!value) return 'required';
		if (value.indexOf('@') !== -1) return EMAIL.test(value) ? '' : 'invalid';
		var digits = value.replace(/\D/g, '').length;
		return PHONE.test(value) && digits >= 7 && digits <= 15 ? '' : 'invalid';
	}

	var CHECKS = {
		name: function (value) { return value ? '' : 'required'; },
		contact: contactError
	};

	function setError(form, name, code) {
		var field = form.elements[name];
		var err = field && document.getElementById(field.getAttribute('aria-describedby'));
		if (!field || !err) return;
		var text = code ? (err.dataset[code] || err.dataset.required || '') : '';
		err.textContent = text;
		err.hidden = !text;
		if (text) field.setAttribute('aria-invalid', 'true');
		else field.removeAttribute('aria-invalid');
	}

	/** Checks every field; returns the first invalid one. */
	function validate(form) {
		var first = null;
		Object.keys(CHECKS).forEach(function (name) {
			var field = form.elements[name];
			if (!field) return;
			var code = CHECKS[name](field.value.trim());
			setError(form, name, code);
			if (code && !first) first = field;
		});
		return first;
	}

	function notice(form, type, text) {
		var box = form.querySelector('.lc-contacts__status');
		if (!box) return;
		box.replaceChildren();
		if (!text) return;
		var el = document.createElement('div');
		el.className = 'lc-notice lc-notice--' + type;
		el.textContent = text;
		box.appendChild(el);
	}

	function messages(form) {
		try { return JSON.parse(form.dataset.messages || '{}'); } catch (e) { return {}; }
	}

	function handleError(form, body, status) {
		var text = messages(form);
		var fields = body && body.data && body.data.fields;
		if (fields) {
			Object.keys(fields).forEach(function (name) { setError(form, name, fields[name]); });
			var first = form.querySelector('[aria-invalid="true"]');
			if (first) first.focus();
			notice(form, 'err', '');
			return;
		}
		notice(form, 'err', status === 429 ? text.rate : text.fail);
	}

	function submit(form) {
		var text = messages(form);
		var btn = form.querySelector('[type=submit]');
		var label = btn ? btn.textContent : '';
		if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); btn.textContent = text.sending || label; }
		notice(form, 'ok', '');

		fetch(form.action, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': form.dataset.nonce || '' },
			body: new FormData(form)
		}).then(function (res) {
			return res.json().catch(function () { return {}; }).then(function (body) { return { ok: res.ok, status: res.status, body: body }; });
		}).then(function (r) {
			if (r.ok && r.body && r.body.ok) {
				form.reset();
				notice(form, 'ok', text.success);
			} else {
				handleError(form, r.body, r.status);
			}
		}).catch(function () {
			notice(form, 'err', text.fail);
		}).then(function () {
			if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); btn.textContent = label; }
		});
	}

	function init(form) {
		if (form.dataset.lcReady) return;
		form.dataset.lcReady = '1';
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var invalid = validate(form);
			if (invalid) { invalid.focus(); return; }
			submit(form);
		});
		form.addEventListener('input', function (e) {
			var name = e.target.name;
			if (CHECKS[name] && e.target.getAttribute('aria-invalid') === 'true') {
				setError(form, name, CHECKS[name](e.target.value.trim()));
			}
		});
	}

	function boot(scope) {
		(scope || document).querySelectorAll('[data-lc-contact-form]').forEach(init);
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { boot(); });
	else boot();

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/lc-contacts.default', function ($el) { boot($el[0]); });
		}
	});
})();
