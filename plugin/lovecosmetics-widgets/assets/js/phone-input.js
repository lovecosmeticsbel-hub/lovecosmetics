/**
 * Checkout phone (Checkout\Phone_Field): the country picker beside the number, the number grouped
 * as the buyer types («29 123-45-67»), a number pasted with its code («+7 912…») switching the
 * country, and a check against the country's rules on leaving the field and before the order is
 * placed. Country rules come from data-lc-tel; the same rules run on the server (Phone_Number),
 * which has the last word. Event delegation: works after checkout fragments are refreshed.
 */
(function () {
	'use strict';

	function rules(wrap) {
		if (!wrap.lcRules) {
			try {
				wrap.lcRules = JSON.parse(wrap.dataset.lcTel || '{}');
			} catch (e) {
				wrap.lcRules = {};
			}
		}
		return wrap.lcRules;
	}

	function parts(wrap) {
		return {
			select: wrap.querySelector('.lc-tel__select'),
			input: wrap.querySelector('input[type=tel]'),
			row: wrap.closest('.form-row'),
			error: wrap.parentNode.querySelector('.lc-tel__error')
		};
	}

	function country(wrap) {
		var p = parts(wrap);
		return rules(wrap)[p.select.value];
	}

	function valid(national, c) {
		return national.length >= c.min && national.length <= c.max && new RegExp('^(?:' + c.lead + ')').test(national);
	}

	/** National digits after dropping a typed trunk prefix («80…», «8…») or the country code. */
	function national(digits, c) {
		var tries = [digits];
		if (c.trunk && digits.indexOf(c.trunk) === 0) tries.push(digits.slice(c.trunk.length));
		if (digits.indexOf(c.dial) === 0) tries.push(digits.slice(c.dial.length));
		for (var i = 0; i < tries.length; i++) {
			if (valid(tries[i], c)) return tries[i];
		}
		return digits;
	}

	function format(digits, c) {
		var out = [];
		var pos = 0;
		for (var i = 0; i < c.groups.length && pos < digits.length; i++) {
			out.push(digits.substr(pos, c.groups[i]));
			pos += c.groups[i];
		}
		if (pos < digits.length && out.length) out[out.length - 1] += digits.slice(pos);
		return out.length ? out[0] + (out.length > 1 ? ' ' + out.slice(1).join('-') : '') : '';
	}

	/** Country of a number typed with its code: the longest code whose rules the rest passes. */
	function byCode(wrap, digits) {
		var all = rules(wrap);
		var best = null;
		var current = parts(wrap).select.value;
		Object.keys(all).forEach(function (iso) {
			var c = all[iso];
			if (digits.indexOf(c.dial) !== 0) return;
			var rest = digits.slice(c.dial.length);
			var fits = valid(rest, c) || rest.length < c.min;
			var score = c.dial.length + (fits ? 10 : 0) + (iso === current ? 0.5 : 0);
			if (!best || score > best.score) best = { iso: iso, rest: rest, score: score };
		});
		return best;
	}

	function showError(wrap, text) {
		var p = parts(wrap);
		if (p.error) {
			p.error.textContent = text || '';
			p.error.hidden = !text;
		}
		if (p.row) {
			p.row.classList.toggle('woocommerce-invalid', !!text);
			p.row.classList.toggle('woocommerce-validated', !text && !!p.input.value);
		}
		p.input.setAttribute('aria-invalid', text ? 'true' : 'false');
	}

	/** Error text for the current number, '' when it is fine (an empty field is WooCommerce's to report). */
	function problem(wrap) {
		var p = parts(wrap);
		var c = country(wrap);
		var digits = p.input.value.replace(/\D/g, '');
		if (!c || !digits) return '';
		if (/[^\d\s().+\-]/.test(p.input.value)) return 'В номере могут быть только цифры.';
		if (valid(national(digits, c), c)) return '';
		var length = c.min === c.max ? c.min : c.min + '–' + c.max;
		return 'Проверьте номер: для страны «' + c.name + '» (+' + c.dial + ') нужно ' + length + ' цифр после кода, например ' + c.example + '.';
	}

	function setCountry(wrap, iso) {
		var p = parts(wrap);
		var c = rules(wrap)[iso];
		if (!c) return;
		p.select.value = iso;
		wrap.querySelector('.lc-tel__flag').textContent = c.flag;
		wrap.querySelector('.lc-tel__dial').textContent = '+' + c.dial;
		p.input.placeholder = c.example;
	}

	/** Regroups the digits and keeps the caret after the same digit. */
	function reformat(wrap) {
		var input = parts(wrap).input;
		var c = country(wrap);
		var value = input.value;
		if (!c || /[^\d\s().+\-]/.test(value)) return;
		var caret = input.selectionStart === null ? value.length : input.selectionStart;
		var trimmed = value.trim();
		var plus = trimmed.charAt(0) === '+';
		if (plus || trimmed.indexOf('00') === 0) {
			// Typed or pasted with the code: the code picks the country, the field keeps the rest.
			var found = byCode(wrap, trimmed.replace(/\D/g, '').slice(plus ? 0 : 2));
			if (!found) return;
			setCountry(wrap, found.iso);
			c = country(wrap);
			value = found.rest;
			caret = value.length;
		}
		var before = value.slice(0, caret).replace(/\D/g, '').length;
		var digitsOnly = value.replace(/\D/g, '').slice(0, c.max + c.dial.length + 2);
		var next = format(digitsOnly, c);
		if (next === input.value) return;
		input.value = next;
		var pos = 0;
		for (var seen = 0; pos < next.length && seen < before; pos++) {
			if (/\d/.test(next.charAt(pos))) seen++;
		}
		if (document.activeElement === input) input.setSelectionRange(pos, pos);
	}

	/** On leaving the field: drop a typed trunk prefix or code, then check. */
	function settle(wrap) {
		var input = parts(wrap).input;
		var c = country(wrap);
		var digits = input.value.replace(/\D/g, '');
		if (c && digits && !/[^\d\s().+\-]/.test(input.value)) input.value = format(national(digits, c), c);
		showError(wrap, problem(wrap));
	}

	document.addEventListener('input', function (event) {
		var wrap = event.target.closest && event.target.closest('[data-lc-tel]');
		if (!wrap || event.target.type !== 'tel') return;
		reformat(wrap);
		if (wrap.lcTouched) showError(wrap, problem(wrap));
	});

	document.addEventListener('change', function (event) {
		var wrap = event.target.closest && event.target.closest('[data-lc-tel]');
		if (!wrap || !event.target.matches('.lc-tel__select')) return;
		setCountry(wrap, event.target.value);
		reformat(wrap);
		if (wrap.lcTouched) showError(wrap, problem(wrap));
		parts(wrap).input.focus();
	});

	document.addEventListener('focusout', function (event) {
		var wrap = event.target.closest && event.target.closest('[data-lc-tel]');
		if (!wrap || event.target.type !== 'tel') return;
		wrap.lcTouched = true;
		settle(wrap);
	});

	// WooCommerce asks `checkout_place_order` before posting; false keeps the order from being sent.
	function bind() {
		if (!window.jQuery) return;
		window.jQuery('form.checkout').on('checkout_place_order', function () {
			var wrap = this.querySelector('[data-lc-tel]');
			if (!wrap) return true;
			wrap.lcTouched = true;
			settle(wrap);
			var text = problem(wrap);
			if (!text) return true;
			var input = parts(wrap).input;
			input.focus();
			input.scrollIntoView({ block: 'center', behavior: 'smooth' });
			return false;
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bind);
	else bind();
})();
