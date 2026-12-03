(function () {
	'use strict';

	document.querySelectorAll('[data-advit-toast]').forEach(function (toast) {
		window.setTimeout(function () {
			toast.classList.add('is-dismissed');
		}, 5500);
	});

	document.querySelectorAll('[data-profile-photo-preview]').forEach(function (preview) {
		preview.addEventListener('error', function () {
			preview.hidden = true;
			const fallback = preview.parentNode && preview.parentNode.querySelector('[data-profile-photo-fallback]');
			if (fallback) fallback.hidden = false;
		});
	});

	document.querySelectorAll('[data-profile-photo-input]').forEach(function (input) {
		input.addEventListener('change', function () {
			const file = input.files && input.files[0];
			const form = input.closest('.advit-profile-photo-form');
			const profile = form && form.closest('.advit-dashboard-user');
			const preview = profile && profile.querySelector('[data-profile-photo-preview]');
			const fallback = profile && profile.querySelector('[data-profile-photo-fallback]');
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
			if (status) status.textContent = 'Uploading photo…';
			if (form) {
				form.classList.add('is-uploading');
				if (typeof form.requestSubmit === 'function') {
					form.requestSubmit();
				} else {
					form.submit();
				}
			}
		});
	});

	document.querySelectorAll('[data-class-batch-select]').forEach(function (select) {
		const form = select.closest('form');
		if (!form) return;
		const daysInput = form.querySelector('[data-class-days-input]');
		const daysMode = form.elements.namedItem('class_days_mode');

		const updateDaysRequirement = function () {
			if (daysInput && daysMode) {
				daysInput.required = daysMode.value !== 'daily';
			}
		};

		select.addEventListener('change', function () {
			const option = select.options[select.selectedIndex];
			const data = option && option.value !== '0' ? option.dataset : {};
			const setValue = function (name, value) {
				const field = form.elements.namedItem(name);
				if (field) field.value = value || '';
			};
			const daily = (data.classDays || '').trim().toLowerCase() === 'daily';
			setValue('batch_name', data.className);
			setValue('course_slug', data.classCourse || 'pte');
			setValue('class_days', daily ? '' : data.classDays);
			setValue('class_days_mode', daily ? 'daily' : 'weekdays');
			setValue('start_time', data.classStartTime);
			setValue('end_time', data.classEndTime);
			setValue('start_date', data.classStartDate);
			setValue('end_date', data.classEndDate);
			setValue('delivery_mode', data.classMode || 'classroom');
			setValue('location', data.classLocation);
			setValue('join_url', data.classJoinUrl);
			setValue('capacity', data.classCapacity || '30');
			updateDaysRequirement();
		});

		if (daysMode) {
			daysMode.addEventListener('change', updateDaysRequirement);
		}
		updateDaysRequirement();
	});
})();
