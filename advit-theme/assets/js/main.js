(function () {
	'use strict';

	const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	document.querySelectorAll('[data-advit-toast]').forEach(function (toast) {
		window.setTimeout(function () {
			toast.classList.add('is-dismissed');
		}, 6000);
	});

	// 1. Announcement Strip (rotation, hover/focus pause, localStorage dismissal).
	const strip = document.getElementById('advit-announcement-strip');
	if (strip) {
		const version = strip.getAttribute('data-version') || 'v1';
		const storageKey = 'advit_ann_dismissed_' + version;

		try {
			if (window.localStorage && localStorage.getItem(storageKey) === '1') {
				strip.classList.add('is-dismissed');
			}
		} catch (err) {
			// Ignore storage errors in restricted environments.
		}

		const dismissBtn = strip.querySelector('.advit-ann-dismiss');
		if (dismissBtn) {
			dismissBtn.addEventListener('click', function () {
				strip.classList.add('is-dismissed');
				try {
					if (window.localStorage) {
						localStorage.setItem(storageKey, '1');
					}
				} catch (err) {}
			});
		}

		const items = Array.from(strip.querySelectorAll('.advit-announcement-item'));
		if (items.length > 1) {
			let current = 0;
			let paused = false;
			const colorClasses = ['advit-ann-navy', 'advit-ann-orange', 'advit-ann-green', 'advit-ann-red'];

			const showItem = function (nextIndex) {
				items[current].classList.remove('is-active');
				items[current].setAttribute('hidden', 'hidden');
				current = (nextIndex + items.length) % items.length;
				items[current].classList.add('is-active');
				items[current].removeAttribute('hidden');

				const color = items[current].getAttribute('data-color') || 'orange';
				const bgColor = items[current].getAttribute('data-bg-color') || '';
				const textColor = items[current].getAttribute('data-text-color') || '';
				colorClasses.forEach(function (c) {
					strip.classList.remove(c);
				});
				strip.classList.add('advit-ann-' + color);
				if (bgColor) strip.style.setProperty('--advit-ann-bg', bgColor);
				if (textColor) strip.style.setProperty('--advit-ann-text', textColor);
			};

			strip.querySelectorAll('.advit-ann-nav').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const dir = btn.getAttribute('data-ann-dir') === 'prev' ? -1 : 1;
					showItem(current + dir);
				});
			});

			strip.addEventListener('mouseenter', function () {
				paused = true;
			});
			strip.addEventListener('mouseleave', function () {
				paused = false;
			});
			strip.addEventListener('focusin', function () {
				paused = true;
			});
			strip.addEventListener('focusout', function () {
				paused = false;
			});

			if (!prefersReducedMotion) {
				window.setInterval(function () {
					if (!paused && !document.hidden && !strip.classList.contains('is-dismissed')) {
						showItem(current + 1);
					}
				}, 5500);
			}
		}
	}

	// 2. Mobile Navigation Toggle.
	const navToggle = document.querySelector('.advit-nav-toggle');
	const primaryNav = document.getElementById('advit-primary-nav');
	if (navToggle && primaryNav) {
		navToggle.addEventListener('click', function () {
			const isOpen = primaryNav.classList.toggle('is-open');
			navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			if (!isOpen) {
				primaryNav.querySelectorAll('.menu-item-has-children.is-open').forEach(function (item) {
					item.classList.remove('is-open');
					const submenuToggle = item.querySelector(':scope > .advit-submenu-toggle');
					if (submenuToggle) submenuToggle.setAttribute('aria-expanded', 'false');
				});
			}
		});
	}

	document.querySelectorAll('.advit-nav-list .menu-item-has-children').forEach(function (item, index) {
		const link = Array.from(item.children).find(function (child) {
			return child.tagName === 'A';
		});
		const submenu = Array.from(item.children).find(function (child) {
			return child.classList && child.classList.contains('sub-menu');
		});
		if (!link || !submenu) return;

		const submenuId = submenu.id || 'advit-submenu-' + index;
		submenu.id = submenuId;
		const toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.className = 'advit-submenu-toggle';
		toggle.setAttribute('aria-expanded', 'false');
		toggle.setAttribute('aria-controls', submenuId);
		toggle.setAttribute('aria-label', 'Open ' + link.textContent.trim() + ' menu');
		toggle.innerHTML = '<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="m3 6 5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		link.after(toggle);

		const setExpanded = function (expanded) {
			item.classList.toggle('is-open', expanded);
			toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
			toggle.setAttribute('aria-label', (expanded ? 'Close ' : 'Open ') + link.textContent.trim() + ' menu');
		};
		toggle.addEventListener('click', function () {
			setExpanded(!item.classList.contains('is-open'));
		});
		link.addEventListener('click', function (event) {
			if (window.matchMedia('(max-width: 980px)').matches && !item.classList.contains('is-open')) {
				event.preventDefault();
				setExpanded(true);
			}
		});
	});

	// 3. Accessible horizontal testimonial carousel.
	document.querySelectorAll('[data-advit-carousel]').forEach(function (carousel) {
		const track = carousel.querySelector('[data-advit-carousel-track]');
		const controls = carousel.querySelector('.advit-carousel-controls');
		if (!track) return;

		const cards = Array.from(track.children);
		const previous = carousel.querySelector('[data-advit-carousel-prev]');
		const next = carousel.querySelector('[data-advit-carousel-next]');
		const dots = carousel.querySelector('[data-advit-carousel-dots]');
		if (cards.length < 2) {
			if (controls) controls.hidden = true;
			return;
		}

		let pageCount = 1;
		const getPageCount = function () {
			const cardWidth = cards[0].getBoundingClientRect().width;
			const gap = parseFloat(window.getComputedStyle(track).columnGap) || 0;
			const visible = Math.max(1, Math.floor((track.clientWidth + gap) / (cardWidth + gap)));
			return Math.ceil(cards.length / visible);
		};
		const currentPage = function () {
			return Math.min(pageCount - 1, Math.max(0, Math.round(track.scrollLeft / Math.max(1, track.clientWidth))));
		};
		const goToPage = function (page) {
			track.scrollTo({
				left: Math.min(page * track.clientWidth, track.scrollWidth - track.clientWidth),
				behavior: prefersReducedMotion ? 'auto' : 'smooth'
			});
		};
		const render = function () {
			pageCount = getPageCount();
			if (controls) controls.hidden = pageCount <= 1;
			if (dots) {
				dots.textContent = '';
				for (let index = 0; index < pageCount; index += 1) {
					const dot = document.createElement('button');
					dot.type = 'button';
					dot.className = 'advit-carousel-dot';
					dot.setAttribute('aria-label', 'Show testimonial page ' + (index + 1));
					dot.addEventListener('click', function () {
						goToPage(index);
					});
					dots.appendChild(dot);
				}
			}
			update();
		};
		const update = function () {
			const activePage = currentPage();
			if (previous) previous.disabled = activePage <= 0;
			if (next) next.disabled = activePage >= pageCount - 1;
			if (dots) {
				Array.from(dots.children).forEach(function (dot, index) {
					const active = index === activePage;
					dot.classList.toggle('is-active', active);
					dot.setAttribute('aria-current', active ? 'true' : 'false');
				});
			}
		};

		if (previous) previous.addEventListener('click', function () { goToPage(currentPage() - 1); });
		if (next) next.addEventListener('click', function () { goToPage(currentPage() + 1); });
		track.addEventListener('scroll', update, { passive: true });
		window.addEventListener('resize', render);
		render();
	});

	// 3. IELTS Band Score Estimator (official half-band rounding rule).
	const estForm = document.getElementById('advit-band-estimator');
	if (estForm) {
		const outScore = document.getElementById('advit-est-overall');
		const outLabel = document.getElementById('advit-est-cefr');

		const roundIelts = function (avg) {
			const frac = avg - Math.floor(avg);
			if (frac < 0.25) return Math.floor(avg);
			if (frac < 0.75) return Math.floor(avg) + 0.5;
			return Math.ceil(avg);
		};

		const cefrLabel = function (band) {
			if (band >= 8.5) return 'CEFR C2 • Expert User (Practice Estimate)';
			if (band >= 7.0) return 'CEFR C1 • Good to Very Good User (Practice Estimate)';
			if (band >= 5.5) return 'CEFR B2 • Competent to Modest User (Practice Estimate)';
			return 'CEFR B1 • Foundation Builder (Practice Estimate)';
		};

		const recalc = function () {
			const l = parseFloat(estForm.querySelector('[name="band_l"]').value) || 0;
			const r = parseFloat(estForm.querySelector('[name="band_r"]').value) || 0;
			const w = parseFloat(estForm.querySelector('[name="band_w"]').value) || 0;
			const s = parseFloat(estForm.querySelector('[name="band_s"]').value) || 0;
			const overall = roundIelts((l + r + w + s) / 4);
			if (outScore) outScore.textContent = overall.toFixed(1);
			if (outLabel) outLabel.textContent = cefrLabel(overall);
		};

		estForm.addEventListener('input', recalc);
		estForm.addEventListener('change', recalc);
		recalc();
	}

	// 4. Indicative IELTS-to-PTE planning estimate.
	const ieltsPteInput = document.getElementById('advit-ielts-pte-score');
	const ieltsPteResult = document.getElementById('advit-ielts-pte-result');
	if (ieltsPteInput && ieltsPteResult) {
		const scoreRanges = {
			'4.0': '10–22',
			'4.5': '23–28',
			'5.0': '29–35',
			'5.5': '36–45',
			'6.0': '46–55',
			'6.5': '56–65',
			'7.0': '66–75',
			'7.5': '76–84',
			'8.0': '85–89',
			'8.5': '90',
			'9.0': '90',
		};
		const updateIeltsPteEstimate = function () {
			ieltsPteResult.textContent = scoreRanges[ieltsPteInput.value] || '—';
		};
		ieltsPteInput.addEventListener('change', updateIeltsPteEstimate);
		updateIeltsPteEstimate();
	}

	// 5. FAQ Accordion.
	document.querySelectorAll('.advit-faq-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const expanded = btn.getAttribute('aria-expanded') === 'true';
			const panel = btn.nextElementSibling;
			btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
			if (panel) {
				if (expanded) {
					panel.setAttribute('hidden', 'hidden');
				} else {
					panel.removeAttribute('hidden');
				}
			}
		});
	});

	// 5. Auth Tabs (Student Login / Register).
	document.querySelectorAll('[data-auth-tab]').forEach(function (tabBtn) {
		tabBtn.addEventListener('click', function () {
			const target = tabBtn.getAttribute('data-auth-tab');
			document.querySelectorAll('[data-auth-tab]').forEach(function (b) {
				b.classList.toggle('is-active', b === tabBtn);
			});
			document.querySelectorAll('[data-auth-panel]').forEach(function (panel) {
				const match = panel.getAttribute('data-auth-panel') === target;
				if (match) {
					panel.removeAttribute('hidden');
				} else {
					panel.setAttribute('hidden', 'hidden');
				}
			});
		});
		if (new URLSearchParams(window.location.search).get('auth') === 'register') {
			const registerTab = document.querySelector('[data-auth-tab="register"]');
			if (registerTab) registerTab.click();
		}
	});

	// Password visibility controls for WordPress sign-in and student registration.
	document.querySelectorAll('input[type="password"]').forEach(function (input) {
		let toggle = input.parentElement && input.parentElement.querySelector('[data-password-toggle]');
		if (!toggle) {
			const wrapper = document.createElement('span');
			wrapper.className = 'advit-password-field';
			input.parentNode.insertBefore(wrapper, input);
			wrapper.appendChild(input);
			toggle = document.createElement('button');
			toggle.type = 'button';
			toggle.className = 'advit-password-toggle';
			toggle.setAttribute('data-password-toggle', input.id || 'password');
			toggle.setAttribute('aria-pressed', 'false');
			toggle.textContent = 'Show';
			wrapper.appendChild(toggle);
		}
		toggle.addEventListener('click', function () {
			const reveal = input.type === 'password';
			input.type = reveal ? 'text' : 'password';
			toggle.setAttribute('aria-pressed', reveal ? 'true' : 'false');
			toggle.textContent = reveal ? 'Hide' : 'Show';
		});
	});

	// 6. Lightweight 3D parallax and card tilt; no WebGL payload.
	const canHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
	if (!prefersReducedMotion && canHover) {
		document.querySelectorAll('[data-advit-motion-scene]').forEach(function (scene) {
			scene.addEventListener('pointermove', function (event) {
				const bounds = scene.getBoundingClientRect();
				const x = (event.clientX - bounds.left) / bounds.width - 0.5;
				const y = (event.clientY - bounds.top) / bounds.height - 0.5;
				scene.style.setProperty('--advit-pointer-x', (x * -16).toFixed(1) + 'px');
				scene.style.setProperty('--advit-pointer-y', (y * -12).toFixed(1) + 'px');
			}, { passive: true });
			scene.addEventListener('pointerleave', function () {
				scene.style.removeProperty('--advit-pointer-x');
				scene.style.removeProperty('--advit-pointer-y');
			});
		});

		document.querySelectorAll('.advit-package-card, .advit-card, .advit-portal-choice').forEach(function (card) {
			card.classList.add('advit-tilt-enabled');
			card.addEventListener('pointermove', function (event) {
				const bounds = card.getBoundingClientRect();
				const x = (event.clientX - bounds.left) / bounds.width - 0.5;
				const y = (event.clientY - bounds.top) / bounds.height - 0.5;
				card.style.setProperty('--advit-tilt-x', (y * -5).toFixed(1) + 'deg');
				card.style.setProperty('--advit-tilt-y', (x * 5).toFixed(1) + 'deg');
			}, { passive: true });
			card.addEventListener('pointerleave', function () {
				card.style.removeProperty('--advit-tilt-x');
				card.style.removeProperty('--advit-tilt-y');
			});
		});
	}
})();
