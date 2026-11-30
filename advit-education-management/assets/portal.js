(function () {
	'use strict';

	document.querySelectorAll('[data-advit-toast]').forEach(function (toast) {
		window.setTimeout(function () {
			toast.classList.add('is-dismissed');
		}, 5500);
	});

	document.querySelectorAll('[data-profile-photo-input]').forEach(function (input) {
		input.addEventListener('change', function () {
			const file = input.files && input.files[0];
			const form = input.closest('.advit-profile-photo-form');
			const preview = form && form.closest('.advit-portal-profile').querySelector('[data-profile-photo-preview]');
			const fallback = form && form.closest('.advit-portal-profile').querySelector('[data-profile-photo-fallback]');
			const status = form && form.querySelector('[data-profile-photo-status]');
			if (!file) return;
			if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
				if (status) status.textContent = 'Choose a JPG, PNG, or WebP image up to 5 MB.';
				input.value = '';
				return;
			}
			if (preview) {
				preview.src = URL.createObjectURL(file);
				preview.hidden = false;
			}
			if (fallback) fallback.hidden = true;
			if (status) status.textContent = 'Preview ready. Save to upload this photo.';
		});
	});
})();
