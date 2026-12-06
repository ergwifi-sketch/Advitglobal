(function () {
	'use strict';

	document.querySelectorAll('[data-advit-print]').forEach(function (button) {
		button.addEventListener('click', function () {
			window.print();
		});
	});

	document.querySelectorAll('[data-advit-toast]').forEach(function (toast) {
		window.setTimeout(function () {
			toast.classList.add('is-dismissed');
		}, 5500);
	});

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

	document.querySelectorAll('.advit-portal-dashboard .advit-dashboard-main').forEach(function (dashboard) {
		const savedState = readDashboardScrollState();
		if (savedState) {
			clearDashboardScrollState();
			try {
				const state = JSON.parse(savedState);
				if (
					state.path === window.location.pathname
					&& Date.now() - state.savedAt < 30000
					&& !window.location.hash
				) {
					window.requestAnimationFrame(function () {
						const target = state.targetId ? document.getElementById(state.targetId) : null;
						let top = Number.isFinite(state.scrollY) ? Math.max(0, state.scrollY) : 0;
						if (target && dashboard.contains(target)) {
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
			const state = {
				path: window.location.pathname,
				scrollY: window.scrollY,
				targetId: target && dashboard.contains(target) ? target.id : '',
				targetOffset: target && dashboard.contains(target) ? target.getBoundingClientRect().top : 0,
				savedAt: Date.now()
			};
			saveDashboardScrollState(state);
		});
	});

	document.querySelectorAll('[data-advit-message-history]').forEach(function (history) {
		history.scrollTop = history.scrollHeight;
	});

	document.querySelectorAll('.advit-portal-dashboard .advit-dashboard-main').forEach(function (dashboard) {
		if (dashboard.closest('.advit-dashboard-section-disclosures')) {
			const cards = dashboard.querySelectorAll(':scope > .advit-portal-card, :scope > [id^="advit-dashboard-"] > .advit-portal-card');
			let disclosureIndex = 0;

			cards.forEach(function (card) {
				const header = Array.from(card.children).find(function (child) {
					return child.matches('.advit-management-heading, h2');
				});
				if (!header || card.classList.contains('advit-dashboard-section-ready')) return;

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
				header.appendChild(toggle);

				Array.from(card.childNodes).forEach(function (child) {
					if (child !== header) body.appendChild(child);
				});
				card.appendChild(body);
				card.classList.add('advit-dashboard-section-ready');
				const setOpen = function (isOpen) {
					body.hidden = !isOpen;
					toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
					toggle.setAttribute('aria-label', (isOpen ? 'Collapse ' : 'Expand ') + (header.textContent || '').replace(/[+−-]\s*$/, '').trim());
					toggle.firstElementChild.textContent = isOpen ? '−' : '+';
				};
				toggle.addEventListener('click', function () {
					setOpen('true' !== toggle.getAttribute('aria-expanded'));
				});
			});
		}

		const openHashTarget = function (target, shouldScroll) {
			if (!target) return;
			expandDashboardTarget(target, dashboard);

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
			if (!window.location.hash) return;
			let target;
			try {
				target = document.getElementById(decodeURIComponent(window.location.hash.slice(1)));
			} catch (error) {
				return;
			}
			if (target && dashboard.contains(target)) openHashTarget(target, shouldScroll);
		};

		dashboard.addEventListener('click', function (event) {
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
			document.querySelectorAll('.advit-dashboard-nav .is-active').forEach(function (item) {
				item.classList.remove('is-active');
			});
			if (isOpen) {
				passwordToggle.classList.add('is-active');
			} else {
				const overviewLink = document.querySelector('.advit-dashboard-nav a[href="#advit-dashboard-overview"]');
				if (overviewLink) overviewLink.classList.add('is-active');
			}
		};

		setPasswordPanelOpen(!passwordPanel.hidden);
		passwordToggle.addEventListener('click', function () {
			setPasswordPanelOpen(passwordPanel.hidden);
		});

		document.querySelectorAll('.advit-dashboard-nav a').forEach(function (link) {
			link.addEventListener('click', function () {
				setPasswordPanelOpen(false);
				document.querySelectorAll('.advit-dashboard-nav .is-active').forEach(function (item) {
					item.classList.remove('is-active');
				});
				link.classList.add('is-active');
			});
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

	document.querySelectorAll('[data-advit-dashboard-profile-toggle]').forEach(function (toggle) {
		const panelId = toggle.getAttribute('aria-controls');
		const panel = panelId && document.getElementById(panelId);
		const icon = toggle.querySelector('[data-advit-dashboard-profile-icon]');
		if (!panel) return;

		const setProfilePanelOpen = function (isOpen) {
			panel.hidden = !isOpen;
			toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			if (icon) icon.textContent = isOpen ? '−' : '+';
		};

		toggle.addEventListener('click', function () {
			setProfilePanelOpen(panel.hidden);
		});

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
			if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
				if (status) status.textContent = 'Choose a JPG, PNG, or WebP image.';
				input.value = '';
				return;
			}
			if (file.size > maxBytes) {
				if (status) status.textContent = 'Image is too large. Maximum allowed size is ' + maxSize + '.';
				input.value = '';
				return;
			}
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

	document.querySelectorAll('[data-material-upload-form]').forEach(function (form) {
		const resourceType = form.querySelector('[data-material-resource-type]');
		const fileFields = form.querySelector('[data-material-file-fields]');
		const linkFields = form.querySelector('[data-material-link-fields]');
		const fileInput = form.querySelector('[data-material-file]');
		const resourceUrl = form.querySelector('[data-material-url]');
		const preview = form.querySelector('[data-material-preview]');
		let previewUrl = '';

		const updateResourceType = function () {
			const isLink = resourceType && resourceType.value === 'link';
			if (fileFields) fileFields.hidden = isLink;
			if (linkFields) linkFields.hidden = !isLink;
			if (fileInput) fileInput.required = !isLink;
			if (resourceUrl) resourceUrl.required = Boolean(isLink);
		};

		if (resourceType) {
			resourceType.addEventListener('change', updateResourceType);
			updateResourceType();
		}

		if (fileInput && preview) {
			fileInput.addEventListener('change', function () {
				const file = fileInput.files && fileInput.files[0];
				const maxBytes = Number(fileInput.dataset.maxBytes || 0);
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
		let audioContext = null;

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

		const prepareAudio = function () {
			const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;
			if (!AudioContextConstructor) return Promise.resolve(false);
			try {
				audioContext = audioContext || new AudioContextConstructor();
				return audioContext.resume().then(function () {
					return true;
				}).catch(function () {
					return false;
				});
			} catch (error) {
				return Promise.resolve(false);
			}
		};

		const playNotificationSound = function () {
			if (!audioContext || audioContext.state !== 'running' || document.visibilityState !== 'visible') return;
			const oscillator = audioContext.createOscillator();
			const gain = audioContext.createGain();
			const startAt = audioContext.currentTime;
			oscillator.type = 'sine';
			oscillator.frequency.setValueAtTime(660, startAt);
			oscillator.frequency.setValueAtTime(880, startAt + 0.1);
			gain.gain.setValueAtTime(0.0001, startAt);
			gain.gain.exponentialRampToValueAtTime(0.12, startAt + 0.015);
			gain.gain.exponentialRampToValueAtTime(0.0001, startAt + 0.22);
			oscillator.connect(gain);
			gain.connect(audioContext.destination);
			oscillator.start(startAt);
			oscillator.stop(startAt + 0.23);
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
					await prepareAudio();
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
