/**
 * LC Личный кабинет: login by code. Step 1 sends the e-mail to lcw/v1/auth/code, step 2 sends
 * the 6 digits to lcw/v1/auth/verify and opens the account. The code is sent on its own once
 * 6 digits are typed or pasted (iOS/Android offer it from the letter: autocomplete=one-time-code).
 * «Send again» waits out the cooldown the server gave. Messages go to the form's live region.
 */
(function () {
	'use strict';

	var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
	var CODE_LENGTH = 6;

	/** REST error code => message key. */
	var ERRORS = {
		lcw_invalid: 'email',
		lcw_code: 'wrong',
		lcw_expired: 'expired',
		lcw_wait: 'wait',
		lcw_rate: 'rate',
		lcw_busy: 'busy'
	};

	function Form(form) {
		this.form = form;
		this.text = {};
		try { this.text = JSON.parse(form.dataset.messages || '{}'); } catch (e) { /* defaults stay empty */ }
		this.steps = { email: form.querySelector('[data-step=email]'), code: form.querySelector('[data-step=code]') };
		this.email = form.elements.email;
		this.code = form.elements.code;
		this.resendBtn = form.querySelector('[data-lc-otp-resend]');
		this.resendLabel = this.resendBtn ? this.resendBtn.textContent : '';
		this.timer = 0;
		this.busy = false;
		this.bind();
	}

	Form.prototype.say = function (key, seconds) {
		return (this.text[key] || this.text.fail || '').replace('{s}', seconds || 0);
	};

	Form.prototype.status = function (type, message) {
		var box = this.form.querySelector('.lc-acc__status');
		box.replaceChildren();
		if (!message) return;
		var el = document.createElement('div');
		el.className = 'lc-notice lc-notice--' + type;
		el.textContent = message;
		box.appendChild(el);
	};

	Form.prototype.fieldError = function (field, message) {
		var err = document.getElementById(field.getAttribute('aria-describedby'));
		if (err) { err.textContent = message || ''; err.hidden = !message; }
		if (message) field.setAttribute('aria-invalid', 'true');
		else field.removeAttribute('aria-invalid');
	};

	Form.prototype.show = function (step) {
		this.steps.email.hidden = step !== 'email';
		this.steps.code.hidden = step !== 'code';
		this.current = step;
		(step === 'email' ? this.email : this.code).focus();
	};

	Form.prototype.post = function (url, data) {
		var body = new FormData();
		Object.keys(data).forEach(function (key) { body.append(key, data[key]); });
		return fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': this.form.dataset.nonce || '' },
			body: body
		}).then(function (res) {
			return res.json().catch(function () { return {}; }).then(function (json) { return { ok: res.ok && json && json.ok, body: json || {} }; });
		}, function () {
			return { ok: false, body: {} };
		});
	};

	Form.prototype.lock = function (button, label) {
		this.busy = !!label;
		if (!button) return;
		if (label) { button.dataset.label = button.textContent; button.textContent = label; }
		else if (button.dataset.label) { button.textContent = button.dataset.label; }
		button.disabled = !!label;
		button.setAttribute('aria-busy', label ? 'true' : 'false');
	};

	/** «Send again» is disabled while the server's cooldown runs. */
	Form.prototype.countdown = function (seconds) {
		var self = this;
		var btn = this.resendBtn;
		if (!btn) return;
		window.clearInterval(this.timer);
		var left = Math.max(0, parseInt(seconds, 10) || 0);
		function tick() {
			btn.disabled = left > 0;
			btn.textContent = left > 0 ? self.say('resend_in', left) : self.resendLabel;
			if (left-- <= 0) window.clearInterval(self.timer);
		}
		tick();
		this.timer = window.setInterval(tick, 1000);
	};

	Form.prototype.error = function (body) {
		var data = body.data || {};
		var key = ERRORS[body.code] || 'fail';
		if (key === 'email') {
			this.show('email');
			this.fieldError(this.email, this.say('email'));
			this.status('err', '');
			return;
		}
		if (key === 'wait') {
			this.countdown(data.retry_after);
		}
		this.status('err', this.say(key, data.retry_after));
	};

	Form.prototype.send = function (button) {
		var self = this;
		var email = this.email.value.trim();
		if (!EMAIL.test(email)) {
			this.show('email');
			this.fieldError(this.email, this.say('email'));
			return;
		}
		this.fieldError(this.email, '');
		this.status('ok', '');
		this.lock(button, this.say('sending'));
		this.post(this.form.dataset.codeUrl, { email: email, website: this.form.elements.website.value }).then(function (r) {
			self.lock(button, '');
			if (!r.ok && r.body.code !== 'lcw_wait') {
				self.error(r.body);
				return;
			}
			self.form.querySelector('[data-lc-otp-to]').textContent = email;
			self.code.value = '';
			self.fieldError(self.code, '');
			self.show('code');
			if (r.ok) self.countdown(r.body.resend_in);
			else self.error(r.body);
		});
	};

	Form.prototype.verify = function (button) {
		var self = this;
		var code = this.code.value.replace(/\D/g, '');
		if (code.length !== CODE_LENGTH) {
			this.fieldError(this.code, this.say('code'));
			return;
		}
		this.fieldError(this.code, '');
		this.status('ok', '');
		this.lock(button, this.say('checking'));
		this.post(this.form.dataset.verifyUrl, { email: this.email.value.trim(), code: code, redirect: this.form.dataset.redirect || '' }).then(function (r) {
			if (r.ok) {
				window.location.assign(r.body.redirect || window.location.href);
				return;
			}
			self.lock(button, '');
			self.code.value = '';
			if (r.body.code === 'lcw_code') self.fieldError(self.code, self.say('wrong'));
			else self.error(r.body);
			self.code.focus();
		});
	};

	Form.prototype.bind = function () {
		var self = this;
		this.current = 'email';
		this.form.addEventListener('submit', function (event) {
			event.preventDefault();
			if (self.busy) return;
			var button = self.steps[self.current].querySelector('[type=submit]');
			if (self.current === 'email') self.send(button);
			else self.verify(button);
		});
		this.code.addEventListener('input', function () {
			var digits = self.code.value.replace(/\D/g, '').slice(0, CODE_LENGTH);
			if (digits !== self.code.value) self.code.value = digits;
			if (digits.length === CODE_LENGTH && !self.busy) self.form.requestSubmit();
		});
		if (this.resendBtn) {
			this.resendBtn.addEventListener('click', function () {
				if (!self.busy) self.send(null);
			});
		}
		var change = this.form.querySelector('[data-lc-otp-change]');
		if (change) {
			change.addEventListener('click', function () {
				window.clearInterval(self.timer);
				self.status('ok', '');
				self.show('email');
			});
		}
	};

	function boot() {
		document.querySelectorAll('[data-lc-otp]').forEach(function (form) {
			if (form.dataset.lcOtpReady) return;
			form.dataset.lcOtpReady = '1';
			new Form(form); // eslint-disable-line no-new
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
