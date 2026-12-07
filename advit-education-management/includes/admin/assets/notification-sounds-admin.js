(function () {
	'use strict';

	const adminStrings = window.advitNotificationSoundAdmin || {};
	const audioId = document.getElementById('advit-notification-sound-audio-id');
	const pickerButton = document.querySelector('[data-advit-sound-picker]');
	const removeButton = document.querySelector('[data-advit-sound-remove]');
	const fileName = document.querySelector('[data-advit-sound-file-name]');
	const audioPreview = document.querySelector('[data-advit-sound-preview-audio]');
	const presetSelect = document.getElementById('advit-notification-sound-preset');
	const status = document.querySelector('[data-advit-sound-status]');
	const noSoundLabel = adminStrings.noneSelected || 'No custom sound selected';

	if (!audioId || !pickerButton) return;

	const report = function (message, isError) {
		if (!status) return;
		status.textContent = message;
		status.setAttribute('role', isError ? 'alert' : 'status');
	};

	pickerButton.addEventListener('click', function () {
		if (!window.wp || !window.wp.media) {
			report('The WordPress media picker is unavailable. Reload the page and try again.', true);
			return;
		}

		const frame = window.wp.media({
			title: adminStrings.mediaTitle || 'Choose a notification sound',
			button: { text: adminStrings.mediaButton || 'Use this sound' },
			library: { type: 'audio' },
			multiple: false
		});

		frame.on('select', function () {
			const attachment = frame.state().get('selection').first().toJSON();
			if (!attachment || !/^audio\//.test(attachment.mime || '') || !attachment.url) {
				report(adminStrings.invalidAudio || 'Please choose an audio file.', true);
				return;
			}
			audioId.value = String(attachment.id || 0);
			audioId.dataset.audioUrl = attachment.url;
			if (fileName) fileName.textContent = attachment.filename || attachment.title || noSoundLabel;
			if (audioPreview) {
				audioPreview.src = attachment.url;
				audioPreview.hidden = false;
				audioPreview.load();
			}
			if (removeButton) removeButton.hidden = false;
			report('Custom sound selected. Save settings to use it for notifications.', false);
		});

		frame.open();
	});

	if (removeButton) {
		removeButton.addEventListener('click', function () {
			audioId.value = '0';
			audioId.dataset.audioUrl = '';
			if (fileName) fileName.textContent = noSoundLabel;
			if (audioPreview) {
				audioPreview.pause();
				audioPreview.removeAttribute('src');
				audioPreview.load();
				audioPreview.hidden = true;
			}
			removeButton.hidden = true;
			report('The built-in sound will be used after you save settings.', false);
		});
	}

	const previewButton = document.querySelector('[data-advit-sound-preview]');
	if (previewButton) {
		previewButton.addEventListener('click', function () {
			if (!window.AdvItNotificationSound) {
				report('The sound player is unavailable. Reload the page and try again.', true);
				return;
			}
			const played = window.AdvItNotificationSound.play({
				enabled: true,
				preset: presetSelect ? presetSelect.value : 'chime',
				customUrl: audioId.dataset.audioUrl || ''
			});
			report(played ? 'Preview played. If you did not hear it, check your device volume.' : 'This browser could not play the preview.', !played);
		});
	}
})();
