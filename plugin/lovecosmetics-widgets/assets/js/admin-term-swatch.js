/**
 * Attribute value screens: color picker for «Цвет», media library for «Изображение».
 * After a value is added via AJAX the add form is reset by core; the fields are reset here too.
 */
(function ($) {
	'use strict';

	function initColor(scope) {
		$(scope).find('.lcw-swatch-color').not('.wp-color-picker').wpColorPicker();
	}

	function setImage(box, id, url) {
		box.find('input[type=hidden]').val(id || '');
		box.find('img').attr('src', url || '').toggle(!!url);
		box.find('.lcw-swatch-image__clear').prop('hidden', !url);
	}

	$(function () {
		initColor(document);

		$(document).on('click', '.lcw-swatch-image__pick', function () {
			var box = $(this).closest('.lcw-swatch-image');
			var frame = wp.media({
				title: window.lcwTermSwatch.title,
				button: { text: window.lcwTermSwatch.button },
				library: { type: 'image' },
				multiple: false
			});
			frame.on('select', function () {
				var file = frame.state().get('selection').first().toJSON();
				var sizes = file.sizes || {};
				setImage(box, file.id, (sizes.thumbnail || sizes.full || file).url);
			});
			frame.open();
		});

		$(document).on('click', '.lcw-swatch-image__clear', function () {
			setImage($(this).closest('.lcw-swatch-image'), '', '');
		});

		$(document).ajaxComplete(function (event, xhr, settings) {
			if (!settings || typeof settings.data !== 'string' || settings.data.indexOf('action=add-tag') === -1) return;
			var form = $('#addtag');
			form.find('.lcw-swatch-color').wpColorPicker('color', '').val('');
			setImage(form.find('.lcw-swatch-image'), '', '');
		});
	});
})(jQuery);
