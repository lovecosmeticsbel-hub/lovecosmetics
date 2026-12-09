/**
 * Elementor editor view for the "lcw-search" control: Select2 with AJAX search
 * against /wp-json/lcw/v1/search, preloading labels of already saved ids.
 */
(function ($) {
	'use strict';

	function request(params) {
		return $.ajax({
			url: window.lcwSearch.url,
			data: params,
			dataType: 'json',
			headers: { 'X-WP-Nonce': window.lcwSearch.nonce }
		});
	}

	$(window).on('elementor:init', function () {
		var Select2 = elementor.modules.controls.Select2;

		var View = Select2.extend({
			getSearchType: function () {
				return this.model.get('search_type') || 'product';
			},

			getSelect2Options: function () {
				var type = this.getSearchType();
				return $.extend(Select2.prototype.getSelect2Options.apply(this, arguments), {
					minimumInputLength: 1,
					placeholder: window.lcwSearch.i18n.hint,
					ajax: {
						transport: function (params, success, failure) {
							return request({ type: type, q: params.data.q || '' }).then(success, failure);
						},
						delay: 250,
						data: function (params) { return { q: params.term }; },
						processResults: function (data) { return { results: data }; },
						cache: true
					}
				});
			},

			onReady: function () {
				var self = this;
				var value = this.getControlValue();
				var ids = (Array.isArray(value) ? value : (value ? [value] : [])).filter(Boolean);
				if (!ids.length) {
					return Select2.prototype.onReady.apply(this, arguments);
				}
				request({ type: this.getSearchType(), ids: ids.join(',') }).done(function (items) {
					var $select = self.ui.select;
					items.forEach(function (item) {
						if (!$select.find('option[value="' + item.id + '"]').length) {
							$select.append(new Option(item.text, item.id, true, true));
						}
					});
					Select2.prototype.onReady.apply(self);
					$select.val(ids.map(String)).trigger('change.select2');
				});
			}
		});

		elementor.addControlView('lcw-search', View);
	});
})(jQuery);
