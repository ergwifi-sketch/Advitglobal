(function () {
	'use strict';

	document.querySelectorAll('[data-advit-booking-form]').forEach(function (form) {
		const dateInput = form.querySelector('[name="visit_date"]');
		const timeSelect = form.querySelector('[name="visit_time"]');
		const message = form.querySelector('[data-booking-day-message]');
		const weekdays = (form.getAttribute('data-weekdays') || '').split(',').map(Number);
		const options = Array.from(timeSelect.options).slice(1);
		const update = function () {
			if (!dateInput.value) return;
			const day = new Date(dateInput.value + 'T12:00:00').getDay();
			const available = weekdays.indexOf(day) !== -1;
			options.forEach(function (option) {
				option.disabled = !available;
			});
			if (!available) {
				timeSelect.value = '';
				if (message) message.textContent = 'Please choose one of the available booking days listed above.';
			} else if (message) {
				message.textContent = 'Choose a time. Staff will confirm the final slot.';
			}
		};
		dateInput.addEventListener('change', update);
	});
})();
