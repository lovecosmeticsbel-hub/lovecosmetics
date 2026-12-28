/**
 * Lightweight carousel over a native scroll-snap track.
 * Markup: [data-lc-carousel] containing .lc-track, optional [data-lc-prev], [data-lc-next],
 * .lc-progress > i, .lc-dots. Options via data-lc-carousel='{"autoplay":5000,"loop":true}'.
 * Without JS the track still scrolls (swipe, trackpad, keyboard).
 */
(function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function init(root) {
		if (!root || root.dataset.lcReady) return;
		root.dataset.lcReady = '1';

		var track = root.querySelector('.lc-track');
		if (!track) return;
		var opts = {};
		try { opts = JSON.parse(root.dataset.lcCarousel || '{}'); } catch (e) { opts = {}; }

		var prev = root.querySelector('[data-lc-prev]');
		var next = root.querySelector('[data-lc-next]');
		var bar = root.querySelector('.lc-progress i');
		var dots = root.querySelector('.lc-dots');
		var timer = null;

		function step() {
			var item = track.firstElementChild;
			if (!item) return track.clientWidth;
			var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
			return item.getBoundingClientRect().width + gap;
		}
		function maxScroll() { return track.scrollWidth - track.clientWidth; }
		function atEnd() { return track.scrollLeft >= maxScroll() - 2; }
		function atStart() { return track.scrollLeft <= 2; }

		function go(dir) {
			if (opts.loop && dir > 0 && atEnd()) return track.scrollTo({ left: 0, behavior: 'smooth' });
			if (opts.loop && dir < 0 && atStart()) return track.scrollTo({ left: maxScroll(), behavior: 'smooth' });
			track.scrollBy({ left: dir * step(), behavior: reduceMotion ? 'auto' : 'smooth' });
		}

		function pages() {
			var perView = Math.max(1, Math.round(track.clientWidth / step()));
			return Math.max(1, Math.ceil(track.children.length / perView));
		}

		function buildDots() {
			if (!dots) return;
			dots.textContent = '';
			for (var i = 0; i < pages(); i++) {
				var b = document.createElement('button');
				b.type = 'button';
				b.setAttribute('aria-label', (root.dataset.lcDotLabel || 'Слайд') + ' ' + (i + 1));
				b.addEventListener('click', (function (index) {
					return function () { track.scrollTo({ left: index * track.clientWidth, behavior: 'smooth' }); };
				})(i));
				dots.appendChild(b);
			}
		}

		function update() {
			var max = maxScroll();
			var ratio = max > 0 ? track.scrollLeft / max : 0;
			var size = track.scrollWidth > 0 ? Math.min(1, track.clientWidth / track.scrollWidth) : 1;
			if (bar) {
				bar.parentNode.style.setProperty('--lc-progress-size', (size * 100) + '%');
				bar.parentNode.style.setProperty('--lc-progress-x', (ratio * (1 / size - 1) * 100) + '%');
			}
			if (prev) prev.disabled = !opts.loop && atStart();
			if (next) next.disabled = !opts.loop && atEnd();
			if (dots) {
				var current = Math.round(ratio * (dots.children.length - 1));
				Array.prototype.forEach.call(dots.children, function (d, i) {
					d.setAttribute('aria-current', String(i === current));
				});
			}
			var hideNav = max <= 2;
			root.querySelectorAll('.lc-nav').forEach(function (nav) { nav.hidden = hideNav; });
		}

		function stop() { if (timer) { clearInterval(timer); timer = null; } }
		function start() {
			stop();
			if (opts.autoplay > 0 && !reduceMotion) timer = setInterval(function () {
				// A card's open dropdown (swatches.js) lies outside the carousel: do not slide away from under it.
				if (!root.querySelector('[aria-expanded="true"]')) go(1);
			}, opts.autoplay);
		}

		if (prev) prev.addEventListener('click', function () { go(-1); });
		if (next) next.addEventListener('click', function () { go(1); });
		track.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
		track.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
			if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
		});
		['mouseenter', 'focusin', 'touchstart'].forEach(function (t) { root.addEventListener(t, stop, { passive: true }); });
		['mouseleave', 'focusout'].forEach(function (t) { root.addEventListener(t, start); });
		if ('ResizeObserver' in window) new ResizeObserver(function () { buildDots(); update(); }).observe(track);

		buildDots();
		update();
		start();
	}

	function initAll(scope) {
		(scope || document).querySelectorAll('[data-lc-carousel]').forEach(init);
	}

	window.lcCarousel = { init: init, initAll: initAll };

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initAll(); });
	else initAll();

	// Elementor editor re-renders widgets: initialise each one when it is (re)drawn.
	var hooked = false;
	function hookElementor() {
		if (hooked || !window.elementorFrontend || !window.elementorFrontend.hooks) return;
		hooked = true;
		window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
			initAll($scope[0]);
		});
	}
	hookElementor();
	window.addEventListener('elementor/frontend/init', hookElementor);
})();
