(function () {
	'use strict';

	const apiUrl = 'https://open.er-api.com/v6/latest/NPR';
	let exchangeRates = null;
	let exchangeUpdatedAt = '';

	function configFor(select) {
		const option = select && select.options[select.selectedIndex];
		if (!option || !option.dataset.advitCountryData) return {};
		try {
			return JSON.parse(option.dataset.advitCountryData);
		} catch (error) {
			console.error('ADVIT study tools country settings could not be read.', error);
			return {};
		}
	}

	function formatMoney(amount, currency) {
		try {
			return new Intl.NumberFormat(undefined, {
				style: 'currency',
				currency: currency,
				maximumFractionDigits: 2
			}).format(amount);
		} catch (error) {
			return currency + ' ' + amount.toLocaleString(undefined, { maximumFractionDigits: 2 });
		}
	}

	function setSource(target, config, prefix) {
		if (!target) return;
		target.replaceChildren();
		if (config.source_url) {
			target.appendChild(document.createTextNode(prefix + ' '));
			const link = document.createElement('a');
			link.href = config.source_url;
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			link.textContent = config.verified_date ? 'Official source (checked ' + config.verified_date + ')' : 'Official source';
			target.appendChild(link);
		} else {
			target.textContent = prefix + ' No verified source has been entered yet.';
		}
	}

	function updateCostCalculator(form) {
		const select = form.querySelector('[data-advit-country]');
		const config = configFor(select);
		const currency = config.currency || '—';
		const tuitionInput = form.querySelector('[data-advit-tuition]');
		const durationInput = form.querySelector('[data-advit-duration]');
		const extraInput = form.querySelector('[data-advit-extra]');
		const tuition = Math.max(0, Number(tuitionInput.value) || 0);
		const duration = Math.max(1, Math.min(10, Number(durationInput.value) || 1));
		const extra = Math.max(0, Number(extraInput.value) || 0);
		const living = Math.max(0, Number(config.annual_living_funds) || 0);
		const adminExtra = Math.max(0, Number(config.additional_funds) || 0);
		const total = (tuition + living) * duration + adminExtra + extra;

		form.closest('.advit-study-tool__layout').querySelector('[data-advit-total]').textContent = formatMoney(total, currency);
		form.querySelector('[data-advit-financial-reference]').textContent =
			'Annual living-funds reference: ' + formatMoney(living, currency) +
			' · Tuition baseline entered by ADVIT: ' + formatMoney(Number(config.annual_tuition_estimate) || 0, currency) +
			' · Study length: ' + duration + (duration === 1 ? ' year' : ' years') + '.';
		setSource(form.querySelector('[data-advit-financial-source]'), config, 'Figure reference:');

		const nprOutput = form.closest('.advit-study-tool__layout').querySelector('[data-advit-npr]');
		if (exchangeRates && Number(exchangeRates[currency]) > 0) {
			nprOutput.textContent = formatMoney(total / Number(exchangeRates[currency]), 'NPR');
		} else {
			nprOutput.textContent = '—';
		}
	}

	function updateChecklist(checklist) {
		const select = checklist.querySelector('[data-advit-country]');
		const config = configFor(select);
		const list = checklist.querySelector('[data-advit-checklist-items]');
		list.replaceChildren();
		if (!Array.isArray(config.documents) || config.documents.length === 0) {
			const empty = document.createElement('li');
			empty.className = 'advit-study-checklist__empty';
			empty.textContent = 'A verified checklist for this destination has not been added yet. Please contact ADVIT for guidance.';
			list.appendChild(empty);
		} else {
			config.documents.forEach(function (documentName, index) {
				const item = document.createElement('li');
				const label = document.createElement('label');
				const input = document.createElement('input');
				input.type = 'checkbox';
				input.id = 'advit-check-' + select.value + '-' + index;
				label.htmlFor = input.id;
				label.appendChild(input);
				label.appendChild(document.createTextNode(' ' + documentName));
				item.appendChild(label);
				list.appendChild(item);
			});
		}
		setSource(checklist.querySelector('[data-advit-checklist-source]'), config, 'Checklist source:');
	}

	async function loadExchangeRates() {
		const statusNodes = document.querySelectorAll('[data-advit-fx-status]');
		const retryButtons = document.querySelectorAll('[data-advit-fx-retry]');
		statusNodes.forEach(function (node) { node.textContent = 'Loading the latest available NPR exchange rates…'; });
		retryButtons.forEach(function (button) { button.disabled = true; });
		try {
			const response = await fetch(apiUrl, { cache: 'no-store', headers: { Accept: 'application/json' } });
			if (!response.ok) throw new Error('Rate provider returned HTTP ' + response.status);
			const payload = await response.json();
			if (payload.result !== 'success' || !payload.rates || payload.base_code !== 'NPR') {
				throw new Error('Rate provider returned an unsupported response.');
			}
			exchangeRates = payload.rates;
			exchangeUpdatedAt = payload.time_last_update_utc || 'latest available';
			statusNodes.forEach(function (node) {
				node.textContent = 'Rate last updated ' + exchangeUpdatedAt + ' · Source: ExchangeRate-API (daily updates).';
			});
			document.querySelectorAll('[data-advit-cost-calculator]').forEach(updateCostCalculator);
		} catch (error) {
			exchangeRates = null;
			console.error('ADVIT live exchange-rate request failed.', error);
			statusNodes.forEach(function (node) {
				node.textContent = 'Live NPR conversion is temporarily unavailable. The destination-currency estimate is still shown; please retry later.';
			});
			document.querySelectorAll('[data-advit-cost-calculator]').forEach(updateCostCalculator);
		} finally {
			retryButtons.forEach(function (button) { button.disabled = false; });
		}
	}

	function makeCourseCard(course) {
		const card = document.createElement('article');
		card.className = 'advit-course-match';
		const heading = document.createElement('h3');
		heading.textContent = course.university + ' — ' + course.course;
		card.appendChild(heading);
		const country = document.createElement('p');
		country.className = 'advit-course-match__country';
		country.textContent = course.country + (course.program_areas ? ' · ' + course.program_areas : '');
		card.appendChild(country);
		if (course.description) {
			const description = document.createElement('p');
			description.textContent = course.description;
			card.appendChild(description);
		}
		const criteria = document.createElement('ul');
		[
			course.minimum_gpa !== null ? 'Minimum GPA: ' + course.minimum_gpa + ' / ' + course.gpa_scale_max : '',
			course.minimum_ielts !== null ? 'Minimum IELTS: ' + course.minimum_ielts : '',
			course.minimum_pte !== null ? 'Minimum PTE Academic: ' + course.minimum_pte : '',
			course.maximum_study_gap !== null ? 'Maximum study gap: ' + course.maximum_study_gap + ' years' : ''
		].filter(Boolean).forEach(function (text) {
			const item = document.createElement('li');
			item.textContent = text;
			criteria.appendChild(item);
		});
		card.appendChild(criteria);
		if (course.website_url) {
			const link = document.createElement('a');
			link.href = course.website_url;
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			link.textContent = 'Visit official course website';
			card.appendChild(link);
		}
		return card;
	}

	function initTools() {
		document.querySelectorAll('[data-advit-cost-calculator]').forEach(function (form) {
			const select = form.querySelector('[data-advit-country]');
			const tuition = form.querySelector('[data-advit-tuition]');
			function applyCountryDefaults() {
				const config = configFor(select);
				tuition.value = String(Number(config.annual_tuition_estimate) || 0);
				form.querySelector('[data-advit-extra]').value = '0';
				updateCostCalculator(form);
			}
			select.addEventListener('change', applyCountryDefaults);
			form.addEventListener('input', function () { updateCostCalculator(form); });
			applyCountryDefaults();
		});

		document.querySelectorAll('[data-advit-checklist]').forEach(function (checklist) {
			const select = checklist.querySelector('[data-advit-country]');
			select.addEventListener('change', function () { updateChecklist(checklist); });
			updateChecklist(checklist);
		});

		document.querySelectorAll('[data-advit-fx-retry]').forEach(function (button) {
			button.addEventListener('click', loadExchangeRates);
		});

		document.querySelectorAll('[data-advit-course-finder]').forEach(function (form) {
			const testSelect = form.querySelector('[data-advit-english-test]');
			const scoreInput = form.querySelector('[data-advit-test-score]');
			const results = document.querySelector('[data-advit-course-results]');
			testSelect.addEventListener('change', function () {
				const isIelts = testSelect.value === 'ielts';
				scoreInput.min = isIelts ? '1' : '10';
				scoreInput.max = isIelts ? '9' : '90';
				scoreInput.step = isIelts ? '0.5' : '1';
				scoreInput.value = isIelts ? '6.5' : '50';
			});
			form.addEventListener('submit', async function (event) {
				event.preventDefault();
				results.textContent = 'Searching verified course criteria…';
				try {
					const endpoint = new URL(form.dataset.endpoint, window.location.href);
					new FormData(form).forEach(function (value, key) { endpoint.searchParams.set(key, String(value)); });
					const response = await fetch(endpoint.toString(), { headers: { Accept: 'application/json' } });
					const payload = await response.json();
					if (!response.ok) throw new Error(payload.message || 'The finder request failed.');
					results.replaceChildren();
					if (!Array.isArray(payload) || payload.length === 0) {
						results.textContent = 'No courses matched these inputs in the current staff-managed directory. Try different scores or contact an ADVIT counsellor.';
						return;
					}
					payload.forEach(function (course) { results.appendChild(makeCourseCard(course)); });
				} catch (error) {
					console.error('ADVIT course finder request failed.', error);
					results.textContent = error.message || 'Course results are temporarily unavailable. Please try again later.';
				}
			});
		});

		if (document.querySelector('[data-advit-cost-calculator]')) loadExchangeRates();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initTools);
	} else {
		initTools();
	}
})();
