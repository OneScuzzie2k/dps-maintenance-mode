(function () {
	'use strict';
	document.addEventListener('DOMContentLoaded', function () {
		var field = document.querySelector('[data-dpsmm-logo]');
		if (!field || !window.wp || !wp.media) {
			return;
		}
		var input = field.querySelector('input');
		var preview = field.querySelector('img');
		var remove = field.querySelector('[data-dpsmm-remove-logo]');
		var frame;
		function showPreview(url) {
			preview.hidden = !url;
			if (url) {
				preview.src = url;
			} else {
				preview.removeAttribute('src');
			}
		}
		field.querySelector('[data-dpsmm-select-logo]').addEventListener('click', function () {
			if (!frame) {
				frame = wp.media({
					title: dpsmmLogo.title,
					button: { text: dpsmmLogo.button },
					library: { type: 'image' },
					multiple: false
				});
				frame.on('select', function () {
					var image = frame.state().get('selection').first().toJSON();
					input.value = image.id;
					showPreview(image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url);
					remove.hidden = false;
				});
			}
			frame.open();
		});
		remove.addEventListener('click', function () {
			input.value = '0';
			showPreview(field.getAttribute('data-default-logo-url'));
			remove.hidden = true;
		});
	});
}());
