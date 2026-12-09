/* LC Footer: newsletter form — client check, POST to the REST endpoint, polite status line. */
(function () {
	'use strict';

	var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

	function status(form, text, state) {
		var msg = form.nextElementSibling;
		if (msg && msg.classList.contains('lc-ftr__msg')) {
			msg.textContent = text;
			msg.setAttribute('data-state', state);
		}
	}

	function submit(event) {
		var form = event.target.closest('[data-lc-subscribe]');
		if (!form) {
			return;
		}
		event.preventDefault();
		var input = form.querySelector('input[name="email"]');
		var button = form.querySelector('button[type="submit"]');
		var email = input.value.trim();
		if (!EMAIL.test(email)) {
			input.setAttribute('aria-invalid', 'true');
			status(form, form.dataset.invalid, 'error');
			input.focus();
			return;
		}
		input.removeAttribute('aria-invalid');
		button.disabled = true;
		fetch(form.dataset.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': form.dataset.nonce },
			body: JSON.stringify({ email: email, website: form.querySelector('input[name="website"]').value })
		}).then(function (response) {
			if (!response.ok) {
				throw response;
			}
			form.reset();
			status(form, form.dataset.success, 'ok');
		}).catch(function (response) {
			var invalid = response && response.status === 400;
			if (invalid) {
				input.setAttribute('aria-invalid', 'true');
			}
			status(form, invalid ? form.dataset.invalid : form.dataset.failed, 'error');
		}).finally(function () {
			button.disabled = false;
		});
	}

	document.addEventListener('submit', submit);
	document.addEventListener('input', function (event) {
		if (event.target.matches('[data-lc-subscribe] input[aria-invalid]')) {
			event.target.removeAttribute('aria-invalid');
		}
	});
})();
