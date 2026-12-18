/**
 * LC checkout, «Европочта»: fills «Город» and «Отделение» from the office list (REST, loaded once per
 * page) and keeps the saved choice. The checkout refresh re-renders the block; it is filled again
 * after WooCommerce's "updated_checkout".
 */
(function () {
	'use strict';

	var list = null;

	function load(src) {
		if (!list) {
			list = fetch(src, { credentials: 'same-origin' })
				.then(function (r) { return r.ok ? r.json() : []; })
				.then(function (d) { return Array.isArray(d) ? d : []; })
				.catch(function () { list = null; return []; });
		}
		return list;
	}

	function key(city) {
		return String(city || '').toLowerCase().replace(/ё/g, 'е').replace(/^(г\.|город)\s*/, '').trim();
	}

	function option(value, text, selected) {
		var o = document.createElement('option');
		o.value = value;
		o.textContent = text;
		if (selected) o.selected = true;
		return o;
	}

	function fillStores(root, stores, city, selected) {
		var select = root.querySelector('.lc-ep__store');
		var info = root.querySelector('.lc-ep__info');
		var here = stores.filter(function (s) { return s.city === city; });
		select.innerHTML = '';
		select.appendChild(option('', root.dataset.pickStore, !selected));
		here.forEach(function (s) { select.appendChild(option(s.id, s.name, s.id === selected)); });
		if (here.length === 1 && !selected) select.value = String(here[0].id);
		select.disabled = !city;
		var chosen = here.filter(function (s) { return String(s.id) === select.value; })[0];
		info.textContent = chosen && chosen.hours ? root.dataset.hours.replace('%s', chosen.hours) : '';
	}

	function init(root) {
		if (root.dataset.ready) return;
		root.dataset.ready = '1';
		load(root.dataset.src).then(function (stores) {
			var citySelect = root.querySelector('.lc-ep__city');
			var storeSelect = root.querySelector('.lc-ep__store');
			if (!stores.length) {
				root.classList.add('is-empty');
				root.querySelector('.lc-ep__info').textContent = root.dataset.empty;
				storeSelect.innerHTML = '';
				storeSelect.appendChild(option('', '', true));
				return;
			}
			var cities = [];
			stores.forEach(function (s) { if (cities.indexOf(s.city) < 0) cities.push(s.city); });
			var selected = parseInt(root.dataset.selected, 10) || 0;
			var current = stores.filter(function (s) { return s.id === selected; })[0];
			var city = current ? current.city : (cities.filter(function (c) { return key(c) === key(root.dataset.city); })[0] || '');

			citySelect.innerHTML = '';
			citySelect.appendChild(option('', root.dataset.pickCity, !city));
			cities.forEach(function (c) { citySelect.appendChild(option(c, c, c === city)); });
			citySelect.disabled = false;
			fillStores(root, stores, city, current ? selected : 0);

			citySelect.addEventListener('change', function () { fillStores(root, stores, citySelect.value, 0); });
			storeSelect.addEventListener('change', function () {
				root.dataset.selected = storeSelect.value;
				fillStores(root, stores, citySelect.value, parseInt(storeSelect.value, 10) || 0);
			});
		});
	}

	function scan() {
		document.querySelectorAll('[data-lc-ep]').forEach(init);
	}

	function bind() {
		scan();
		if (window.jQuery) window.jQuery(document.body).on('updated_checkout', scan);
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bind);
	else bind();
})();
