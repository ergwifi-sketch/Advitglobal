(function () {
	'use strict';

	const calendar = window.AdvItNepaliCalendar;
	const labels = window.advitEventScheduleL10n || {};
	const weekdays = labels.weekdays || ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
	const months = labels.adMonths || ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

	function formatMessage(template, value) {
		return String(template || '%s').replace('%s', value);
	}

	function isoDate(year, month, day) {
		return [year, String(month).padStart(2, '0'), String(day).padStart(2, '0')].join('-');
	}

	function dateLabel(date, system) {
		if ('bs' === system && calendar) {
			return calendar.formatBS(date, false) || date;
		}
		const parts = date.split('-').map(Number);
		return months[parts[1] - 1] + ' ' + parts[2] + ', ' + parts[0];
	}

	function setupDatePicker(picker) {
		const form = picker.closest('form');
		const grid = picker.querySelector('[data-calendar-grid]');
		const monthLabel = picker.querySelector('[data-calendar-month-label]');
		const selectionList = picker.querySelector('[data-selected-date-list]');
		const isBookingPicker = picker.hasAttribute('data-booking-date-picker');
		const fallback = isBookingPicker
			? form && form.querySelector('[data-booking-date-fallback]')
			: form && form.querySelector('.advit-event-date-fallback');
		const fallbackInput = fallback && fallback.querySelector('input');
		if (!form || !grid || !monthLabel || !selectionList || !calendar) return;

		const minDate = picker.getAttribute('data-min-date') || '';
		const initialMaxDate = picker.getAttribute('data-max-date') || '';
		const singleDate = '1' === picker.getAttribute('data-single-date');
		const selectedDates = new Set();
		const initialDate = picker.getAttribute('data-initial-date') || '';
		if (initialDate) selectedDates.add(initialDate);
		if (isBookingPicker) {
			JSON.parse(picker.getAttribute('data-selected-dates') || '[]').forEach(function (date) {
				selectedDates.add(date);
			});
		}
		if (fallbackInput && fallbackInput.value) selectedDates.add(fallbackInput.value);

		const todayParts = minDate.split('-').map(Number);
		let visibleYear = todayParts[0];
		let visibleMonth = todayParts[1];
		const horizonInput = isBookingPicker && form.querySelector('input[name="schedule[horizon_days]"]');

		function maxDate() {
			if (!isBookingPicker || !horizonInput || !/^\d+$/.test(horizonInput.value)) return initialMaxDate;
			const dayCount = Number(horizonInput.value);
			if (dayCount < 1 || dayCount > 180) return initialMaxDate;
			const parts = minDate.split('-').map(Number);
			const date = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
			date.setUTCDate(date.getUTCDate() + dayCount);
			return date.toISOString().slice(0, 10);
		}
		function renderSelection() {
			selectionList.replaceChildren();
			if (selectedDates.size === 0) {
				const empty = document.createElement('p');
				empty.className = 'description';
				empty.textContent = labels.noDates || 'No dates selected yet.';
				selectionList.appendChild(empty);
			} else {
				Array.from(selectedDates).sort().forEach(function (date) {
					const chip = document.createElement('span');
					chip.className = 'advit-admin-date-picker__chip';
					chip.appendChild(document.createTextNode(dateLabel(date, calendar.getSystem())));

					const remove = document.createElement('button');
					remove.type = 'button';
					remove.className = 'button-link-delete';
					remove.setAttribute('aria-label', formatMessage(labels.removeDate, dateLabel(date, calendar.getSystem())));
					remove.textContent = 'x';
					remove.addEventListener('click', function () {
						selectedDates.delete(date);
						renderCalendar();
						renderSelection();
					});
					chip.appendChild(remove);
					selectionList.appendChild(chip);

					const hiddenDate = document.createElement('input');
					hiddenDate.type = 'hidden';
					hiddenDate.name = isBookingPicker ? 'schedule[dates][]' : 'event_dates[]';
					hiddenDate.value = date;
					selectionList.appendChild(hiddenDate);
				});
			}
		}

		function renderCalendar() {
			const firstWeekday = new Date(Date.UTC(visibleYear, visibleMonth - 1, 1)).getUTCDay();
			const daysInMonth = new Date(Date.UTC(visibleYear, visibleMonth, 0)).getUTCDate();
			const range = calendar.calendarMonthRange(visibleYear, visibleMonth);
			const bsMonthLabel = calendar.monthLabel(range.start, range.end);
			const currentMonthStart = isoDate(visibleYear, visibleMonth, 1);
			const nextMonthStart = visibleMonth === 12 ? isoDate(visibleYear + 1, 1, 1) : isoDate(visibleYear, visibleMonth + 1, 1);
			const previousButton = picker.querySelector('[data-calendar-previous]');
			const nextButton = picker.querySelector('[data-calendar-next]');
			if (isBookingPicker) {
				previousButton.disabled = currentMonthStart <= minDate.slice(0, 7) + '-01';
				nextButton.disabled = nextMonthStart > maxDate().slice(0, 7) + '-01';
			}
			monthLabel.textContent = 'bs' === calendar.getSystem() && bsMonthLabel ? bsMonthLabel : months[visibleMonth - 1] + ' ' + visibleYear;
			grid.replaceChildren();

			weekdays.forEach(function (weekday) {
				const heading = document.createElement('span');
				heading.className = 'advit-admin-date-picker__weekday';
				heading.setAttribute('role', 'columnheader');
				heading.textContent = weekday;
				grid.appendChild(heading);
			});

			for (let blank = 0; blank < firstWeekday; blank++) {
				const spacer = document.createElement('span');
				spacer.className = 'advit-admin-date-picker__spacer';
				spacer.setAttribute('aria-hidden', 'true');
				grid.appendChild(spacer);
			}

			for (let day = 1; day <= daysInMonth; day++) {
				const date = isoDate(visibleYear, visibleMonth, day);
				const selected = selectedDates.has(date);
				const dayButton = document.createElement('button');
				dayButton.type = 'button';
				dayButton.className = 'button advit-admin-date-picker__day';
				dayButton.setAttribute('role', 'gridcell');
				dayButton.textContent = String(day);
				dayButton.setAttribute('aria-label', formatMessage(selected ? labels.selectedDate : labels.selectDate, dateLabel(date, calendar.getSystem())));
				if (selected) dayButton.setAttribute('aria-pressed', 'true');
				if (date < minDate || (isBookingPicker && date > maxDate()) || (singleDate && selectedDates.size > 0 && !selected)) {
					dayButton.disabled = true;
				}
				dayButton.addEventListener('click', function () {
					if (selectedDates.has(date)) {
						selectedDates.delete(date);
					} else {
						selectedDates.add(date);
					}
					renderCalendar();
					renderSelection();
				});
				grid.appendChild(dayButton);
			}
		}

		picker.querySelector('[data-calendar-previous]').addEventListener('click', function () {
			if (1 === visibleMonth) {
				visibleMonth = 12;
				visibleYear--;
			} else {
				visibleMonth--;
			}
			renderCalendar();
		});
		picker.querySelector('[data-calendar-next]').addEventListener('click', function () {
			if (12 === visibleMonth) {
				visibleMonth = 1;
				visibleYear++;
			} else {
				visibleMonth++;
			}
			renderCalendar();
		});
		if (horizonInput) horizonInput.addEventListener('input', renderCalendar);
		document.addEventListener('advit-calendar-system-change', renderCalendar);

		if (fallbackInput) {
			fallbackInput.name = isBookingPicker ? 'schedule[dates]_fallback' : 'event_date_fallback';
			fallbackInput.required = false;
			fallback.hidden = true;
		}
		picker.hidden = false;
		renderCalendar();
		renderSelection();
	}

	function setupEventTypeSelect(select) {
		const form = select.closest('form');
		const panel = form && form.querySelector('[data-new-event-type]');
		const input = panel && panel.querySelector('input[name="custom_event_type"]');
		const categoryRow = form && form.querySelector('[data-test-category-row]');
		const categorySelect = categoryRow && categoryRow.querySelector('[data-test-category]');
		if (!panel || !input) return;

		function updatePanel() {
			const isCreating = 'custom_new' === select.value;
			const isCustomType = select.value.startsWith('custom_');
			const isCategoryHidden = 'demo_session' === select.value || isCustomType;
			panel.hidden = !isCreating;
			input.required = isCreating;
			if (categoryRow && categorySelect) {
				categoryRow.hidden = isCategoryHidden;
				categorySelect.disabled = isCategoryHidden;
			}
		}

		select.addEventListener('change', updatePanel);
		updatePanel();
	}

	function setupBookingScheduleMode(form) {
		const modeInputs = Array.from(form.querySelectorAll('[data-booking-schedule-mode]'));
		const datePanel = form.querySelector('[data-specific-date-panel]');
		const weeklyDays = form.querySelector('[data-weekly-days-fieldset]');
		if (modeInputs.length === 0 || !datePanel) return;

		function updateDatePanel() {
			const selectedMode = modeInputs.find(function (input) { return input.checked; });
			const useSpecificDates = selectedMode && 'specific_dates' === selectedMode.value;
			datePanel.hidden = !useSpecificDates;
			if (weeklyDays) weeklyDays.hidden = Boolean(useSpecificDates);
		}

		modeInputs.forEach(function (input) {
			input.addEventListener('change', updateDatePanel);
		});
		updateDatePanel();
	}

	document.querySelectorAll('[data-event-date-picker]').forEach(setupDatePicker);
	document.querySelectorAll('[data-booking-date-picker]').forEach(setupDatePicker);
	document.querySelectorAll('[data-event-type-select]').forEach(setupEventTypeSelect);
	document.querySelectorAll('form').forEach(setupBookingScheduleMode);
})();
