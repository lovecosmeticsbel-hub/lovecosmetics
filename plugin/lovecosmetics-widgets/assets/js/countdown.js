/**
 * Countdown: <div data-lc-countdown="1735689599000"> with children [data-lc-cd="d|h|m|s"].
 * The end time is a UTC timestamp in ms computed on the server (store timezone).
 * When there is no "d" unit, hours carry the whole remainder. At zero the timer gets [data-done].
 */
(function () {
	'use strict';

	var pad = function (n) { return String(n).padStart(2, '0'); };

	function init(el) {
		if (el.dataset.lcReady) return;
		el.dataset.lcReady = '1';
		var end = parseInt(el.getAttribute('data-lc-countdown'), 10);
		if (!end) return;
		var out = {};
		el.querySelectorAll('[data-lc-cd]').forEach(function (b) { out[b.getAttribute('data-lc-cd')] = b; });
		var timer;
		function tick() {
			var left = Math.max(0, end - Date.now());
			var s = Math.floor(left / 1000);
			var days = out.d ? Math.floor(s / 86400) : 0;
			var hours = Math.floor((s - days * 86400) / 3600);
			if (out.d) out.d.textContent = pad(days);
			if (out.h) out.h.textContent = pad(hours);
			if (out.m) out.m.textContent = pad(Math.floor(s / 60) % 60);
			if (out.s) out.s.textContent = pad(s % 60);
			if (!left) { el.setAttribute('data-done', ''); clearInterval(timer); }
		}
		tick();
		timer = setInterval(tick, 1000);
	}

	function initAll(scope) { (scope || document).querySelectorAll('[data-lc-countdown]').forEach(init); }

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initAll(); });
	else initAll();

	function hookElementor() {
		if (!window.elementorFrontend || !window.elementorFrontend.hooks || hookElementor.done) return;
		hookElementor.done = true;
		window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) { initAll($scope[0]); });
	}
	hookElementor();
	window.addEventListener('elementor/frontend/init', hookElementor);
})();
