(function () {
	'use strict';

	let isDirty = false;
	const trackedForm = document.querySelector('form[data-track-dirty="1"]');

	document.addEventListener('click', function (e) {
		const toggle = e.target.closest('[data-advit-password-toggle]');
		if (!toggle) {
			return;
		}

		const input = document.getElementById(toggle.getAttribute('aria-controls'));
		if (!input) {
			return;
		}

		const isShowing = input.type === 'password';
		input.type = isShowing ? 'text' : 'password';
		toggle.setAttribute('aria-pressed', isShowing ? 'true' : 'false');
		toggle.textContent = isShowing ? toggle.dataset.hideLabel : toggle.dataset.showLabel;
	});

	if (trackedForm) {
		trackedForm.addEventListener('input', function () {
			isDirty = true;
		});
		trackedForm.addEventListener('change', function () {
			isDirty = true;
		});
		trackedForm.addEventListener('submit', function () {
			isDirty = false;
		});
		window.addEventListener('beforeunload', function (e) {
			if (isDirty) {
				e.preventDefault();
				e.returnValue = (window.advitEmsAdmin && window.advitEmsAdmin.unsavedPrompt) || 'Unsaved changes';
			}
		});
	}

	document.querySelectorAll('.advit-toggle-home-section').forEach(function (button) {
		const contentId = button.getAttribute('aria-controls');
		const content = contentId ? document.getElementById(contentId) : null;
		if (!content) {
			return;
		}
		const card = button.closest('.advit-sortable-card');
		content.hidden = true;
		button.setAttribute('aria-expanded', 'false');
		button.setAttribute('aria-label', button.dataset.openLabel);
		button.setAttribute('title', button.dataset.openLabel);
		if (card) card.classList.remove('is-expanded');
		const icon = button.querySelector('[aria-hidden="true"]');
		if (icon) icon.textContent = '+';
	});

	// Repeater add/remove.
	document.addEventListener('click', function (e) {
		const addBtn = e.target.closest('.advit-add-row');
		if (addBtn) {
			const target = document.querySelector(addBtn.getAttribute('data-target'));
			const tpl = document.querySelector(addBtn.getAttribute('data-template'));
			if (target && tpl) {
				const maxRows = Number.parseInt(addBtn.getAttribute('data-max-rows') || '0', 10);
				if (maxRows > 0 && target.querySelectorAll('.advit-repeater-row').length >= maxRows) {
					addBtn.disabled = true;
					return;
				}
				const idx = Date.now() + Math.floor(Math.random() * 100);
				const html = tpl.innerHTML.replace(/__INDEX__/g, String(idx));
				const empty = target.querySelector('.advit-empty-state');
				if (empty) {
					empty.remove();
				}
				target.insertAdjacentHTML('beforeend', html);
				if (maxRows > 0 && target.querySelectorAll('.advit-repeater-row').length >= maxRows) {
					addBtn.disabled = true;
				}
				isDirty = true;
			}
			return;
		}

		const removeBtn = e.target.closest('.advit-remove-row');
		if (removeBtn) {
			const row = removeBtn.closest('.advit-repeater-row');
			if (row) {
				const target = row.parentElement;
				row.remove();
				if (target && target.id) {
					const addButton = document.querySelector('.advit-add-row[data-target="#' + target.id + '"][data-max-rows]');
					if (addButton) addButton.disabled = false;
				}
				isDirty = true;
			}
			return;
		}

		const sectionToggle = e.target.closest('.advit-toggle-home-section');
		if (sectionToggle) {
			const contentId = sectionToggle.getAttribute('aria-controls');
			const content = contentId ? document.getElementById(contentId) : null;
			if (content) {
				const expanded = sectionToggle.getAttribute('aria-expanded') === 'true';
				const nextExpanded = !expanded;
				const label = (nextExpanded ? sectionToggle.dataset.closeLabel : sectionToggle.dataset.openLabel) || '';
				content.hidden = !nextExpanded;
				sectionToggle.setAttribute('aria-expanded', nextExpanded ? 'true' : 'false');
				sectionToggle.setAttribute('aria-label', label);
				sectionToggle.setAttribute('title', label);
				const card = sectionToggle.closest('.advit-sortable-card');
				if (card) card.classList.toggle('is-expanded', nextExpanded);
				const icon = sectionToggle.querySelector('[aria-hidden="true"]');
				if (icon) icon.textContent = nextExpanded ? '−' : '+';
			}
			return;
		}

		// Home section order move up/down.
		const upBtn = e.target.closest('.advit-move-up');
		const downBtn = e.target.closest('.advit-move-down');
		if (upBtn || downBtn) {
			const card = e.target.closest('.advit-sortable-card');
			const list = document.getElementById('advit-home-sections-list');
			if (card && list) {
				if (upBtn && card.previousElementSibling) {
					list.insertBefore(card, card.previousElementSibling);
				} else if (downBtn && card.nextElementSibling) {
					list.insertBefore(card.nextElementSibling, card);
				}
				const cards = list.querySelectorAll('.advit-sortable-card');
				cards.forEach(function (c, i) {
					const input = c.querySelector('.advit-order-input');
					if (input) {
						input.value = String(i + 1);
					}
				});
				isDirty = true;
			}
		}
	});

	// Country preset destination insertion.
	const addPresetBtn = document.getElementById('advit-add-dest-preset');
	if (addPresetBtn) {
		addPresetBtn.addEventListener('click', function () {
			const select = document.getElementById('advit-dest-preset-select');
			const target = document.getElementById('advit-destinations-repeater');
			const tpl = document.getElementById('advit-tpl-destination');
			if (!select || !select.value || !target || !tpl) {
				return;
			}
			try {
				const preset = JSON.parse(select.value);
				const idx = Date.now() + Math.floor(Math.random() * 100);
				const wrapper = document.createElement('div');
				wrapper.innerHTML = tpl.innerHTML.replace(/__INDEX__/g, String(idx));
				const row = wrapper.firstElementChild;
				if (row) {
					const countryInput = row.querySelector('.advit-dest-country');
					const captionInput = row.querySelector('.advit-dest-caption');
					const latInput = row.querySelector('.advit-dest-lat');
					const lngInput = row.querySelector('.advit-dest-lng');
					if (countryInput) countryInput.value = preset.country || '';
					if (captionInput) captionInput.value = preset.caption || '';
					if (latInput) latInput.value = String(preset.lat || 0);
					if (lngInput) lngInput.value = String(preset.lng || 0);
					target.appendChild(row);
					isDirty = true;
				}
			} catch (err) {
				// Ignore invalid JSON preset.
			}
		});
	}

	// WordPress Media uploader restricted to raster images.
	function updatePosterPicker(inputName, attachment) {
		const imageIdInput = Array.from(document.querySelectorAll('.advit-media-picker .advit-media-id'))
			.find(function (input) { return input.name === inputName; });
		const picker = imageIdInput ? imageIdInput.closest('.advit-media-picker') : null;
		if (!imageIdInput || !picker) {
			return false;
		}

		imageIdInput.value = String(attachment.id || 0);
		const preview = picker.querySelector('.advit-media-preview');
		if (preview) {
			preview.innerHTML = '';
			const img = document.createElement('img');
			img.src = (attachment.sizes && attachment.sizes.thumbnail && attachment.sizes.thumbnail.url) || attachment.url || '';
			img.alt = '';
			img.style.maxHeight = '60px';
			img.style.borderRadius = '4px';
			preview.appendChild(img);
		}
		return true;
	}

	async function captureVideoPoster(button) {
		const picker = button.closest('.advit-video-picker');
		const video = picker ? picker.querySelector('.advit-video-preview video') : null;
		const status = picker ? picker.querySelector('.advit-video-capture-status') : null;
		const config = window.advitEmsAdmin || {};
		const errorMessage = config.captureFrameError || 'Could not create or upload the thumbnail.';
		const setStatus = function (message) {
			if (status) status.textContent = message;
		};

		if (!video || video.readyState < 2 || !video.videoWidth || !video.videoHeight) {
			setStatus(errorMessage);
			return;
		}

		const canvas = document.createElement('canvas');
		const scale = Math.min(1, 1600 / video.videoWidth);
		canvas.width = Math.round(video.videoWidth * scale);
		canvas.height = Math.round(video.videoHeight * scale);
		const context = canvas.getContext('2d');
		if (!context) {
			setStatus(errorMessage);
			return;
		}

		let blob;
		try {
			context.drawImage(video, 0, 0, canvas.width, canvas.height);
			blob = await new Promise(function (resolve) {
				canvas.toBlob(resolve, 'image/jpeg', 0.9);
			});
		} catch (error) {
			setStatus(errorMessage);
			return;
		}
		if (!blob) {
			setStatus(errorMessage);
			return;
		}

		const posterInputName = picker.getAttribute('data-poster-input-name') || '';
		const formData = new FormData();
		formData.append('action', 'upload-attachment');
		formData.append('_wpnonce', config.mediaUploadNonce || '');
		formData.append('async-upload', blob, 'video-thumbnail.jpg');
		button.disabled = true;
		setStatus(config.captureFrameSaving || 'Saving thumbnail…');

		try {
			const response = await fetch(config.mediaUploadUrl || '', {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			});
			const result = await response.json();
			if (!response.ok || !result.success || !result.data || !result.data.id || !updatePosterPicker(posterInputName, result.data)) {
				throw new Error(errorMessage);
			}
			setStatus(config.captureFrameSaved || 'Thumbnail saved. Save website settings to apply it.');
			isDirty = true;
		} catch (error) {
			setStatus(errorMessage);
		} finally {
			button.disabled = false;
		}
	}

	document.addEventListener('click', function (e) {
		const videoSelectBtn = e.target.closest('.advit-video-select');
		if (videoSelectBtn && window.wp && window.wp.media) {
			const picker = videoSelectBtn.closest('.advit-video-picker');
			const idInput = picker.querySelector('.advit-video-id');
			const preview = picker.querySelector('.advit-video-preview');

			const frame = window.wp.media({
				title: 'Select Video',
				button: { text: 'Use Video' },
				library: { type: 'video' },
				multiple: false
			});

			frame.on('select', function () {
				const attachment = frame.state().get('selection').first().toJSON();
				if (!attachment || !/^video\//.test(attachment.mime || '')) {
					return;
				}
				idInput.value = String(attachment.id || 0);
				preview.innerHTML = '';
				const video = document.createElement('video');
				video.src = attachment.url || '';
				video.controls = true;
				video.muted = true;
				video.preload = 'metadata';
				video.style.display = 'block';
				video.style.maxWidth = '420px';
				video.style.maxHeight = '236px';
				preview.appendChild(video);
				const captureBtn = picker.querySelector('.advit-video-capture-poster');
				if (captureBtn) captureBtn.disabled = false;
				const status = picker.querySelector('.advit-video-capture-status');
				if (status) status.textContent = '';
				const uploadStatus = picker.querySelector('.advit-video-upload-status');
				if (uploadStatus) {
					uploadStatus.textContent = 'Video uploaded and selected.';
					uploadStatus.classList.add('is-uploaded');
				}
				isDirty = true;
			});

			frame.open();
			return;
		}

		const videoClearBtn = e.target.closest('.advit-video-clear');
		if (videoClearBtn) {
			const picker = videoClearBtn.closest('.advit-video-picker');
			picker.querySelector('.advit-video-id').value = '0';
			picker.querySelector('.advit-video-preview').innerHTML = '<span class="advit-media-placeholder">No video selected</span>';
			const uploadStatus = picker.querySelector('.advit-video-upload-status');
			if (uploadStatus) {
				uploadStatus.textContent = 'No video selected';
				uploadStatus.classList.remove('is-uploaded');
			}
			const captureBtn = picker.querySelector('.advit-video-capture-poster');
			if (captureBtn) captureBtn.disabled = true;
			isDirty = true;
			return;
		}

		const capturePosterBtn = e.target.closest('.advit-video-capture-poster');
		if (capturePosterBtn) {
			captureVideoPoster(capturePosterBtn);
			return;
		}

		const selectBtn = e.target.closest('.advit-media-select');
		if (selectBtn && window.wp && window.wp.media) {
			const picker = selectBtn.closest('.advit-media-picker');
			const idInput = picker.querySelector('.advit-media-id');
			const preview = picker.querySelector('.advit-media-preview');
			const wrapper = picker.closest('.advit-payment-qr-upload') || picker;
			const urlInput = wrapper.querySelector('.advit-media-url');
			const uploadStatus = wrapper.querySelector('[data-advit-media-status]');

			const frame = window.wp.media({
				title: (window.advitEmsAdmin && window.advitEmsAdmin.mediaTitle) || 'Select Image',
				button: { text: (window.advitEmsAdmin && window.advitEmsAdmin.mediaButton) || 'Use Image' },
				library: { type: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'] },
				multiple: false
			});

			frame.on('select', function () {
				const attachment = frame.state().get('selection').first().toJSON();
				if (attachment && attachment.mime && attachment.mime.indexOf('svg') !== -1) {
					return;
				}
				idInput.value = String(attachment.id || 0);
				if (urlInput) urlInput.value = attachment.url || '';
				const imgUrl = (attachment.sizes && attachment.sizes.medium && attachment.sizes.medium.url)
					|| (attachment.sizes && attachment.sizes.thumbnail && attachment.sizes.thumbnail.url)
					|| attachment.url;
				preview.innerHTML = '';
				const img = document.createElement('img');
				img.src = imgUrl;
				img.alt = '';
				if (!picker.closest('.advit-payment-qr-upload')) {
					img.style.maxHeight = '60px';
					img.style.borderRadius = '4px';
				}
				preview.appendChild(img);
				const clearButton = picker.querySelector('.advit-media-clear');
				if (clearButton) {
					clearButton.disabled = false;
				}
				if (uploadStatus) {
					uploadStatus.textContent = 'QR image selected. Save settings to keep it.';
					uploadStatus.classList.add('is-uploaded');
				}
				isDirty = true;
			});

			frame.open();
			return;
		}

		const clearBtn = e.target.closest('.advit-media-clear');
		if (clearBtn) {
			const picker = clearBtn.closest('.advit-media-picker');
			const wrapper = picker.closest('.advit-payment-qr-upload') || picker;
			picker.querySelector('.advit-media-id').value = '0';
			const urlInput = wrapper.querySelector('.advit-media-url');
			const uploadStatus = wrapper.querySelector('[data-advit-media-status]');
			if (urlInput) urlInput.value = '';
			picker.querySelector('.advit-media-preview').innerHTML = '<span class="advit-media-placeholder">No QR image selected</span>';
			clearBtn.disabled = true;
			if (uploadStatus) {
				uploadStatus.textContent = 'Image removed. Save settings to apply.';
				uploadStatus.classList.remove('is-uploaded');
			}
			isDirty = true;
		}
	});

	document.addEventListener('input', function (e) {
		const urlInput = e.target.closest('.advit-payment-qr-upload .advit-media-url');
		if (!urlInput) {
			return;
		}
		const wrapper = urlInput.closest('.advit-payment-qr-upload');
		const picker = wrapper ? wrapper.querySelector('.advit-media-picker') : null;
		const preview = picker ? picker.querySelector('.advit-media-preview') : null;
		const idInput = picker ? picker.querySelector('.advit-media-id') : null;
		const clearButton = picker ? picker.querySelector('.advit-media-clear') : null;
		const uploadStatus = wrapper ? wrapper.querySelector('[data-advit-media-status]') : null;
		const value = urlInput.value.trim();

		if (idInput) idInput.value = '0';
		if (preview) {
			preview.innerHTML = '';
			if (/^https?:\/\/\S+$/i.test(value)) {
				const img = document.createElement('img');
				img.src = value;
				img.alt = 'Payment QR code preview';
				preview.appendChild(img);
				if (clearButton) clearButton.disabled = false;
				if (uploadStatus) {
					uploadStatus.textContent = 'QR URL entered. Save settings to keep it.';
					uploadStatus.classList.add('is-uploaded');
				}
			} else {
				const placeholder = document.createElement('span');
				placeholder.className = 'advit-media-placeholder';
				placeholder.textContent = 'No QR image selected';
				preview.appendChild(placeholder);
				if (clearButton) clearButton.disabled = '' === value;
				if (uploadStatus) {
					uploadStatus.textContent = 'No QR image uploaded';
					uploadStatus.classList.remove('is-uploaded');
				}
			}
		}
		isDirty = true;
	});

	document.addEventListener('change', function (e) {
		const mediaType = e.target.closest('[data-custom-card-media-type]');
		if (!mediaType) {
			return;
		}
		const row = mediaType.closest('.advit-repeater-row');
		const videoFields = row ? row.querySelector('[data-custom-card-video-fields]') : null;
		if (videoFields) videoFields.hidden = mediaType.value !== 'video';
	});

	// EMS Overview Dark Mode toggle.
	const themeToggle = document.getElementById('advit-theme-toggle');
	const dashWrap = document.getElementById('advit-ems-dashboard');
	if (themeToggle && dashWrap) {
		try {
			if (localStorage.getItem('advit_ems_dark') === '1') {
				dashWrap.classList.add('advit-dark');
			}
		} catch (err) {}
		themeToggle.addEventListener('click', function () {
			const active = dashWrap.classList.toggle('advit-dark');
			try {
				localStorage.setItem('advit_ems_dark', active ? '1' : '0');
			} catch (err) {}
		});
	}
})();
