/**
 * LC Личный кабинет: WooCommerce's login and registration columns become two tabs
 * (role=tablist, arrow keys, Home/End). Without JS both forms stay visible.
 * The registration tab opens first after a failed registration (WooCommerce refills its e-mail)
 * or with #register in the address.
 */
(function () {
	'use strict';

	function select(tabs, panels, index, focus) {
		tabs.forEach(function (tab, i) {
			var on = i === index;
			tab.setAttribute('aria-selected', on ? 'true' : 'false');
			tab.tabIndex = on ? 0 : -1;
			panels[i].hidden = !on;
		});
		if (focus) tabs[index].focus();
	}

	function init(card) {
		var box = card.querySelector('#customer_login');
		if (!box || box.dataset.lcTabs) return;
		var panels = [box.querySelector('.u-column1'), box.querySelector('.u-column2')];
		if (!panels[0] || !panels[1]) return;
		box.dataset.lcTabs = '1';

		var list = document.createElement('div');
		list.className = 'lc-acc__tabs';
		list.setAttribute('role', 'tablist');
		var labels = [card.getAttribute('data-login'), card.getAttribute('data-register')];
		list.setAttribute('aria-label', labels.join(' / '));

		var tabs = panels.map(function (panel, i) {
			var heading = panel.querySelector('h2');
			var tab = document.createElement('button');
			tab.type = 'button';
			tab.id = 'lc-acc-tab-' + i;
			tab.setAttribute('role', 'tab');
			tab.setAttribute('aria-controls', 'lc-acc-panel-' + i);
			tab.textContent = labels[i] || (heading ? heading.textContent : '');
			if (heading) heading.classList.add('lc-visually-hidden');
			panel.id = 'lc-acc-panel-' + i;
			panel.setAttribute('role', 'tabpanel');
			panel.setAttribute('aria-labelledby', tab.id);
			list.appendChild(tab);
			return tab;
		});
		box.parentNode.insertBefore(list, box);
		box.classList.add('lc-acc__tabbed');

		list.addEventListener('click', function (event) {
			var i = tabs.indexOf(event.target.closest('[role=tab]'));
			if (i !== -1) select(tabs, panels, i, false);
		});
		list.addEventListener('keydown', function (event) {
			var i = tabs.indexOf(document.activeElement);
			var keys = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 };
			if (i === -1 || !(event.key in keys)) return;
			event.preventDefault();
			select(tabs, panels, (keys[event.key] + tabs.length) % tabs.length, true);
		});

		var email = panels[1].querySelector('input[type=email]');
		var register = window.location.hash === '#register' || (email && email.value !== '');
		select(tabs, panels, register ? 1 : 0, false);
	}

	function boot() {
		document.querySelectorAll('[data-lc-auth-tabs]').forEach(init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
