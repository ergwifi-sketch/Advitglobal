(function () {
	'use strict';

	const presets = {
		chime: [
			{ frequency: 659, start: 0, duration: 0.19, type: 'sine' },
			{ frequency: 784, start: 0.17, duration: 0.19, type: 'sine' },
			{ frequency: 988, start: 0.34, duration: 0.42, type: 'sine' }
		],
		bell: [
			{ frequency: 784, start: 0, duration: 0.56, type: 'sine' },
			{ frequency: 1174, start: 0.02, duration: 0.39, type: 'sine' }
		],
		pop: [
			{ frequency: 587, start: 0, duration: 0.13, type: 'triangle' },
			{ frequency: 880, start: 0.09, duration: 0.17, type: 'triangle' }
		],
		digital: [
			{ frequency: 880, start: 0, duration: 0.11, type: 'square' },
			{ frequency: 660, start: 0.16, duration: 0.11, type: 'square' }
		]
	};

	let audioContext = null;
	let audioUnlocked = false;
	let pendingSound = null;
	let activeAudio = null;

	const getAudioContext = function () {
		const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;
		if (!AudioContextConstructor) return null;
		try {
			audioContext = audioContext || new AudioContextConstructor();
			return audioContext;
		} catch (error) {
			console.warn('ADVIT notification sound is unavailable in this browser.', error);
			return null;
		}
	};

	const playPreset = function (presetName) {
		const context = getAudioContext();
		const tones = presets[presetName] || presets.chime;
		if (!context) return false;

		tones.forEach(function (tone) {
			const oscillator = context.createOscillator();
			const gain = context.createGain();
			const startAt = context.currentTime + tone.start;
			const endAt = startAt + tone.duration;
			oscillator.type = tone.type;
			oscillator.frequency.setValueAtTime(tone.frequency, startAt);
			gain.gain.setValueAtTime(0.0001, startAt);
			gain.gain.exponentialRampToValueAtTime(0.14, startAt + 0.018);
			gain.gain.exponentialRampToValueAtTime(0.0001, endAt);
			oscillator.connect(gain);
			gain.connect(context.destination);
			oscillator.start(startAt);
			oscillator.stop(endAt + 0.02);
		});
		return true;
	};

	const playCustom = function (config) {
		try {
			if (activeAudio) {
				activeAudio.pause();
				activeAudio.currentTime = 0;
			}
			activeAudio = new Audio(config.customUrl);
			activeAudio.volume = 0.7;
			const playback = activeAudio.play();
			if (playback && typeof playback.catch === 'function') {
				playback.catch(function (error) {
					console.warn('ADVIT custom notification sound could not be played.', error);
				});
			}
			return true;
		} catch (error) {
			console.warn('ADVIT custom notification sound could not be loaded.', error);
			return false;
		}
	};

	const playNow = function (config) {
		return config.customUrl ? playCustom(config) : playPreset(config.preset);
	};

	const play = function (config) {
		if (!config || !config.enabled) return false;
		const sound = {
			preset: presets[config.preset] ? config.preset : 'chime',
			customUrl: typeof config.customUrl === 'string' ? config.customUrl : ''
		};
		if (!audioUnlocked) {
			pendingSound = sound;
			return true;
		}
		return playNow(sound);
	};

	const unlock = function () {
		if (audioUnlocked) return;
		audioUnlocked = true;
		document.removeEventListener('pointerdown', unlock, true);
		document.removeEventListener('keydown', unlock, true);
		const sound = pendingSound;
		pendingSound = null;
		if (sound && sound.customUrl) {
			playCustom(sound);
			return;
		}

		const context = getAudioContext();
		if (context && 'suspended' === context.state) {
			try {
				const resume = context.resume();
				if (resume && typeof resume.then === 'function') {
					resume.then(function () {
						if (sound) playPreset(sound.preset);
					}).catch(function (error) {
						console.warn('ADVIT notification sound could not be enabled.', error);
					});
				}
			} catch (error) {
				console.warn('ADVIT notification sound could not be enabled.', error);
			}
		} else if (sound) {
			playPreset(sound.preset);
		}
	};

	document.addEventListener('pointerdown', unlock, true);
	document.addEventListener('keydown', unlock, true);

	window.AdvItNotificationSound = {
		play: play,
		unlock: unlock,
		presets: Object.keys(presets)
	};
})();
