/**
 * Promo code buttons: <button class="lc-code" data-lc-copy="PEACH20">.
 * Copies the code and briefly shows a confirmation that is also announced to screen readers.
 */
(function () {
	'use strict';

	function fallbackCopy(text) {
		var area = document.createElement('textarea');
		area.value = text;
		area.setAttribute('readonly', '');
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild(area);
		area.select();
		var ok = false;
		try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
		document.body.removeChild(area);
		return ok ? Promise.resolve() : Promise.reject();
	}

	function copy(text) {
		if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
		return fallbackCopy(text);
	}

	function announce(button, message, visible) {
		var live = button.parentNode.querySelector('.lc-code__status');
		if (live) live.textContent = message;
		if (visible) button.setAttribute('data-copied', message);
		clearTimeout(button._lcTimer);
		button._lcTimer = setTimeout(function () {
			button.removeAttribute('data-copied');
			if (live) live.textContent = '';
		}, 2000);
	}

	document.addEventListener('click', function (e) {
		var button = e.target.closest && e.target.closest('[data-lc-copy]');
		if (!button) return;
		e.preventDefault();
		var code = button.getAttribute('data-lc-copy');
		copy(code).then(
			function () { announce(button, button.getAttribute('data-lc-done') || 'Скопировано', true); },
			function () { announce(button, code, false); } // clipboard blocked: the code is on the button, just read it out
		);
	});
})();
