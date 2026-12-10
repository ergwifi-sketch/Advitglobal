/*
 * BS month lengths are based on Nepali-Date by Subesh Bhandari (MIT):
 * https://github.com/subeshb1/Nepali-Date
 * Copyright (c) 2020 Subesh Bhandari <subeshb1@gmail.com>
 *
 * MIT License
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in all
 * copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
 * SOFTWARE.
 */
(function (global) {
	'use strict';

	const monthNames = ['Baisakh', 'Jestha', 'Asar', 'Shrawan', 'Bhadra', 'Aswin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra'];
	const monthShortNames = ['Bai', 'Jes', 'Asa', 'Shr', 'Bhd', 'Asw', 'Kar', 'Man', 'Pou', 'Mag', 'Fal', 'Cha'];
	const weekdayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
	const yearMonthDays = {
		2071: [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
		2072: [31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
		2073: [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
		2074: [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
		2075: [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
		2076: [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
		2077: [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
		2078: [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
		2079: [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
		2080: [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
		2081: [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
		2082: [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
		2083: [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
		2084: [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
		2085: [31, 32, 31, 32, 30, 31, 30, 30, 29, 30, 30, 30],
		2086: [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
		2087: [31, 31, 32, 31, 31, 31, 30, 30, 29, 30, 30, 30],
		2088: [30, 31, 32, 32, 30, 31, 30, 30, 29, 30, 30, 30],
		2089: [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
		2090: [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30]
	};
	const millisecondsPerDay = 86400000;
	const yearStarts = {};

	function ordinal(dateString) {
		const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateString);
		if (!match) return null;
		const year = Number(match[1]);
		const month = Number(match[2]);
		const day = Number(match[3]);
		const date = new Date(Date.UTC(year, month - 1, day));
		if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) return null;
		return Math.floor(date.getTime() / millisecondsPerDay);
	}

	yearStarts[2080] = ordinal('2023-04-14');
	for (let year = 2080; year < 2090; year++) {
		yearStarts[year + 1] = yearStarts[year] + yearMonthDays[year].reduce(function (total, days) { return total + days; }, 0);
	}
	for (let year = 2079; year >= 2071; year--) {
		yearStarts[year] = yearStarts[year + 1] - yearMonthDays[year].reduce(function (total, days) { return total + days; }, 0);
	}

	function toBS(dateString) {
		const dayNumber = ordinal(dateString);
		if (dayNumber === null) return null;
		for (let year = 2071; year <= 2090; year++) {
			const yearStart = yearStarts[year];
			const yearEnd = yearStarts[year + 1];
			if (dayNumber < yearStart || dayNumber >= yearEnd) continue;

			let remainingDays = dayNumber - yearStart;
			for (let month = 0; month < yearMonthDays[year].length; month++) {
				if (remainingDays < yearMonthDays[year][month]) {
					return { year: year, month: month, date: remainingDays + 1 };
				}
				remainingDays -= yearMonthDays[year][month];
			}
		}
		return null;
	}

	function formatBS(dateString, includeWeekday) {
		const parts = toBS(dateString);
		if (!parts) return null;
		const dateNumber = ordinal(dateString);
		const date = new Date(dateNumber * millisecondsPerDay);
		const value = parts.date + ' ' + monthNames[parts.month] + ' ' + parts.year;
		return includeWeekday ? weekdayNames[date.getUTCDay()] + ', ' + value : value;
	}

	function monthLabel(startDate, endDate) {
		const start = toBS(startDate);
		const end = toBS(endDate);
		if (!start || !end) return null;
		const first = monthNames[start.month] + ' ' + start.year;
		const last = monthNames[end.month] + ' ' + end.year;
		return first === last ? first : first + ' – ' + last;
	}

	function calendarMonthRange(year, month) {
		const first = new Date(Date.UTC(year, month - 1, 1));
		const last = new Date(Date.UTC(year, month, 0));
		return {
			start: first.toISOString().slice(0, 10),
			end: last.toISOString().slice(0, 10)
		};
	}

	function updateDateNode(node, system) {
		const dateString = node.getAttribute('data-calendar-date');
		if (!dateString) return;
		const bs = toBS(dateString);
		const dayNumber = node.querySelector('[data-calendar-day-number]');
		if (dayNumber) {
			if (!dayNumber.hasAttribute('data-ad-number')) dayNumber.setAttribute('data-ad-number', dayNumber.textContent);
			dayNumber.textContent = 'bs' === system && bs ? String(bs.date) : dayNumber.getAttribute('data-ad-number');
		} else {
			const label = node.querySelector(':scope > span');
			if (label) {
				if (!label.hasAttribute('data-ad-number')) label.setAttribute('data-ad-number', label.textContent);
				label.textContent = 'bs' === system && bs ? String(bs.date) : label.getAttribute('data-ad-number');
			}
		}
		if ('bs' === system && bs) {
			node.setAttribute('aria-label', formatBS(dateString, false));
			const link = node.querySelector('.advit-event-calendar__day-link');
			if (link) {
				link.setAttribute('aria-label', 'Show scheduled events for ' + formatBS(dateString, false));
			}
		} else if (node.hasAttribute('data-ad-aria-label')) {
			node.setAttribute('aria-label', node.getAttribute('data-ad-aria-label'));
			const link = node.querySelector('.advit-event-calendar__day-link');
			if (link && link.hasAttribute('data-ad-aria-label')) link.setAttribute('aria-label', link.getAttribute('data-ad-aria-label'));
		} else if ('ad' === system) {
			node.removeAttribute('aria-label');
		}
	}

	function updateEventCalendars(system) {
		document.querySelectorAll('.advit-event-calendar').forEach(function (calendar) {
			const heading = calendar.querySelector('[data-calendar-month-label]');
			const grid = calendar.querySelector('.advit-event-calendar__grid');
			if (heading && grid) {
				const bsLabel = monthLabel(grid.getAttribute('data-ad-start'), grid.getAttribute('data-ad-end'));
				heading.textContent = 'bs' === system && bsLabel ? bsLabel : heading.getAttribute('data-ad-label');
			}
			calendar.querySelectorAll('.advit-event-calendar__day[data-calendar-date]').forEach(function (day) {
				updateDateNode(day, system);
			});
			calendar.querySelectorAll('.advit-event-card__date[data-calendar-date]').forEach(function (dateCard) {
				const parts = toBS(dateCard.getAttribute('data-calendar-date'));
				if (!parts) return;
				const day = dateCard.querySelector('[data-calendar-day-number]');
				const month = dateCard.querySelector('[data-calendar-month-short]');
				if (day) {
					if (!day.hasAttribute('data-ad-number')) day.setAttribute('data-ad-number', day.textContent);
					day.textContent = 'bs' === system ? String(parts.date) : day.getAttribute('data-ad-number');
				}
				if (month) {
					if (!month.hasAttribute('data-ad-month')) month.setAttribute('data-ad-month', month.textContent);
					month.textContent = 'bs' === system ? monthShortNames[parts.month] : month.getAttribute('data-ad-month');
				}
			});
			calendar.querySelectorAll('[data-calendar-date-label]').forEach(function (label) {
				const dateString = label.getAttribute('data-calendar-date-label');
				const bsLabel = formatBS(dateString, false);
				if (!label.hasAttribute('data-ad-label')) label.setAttribute('data-ad-label', label.textContent);
				label.textContent = 'bs' === system && bsLabel ? bsLabel : label.getAttribute('data-ad-label');
			});
		});
	}

	function updateClassCalendars(system) {
		document.querySelectorAll('.advit-class-calendar').forEach(function (calendar) {
			calendar.querySelectorAll('option[data-calendar-month]').forEach(function (option) {
				if (!option.hasAttribute('data-ad-label')) option.setAttribute('data-ad-label', option.textContent);
				const range = calendarMonthRange(Number(option.value.slice(0, 4)), Number(option.value.slice(5, 7)));
				const label = monthLabel(range.start, range.end);
				option.textContent = 'bs' === system && label ? label : option.getAttribute('data-ad-label');
			});
			calendar.querySelectorAll('.advit-class-calendar-month').forEach(function (month) {
				const range = calendarMonthRange(Number(month.getAttribute('data-calendar-month').slice(0, 4)), Number(month.getAttribute('data-calendar-month').slice(5, 7)));
				const label = monthLabel(range.start, range.end);
				const table = month.querySelector('table');
				if (table) table.setAttribute('aria-label', 'bs' === system && label ? label : table.getAttribute('data-ad-label'));
				month.querySelectorAll('[data-calendar-date]').forEach(function (day) {
					updateDateNode(day, system);
					if (day.hasAttribute('data-class-session-label')) {
						if (!day.hasAttribute('data-ad-session-label')) day.setAttribute('data-ad-session-label', day.getAttribute('data-class-session-label'));
						const bsLabel = formatBS(day.getAttribute('data-calendar-date'), true);
						day.setAttribute('data-class-session-label', 'bs' === system && bsLabel ? bsLabel : day.getAttribute('data-ad-session-label'));
					}
				});
			});
		});
	}

	function applyCalendarSystem(system) {
		const selectedSystem = 'bs' === system ? 'bs' : 'ad';
		document.querySelectorAll('[data-calendar-system]').forEach(function (control) {
			control.value = selectedSystem;
		});
		updateEventCalendars(selectedSystem);
		document.querySelectorAll('.advit-event-calendar').forEach(function (calendar) {
			calendar.querySelectorAll('.advit-event-calendar__month-link, .advit-event-calendar__day-link').forEach(function (link) {
				const url = new URL(link.href, global.location.href);
				url.searchParams.set('calendar_system', selectedSystem);
				link.href = url.toString();
			});
			calendar.querySelectorAll('input[name="calendar_system"]').forEach(function (input) {
				input.value = selectedSystem;
			});
			calendar.querySelectorAll('input[name="booking_return_url"]').forEach(function (input) {
				const url = new URL(input.value, global.location.href);
				url.searchParams.set('calendar_system', selectedSystem);
				input.value = url.toString();
			});
		});
		updateClassCalendars(selectedSystem);
		document.dispatchEvent(new CustomEvent('advit-calendar-system-change', { detail: { system: selectedSystem } }));
	}

	const api = {
		toBS: toBS,
		formatBS: formatBS,
		monthLabel: monthLabel,
		calendarMonthRange: calendarMonthRange,
		getSystem: function () {
			const control = document.querySelector('[data-calendar-system]');
			return control && 'bs' === control.value ? 'bs' : 'ad';
		}
	};
	global.AdvItNepaliCalendar = api;
	if (typeof module !== 'undefined' && module.exports) module.exports = api;

	if (typeof document !== 'undefined') {
		document.addEventListener('change', function (event) {
			if (event.target.matches('[data-calendar-system]')) applyCalendarSystem(event.target.value);
		});
		document.addEventListener('DOMContentLoaded', function () {
			applyCalendarSystem(api.getSystem());
		});
	}
})(typeof window !== 'undefined' ? window : globalThis);
