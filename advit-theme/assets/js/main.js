(function () {
	'use strict';

	const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	document.querySelectorAll('[data-advit-toast]').forEach(function (toast) {
		window.setTimeout(function () {
			toast.classList.add('is-dismissed');
		}, 6000);
	});

	document.querySelectorAll('[data-advit-package-share]').forEach(function (button) {
		const url = button.getAttribute('data-share-url') || window.location.href;
		const actions = button.closest('.advit-package-card-actions');
		const status = actions ? actions.querySelector('[data-advit-package-share-status]') : null;
		const dialog = actions ? actions.querySelector('[data-advit-package-share-dialog]') : null;
		const copyButton = dialog ? dialog.querySelector('[data-package-share-copy]') : null;
		const copyInput = dialog ? dialog.querySelector('[data-package-share-url]') : null;
		const feedback = dialog ? dialog.querySelector('[data-package-share-feedback]') : null;
		let statusTimeout;

		const setStatus = function (message, dismissAfterCopy) {
			if (!status) return;
			window.clearTimeout(statusTimeout);
			status.textContent = message;
			if (dismissAfterCopy) {
				statusTimeout = window.setTimeout(function () {
					status.textContent = '';
				}, 3000);
			}
		};

		const closeDialog = function () {
			if (!dialog) return;
			if (typeof dialog.close === 'function' && dialog.open) {
				dialog.close();
			} else {
				dialog.removeAttribute('open');
			}
			button.setAttribute('aria-expanded', 'false');
		};

		const openDialog = function () {
			if (!dialog) return;
			if (feedback) feedback.textContent = '';
			if (typeof dialog.showModal === 'function') {
				dialog.showModal();
			} else {
				dialog.setAttribute('open', '');
			}
			button.setAttribute('aria-expanded', 'true');
		};

		const copyUrl = function () {
			const copySucceeded = function () {
				if (feedback) feedback.textContent = '';
				setStatus(button.getAttribute('data-copy-success') || 'Package link copied.', true);
				closeDialog();
			};
			const copyFailed = function () {
				if (feedback) feedback.textContent = button.getAttribute('data-copy-failure') || 'Could not copy automatically. Select and copy the link.';
				if (copyInput) {
					copyInput.focus();
					copyInput.select();
				}
			};
			const fallbackCopy = function () {
				let copied = false;
				try {
					if (copyInput && typeof document.execCommand === 'function') {
						copyInput.focus();
						copyInput.select();
						copied = document.execCommand('copy');
					}
				} catch (error) {
					copied = false;
				}
				if (copied) {
					copySucceeded();
				} else {
					copyFailed();
				}
			};

			if (navigator.clipboard && window.isSecureContext) {
				try {
					navigator.clipboard.writeText(url).then(copySucceeded).catch(fallbackCopy);
					return;
				} catch (error) {
					fallbackCopy();
					return;
				}
			}

			fallbackCopy();
		};

		button.addEventListener('click', function () {
			openDialog();
		});

		if (!dialog) return;
		const closeButton = dialog.querySelector('[data-package-share-close]');
		if (copyButton) {
			copyButton.addEventListener('click', copyUrl);
		}
		if (closeButton) {
			closeButton.addEventListener('click', closeDialog);
		}
		dialog.addEventListener('close', function () {
			button.setAttribute('aria-expanded', 'false');
		});
		dialog.addEventListener('click', function (event) {
			if (event.target === dialog) closeDialog();
		});
		dialog.querySelectorAll('[data-package-share-link]').forEach(function (link) {
			link.addEventListener('click', function () {
				setStatus(button.getAttribute('data-share-success') || 'Share option opened.', true);
				closeDialog();
			});
		});
	});

	document.querySelectorAll('[data-contact-video]').forEach(function (container) {
		const playButton = container.querySelector('[data-contact-video-play]');
		const shareButton = container.parentElement.querySelector('[data-contact-video-share]');
		const shareStatus = container.parentElement.querySelector('[data-contact-video-share-status]');
		const source = container.getAttribute('data-video-src') || '';
		if (!source) return;

		const setShareStatus = function (message, showUrl) {
			if (!shareStatus) return;
			shareStatus.textContent = message;
			if (showUrl) {
				shareStatus.appendChild(document.createTextNode(' '));
				const link = document.createElement('a');
				link.href = source;
				link.textContent = source;
				link.target = '_blank';
				link.rel = 'noopener noreferrer';
				shareStatus.appendChild(link);
			}
		};

		const copyVideoLink = function () {
			const showManualLink = function () {
				setShareStatus('Could not copy automatically. Use this link:', true);
			};

			if (navigator.clipboard && window.isSecureContext) {
				try {
					navigator.clipboard.writeText(source).then(function () {
						setShareStatus('Video link copied.', false);
					}).catch(showManualLink);
				} catch (error) {
					showManualLink();
				}
				return;
			}

			if (typeof document.execCommand === 'function') {
				const input = document.createElement('textarea');
				input.value = source;
				input.setAttribute('readonly', '');
				input.style.position = 'fixed';
				input.style.opacity = '0';
				document.body.appendChild(input);
				let copied = false;
				try {
					input.select();
					copied = document.execCommand('copy');
				} catch (error) {
					copied = false;
				} finally {
					input.parentNode.removeChild(input);
				}
				if (copied) {
					setShareStatus('Video link copied.', false);
					return;
				}
			}

			showManualLink();
		};

		if (shareButton) {
			shareButton.addEventListener('click', function () {
				if (typeof navigator.share === 'function') {
					try {
						const sharing = navigator.share({
							title: shareButton.getAttribute('data-share-title') || 'Location video',
							url: source
						});
						if (sharing && typeof sharing.then === 'function') {
							sharing.then(function () {
								setShareStatus('Video shared.', false);
							}).catch(function (error) {
								if (!error || error.name !== 'AbortError') copyVideoLink();
							});
						}
					} catch (error) {
						copyVideoLink();
					}
					return;
				}

				copyVideoLink();
			});
		}

		if (!playButton) return;

		playButton.addEventListener('click', function () {
			const video = document.createElement('video');
			video.controls = true;
			video.preload = 'metadata';
			video.playsInline = true;
			video.muted = false;
			const poster = container.getAttribute('data-poster-src') || '';
			if (poster) video.poster = poster;

			const addFallbackLink = function (messageText) {
				if (container.parentElement.querySelector('.advit-contact-video-error')) return;
				const message = document.createElement('p');
				message.className = 'advit-contact-video-error';
				message.setAttribute('role', 'alert');
				message.appendChild(document.createTextNode(messageText + ' '));

				const link = document.createElement('a');
				link.href = source;
				link.target = '_blank';
				link.rel = 'noopener noreferrer';
				link.textContent = container.getAttribute('data-open-video-label') || 'Open the video file';
				message.appendChild(link);
				container.insertAdjacentElement('afterend', message);
			};

			video.addEventListener('error', function () {
				addFallbackLink('The video could not be played in this browser.');
			});
			container.replaceChildren(video);
			video.src = source;
			video.load();

			const playback = video.play();
			if (playback && typeof playback.catch === 'function') {
				playback.catch(function () {
					const notice = document.createElement('p');
					notice.className = 'advit-contact-video-message';
					notice.setAttribute('role', 'status');
					notice.textContent = container.getAttribute('data-play-fallback-label') || 'Use the video controls to start playback.';
					container.insertAdjacentElement('afterend', notice);
				});
			}
		});
	});

	const scorecardLinks = document.querySelectorAll('[data-advit-image-lightbox]');
	if (scorecardLinks.length) {
		const lightbox = document.createElement('dialog');
		if (typeof lightbox.showModal === 'function') {
			lightbox.className = 'advit-wall-lightbox';
			lightbox.setAttribute('aria-label', 'Full-size PTE score card');

			const closeButton = document.createElement('button');
			closeButton.type = 'button';
			closeButton.className = 'advit-wall-lightbox-close';
			closeButton.setAttribute('aria-label', 'Close score card image');
			closeButton.textContent = '×';

			const image = document.createElement('img');
			image.alt = '';
			lightbox.append(closeButton, image);
			document.body.appendChild(lightbox);

			scorecardLinks.forEach(function (link) {
				link.addEventListener('click', function (event) {
					event.preventDefault();
					image.src = link.href;
					const thumbnail = link.querySelector('img');
					image.alt = thumbnail ? thumbnail.alt : link.getAttribute('aria-label') || '';
					lightbox.showModal();
					closeButton.focus();
				});
			});

			closeButton.addEventListener('click', function () {
				lightbox.close();
			});
			lightbox.addEventListener('click', function (event) {
				if (event.target === lightbox) {
					lightbox.close();
				}
			});
			lightbox.addEventListener('close', function () {
				image.removeAttribute('src');
				image.alt = '';
			});
		}
	}

	// Campaign and upcoming-class countdowns use ISO timestamps with an explicit timezone.
	document.querySelectorAll('[data-advit-countdown]').forEach(function (countdown) {
		let targetTime = Date.parse(countdown.getAttribute('data-advit-countdown') || '');
		const repeatSeconds = Number.parseInt(countdown.getAttribute('data-advit-countdown-repeat') || '0', 10);
		const repeatMilliseconds = Number.isFinite(repeatSeconds) && repeatSeconds > 0 ? repeatSeconds * 1000 : 0;
		const units = countdown.querySelector('.advit-campaign-countdown-units');
		const expired = countdown.querySelector('[data-countdown-expired]');
		const fields = {
			days: countdown.querySelector('[data-countdown-days]'),
			hours: countdown.querySelector('[data-countdown-hours]'),
			minutes: countdown.querySelector('[data-countdown-minutes]'),
			seconds: countdown.querySelector('[data-countdown-seconds]')
		};

		if (!Number.isFinite(targetTime) || !units || !fields.days || !fields.hours || !fields.minutes || !fields.seconds) {
			return;
		}

		const updateCountdown = function () {
			let remaining = targetTime - Date.now();
			if (remaining <= 0 && repeatMilliseconds > 0) {
				while (targetTime <= Date.now()) {
					targetTime += repeatMilliseconds;
				}
				remaining = targetTime - Date.now();
				countdown.setAttribute('data-advit-countdown', new Date(targetTime).toISOString());
			}
			if (remaining <= 0) {
				units.hidden = true;
				if (expired) expired.hidden = false;
				window.clearInterval(timer);
				return;
			}

			const totalSeconds = Math.floor(remaining / 1000);
			fields.days.textContent = String(Math.floor(totalSeconds / 86400));
			fields.hours.textContent = String(Math.floor((totalSeconds % 86400) / 3600)).padStart(2, '0');
			fields.minutes.textContent = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, '0');
			fields.seconds.textContent = String(totalSeconds % 60).padStart(2, '0');
			units.hidden = false;
			if (expired) expired.hidden = true;
		};

		const timer = window.setInterval(updateCountdown, 1000);
		updateCountdown();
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
				strip.setAttribute('data-show-desktop', items[current].getAttribute('data-show-desktop') || '1');
				strip.setAttribute('data-show-tablet', items[current].getAttribute('data-show-tablet') || '1');
				strip.setAttribute('data-show-mobile', items[current].getAttribute('data-show-mobile') || '1');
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
		const mobileNavClose = primaryNav.querySelector('.advit-nav-close');
		const mobileMenuQuery = window.matchMedia('(max-width: 980px)');
		const setMobileNavState = function (isOpen) {
			const shouldOpen = isOpen && mobileMenuQuery.matches;
			primaryNav.classList.toggle('is-open', shouldOpen);
			document.body.classList.toggle('advit-mobile-nav-open', shouldOpen);
			navToggle.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
			navToggle.setAttribute('aria-label', shouldOpen ? 'Close navigation menu' : 'Toggle navigation menu');
			if (!shouldOpen) {
				primaryNav.querySelectorAll('.menu-item-has-children.is-open').forEach(function (item) {
					item.classList.remove('is-open');
					const submenuToggle = item.querySelector(':scope > .advit-submenu-toggle');
					if (submenuToggle) {
						submenuToggle.setAttribute('aria-expanded', 'false');
						const link = item.querySelector(':scope > a');
						submenuToggle.setAttribute('aria-label', 'Open ' + (link ? link.textContent.trim() : '') + ' menu');
					}
				});
			}
		};

		navToggle.addEventListener('click', function () {
			setMobileNavState(!primaryNav.classList.contains('is-open'));
		});

		if (mobileNavClose) {
			mobileNavClose.addEventListener('click', function () {
				setMobileNavState(false);
				navToggle.focus();
			});
		}

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && primaryNav.classList.contains('is-open')) {
				setMobileNavState(false);
				navToggle.focus();
			}
		});

		window.addEventListener('resize', function () {
			if (!mobileMenuQuery.matches && primaryNav.classList.contains('is-open')) {
				setMobileNavState(false);
			}
		});

		document.addEventListener('click', function (event) {
			if (
				primaryNav.classList.contains('is-open')
				&& !primaryNav.contains(event.target)
				&& !navToggle.contains(event.target)
			) {
				setMobileNavState(false);
			}
		});

		primaryNav.addEventListener('click', function (event) {
			const link = event.target.closest('a');
			if (!link || !primaryNav.contains(link) || !mobileMenuQuery.matches) return;
			setMobileNavState(false);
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
		const hasParentLinkInSubmenu = Array.from(submenu.querySelectorAll('a')).some(function (submenuLink) {
			return submenuLink.href === link.href;
		});
		const dropdownOnly = link.hasAttribute('data-advit-dropdown-only');
		if (!hasParentLinkInSubmenu && !dropdownOnly) {
			const overviewItem = document.createElement('li');
			overviewItem.className = 'advit-mobile-submenu-overview';
			const overviewLink = document.createElement('a');
			overviewLink.href = link.href;
			overviewLink.textContent = link.textContent.trim() + ' overview';
			overviewItem.appendChild(overviewLink);
			submenu.prepend(overviewItem);
		}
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
			if (dropdownOnly) {
				event.preventDefault();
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
		const carouselLabel = carousel.getAttribute('data-advit-carousel-label') || 'testimonial';
		if (cards.length < 2) {
			if (controls) controls.hidden = true;
			return;
		}

		const autoplaySeconds = Number.parseInt(carousel.getAttribute('data-advit-carousel-autoplay') || '0', 10);
		let autoplayTimer = 0;
		let isHovered = false;
		let hasFocus = false;
		let isPointerActive = false;
		let pageCount = 1;
		const getPageCount = function () {
			const cardWidth = cards[0].getBoundingClientRect().width;
			const gap = parseFloat(window.getComputedStyle(track).columnGap) || 0;
			const visible = Math.max(1, Math.floor((track.clientWidth + gap) / (cardWidth + gap)));
			return Math.ceil(cards.length / visible);
		};
		const getPageOffset = function (page) {
			return Math.min(Math.max(0, page) * track.clientWidth, track.scrollWidth - track.clientWidth);
		};
		const currentPage = function () {
			let activePage = 0;
			let smallestDistance = Infinity;
			for (let page = 0; page < pageCount; page += 1) {
				const distance = Math.abs(track.scrollLeft - getPageOffset(page));
				if (distance < smallestDistance) {
					activePage = page;
					smallestDistance = distance;
				}
			}
			return activePage;
		};
		const goToPage = function (page) {
			track.scrollTo({
				left: getPageOffset(Math.min(pageCount - 1, page)),
				behavior: prefersReducedMotion ? 'auto' : 'smooth'
			});
		};
		const clearAutoplay = function () {
			window.clearTimeout(autoplayTimer);
			autoplayTimer = 0;
		};
		const scheduleAutoplay = function () {
			clearAutoplay();
			if (
				!Number.isFinite(autoplaySeconds)
				|| autoplaySeconds < 3
				|| pageCount < 2
				|| prefersReducedMotion
				|| document.hidden
				|| isHovered
				|| hasFocus
				|| isPointerActive
			) {
				return;
			}
			autoplayTimer = window.setTimeout(function () {
				const page = currentPage();
				goToPage(page >= pageCount - 1 ? 0 : page + 1);
				scheduleAutoplay();
			}, autoplaySeconds * 1000);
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
					dot.setAttribute('aria-label', 'Show ' + carouselLabel + ' page ' + (index + 1));
					dot.addEventListener('click', function () {
						goToPage(index);
					});
					dots.appendChild(dot);
				}
			}
			update();
			scheduleAutoplay();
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
		carousel.addEventListener('mouseenter', function () {
			isHovered = true;
			clearAutoplay();
		});
		carousel.addEventListener('mouseleave', function () {
			isHovered = false;
			scheduleAutoplay();
		});
		carousel.addEventListener('focusin', function () {
			hasFocus = true;
			clearAutoplay();
		});
		carousel.addEventListener('focusout', function (event) {
			hasFocus = carousel.contains(event.relatedTarget);
			scheduleAutoplay();
		});
		carousel.addEventListener('pointerdown', function () {
			isPointerActive = true;
			clearAutoplay();
		});
		carousel.addEventListener('pointerup', function () {
			isPointerActive = false;
			scheduleAutoplay();
		});
		carousel.addEventListener('pointercancel', function () {
			isPointerActive = false;
			scheduleAutoplay();
		});
		document.addEventListener('visibilitychange', scheduleAutoplay);
		window.addEventListener('resize', render);
		render();
	});

	// Promotion media is lazy-loaded and never autoplayed; only slides advance automatically.
	document.querySelectorAll('[data-advit-promo-carousel]').forEach(function (carousel) {
		const slides = Array.from(carousel.querySelectorAll('[data-advit-promo-slide]'));
		const dots = carousel.querySelector('[data-advit-promo-dots]');
		const previous = carousel.querySelector('[data-advit-promo-prev]');
		const next = carousel.querySelector('[data-advit-promo-next]');
		if (slides.length < 2) return;

		let activeIndex = 0;
		let timer = 0;
		let interacting = false;
		const clearTimer = function () {
			window.clearTimeout(timer);
			timer = 0;
		};
		const scheduleNext = function () {
			clearTimer();
			if (prefersReducedMotion || interacting || document.hidden) return;
			const activeVideo = slides[activeIndex].querySelector('video');
			if (activeVideo && !activeVideo.paused) return;
			timer = window.setTimeout(function () {
				showSlide(activeIndex + 1);
			}, 6000);
		};
		const showSlide = function (index) {
			activeIndex = (index + slides.length) % slides.length;
			slides.forEach(function (slide, slideIndex) {
				const active = slideIndex === activeIndex;
				slide.hidden = !active;
				slide.classList.toggle('is-active', active);
				const video = slide.querySelector('video');
				if (video && !active) video.pause();
			});
			if (dots) {
				Array.from(dots.children).forEach(function (dot, dotIndex) {
					const active = dotIndex === activeIndex;
					dot.classList.toggle('is-active', active);
					dot.setAttribute('aria-current', active ? 'true' : 'false');
				});
			}
			scheduleNext();
		};
		if (dots) {
			slides.forEach(function (_, index) {
				const dot = document.createElement('button');
				dot.type = 'button';
				dot.className = 'advit-pte-promo-dot';
				dot.setAttribute('aria-label', 'Show promotion slide ' + (index + 1));
				dot.addEventListener('click', function () { showSlide(index); });
				dots.appendChild(dot);
			});
		}
		if (previous) previous.addEventListener('click', function () { showSlide(activeIndex - 1); });
		if (next) next.addEventListener('click', function () { showSlide(activeIndex + 1); });
		carousel.addEventListener('pointerenter', function () {
			interacting = true;
			clearTimer();
		});
		carousel.addEventListener('pointerleave', function () {
			interacting = false;
			scheduleNext();
		});
		carousel.addEventListener('focusin', function () {
			interacting = true;
			clearTimer();
		});
		carousel.addEventListener('focusout', function (event) {
			if (!carousel.contains(event.relatedTarget)) {
				interacting = false;
				scheduleNext();
			}
		});
		carousel.querySelectorAll('video').forEach(function (video) {
			video.addEventListener('play', clearTimer);
			video.addEventListener('pause', scheduleNext);
			video.addEventListener('ended', function () { showSlide(activeIndex + 1); });
		});
		document.addEventListener('visibilitychange', scheduleNext);
		showSlide(0);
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
		const scoreThresholds = {
			'4.0': 'No published threshold',
			'4.5': '24',
			'5.0': '31',
			'5.5': '39',
			'6.0': '47',
			'6.5': '55',
			'7.0': '63',
			'7.5': '71',
			'8.0': '79',
			'8.5': '86',
			'9.0': '90',
		};
		const updateIeltsPteEstimate = function () {
			ieltsPteResult.textContent = scoreThresholds[ieltsPteInput.value] || '—';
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
			if (input.closest('.wp-pwd')) return;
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

	const loginInputs = document.querySelectorAll(
		'input[autocomplete="username"], input[autocomplete="current-password"], input[name="log"], input[name="pwd"]'
	);
	loginInputs.forEach(function (input) {
		const viewport = window.visualViewport;
		let scheduled = false;
		const scrollIntoVisibleArea = function () {
			scheduled = false;
			if (document.activeElement !== input) return;
			const bounds = input.getBoundingClientRect();
			const visibleTop = viewport ? viewport.offsetTop : 0;
			const visibleBottom = viewport ? viewport.offsetTop + viewport.height : window.innerHeight;
			if (bounds.top < visibleTop + 12 || bounds.bottom > visibleBottom - 24) {
				input.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'auto' });
			}
		};
		const scheduleScroll = function () {
			if (scheduled) return;
			scheduled = true;
			window.requestAnimationFrame(scrollIntoVisibleArea);
		};
		const stopWatchingViewport = function () {
			if (!viewport) return;
			viewport.removeEventListener('resize', scheduleScroll);
			viewport.removeEventListener('scroll', scheduleScroll);
		};
		input.addEventListener('focus', function () {
			window.setTimeout(scheduleScroll, 250);
			if (viewport) {
				viewport.addEventListener('resize', scheduleScroll);
				viewport.addEventListener('scroll', scheduleScroll);
			}
		});
		input.addEventListener('blur', stopWatchingViewport);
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

	document.addEventListener('change', function (event) {
		const select = event.target.closest('[data-class-calendar-select]');
		if (!select) return;
		const calendar = select.closest('[data-class-calendar]');
		if (!calendar) return;
		calendar.querySelectorAll('[data-calendar-month]').forEach(function (month) {
			month.hidden = month.getAttribute('data-calendar-month') !== select.value;
		});
	});

	document.addEventListener('click', function (event) {
		const dateButton = event.target.closest('button[data-class-session-date]');
		if (!dateButton) return;
		const card = dateButton.closest('.advit-class-batch-card');
		if (!card) return;
		card.querySelectorAll('.advit-class-calendar-day.is-selected').forEach(function (selected) {
			selected.classList.remove('is-selected');
		});
		dateButton.classList.add('is-selected');
		const form = card.querySelector('[data-class-request-form]');
		if (!form) return;
		form.elements.namedItem('requested_start_date').value = dateButton.getAttribute('data-class-session-date');
		const selectedDate = form.querySelector('[data-class-selected-date]');
		if (selectedDate) selectedDate.textContent = 'Selected start date: ' + dateButton.getAttribute('data-class-session-label');
		const submit = form.querySelector('button[type="submit"]');
		if (submit) submit.disabled = false;
	});

	document.addEventListener('change', function (event) {
		const select = event.target.closest('[data-class-batch-select]');
		if (!select) return;
		const option = select.options[select.selectedIndex];
		const form = select.closest('form');
		if (!form) return;
		const fields = {
			batch_name: 'className',
			course_slug: 'classCourse',
			class_days: 'classDays',
			start_time: 'classStartTime',
			end_time: 'classEndTime',
			start_date: 'classStartDate',
			end_date: 'classEndDate',
			delivery_mode: 'classMode',
			location: 'classLocation',
			join_url: 'classJoinUrl',
			capacity: 'classCapacity'
		};
		const defaults = {
			batch_name: '',
			course_slug: 'pte',
			class_days: '',
			start_time: '',
			end_time: '',
			start_date: '',
			end_date: '',
			delivery_mode: 'classroom',
			location: '',
			join_url: '',
			capacity: '30'
		};
		Object.keys(fields).forEach(function (name) {
			const field = form.elements.namedItem(name);
			const value = option && option.value ? option.dataset[fields[name]] : defaults[name];
			if (field) field.value = value || '';
		});
		updateClassBatchRequirements(form);
	});

	function updateClassBatchRequirements(form) {
		const mode = form.elements.namedItem('delivery_mode');
		const location = form.elements.namedItem('location');
		const joinUrl = form.elements.namedItem('join_url');
		if (!mode || !location || !joinUrl) return;
		location.required = mode.value === 'classroom';
		joinUrl.required = mode.value === 'online';
	}

	document.querySelectorAll('[data-class-batch-select]').forEach(function (select) {
		const form = select.closest('form');
		if (!form) return;
		const mode = form.elements.namedItem('delivery_mode');
		if (mode) mode.addEventListener('change', function () { updateClassBatchRequirements(form); });
		updateClassBatchRequirements(form);
	});

	const scrollTopButton = document.querySelector('[data-advit-scroll-top]');
	if (scrollTopButton) {
		const updateScrollTopVisibility = function () {
			const isVisible = window.scrollY > 240 || document.activeElement === scrollTopButton;
			scrollTopButton.hidden = !isVisible;
			scrollTopButton.classList.toggle('is-visible', isVisible);
		};
		window.addEventListener('scroll', updateScrollTopVisibility, { passive: true });
		updateScrollTopVisibility();
		scrollTopButton.addEventListener('blur', updateScrollTopVisibility);
		scrollTopButton.addEventListener('click', function () {
			const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
		});
	}

	const updateClassLiveIndicators = function () {
		const now = Math.floor(Date.now() / 1000);
		document.querySelectorAll('[data-class-live-clock]').forEach(function (indicator) {
			const start = Number(indicator.getAttribute('data-start'));
			const end = Number(indicator.getAttribute('data-end'));
			if (!Number.isFinite(start) || !Number.isFinite(end)) return;
			const live = start <= now && now <= end;
			const ended = now > end;
			indicator.textContent = live
				? indicator.getAttribute('data-label-live')
				: ended
					? indicator.getAttribute('data-label-ended')
					: indicator.getAttribute('data-label-upcoming');
			indicator.classList.toggle('is-live', live);
		});
	};
	updateClassLiveIndicators();
	window.setInterval(updateClassLiveIndicators, 30000);

	const whatsappFloats = Array.from(document.querySelectorAll('.advit-whatsapp-float'));
	whatsappFloats.forEach(function (trigger) {
		trigger.addEventListener('click', function () {
			trigger.classList.add('is-expanded');
			window.setTimeout(function () {
				trigger.classList.remove('is-expanded');
			}, 2400);
		});
	});

	const whatsappTriggers = Array.from(document.querySelectorAll('[data-advit-whatsapp-trigger]'));
	const whatsappDialog = document.querySelector('[data-advit-whatsapp-dialog]');
	if (whatsappTriggers.length && whatsappDialog) {
		const closeButton = whatsappDialog.querySelector('[data-advit-whatsapp-close]');
		const closeDialog = function () {
			if (typeof whatsappDialog.close === 'function') {
				whatsappDialog.close();
			} else {
				whatsappDialog.removeAttribute('open');
				whatsappTriggers.forEach(function (trigger) {
					trigger.setAttribute('aria-expanded', 'false');
				});
			}
		};

		whatsappTriggers.forEach(function (trigger) {
			trigger.addEventListener('click', function () {
				if (typeof whatsappDialog.showModal === 'function') {
					whatsappDialog.showModal();
				} else {
					whatsappDialog.setAttribute('open', 'open');
				}
				trigger.setAttribute('aria-expanded', 'true');
			});
		});

		if (closeButton) closeButton.addEventListener('click', closeDialog);
		whatsappDialog.addEventListener('close', function () {
			whatsappTriggers.forEach(function (trigger) {
				trigger.setAttribute('aria-expanded', 'false');
			});
		});
		whatsappDialog.addEventListener('click', function (event) {
			const bounds = whatsappDialog.getBoundingClientRect();
			if (
				event.target === whatsappDialog
				&& (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)
			) {
				closeDialog();
			}
		});
		whatsappDialog.querySelectorAll('.advit-whatsapp-contact').forEach(function (contact) {
			contact.addEventListener('click', closeDialog);
		});
	}
})();
