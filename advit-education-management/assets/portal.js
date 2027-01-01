(function () {
	'use strict';

	document.querySelectorAll('[data-advit-collapsible]').forEach(function (card) {
		const heading = card.querySelector('h2');
		if (!heading) {
			return;
		}
		card.querySelectorAll('.advit-dashboard-section-toggle').forEach(function (duplicateToggle) {
			duplicateToggle.remove();
		});
		const existingToggle = heading.querySelector('.advit-collapsible-toggle');
		if (existingToggle) {
			return;
		}
		const toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.className = 'advit-collapsible-toggle';
		toggle.setAttribute('aria-expanded', 'true');
		toggle.setAttribute('aria-label', 'Collapse ' + heading.textContent.trim());
		toggle.textContent = '−';
		toggle.setAttribute('aria-controls', card.id || 'advit-testimonial-submit-content');
		if (!card.id) {
			card.id = 'advit-testimonial-submit-content';
		}
		toggle.addEventListener('click', function () {
			const collapsed = card.classList.toggle('is-collapsed');
			toggle.textContent = collapsed ? '+' : '−';
			toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
			toggle.setAttribute('aria-label', (collapsed ? 'Expand ' : 'Collapse ') + heading.textContent.trim());
		});
		heading.appendChild(toggle);
	});

	document.querySelectorAll('.advit-testimonial-submit__form').forEach(function (form) {
		form.addEventListener('submit', function () {
			const submitButton = form.querySelector('button[type="submit"]');
			if (!submitButton || submitButton.disabled) {
				return;
			}

			submitButton.disabled = true;
			const label = submitButton.querySelector('span');
			if (label) {
				label.textContent = 'Submitting…';
			}
		});
	});

	document.querySelectorAll('[data-advit-template-carousel]').forEach(function (carousel) {
		const track = carousel.querySelector('[data-template-track]');
		const cards = Array.from(track ? track.querySelectorAll('.advit-lesson-template-card') : []);
		const dotsContainer = carousel.querySelector('[data-template-dots]');
		const previousButton = carousel.querySelector('[data-template-prev]');
		const nextButton = carousel.querySelector('[data-template-next]');
		if (!track || !cards.length) {
			return;
		}

		let page = 0;
		let visibleCards = 3;
		let touchStartX = 0;
		let touchStartY = 0;

		const visibleCount = function () {
			if (window.innerWidth <= 620) {
				return 1;
			}
			if (window.innerWidth <= 980) {
				return 2;
			}
			return 3;
		};

		const pageCount = function () {
			return Math.max(1, Math.ceil(cards.length / visibleCards));
		};

		const updateCarousel = function () {
			visibleCards = visibleCount();
			const maxPage = pageCount() - 1;
			page = Math.max(0, Math.min(page, maxPage));
			const gap = parseFloat(window.getComputedStyle(track).gap) || 0;
			const cardWidth = cards[0].getBoundingClientRect().width;
			const offset = page * visibleCards * (cardWidth + gap);
			track.style.transform = 'translateX(-' + offset + 'px)';

			if (previousButton) {
				previousButton.disabled = page === 0;
			}
			if (nextButton) {
				nextButton.disabled = page >= maxPage;
			}

			if (dotsContainer) {
				dotsContainer.replaceChildren();
				for (let index = 0; index <= maxPage; index += 1) {
					const dot = document.createElement('button');
					dot.type = 'button';
					dot.className = index === page ? 'is-active' : '';
					dot.setAttribute('aria-label', 'Go to template page ' + (index + 1));
					dot.setAttribute('aria-current', index === page ? 'true' : 'false');
					dot.addEventListener('click', function () {
						page = index;
						updateCarousel();
					});
					dotsContainer.appendChild(dot);
				}
			}
		};

		if (previousButton) {
			previousButton.addEventListener('click', function () {
				page = Math.max(0, page - 1);
				updateCarousel();
			});
		}
		if (nextButton) {
			nextButton.addEventListener('click', function () {
				page = Math.min(pageCount() - 1, page + 1);
				updateCarousel();
			});
		}

		const viewport = carousel.querySelector('.advit-lesson-template-viewport');
		if (viewport) {
			viewport.addEventListener('touchstart', function (event) {
				touchStartX = event.changedTouches[0].clientX;
				touchStartY = event.changedTouches[0].clientY;
			}, { passive: true });
			viewport.addEventListener('touchend', function (event) {
				const deltaX = event.changedTouches[0].clientX - touchStartX;
				const deltaY = event.changedTouches[0].clientY - touchStartY;
				if (Math.abs(deltaX) > 45 && Math.abs(deltaX) > Math.abs(deltaY)) {
					page = deltaX < 0 ? Math.min(pageCount() - 1, page + 1) : Math.max(0, page - 1);
					updateCarousel();
				}
			}, { passive: true });
		}

		window.addEventListener('resize', updateCarousel);
		updateCarousel();

		const studyView = document.createElement('section');
		studyView.className = 'advit-template-study-view';
		studyView.hidden = true;
		studyView.setAttribute('role', 'dialog');
		studyView.setAttribute('aria-modal', 'true');
		studyView.innerHTML = '<header class="advit-template-study-header"><button type="button" class="advit-template-study-back">‹ Back to Templates</button><div class="advit-template-study-heading"><h2></h2><span></span></div><button type="button" class="advit-template-study-fullscreen">Fullscreen</button></header><main class="advit-template-study-body"><article class="advit-template-study-content"></article></main>';
		document.body.appendChild(studyView);

		const studyTitle = studyView.querySelector('.advit-template-study-heading h2');
		const studyCategory = studyView.querySelector('.advit-template-study-heading span');
		const studyContent = studyView.querySelector('.advit-template-study-content');
		const backButton = studyView.querySelector('.advit-template-study-back');
		const fullscreenButton = studyView.querySelector('.advit-template-study-fullscreen');
		let templateDownloadAllowed = false;

		const closeStudyView = function () {
			studyView.hidden = true;
			document.body.classList.remove('advit-template-study-open');
			studyView.classList.remove('is-protected', 'is-shielded');
			if (document.fullscreenElement) {
				document.exitFullscreen();
			}
		};

		studyView.addEventListener('contextmenu', function (event) {
			if (!templateDownloadAllowed) {
				event.preventDefault();
			}
		});
		studyView.addEventListener('dragstart', function (event) {
			if (!templateDownloadAllowed) {
				event.preventDefault();
			}
		});
		studyView.addEventListener('copy', function (event) {
			if (!templateDownloadAllowed) {
				event.preventDefault();
			}
		});
		studyView.addEventListener('cut', function (event) {
			if (!templateDownloadAllowed) {
				event.preventDefault();
			}
		});
		studyView.addEventListener('selectstart', function (event) {
			if (!templateDownloadAllowed) {
				event.preventDefault();
			}
		});

		cards.forEach(function (card) {
			const previewButton = card.querySelector('[data-template-study]');
			if (!previewButton) {
				return;
			}
			previewButton.addEventListener('click', function () {
				const source = document.getElementById(previewButton.dataset.templateStudy);
				if (!source) {
					return;
				}
				studyTitle.textContent = source.dataset.templateTitle || '';
				studyCategory.textContent = source.dataset.templateCategory || '';
				templateDownloadAllowed = source.dataset.templateDownload === '1';
				studyView.classList.toggle('is-protected', !templateDownloadAllowed);
				studyContent.replaceChildren();
				Array.from(source.childNodes).forEach(function (node) {
					studyContent.appendChild(node.cloneNode(true));
				});
				if (source.dataset.templateResource) {
					const resourceLink = document.createElement('a');
					resourceLink.className = 'advit-template-study-resource';
					resourceLink.href = source.dataset.templateResource;
					resourceLink.target = '_blank';
					resourceLink.rel = 'noopener noreferrer';
					resourceLink.textContent = 'Open linked lesson';
					studyContent.appendChild(resourceLink);
				}
				studyView.hidden = false;
				document.body.classList.add('advit-template-study-open');
				studyView.querySelector('.advit-template-study-body').scrollTop = 0;
				backButton.focus();
			});
		});

		backButton.addEventListener('click', closeStudyView);
		fullscreenButton.addEventListener('click', function () {
			if (document.fullscreenElement) {
				document.exitFullscreen();
			} else if (studyView.requestFullscreen) {
				studyView.requestFullscreen();
			}
		});
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && !studyView.hidden) {
				closeStudyView();
			}
			if (!studyView.hidden && !templateDownloadAllowed && event.key === 'PrintScreen') {
				event.preventDefault();
				studyView.classList.add('is-shielded');
				window.setTimeout(function () {
					studyView.classList.remove('is-shielded');
				}, 1800);
			}
			if (!studyView.hidden && !templateDownloadAllowed && (event.ctrlKey || event.metaKey) && ['c', 'a', 'p', 's', 'u', 'x'].includes(event.key.toLowerCase())) {
				event.preventDefault();
			}
		});
		document.addEventListener('visibilitychange', function () {
			if (!studyView.hidden && !templateDownloadAllowed) {
				studyView.classList.toggle('is-shielded', document.hidden);
			}
		});
	});

	document.querySelectorAll('[data-advit-print]').forEach(function (button) {
		button.addEventListener('click', function () {
			if (button.dataset.advitPrint === 'followups') {
				document.body.classList.add('advit-print-followup-report');
				window.addEventListener('afterprint', function () {
					document.body.classList.remove('advit-print-followup-report');
				}, { once: true });
			}
			window.print();
		});
	});

	// Protected in-portal study material viewer (PDF, image, video, audio, linked/blog resources).
	document.querySelectorAll('.advit-student-material-library').forEach(function (library) {
		const modal = document.createElement('div');
		modal.className = 'advit-material-viewer';
		modal.hidden = true;
		modal.innerHTML = '<div class="advit-material-viewer__backdrop"></div><section class="advit-material-viewer__panel" role="dialog" aria-modal="true" aria-labelledby="advit-material-viewer-title"><header><div><span>ADVIT STUDY MATERIAL</span><h2 id="advit-material-viewer-title"></h2></div><button type="button" class="advit-material-viewer__close" aria-label="Close material">&times;</button></header><div class="advit-material-viewer__body"></div><footer class="advit-material-viewer__footer"></footer></section>';
		document.body.appendChild(modal);
		const close = function () {
			modal.hidden = true;
			modal.classList.remove('is-shielded');
			modal.querySelector('.advit-material-viewer__body').replaceChildren();
			document.body.classList.remove('advit-material-viewer-open');
		};
		let isApproved = false;
		modal.querySelector('.advit-material-viewer__close').addEventListener('click', close);
		modal.querySelector('.advit-material-viewer__backdrop').addEventListener('click', close);
		modal.addEventListener('contextmenu', function (event) { if (!isApproved) event.preventDefault(); });
		modal.addEventListener('dragstart', function (event) { if (!isApproved) event.preventDefault(); });
		modal.addEventListener('copy', function (event) { if (!isApproved) event.preventDefault(); });
		modal.addEventListener('selectstart', function (event) { if (!isApproved) event.preventDefault(); });
		library.addEventListener('contextmenu', function (event) { event.preventDefault(); });
		library.addEventListener('copy', function (event) { event.preventDefault(); });
		library.addEventListener('dragstart', function (event) { event.preventDefault(); });
		library.querySelectorAll('[data-material-preview]').forEach(function (button) {
			button.addEventListener('click', function () {
				const body = modal.querySelector('.advit-material-viewer__body');
				const footer = modal.querySelector('.advit-material-viewer__footer');
				const type = button.dataset.materialType;
				const url = button.dataset.materialPreview;
				isApproved = button.dataset.materialApproved === '1';
				modal.classList.toggle('is-protected', !isApproved);
				modal.classList.remove('is-shielded');
				body.replaceChildren();
				modal.querySelector('#advit-material-viewer-title').textContent = button.dataset.materialTitle || 'Study material';
				if (footer) {
					footer.textContent = isApproved
						? 'Download approved by ADVIT administrator.'
						: 'Protected portal preview · Copy, download, save, right-click, and print are disabled until approved by ADVIT admin.';
				}
				if (type === 'image') {
					const image = document.createElement('img');
					image.src = url;
					image.alt = button.dataset.materialTitle || '';
					image.draggable = false;
					body.appendChild(image);
				} else if (type === 'video') {
					const video = document.createElement('video');
					video.controls = true;
					video.controlsList = isApproved ? '' : 'nodownload noremoteplayback';
					video.disablePictureInPicture = !isApproved;
					video.preload = 'metadata';
					if (button.dataset.materialPoster) video.poster = button.dataset.materialPoster;
					const source = document.createElement('source');
					source.src = url;
					video.appendChild(source);
					body.appendChild(video);
				} else if (type === 'audio') {
					const audio = document.createElement('audio');
					audio.controls = true;
					audio.controlsList = isApproved ? '' : 'nodownload';
					audio.src = url;
					body.appendChild(audio);
				} else {
					const frame = document.createElement('iframe');
					const params = type === 'pdf'
						? (url.includes('?') ? '&' : '?') + 'toolbar=0&navpanes=0&scrollbar=1'
						: '';
					frame.src = url + params;
					frame.title = button.dataset.materialTitle || 'Study material';
					if (type === 'link') {
						frame.setAttribute('referrerpolicy', 'no-referrer');
					}
					body.appendChild(frame);
				}
				modal.hidden = false;
				document.body.classList.add('advit-material-viewer-open');
				modal.querySelector('.advit-material-viewer__close').focus();
			});
		});
		document.addEventListener('keydown', function (event) {
			if (modal.hidden) return;
			if (event.key === 'Escape') {
				close();
				return;
			}
			if (!isApproved && event.key === 'PrintScreen') {
				event.preventDefault();
				modal.classList.add('is-shielded');
				window.setTimeout(function () { modal.classList.remove('is-shielded'); }, 1800);
			}
			if (!isApproved && ((event.ctrlKey || event.metaKey) && ['c', 'a', 'p', 's', 'u', 'x'].includes(event.key.toLowerCase()))) {
				event.preventDefault();
			}
		});
		document.addEventListener('visibilitychange', function () {
			if (!modal.hidden && !isApproved) {
				modal.classList.toggle('is-shielded', document.hidden);
			}
		});
	});

	document.querySelectorAll('[data-advit-toast]').forEach(function (toast) {
		window.setTimeout(function () {
			toast.classList.add('is-dismissed');
		}, 5500);
	});

	const feedbackKey = 'advit-dashboard-feedback';
	const showDashboardToast = function (message, isError, duration) {
		const toast = document.createElement('div');
		toast.className = 'advit-portal-toast advit-portal-toast--feedback' + (isError ? ' is-error' : '');
		toast.setAttribute('role', isError ? 'alert' : 'status');
		toast.setAttribute('aria-live', isError ? 'assertive' : 'polite');
		toast.textContent = message;
		document.body.appendChild(toast);
		window.setTimeout(function () {
			toast.classList.add('is-dismissed');
			window.setTimeout(function () { toast.remove(); }, 350);
		}, duration || 6000);
	};
	const paymentNotice = new URL(window.location.href).searchParams.get('advit_payment_notice');
	if (paymentNotice === 'saved') {
		showDashboardToast('Saved', false, 1000);
		const cleanUrl = new URL(window.location.href);
		cleanUrl.searchParams.delete('advit_payment_notice');
		window.history.replaceState({}, document.title, cleanUrl.href);
	}
	try {
		const savedFeedback = window.sessionStorage.getItem(feedbackKey);
		if (savedFeedback) {
			window.sessionStorage.removeItem(feedbackKey);
			const feedback = JSON.parse(savedFeedback);
			if (feedback && feedback.message) showDashboardToast(String(feedback.message), Boolean(feedback.error));
		}
	} catch (error) {
		console.warn('ADVIT dashboard feedback could not be restored.', error);
	}
	document.querySelectorAll('.advit-portal-dashboard .advit-management-notice, .advit-portal-dashboard .advit-profile-save-notice, .advit-portal-dashboard .advit-staff-calendar-notice').forEach(function (notice) {
		if (notice.hasAttribute('data-advit-toast') || notice.hasAttribute('data-advit-no-toast') || notice.dataset.advitToastShown) return;
		notice.dataset.advitToastShown = 'true';
		const isWarning = notice.getAttribute('role') === 'alert' || notice.classList.contains('is-warning') || notice.classList.contains('is-error');
		showDashboardToast(notice.textContent.trim(), isWarning);
	});

	document.addEventListener('submit', function (event) {
		const form = event.target;
		if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.target && '_self' !== form.target.toLowerCase()) return;
		if (form.matches('.advit-profile-photo-form, .advit-dashboard-profile-form, .advit-message-delete, .advit-message-clear-form')) return;
		const action = form.getAttribute('action') || '';
		let actionUrl;
		try {
			actionUrl = new URL(action, window.location.href);
		} catch (error) {
			return;
		}
		if (actionUrl.origin !== window.location.origin || !/\/admin-post\.php$/.test(actionUrl.pathname)) return;
		const submitter = event.submitter instanceof HTMLElement ? event.submitter : form.querySelector('button[type="submit"], input[type="submit"]');
		if (submitter && submitter.disabled) return;
		event.preventDefault();
		const previousDisabled = submitter ? submitter.disabled : false;
		if (submitter) {
			submitter.disabled = true;
			submitter.setAttribute('aria-busy', 'true');
			submitter.classList.add('is-processing');
		}
		const progress = document.createElement('span');
		progress.className = 'advit-button-progress';
		progress.textContent = 'Processing…';
		if (submitter) submitter.insertAdjacentElement('afterend', progress);

		fetch(actionUrl.href, {
			method: (form.method || 'POST').toUpperCase(),
			body: (function () {
				const formData = new FormData(form);
				if (submitter && submitter.name) formData.append(submitter.name, submitter.value);
				return formData;
			})(),
			credentials: 'same-origin',
			redirect: 'follow'
		}).then(function (response) {
			if (!response.ok || !response.redirected || !response.url) {
				return response.text().then(function (body) {
					const errorDocument = new DOMParser().parseFromString(body, 'text/html');
					const errorMessage = errorDocument.querySelector('#error-page p, .wp-die-message');
					const detail = errorMessage ? errorMessage.textContent.trim().replace(/\s+/g, ' ').slice(0, 300) : '';
					throw new Error(detail || 'The server could not confirm this request (HTTP ' + response.status + '). Please review the form and try again.');
				});
			}
			const destination = new URL(response.url);
			if (form.matches('.advit-message-compose-form, .advit-message-reply-form')) {
				const messageStatus = destination.searchParams.get('advit_message_notice');
				const messageThread = Number(destination.searchParams.get('advit_message_thread') || 0);
				if (!['sent', 'notification_failed'].includes(messageStatus) || messageThread < 1) {
					throw new Error('Message saving could not be confirmed. Check the conversation before trying again.');
				}
			}
			const failureValues = ['failed', 'partial', 'error', 'invalid', 'denied', 'rejected'];
			const hasFailureNotice = Array.from(destination.searchParams.values()).some(function (value) {
				return failureValues.includes(value.toLowerCase());
			});
			const hasExplicitStatus = Array.from(destination.searchParams.keys()).some(function (key) {
				return /(notice|status|result|success)/i.test(key);
			});
			if (!hasFailureNotice && !hasExplicitStatus) {
				try {
					window.sessionStorage.setItem(feedbackKey, JSON.stringify({ message: 'Your request was completed successfully.', error: false }));
				} catch (error) {
					console.warn('ADVIT dashboard feedback could not be saved.', error);
				}
			}
			window.location.assign(response.url);
		}).catch(function (error) {
			if (submitter) {
				submitter.disabled = previousDisabled;
				submitter.removeAttribute('aria-busy');
				submitter.classList.remove('is-processing');
			}
			progress.remove();
			showDashboardToast(error instanceof Error ? error.message : 'The request could not be completed. Please try again.', true);
		});
	}, true);

	const dashboardScrollStateKey = 'advit-dashboard-scroll-state';
	const readDashboardScrollState = function () {
		try {
			return window.sessionStorage.getItem(dashboardScrollStateKey);
		} catch (error) {
			console.warn('ADVIT dashboard scroll position could not be read.', error);
			return '';
		}
	};
	const clearDashboardScrollState = function () {
		try {
			window.sessionStorage.removeItem(dashboardScrollStateKey);
		} catch (error) {
			console.warn('ADVIT dashboard scroll position could not be cleared.', error);
		}
	};
	const saveDashboardScrollState = function (state) {
		try {
			window.sessionStorage.setItem(dashboardScrollStateKey, JSON.stringify(state));
		} catch (error) {
			console.warn('ADVIT dashboard scroll position could not be saved.', error);
		}
	};
	const expandDashboardTarget = function (target, dashboard) {
		const card = target.closest('.advit-dashboard-section-ready');
		const toggle = card && card.querySelector('.advit-dashboard-section-toggle');
		if (toggle && 'true' !== toggle.getAttribute('aria-expanded')) toggle.click();

		let details = target.closest('details');
		while (details && dashboard.contains(details)) {
			details.open = true;
			details = details.parentElement.closest('details');
		}

		const hiddenPanel = target.closest('[hidden]');
		if (hiddenPanel && dashboard.contains(hiddenPanel)) {
			const panelToggle = Array.from(dashboard.querySelectorAll('[aria-controls]')).find(function (control) {
				return control.getAttribute('aria-controls') === hiddenPanel.id;
			});
			if (panelToggle) {
				panelToggle.click();
			}
		}
	};
	const setDashboardNavigationActive = function (navigation, hash) {
		if (!navigation) return;
		const items = Array.from(navigation.querySelectorAll('a, button'));
		let activeItem = null;
		if ('#advit-dashboard-password' === hash) {
			activeItem = navigation.querySelector('[data-advit-dashboard-password-toggle]');
		} else if (hash) {
			activeItem = items.find(function (item) {
				if (!(item instanceof HTMLAnchorElement)) return false;
				try {
					return new URL(item.href, window.location.href).hash === hash;
				} catch (error) {
					return false;
				}
			}) || null;
		}
		if (!activeItem) activeItem = items.find(function (item) { return item instanceof HTMLAnchorElement; }) || null;
		items.forEach(function (item) {
			item.classList.remove('is-active');
			item.removeAttribute('aria-current');
		});
		if (activeItem) {
			activeItem.classList.add('is-active');
			activeItem.setAttribute('aria-current', 'location');
		}
	};

	document.querySelectorAll('.advit-portal-dashboard .advit-dashboard-main').forEach(function (dashboard) {
		const savedState = readDashboardScrollState();
		if (savedState) {
			clearDashboardScrollState();
			try {
				const state = JSON.parse(savedState);
				if (
					state.path === window.location.pathname
					&& Date.now() - state.savedAt < 30000
				) {
					window.requestAnimationFrame(function () {
						const target = state.targetId ? document.getElementById(state.targetId) : null;
						let top = Number.isFinite(state.scrollY) ? Math.max(0, state.scrollY) : 0;
						if (target && dashboard.contains(target)) {
							const sectionDetails = Array.from(target.querySelectorAll('details'));
							(state.openDetails || []).forEach(function (index) {
								if (sectionDetails[index]) sectionDetails[index].open = true;
							});
							expandDashboardTarget(target, dashboard);
							if (Number.isFinite(state.targetOffset)) {
								top = Math.max(0, window.scrollY + target.getBoundingClientRect().top - state.targetOffset);
							}
						}
						const root = document.documentElement;
						const previousScrollBehavior = root.style.scrollBehavior;
						root.style.scrollBehavior = 'auto';
						window.scrollTo(0, top);
						root.style.scrollBehavior = previousScrollBehavior;
					});
				}
			} catch (error) {
				console.warn('ADVIT dashboard scroll position could not be restored.', error);
			}
		}

		dashboard.addEventListener('submit', function (event) {
			const form = event.target;
			if (!(form instanceof HTMLFormElement) || (form.target && '_self' !== form.target.toLowerCase())) return;
			const target = form.closest('.advit-portal-card[id], .advit-management-panel[id]') || form.closest('[id]');
			const openDetails = [];
			let detail = form.closest('details');
			while (detail && target && target.contains(detail)) {
				const detailIndex = Array.from(target.querySelectorAll('details')).indexOf(detail);
				if (detailIndex >= 0) openDetails.push(detailIndex);
				detail = detail.parentElement.closest('details');
			}
			const state = {
				path: window.location.pathname,
				scrollY: window.scrollY,
				targetId: target && dashboard.contains(target) ? target.id : '',
				targetOffset: target && dashboard.contains(target) ? target.getBoundingClientRect().top : 0,
				openDetails: openDetails,
				savedAt: Date.now()
			};
			saveDashboardScrollState(state);
		});
	});

	document.querySelectorAll('[data-advit-message-history]').forEach(function (history) {
		history.scrollTop = history.scrollHeight;
	});

	if (typeof window.advitReceptionLive === 'object') {
		let liveSignature = '';
		let liveLatestMessage = '';
		const livePoll = async function () {
			const body = new URLSearchParams({
				action: 'advit_reception_live_status',
				nonce: window.advitReceptionLive.nonce
			});
			try {
				const response = await fetch(window.advitReceptionLive.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body.toString()
				});
				const payload = await response.json();
				if (!payload || !payload.success) return;
				const data = payload.data || {};
				const nextSignature = [data.latest_message, data.latest_inquiry, data.latest_notification].map(String).join('|');
				if ('' !== liveSignature && liveSignature !== nextSignature) {
					const latestThread = Number(data.latest_unread_thread || 0);
					const latestMessage = String(data.latest_message || '');
					const newMessageArrived = latestThread > 0 && latestMessage !== liveLatestMessage;
					if (newMessageArrived) {
						const notificationSound = window.AdvItNotificationSound;
						if (notificationSound) {
							notificationSound.play(window.advitReceptionLive.notificationSound || {});
						}
						const messageNavigation = document.querySelector('[data-advit-message-nav]');
						if (messageNavigation) {
							const destination = new URL(window.location.href);
							destination.searchParams.delete('advit_message_notice');
							destination.searchParams.set('advit_message_thread', String(latestThread));
							destination.hash = 'advit-dashboard-messages';
							messageNavigation.href = destination.href;
							messageNavigation.setAttribute('data-advit-message-refresh', 'true');
						}
						showDashboardToast('New message received. Check the Reception messages menu.', false);
					} else {
						window.location.reload();
						return;
					}
				}
				liveSignature = nextSignature;
				liveLatestMessage = String(data.latest_message || '');
				const kpis = {
					total: data.total_inquiries,
					month: data.new_this_month,
					applications: data.application_count,
					overdue: data.overdue
				};
				Object.keys(kpis).forEach(function (key) {
					document.querySelectorAll('[data-advit-live-kpi="' + key + '"]').forEach(function (element) {
						element.textContent = Number(kpis[key] || 0).toLocaleString();
					});
				});
				document.querySelectorAll('[data-advit-live-unread]').forEach(function (element) {
					const unread = Number(data.unread_messages || 0);
					element.hidden = unread < 1;
					element.textContent = unread + ' unread';
				});
				document.querySelectorAll('[data-advit-live-message-count]').forEach(function (element) {
					const unread = Number(data.unread_messages || 0);
					element.hidden = unread < 1;
					element.textContent = unread > 99 ? '99+' : String(unread);
				});
				const notificationCount = document.querySelector('.advit-dashboard-notification-count');
				if (notificationCount) {
					const unread = Number(data.unread_notifications || 0);
					if (unread > 0) {
						notificationCount.textContent = unread > 99 ? '99+' : String(unread);
						notificationCount.hidden = false;
					} else {
						notificationCount.hidden = true;
					}
				}
				const notificationSummary = document.querySelector('.advit-dashboard-notifications > summary');
				if (notificationSummary) {
					const unread = Number(data.unread_notifications || 0);
					const labelTemplate = notificationSummary.getAttribute('data-advit-notification-label') || 'Notifications, %d unread';
					notificationSummary.setAttribute('aria-label', labelTemplate.replace('%d', String(unread)));
				}
			} catch (error) {
				console.warn('ADVIT live dashboard update could not be loaded.', error);
			}
		};
		livePoll();
		window.setInterval(livePoll, 15000);
	}

	document.addEventListener('click', function (event) {
		const messageNavigation = event.target instanceof Element
			? event.target.closest('[data-advit-message-nav][data-advit-message-refresh="true"]')
			: null;
		if (!messageNavigation) return;
		event.preventDefault();
		window.history.replaceState(null, '', messageNavigation.href);
		window.location.reload();
	});

	document.querySelectorAll('.advit-portal-dashboard .advit-dashboard-main').forEach(function (dashboard) {
		if (dashboard.closest('.advit-dashboard-section-disclosures')) {
			const cards = dashboard.querySelectorAll('.advit-portal-card, .advit-abroad-section');
			let disclosureIndex = 0;

			cards.forEach(function (card) {
				if (
					card.classList.contains('advit-dashboard-profile-card')
					|| card.classList.contains('advit-dashboard-section-ready')
					|| card.classList.contains('advit-payment-lock-card')
					|| card.hasAttribute('data-advit-collapsible')
				) return;
				const header = Array.from(card.children).find(function (child) {
					return child.matches('.advit-management-heading, .advit-teacher-dashboard-panel-heading, .advit-abroad-section-heading, h2');
				});
				if (!header) return;

				const eyebrow = (header.matches('h2') && header.previousElementSibling && header.previousElementSibling.matches('.advit-portal-eyebrow, .advit-management-eyebrow'))
					? header.previousElementSibling
					: null;

				disclosureIndex += 1;
				const body = document.createElement('div');
				body.className = 'advit-dashboard-section-body';
				body.id = 'advit-dashboard-section-body-' + disclosureIndex;
				const toggle = document.createElement('button');
				toggle.type = 'button';
				toggle.className = 'advit-dashboard-section-toggle';
				toggle.setAttribute('aria-controls', body.id);
				toggle.setAttribute('aria-expanded', 'false');
				toggle.setAttribute('aria-label', 'Expand ' + (header.textContent || '').trim());
				toggle.innerHTML = '<span aria-hidden="true">+</span>';
				header.classList.add('advit-dashboard-section-heading');
				header.appendChild(toggle);

				Array.from(card.childNodes).forEach(function (child) {
					if (child !== header && child !== eyebrow) body.appendChild(child);
				});
				card.appendChild(body);
				card.classList.add('advit-dashboard-section-ready');
				const setOpen = function (isOpen) {
					body.hidden = !isOpen;
					toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
					toggle.setAttribute('aria-label', (isOpen ? 'Collapse ' : 'Expand ') + (header.textContent || '').replace(/[+−-]\s*$/, '').trim());
					toggle.firstElementChild.textContent = isOpen ? '−' : '+';
				};
				const shouldOpenByDefault = Boolean(card.closest('#advit-dashboard-learning'));
				setOpen(shouldOpenByDefault);
				toggle.addEventListener('click', function () {
					setOpen('true' !== toggle.getAttribute('aria-expanded'));
				});
			});
		}

		const openHashTarget = function (target, shouldScroll) {
			if (!target) return;
			expandDashboardTarget(target, dashboard);
			dashboard.querySelectorAll('.advit-dashboard-nav-target').forEach(function (item) {
				item.classList.remove('advit-dashboard-nav-target');
			});
			const selectedSection = target === dashboard
				? dashboard.querySelector('.advit-portal-head')
				: target.closest('.advit-portal-card, .advit-management-panel, .advit-crm-card, .advit-dashboard-guide, .advit-teacher-dashboard') || target;
			if (selectedSection && dashboard.contains(selectedSection)) selectedSection.classList.add('advit-dashboard-nav-target');
			const navigation = dashboard.closest('.advit-dashboard-shell');
			setDashboardNavigationActive(navigation ? navigation.querySelector('.advit-dashboard-nav') : null, window.location.hash);

			if (shouldScroll) {
				window.requestAnimationFrame(function () {
					target.scrollIntoView({
						block: 'start',
						behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
					});
				});
			}
		};

		const revealCurrentHash = function (shouldScroll) {
			const navigation = dashboard.closest('.advit-dashboard-shell');
			setDashboardNavigationActive(navigation ? navigation.querySelector('.advit-dashboard-nav') : null, window.location.hash);
			dashboard.querySelectorAll('.advit-dashboard-nav-target').forEach(function (item) {
				item.classList.remove('advit-dashboard-nav-target');
			});
			if (!window.location.hash) return;
			let target;
			try {
				target = document.getElementById(decodeURIComponent(window.location.hash.slice(1)));
			} catch (error) {
				return;
			}
			if (target && dashboard.contains(target)) openHashTarget(target, shouldScroll);
		};

		const dashboardShellElement = dashboard.closest('.advit-dashboard-shell');
		if (dashboardShellElement) dashboardShellElement.addEventListener('click', function (event) {
			const link = event.target instanceof Element ? event.target.closest('a[href*="#"]') : null;
			if (
				!link
				|| event.defaultPrevented
				|| event.button !== 0
				|| event.metaKey
				|| event.ctrlKey
				|| event.shiftKey
				|| event.altKey
				|| link.target
				|| link.hasAttribute('download')
			) return;

			let destination;
			try {
				destination = new URL(link.href, window.location.href);
			} catch (error) {
				return;
			}
			if (
				destination.origin !== window.location.origin
				|| destination.pathname !== window.location.pathname
				|| destination.search !== window.location.search
				|| !destination.hash
			) return;

			let target;
			try {
				target = document.getElementById(decodeURIComponent(destination.hash.slice(1)));
			} catch (error) {
				return;
			}
			if (!target || !dashboard.contains(target)) return;

			event.preventDefault();
			if (window.location.hash !== destination.hash) {
				window.history.pushState(null, '', destination.hash);
			}
			const passwordPanel = dashboard.querySelector('[data-advit-password-panel]');
			const passwordToggle = dashboardShellElement.querySelector('[data-advit-dashboard-password-toggle]');
			if (passwordPanel && !passwordPanel.hidden) {
				passwordPanel.hidden = true;
				if (passwordToggle) {
					passwordToggle.setAttribute('aria-expanded', 'false');
					const icon = passwordToggle.querySelector('[data-advit-toggle-icon]');
					if (icon) icon.textContent = '+';
				}
			}
			openHashTarget(target, true);
		});

		window.addEventListener('hashchange', function () {
			revealCurrentHash(true);
		});
		window.addEventListener('popstate', function () {
			revealCurrentHash(true);
		});
		revealCurrentHash(true);
	});

	const financeOverview = document.getElementById('advit-finance-overview');
	if (financeOverview && 'DETAILS' === financeOverview.tagName) {
		document.querySelectorAll('.advit-finance-nav a[href="#advit-finance-overview"]').forEach(function (link) {
			link.addEventListener('click', function () {
				financeOverview.open = true;
			});
		});
	}

	document.querySelectorAll('[data-advit-select-all-staff]').forEach(function (selectAll) {
		const form = selectAll.closest('form');
		if (!form) return;
		const recipients = Array.from(form.querySelectorAll('[data-advit-staff-recipient]'));
		selectAll.addEventListener('change', function () {
			recipients.forEach(function (recipient) {
				recipient.checked = selectAll.checked;
			});
		});
		recipients.forEach(function (recipient) {
			recipient.addEventListener('change', function () {
				selectAll.checked = recipients.length > 0 && recipients.every(function (item) {
					return item.checked;
				});
			});
		});
	});

	const passwordPanel = document.querySelector('[data-advit-password-panel]');
	const passwordToggle = document.querySelector('[data-advit-dashboard-password-toggle]');
	if (passwordPanel && passwordToggle) {
		const toggleIcon = passwordToggle.querySelector('[data-advit-toggle-icon]');
		const setPasswordPanelOpen = function (isOpen) {
			passwordPanel.hidden = !isOpen;
			passwordToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			if (toggleIcon) toggleIcon.textContent = isOpen ? '-' : '+';
			if (isOpen) {
				setDashboardNavigationActive(passwordToggle.closest('.advit-dashboard-nav'), '#advit-dashboard-password');
				passwordPanel.classList.add('advit-dashboard-nav-target');
				window.requestAnimationFrame(function () {
					passwordPanel.scrollIntoView({
						block: 'start',
						behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
					});
				});
			} else {
				passwordPanel.classList.remove('advit-dashboard-nav-target');
				setDashboardNavigationActive(passwordToggle.closest('.advit-dashboard-nav'), '');
			}
		};

		setPasswordPanelOpen(!passwordPanel.hidden);
		setDashboardNavigationActive(passwordToggle.closest('.advit-dashboard-nav'), window.location.hash);
		passwordToggle.addEventListener('click', function () {
			setPasswordPanelOpen(passwordPanel.hidden);
		});
	}

	document.querySelectorAll('[data-advit-profile-photo-toggle]').forEach(function (toggle) {
		const panelId = toggle.getAttribute('aria-controls');
		const panel = panelId && document.getElementById(panelId);
		const icon = toggle.querySelector('[data-advit-profile-photo-icon]');
		if (!panel) return;

		toggle.addEventListener('click', function () {
			const isOpen = panel.hidden;
			panel.hidden = !isOpen;
			toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			if (icon) icon.textContent = isOpen ? '-' : '+';
		});
	});

	document.querySelectorAll('[data-advit-dashboard-profile-disclosure]').forEach(function (disclosure) {
		const panel = disclosure.querySelector('.advit-dashboard-profile-content');
		const toggle = disclosure.querySelector('.advit-dashboard-profile-toggle');
		const icon = disclosure.querySelector('[data-advit-dashboard-profile-icon]');
		if (!panel || !toggle) return;

		const setProfilePanelOpen = function (isOpen) {
			disclosure.classList.toggle('is-open', isOpen);
			panel.hidden = !isOpen;
			toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			if (icon) icon.textContent = isOpen ? '−' : '+';
		};

		toggle.addEventListener('click', function () {
			setProfilePanelOpen(panel.hidden);
		});
		setProfilePanelOpen(!panel.hidden);

		const profileLink = document.querySelector('.advit-dashboard-nav a[href="#advit-dashboard-profile"]');
		if (profileLink) {
			profileLink.addEventListener('click', function () {
				setProfilePanelOpen(true);
			});
		}

		if (window.location.hash === '#advit-dashboard-profile') {
			setProfilePanelOpen(true);
		}
	});

	const updateExamCountdown = function (card) {
		const dateValue = card.dataset.examDate || '';
		if (!dateValue) return;
		const examDate = new Date(dateValue + 'T00:00:00');
		if (Number.isNaN(examDate.getTime())) return;
		const remaining = Math.max(0, examDate.getTime() - Date.now());
		const days = Math.floor(remaining / 86400000);
		const hours = Math.floor((remaining % 86400000) / 3600000);
		const minutes = Math.floor((remaining % 3600000) / 60000);
		const seconds = Math.floor((remaining % 60000) / 1000);
		const setValue = function (selector, value) {
			const node = card.querySelector(selector);
			if (node) node.textContent = value;
		};
		setValue('[data-countdown-days]', String(days));
		setValue('[data-countdown-hours]', String(hours).padStart(2, '0'));
		setValue('[data-countdown-minutes]', String(minutes).padStart(2, '0'));
		setValue('[data-countdown-seconds]', String(seconds).padStart(2, '0'));
	};

	const examCountdownCards = document.querySelectorAll('[data-advit-exam-countdown][data-exam-date]');
	examCountdownCards.forEach(function (card) {
		updateExamCountdown(card);
		window.setInterval(function () {
			updateExamCountdown(card);
		}, 1000);
	});

	document.querySelectorAll('[data-batch-chat-select]').forEach(function (select) {
		select.addEventListener('change', function () {
			const url = new URL(window.location.href);
			url.searchParams.set('batch_chat', select.value);
			url.hash = 'advit-teacher-batch-chat';
			window.location.href = url.toString();
		});
	});

	document.querySelectorAll('.advit-student-material-table').forEach(function (table) {
		table.addEventListener('contextmenu', function (event) {
			event.preventDefault();
		});
		table.addEventListener('dragstart', function (event) {
			event.preventDefault();
		});
		table.addEventListener('copy', function (event) {
			event.preventDefault();
		});
		table.addEventListener('cut', function (event) {
			event.preventDefault();
		});
		table.addEventListener('keydown', function (event) {
			const key = event.key ? event.key.toLowerCase() : '';
			if ((event.ctrlKey || event.metaKey) && ['c', 'x', 'a', 'u', 's', 'p'].includes(key)) {
				event.preventDefault();
			}
		});
	});

	document.querySelectorAll('.advit-finance-nav').forEach(function (navigation) {
		const links = Array.from(navigation.querySelectorAll('a[href^="#"]'));
		links.forEach(function (link) {
			link.addEventListener('click', function () {
				links.forEach(function (item) {
					item.classList.remove('is-active');
					item.removeAttribute('aria-current');
				});
				link.classList.add('is-active');
				link.setAttribute('aria-current', 'location');
			});
		});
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
			const status = form && form.querySelector('[data-profile-photo-status]');
			const maxBytes = Number(input.dataset.maxBytes || 5 * 1024 * 1024);
			const maxSize = input.dataset.maxSize || '5 MB';
			if (!file) return;
			const extension = file.name.split('.').pop().toLowerCase();
			if (!['jpg', 'jpeg', 'png', 'webp'].includes(extension) || (file.type && !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))) {
				if (status) status.textContent = 'Choose a JPG, PNG, or WebP image.';
				input.value = '';
				return;
			}
			if (file.size > maxBytes) {
				if (status) status.textContent = 'Image is too large. Maximum allowed size is ' + maxSize + '.';
				input.value = '';
				return;
			}
			const attachmentId = form && form.querySelector('[data-profile-photo-id]');
			if (attachmentId) attachmentId.value = '';
			const previewUrl = URL.createObjectURL(file);
			document.querySelectorAll('[data-profile-photo-preview]').forEach(function (preview) {
				preview.src = previewUrl;
				preview.hidden = false;
				const fallback = preview.parentNode && preview.parentNode.querySelector('[data-profile-photo-fallback]');
				if (fallback) fallback.hidden = true;
			});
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

	document.querySelectorAll('[data-profile-photo-library]').forEach(function (button) {
		button.addEventListener('click', function () {
			const form = button.closest('.advit-profile-photo-form');
			const status = form && form.querySelector('[data-profile-photo-status]');
			const input = form && form.querySelector('[data-profile-photo-input]');
			const attachmentId = form && form.querySelector('[data-profile-photo-id]');
			if (!form || !window.wp || !window.wp.media || !attachmentId) {
				if (status) status.textContent = 'The Media Library is unavailable. Upload an image from your device instead.';
				return;
			}

			const frame = window.wp.media({
				title: 'Choose a profile photo',
				button: { text: 'Use as profile photo' },
				library: { type: 'image' },
				multiple: false
			});
			frame.on('select', function () {
				const selected = frame.state().get('selection').first();
				const attachment = selected && selected.toJSON();
				if (!attachment || !['image/jpeg', 'image/png', 'image/webp'].includes(attachment.mime)) {
					if (status) status.textContent = 'Choose a JPG, PNG, or WebP image.';
					return;
				}
				attachmentId.value = String(attachment.id);
				if (input) input.value = '';
				const imageUrl = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
				document.querySelectorAll('[data-profile-photo-preview]').forEach(function (preview) {
					preview.src = imageUrl;
					preview.hidden = false;
					const fallback = preview.parentNode && preview.parentNode.querySelector('[data-profile-photo-fallback]');
					if (fallback) fallback.hidden = true;
				});
				if (status) status.textContent = 'Saving selected photo…';
				if (typeof form.requestSubmit === 'function') form.requestSubmit();
				else form.submit();
			});
			frame.open();
		});
	});

	document.querySelectorAll('[data-material-upload-form]').forEach(function (form) {
		const resourceType = form.querySelector('[data-material-resource-type]');
		const fileFields = form.querySelector('[data-material-file-fields]');
		const linkFields = form.querySelector('[data-material-link-fields]');
		const fileInput = form.querySelector('[data-material-file]');
		const resourceUrl = form.querySelector('[data-material-url]');
		const preview = form.querySelector('[data-material-preview]');
		const posterFields = form.querySelector('[data-material-poster-fields]');
		const posterInput = form.querySelector('[data-material-poster]');
		const capturePosterButton = form.querySelector('[data-material-capture-poster]');
		const posterStatus = form.querySelector('[data-material-poster-status]');
		const batchSelect = form.querySelector('[data-material-batch-select]');
		const recipientScope = form.querySelector('[data-material-scope]');
		const studentFields = form.querySelector('[data-material-student-fields]');
		const studentSelect = form.querySelector('[data-material-student]');
		const noStudentsMessage = form.querySelector('[data-material-no-students]');
		let previewUrl = '';

		const updateRecipient = function () {
			const individual = recipientScope && recipientScope.value === 'student';
			if (studentFields) studentFields.hidden = !individual;
			if (studentSelect) {
				studentSelect.disabled = !individual;
				studentSelect.required = Boolean(individual);
				let availableStudents = 0;
				Array.from(studentSelect.options).forEach(function (option) {
					if (!option.value) return;
					const matchesBatch = option.dataset.batch === (batchSelect ? batchSelect.value : '');
					option.hidden = !matchesBatch;
					option.disabled = !matchesBatch;
					if (matchesBatch) availableStudents += 1;
				});
				if (studentSelect.selectedOptions.length && studentSelect.selectedOptions[0].disabled) {
					studentSelect.value = '';
				}
				if (noStudentsMessage) noStudentsMessage.hidden = availableStudents > 0;
			}
		};

		const updateResourceType = function () {
			const isLink = resourceType && resourceType.value === 'link';
			if (fileFields) fileFields.hidden = isLink;
			if (linkFields) linkFields.hidden = !isLink;
			if (fileInput) fileInput.required = !isLink;
			if (resourceUrl) resourceUrl.required = Boolean(isLink);
		};

		if (recipientScope) recipientScope.addEventListener('change', updateRecipient);
		if (batchSelect) batchSelect.addEventListener('change', updateRecipient);
		updateRecipient();

		if (resourceType) {
			resourceType.addEventListener('change', updateResourceType);
			updateResourceType();
		}

		if (fileInput && preview) {
			fileInput.addEventListener('change', function () {
				const file = fileInput.files && fileInput.files[0];
				const maxBytes = Number(fileInput.dataset.maxBytes || 0);
				if (posterInput) {
					posterInput.value = '';
					posterInput.disabled = !file || !file.type.startsWith('video/');
				}
				if (capturePosterButton) capturePosterButton.disabled = true;
				if (posterFields) posterFields.hidden = !file || !file.type.startsWith('video/');
				if (posterStatus) posterStatus.textContent = '';
				if (previewUrl) {
					URL.revokeObjectURL(previewUrl);
					previewUrl = '';
				}
				preview.replaceChildren();
				preview.hidden = true;
				if (!file) return;
				if (maxBytes > 0 && file.size > maxBytes) {
					preview.textContent = 'File is too large. Maximum upload size is ' + (fileInput.dataset.maxSize || 'the site upload limit') + '.';
					preview.hidden = false;
					fileInput.value = '';
					return;
				}

				previewUrl = URL.createObjectURL(file);
				const heading = document.createElement('p');
				heading.textContent = 'Selected: ' + file.name;
				preview.appendChild(heading);
				if (file.type === 'application/pdf') {
					const frame = document.createElement('iframe');
					frame.src = previewUrl;
					frame.title = 'Selected PDF preview';
					preview.appendChild(frame);
				} else if (file.type.startsWith('image/')) {
					const image = document.createElement('img');
					image.src = previewUrl;
					image.alt = file.name;
					preview.appendChild(image);
				} else if (file.type.startsWith('video/')) {
					const video = document.createElement('video');
					video.controls = true;
					video.preload = 'metadata';
					video.src = previewUrl;
					video.addEventListener('loadeddata', function () {
						if (capturePosterButton) capturePosterButton.disabled = false;
					}, { once: true });
					preview.appendChild(video);
				} else {
					const note = document.createElement('p');
					note.textContent = 'This document will be available to students as a download.';
					preview.appendChild(note);
				}
				preview.hidden = false;
			});
			window.addEventListener('beforeunload', function () {
				if (previewUrl) URL.revokeObjectURL(previewUrl);
			});
		}

		if (posterInput && posterStatus) {
			posterInput.addEventListener('change', function () {
				const poster = posterInput.files && posterInput.files[0];
				if (poster && poster.size > Number(fileInput.dataset.maxBytes || 0)) {
					posterInput.value = '';
					posterStatus.textContent = 'Thumbnail image is too large. Choose a smaller image.';
					return;
				}
				posterStatus.textContent = poster ? 'Thumbnail image selected.' : '';
			});
		}

		if (capturePosterButton && posterInput && posterStatus) {
			capturePosterButton.addEventListener('click', function () {
				const video = preview && preview.querySelector('video');
				if (!video || video.readyState < 2 || !video.videoWidth || !video.videoHeight) {
					posterStatus.textContent = 'Wait for the video preview to load, then choose a frame.';
					return;
				}
				try {
					const canvas = document.createElement('canvas');
					const scale = Math.min(1, 1600 / video.videoWidth);
					canvas.width = Math.round(video.videoWidth * scale);
					canvas.height = Math.round(video.videoHeight * scale);
					const context = canvas.getContext('2d');
					if (!context) throw new Error('Canvas is unavailable.');
					context.drawImage(video, 0, 0, canvas.width, canvas.height);
					canvas.toBlob(function (blob) {
						if (!blob) {
							posterStatus.textContent = 'The selected frame could not be captured.';
							return;
						}
						if (!preview.contains(video)) {
							posterStatus.textContent = 'The selected video changed. Capture a frame from the current preview.';
							return;
						}
						try {
							const transfer = new DataTransfer();
							transfer.items.add(new File([blob], 'video-thumbnail.jpg', { type: 'image/jpeg' }));
							posterInput.files = transfer.files;
							posterStatus.textContent = 'Video frame selected as thumbnail.';
						} catch (error) {
							posterStatus.textContent = 'This browser could not attach the captured frame. Upload a thumbnail image instead.';
						}
					}, 'image/jpeg', 0.9);
				} catch (error) {
					posterStatus.textContent = 'The selected video frame could not be captured. Upload a thumbnail image instead.';
				}
			});
		}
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
			setValue('teacher_id', data.classTeacherId || '0');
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

	const pushConfig = window.advitStaffPush;
	const pushControls = document.querySelector('[data-advit-staff-push]');
	if (pushConfig && pushControls) {
		const enableButton = pushControls.querySelector('[data-advit-staff-push-enable]');
		const disableButton = pushControls.querySelector('[data-advit-staff-push-disable]');
		const status = pushControls.querySelector('[data-advit-staff-push-status]');
		const strings = pushConfig.strings || {};
		const expectedWorkerUrl = new URL(pushConfig.serviceWorkerUrl, window.location.href).href;
		const notificationSound = window.AdvItNotificationSound;

		const setStatus = function (message, isError) {
			if (!status) return;
			status.textContent = message;
			status.classList.toggle('is-error', Boolean(isError));
			status.classList.toggle('is-success', Boolean(message) && !isError);
		};

		const setSubscriptionState = function (enabled) {
			if (enableButton) enableButton.hidden = enabled;
			if (disableButton) disableButton.hidden = !enabled;
		};

		const registrationMatches = function (registration) {
			const worker = registration.active || registration.waiting || registration.installing;
			return worker && new URL(worker.scriptURL, window.location.href).href === expectedWorkerUrl;
		};

		const findWorkerRegistration = async function () {
			const registrations = await navigator.serviceWorker.getRegistrations();
			return registrations.find(registrationMatches) || null;
		};

		const sendPushAction = async function (action, data) {
			const body = new URLSearchParams(Object.assign({
				action: action,
				nonce: pushConfig.nonce
			}, data || {}));
			const response = await fetch(pushConfig.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
				body: body.toString()
			});
			let result;
			try {
				result = await response.json();
			} catch (error) {
				throw new Error(strings.failed || 'Browser notification setup failed.');
			}
			if (!response.ok || !result || result.success !== true) {
				const message = result && result.data && result.data.message;
				throw new Error(message || strings.failed || 'Browser notification setup failed.');
			}
			return result.data || {};
		};

		const decodeApplicationServerKey = function (key) {
			const padding = '='.repeat((4 - key.length % 4) % 4);
			const base64 = (key + padding).replace(/-/g, '+').replace(/_/g, '/');
			const raw = window.atob(base64);
			const bytes = new Uint8Array(raw.length);
			for (let index = 0; index < raw.length; index += 1) {
				bytes[index] = raw.charCodeAt(index);
			}
			return bytes;
		};

		const playNotificationSound = function () {
			if (notificationSound && window.advitReceptionLive) {
				notificationSound.play(window.advitReceptionLive.notificationSound || {});
			}
		};

		if (!pushConfig.ready) {
			setStatus(strings.unavailable || 'Browser notifications are not available on this site.', true);
		} else if (!window.isSecureContext || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
			setStatus(strings.unavailable || 'This browser cannot enable push notifications.', true);
		} else {
			findWorkerRegistration().then(function (registration) {
				if (!registration) return;
				return registration.pushManager.getSubscription().then(function (subscription) {
					if (subscription) {
						setSubscriptionState(true);
						setStatus(strings.enabled || 'Browser notifications are enabled on this device.');
					}
				});
			}).catch(function () {
				setStatus(strings.failed || 'Could not check this device’s notification settings.', true);
			});

			navigator.serviceWorker.addEventListener('message', function (event) {
				if (event.data && event.data.type === 'advit-staff-push') {
					playNotificationSound();
				}
			});

			if (enableButton) {
				enableButton.addEventListener('click', async function () {
					setStatus('');
					if (notificationSound) notificationSound.unlock();
					try {
						if (Notification.permission === 'denied') {
							throw new Error(strings.denied || 'Notifications are blocked for this website.');
						}
						const permission = Notification.permission === 'granted'
							? 'granted'
							: await Notification.requestPermission();
						if (permission !== 'granted') {
							throw new Error(strings.permission || 'Allow browser notifications to enable alerts.');
						}
						const registration = await navigator.serviceWorker.register(pushConfig.serviceWorkerUrl);
						let subscription = await registration.pushManager.getSubscription();
						if (!subscription) {
							subscription = await registration.pushManager.subscribe({
								userVisibleOnly: true,
								applicationServerKey: decodeApplicationServerKey(pushConfig.publicKey)
							});
						}
						await sendPushAction('advit_staff_push_subscribe', {
							subscription: JSON.stringify(subscription)
						});
						setSubscriptionState(true);
						setStatus(strings.enabled || 'Browser notifications are enabled on this device.');
					} catch (error) {
						setStatus(error && error.message ? error.message : (strings.failed || 'Browser notification setup failed.'), true);
					}
				});
			}

			if (disableButton) {
				disableButton.addEventListener('click', async function () {
					setStatus('');
					try {
						const registration = await findWorkerRegistration();
						const subscription = registration ? await registration.pushManager.getSubscription() : null;
						if (subscription) {
							await sendPushAction('advit_staff_push_unsubscribe', { endpoint: subscription.endpoint });
							await subscription.unsubscribe();
						}
						setSubscriptionState(false);
						setStatus(strings.disabled || 'Browser notifications are disabled on this device.');
					} catch (error) {
						setStatus(error && error.message ? error.message : (strings.failed || 'Could not disable browser notifications.'), true);
					}
				});
			}
		}
	}
})();
