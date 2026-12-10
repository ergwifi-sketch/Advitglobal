(function () {
	'use strict';

	function formatWallTime(time) {
		const parts = time.split(':').map(Number);
		const hour = parts[0] % 12 || 12;
		return hour + ':' + String(parts[1]).padStart(2, '0') + (parts[0] < 12 ? ' AM' : ' PM');
	}

	function fixedTimezoneOffset(timezone) {
		const match = /^([+-])(\d{2}):(\d{2})$/.exec(timezone);
		if (!match) return null;
		const minutes = Number(match[2]) * 60 + Number(match[3]);
		return match[1] === '+' ? minutes : -minutes;
	}

	function dateInTimezone(timezone) {
		const offset = fixedTimezoneOffset(timezone);
		if (offset !== null) {
			return new Date(Date.now() + offset * 60000).toISOString().slice(0, 10);
		}
		const parts = {};
		new Intl.DateTimeFormat('en-CA', {
			timeZone: timezone,
			year: 'numeric',
			month: '2-digit',
			day: '2-digit'
		}).formatToParts(new Date()).forEach(function (part) {
			if (part.type !== 'literal') parts[part.type] = part.value;
		});
		return parts.year + '-' + parts.month + '-' + parts.day;
	}

	function wallTimeToDate(date, time, timezone) {
		const dateParts = date.split('-').map(Number);
		const timeParts = time.split(':').map(Number);
		const target = Date.UTC(dateParts[0], dateParts[1] - 1, dateParts[2], timeParts[0], timeParts[1]);
		const offset = fixedTimezoneOffset(timezone);
		if (offset !== null) return new Date(target - offset * 60000);
		let timestamp = target;
		const formatter = new Intl.DateTimeFormat('en-CA', {
			timeZone: timezone,
			year: 'numeric',
			month: '2-digit',
			day: '2-digit',
			hour: '2-digit',
			minute: '2-digit',
			second: '2-digit',
			hourCycle: 'h23'
		});

		for (let attempt = 0; attempt < 4; attempt++) {
			const parts = {};
			formatter.formatToParts(new Date(timestamp)).forEach(function (part) {
				if (part.type !== 'literal') parts[part.type] = Number(part.value);
			});
			const represented = Date.UTC(parts.year, parts.month - 1, parts.day, parts.hour, parts.minute, parts.second);
			const difference = target - represented;
			timestamp += difference;
			if (difference === 0) break;
		}
		return new Date(timestamp);
	}

	function formatInTimezone(date, time, sourceTimezone, targetTimezone) {
		try {
			const instant = wallTimeToDate(date, time, sourceTimezone);
			const targetOffset = fixedTimezoneOffset(targetTimezone);
			const displayInstant = targetOffset === null ? instant : new Date(instant.getTime() + targetOffset * 60000);
			const displayTimezone = targetOffset === null ? targetTimezone : 'UTC';
			const parts = {};
			new Intl.DateTimeFormat('en-US', {
				timeZone: displayTimezone,
				hour: 'numeric',
				minute: '2-digit'
			}).formatToParts(displayInstant).forEach(function (part) {
				if (part.type !== 'literal') parts[part.type] = part.value;
			});
			return parts.hour + ':' + parts.minute + ' ' + parts.dayPeriod;
		} catch (error) {
			return formatWallTime(time);
		}
	}

	function isPastSlot(date, time, timezone) {
		try {
			return wallTimeToDate(date, time, timezone).getTime() <= Date.now();
		} catch (error) {
			return false;
		}
	}

	document.querySelectorAll('[data-advit-booking-form]').forEach(function (form) {
		const dateInput = form.querySelector('[name="visit_date"]');
		const timeSelect = form.querySelector('[name="visit_time"]');
		const timezoneSelect = form.querySelector('[data-booking-timezone]');
		const message = form.querySelector('[data-booking-day-message]');
		const weekdays = (form.getAttribute('data-weekdays') || '').split(',').map(Number);
		const options = Array.from(timeSelect.options).slice(1);
		const bookedSlots = JSON.parse(form.getAttribute('data-booked-slots') || '[]');
		const bookedSlotKeys = new Set(bookedSlots.map(function (slot) { return slot.date + ' ' + slot.time; }));
		const calendar = form.querySelector('[data-booking-calendar]');
		const dateMode = calendar && 'specific_dates' === calendar.getAttribute('data-date-mode');
		const allowedDates = new Set(JSON.parse(calendar && calendar.getAttribute('data-allowed-dates') || '[]'));
		let calendarMonth = calendar ? new Date(calendar.getAttribute('data-min-date') + 'T12:00:00') : null;

		function dateString(date) {
			return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
		}

		function renderCalendar() {
			if (!calendar) return;
			const grid = calendar.querySelector('[data-calendar-grid]');
			const monthLabel = calendar.querySelector('[data-calendar-month]');
			const previous = calendar.querySelector('[data-calendar-previous]');
			const next = calendar.querySelector('[data-calendar-next]');
			const minDate = calendar.getAttribute('data-min-date');
			const maxDate = calendar.getAttribute('data-max-date');
			const monthStart = new Date(calendarMonth.getFullYear(), calendarMonth.getMonth(), 1);
			const monthEnd = new Date(calendarMonth.getFullYear(), calendarMonth.getMonth() + 1, 0);
			const firstWeekday = (monthStart.getDay() + 6) % 7;
			const selectedDate = dateInput.value;
			const calendarSystem = window.AdvItNepaliCalendar.getSystem();

			monthLabel.textContent = 'bs' === calendarSystem
				? (window.AdvItNepaliCalendar.monthLabel(dateString(monthStart), dateString(monthEnd)) || new Intl.DateTimeFormat(undefined, { month: 'long', year: 'numeric' }).format(monthStart))
				: new Intl.DateTimeFormat(undefined, { month: 'long', year: 'numeric' }).format(monthStart);
			previous.disabled = dateString(monthStart) <= minDate.slice(0, 7) + '-01';
			next.disabled = dateString(new Date(monthStart.getFullYear(), monthStart.getMonth() + 1, 1)) > maxDate.slice(0, 7) + '-01';
			grid.replaceChildren();

			['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].forEach(function (weekday) {
				const heading = document.createElement('span');
				heading.className = 'advit-booking-calendar__weekday';
				heading.textContent = weekday;
				grid.appendChild(heading);
			});
			for (let blank = 0; blank < firstWeekday; blank++) {
				const spacer = document.createElement('span');
				spacer.setAttribute('aria-hidden', 'true');
				grid.appendChild(spacer);
			}
			for (let day = 1; day <= monthEnd.getDate(); day++) {
				const date = new Date(calendarMonth.getFullYear(), calendarMonth.getMonth(), day, 12);
				const value = dateString(date);
				const hasOpenSlot = options.some(function (option) {
					const slot = option.getAttribute('data-slot-time') || option.value;
					return !bookedSlotKeys.has(value + ' ' + slot) && !isPastSlot(value, slot, timezoneSelect.getAttribute('data-site-timezone'));
				});
				const scheduleAllowsDate = dateMode ? allowedDates.has(value) : weekdays.indexOf(date.getDay()) !== -1;
				const available = value >= minDate && value <= maxDate && scheduleAllowsDate && hasOpenSlot;
				const button = document.createElement('button');
				button.type = 'button';
				button.className = 'advit-booking-calendar__day ' + (available ? 'is-available' : 'is-unavailable');
				const nepaliDate = 'bs' === calendarSystem ? window.AdvItNepaliCalendar.toBS(value) : null;
				button.textContent = nepaliDate ? String(nepaliDate.date) : String(day);
				button.disabled = !available;
				button.setAttribute('aria-label', (nepaliDate ? window.AdvItNepaliCalendar.formatBS(value, false) : value) + (available ? ', available to request' : ', not available'));
				if (value === selectedDate) {
					button.classList.add('is-selected');
					button.setAttribute('aria-pressed', 'true');
				}
				if (available) {
					button.addEventListener('click', function () {
						dateInput.value = value;
						dateInput.dispatchEvent(new Event('change', { bubbles: true }));
					});
				}
				grid.appendChild(button);
			}
		}

		function update() {
			const timezone = timezoneSelect.value;
			options.forEach(function (option) {
				const slot = option.getAttribute('data-slot-time') || option.value;
				option.textContent = formatInTimezone(
					dateInput.value || dateInTimezone(timezoneSelect.getAttribute('data-site-timezone')),
					slot,
					timezoneSelect.getAttribute('data-site-timezone'),
					timezone
				);
			});

			if (!dateInput.value) return;
			const day = new Date(dateInput.value + 'T12:00:00').getDay();
			const available = dateMode ? allowedDates.has(dateInput.value) : weekdays.indexOf(day) !== -1;
			options.forEach(function (option) {
				const slot = option.getAttribute('data-slot-time') || option.value;
				option.disabled = !available || bookedSlotKeys.has(dateInput.value + ' ' + slot) || isPastSlot(dateInput.value, slot, timezoneSelect.getAttribute('data-site-timezone'));
			});
			const selectedOption = timeSelect.options[timeSelect.selectedIndex];
			if (selectedOption && selectedOption.disabled) timeSelect.value = '';
			const hasOpenSlot = options.some(function (option) { return !option.disabled; });
			if (!available || !hasOpenSlot) {
				timeSelect.value = '';
				if (message) message.textContent = !available
					? 'Please choose one of the available booking days shown in the calendar.'
					: 'No future slots remain on this date. Please choose another date.';
			} else if (message) {
				const selectedTimezone = timezoneSelect.options[timezoneSelect.selectedIndex];
				message.textContent = 'Times are shown in ' + (selectedTimezone ? selectedTimezone.textContent : timezone) + '. Staff will confirm the final slot.';
			}
		}

		if (calendar) {
			calendar.querySelector('[data-calendar-previous]').addEventListener('click', function () {
				calendarMonth.setMonth(calendarMonth.getMonth() - 1);
				renderCalendar();
			});
			calendar.querySelector('[data-calendar-next]').addEventListener('click', function () {
				calendarMonth.setMonth(calendarMonth.getMonth() + 1);
				renderCalendar();
			});
			renderCalendar();
		}
		document.addEventListener('advit-calendar-system-change', renderCalendar);
		if (timezoneSelect) {
			timezoneSelect.addEventListener('change', update);
		}
		dateInput.addEventListener('change', function () {
			if (dateInput.value) calendarMonth = new Date(dateInput.value + 'T12:00:00');
			update();
			renderCalendar();
		});
		update();
	});

	document.querySelectorAll('[data-event-timezone]').forEach(function (select) {
		const calendar = select.closest('.advit-event-calendar');
		if (!calendar) return;

		function updateEventTimes() {
			const timezone = select.value;
			calendar.querySelectorAll('[data-event-time]').forEach(function (eventTime) {
				eventTime.textContent = formatInTimezone(
					eventTime.getAttribute('data-event-start').slice(0, 10),
					eventTime.getAttribute('data-event-start').slice(11, 16),
					eventTime.getAttribute('data-site-timezone'),
					timezone
				) + ' – ' + formatInTimezone(
					eventTime.getAttribute('data-event-end').slice(0, 10),
					eventTime.getAttribute('data-event-end').slice(11, 16),
					eventTime.getAttribute('data-site-timezone'),
					timezone
				);
			});
			calendar.querySelectorAll('[data-event-timezone-value]').forEach(function (input) {
				input.value = timezone;
			});
		}

		select.addEventListener('change', updateEventTimes);
		updateEventTimes();
	});

	document.querySelectorAll('[data-event-calendar-filter]').forEach(function (form) {
		const calendar = form.closest('.advit-event-calendar');
		const filter = form.querySelector('[name="event_exam"]');
		if (!calendar || !filter) return;

		function matchesFilter(eventType, examType, selectedFilter) {
			if ('all' === selectedFilter) return true;
			if ('demo' === selectedFilter) return 'demo_session' === eventType;
			return 'mock_test' === eventType && selectedFilter === examType;
		}

		function setVisible(element, visible) {
			if (!element) return;
			element.hidden = !visible;
			element.style.display = visible ? '' : 'none';
		}

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			const selectedFilter = filter.value;
			let visibleEventCount = 0;

			calendar.querySelectorAll('[data-calendar-event-item]').forEach(function (eventCard) {
				const visible = matchesFilter(
					eventCard.getAttribute('data-event-type'),
					eventCard.getAttribute('data-event-exam'),
					selectedFilter
				);
				setVisible(eventCard, visible);
				if (visible) visibleEventCount++;
			});

			setVisible(calendar.querySelector('[data-calendar-empty]'), 0 === visibleEventCount);
			calendar.querySelectorAll('.advit-event-calendar__day[data-calendar-filter-items]').forEach(function (day) {
				const items = JSON.parse(day.getAttribute('data-calendar-filter-items') || '[]');
				const matchingItems = items.filter(function (item) {
					return matchesFilter(item.type, item.exam, selectedFilter);
				});
				const hasEvents = matchingItems.length > 0;
				day.classList.toggle('has-event', hasEvents);
				day.classList.remove('is-selected');

				const fallback = day.querySelector('[data-calendar-day-fallback]');
				const link = day.querySelector('.advit-event-calendar__day-link');
				setVisible(fallback, !hasEvents);
				setVisible(link, hasEvents);
				if (link && hasEvents) {
					const categories = Array.from(new Set(matchingItems.map(function (item) { return item.label; })));
					const tags = link.querySelector('.advit-event-calendar__day-tags');
					const dots = link.querySelector('.advit-event-calendar__dots');
					const categoryText = categories.slice(0, 2).join(' · ') + (categories.length > 2 ? ' +' + (categories.length - 2) : '');
					if (tags) tags.textContent = categoryText;
					if (dots) dots.textContent = String(matchingItems.length);
					const dateLabel = day.getAttribute('data-calendar-date-label') || day.getAttribute('data-calendar-date');
					const dayLabel = matchingItems.length + ' scheduled item(s) on ' + dateLabel + ': ' + matchingItems.map(function (item) { return item.label; }).join(', ');
					day.setAttribute('aria-label', dayLabel);
					day.setAttribute('data-ad-aria-label', dayLabel);
					const linkUrl = new URL(link.href, window.location.href);
					linkUrl.searchParams.set('event_exam', selectedFilter);
					link.href = linkUrl.toString();
				} else {
					const dateLabel = day.getAttribute('data-calendar-date-label') || day.getAttribute('data-calendar-date');
					day.setAttribute('aria-label', dateLabel);
					day.setAttribute('data-ad-aria-label', dateLabel);
				}
			});

			calendar.querySelectorAll('a[href*="event_exam="]').forEach(function (link) {
				const linkUrl = new URL(link.href, window.location.href);
				linkUrl.searchParams.set('event_exam', selectedFilter);
				link.href = linkUrl.toString();
			});
			calendar.querySelectorAll('input[name="booking_return_url"]').forEach(function (input) {
				const returnUrl = new URL(input.value, window.location.href);
				returnUrl.searchParams.set('event_exam', selectedFilter);
				input.value = returnUrl.toString();
			});

			const listTitle = calendar.querySelector('[data-calendar-list-title]');
			if (listTitle) listTitle.textContent = listTitle.getAttribute('data-default-title') || 'Scheduled dates this month';
			setVisible(calendar.querySelector('[data-calendar-show-all]'), false);

			const pageUrl = new URL(window.location.href);
			pageUrl.searchParams.set('event_exam', selectedFilter);
			pageUrl.searchParams.delete('event_date');
			pageUrl.searchParams.delete('advit_event_id');
			pageUrl.searchParams.delete('advit_event_type');
			pageUrl.hash = 'advit-event-schedule-list';
			window.history.replaceState(window.history.state, '', pageUrl.toString());

			const eventList = calendar.querySelector('.advit-event-calendar__list');
			if (eventList) eventList.scrollIntoView({ behavior: 'smooth', block: 'start' });
		});
	});
})();
