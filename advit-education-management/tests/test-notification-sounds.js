'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const listeners = {};
const playedTones = [];
let customAudioCount = 0;

class FakeAudioContext {
	constructor() {
		this.currentTime = 0;
		this.destination = {};
		this.state = 'suspended';
	}

	resume() {
		this.state = 'running';
		return Promise.resolve();
	}

	createOscillator() {
		return {
			frequency: { setValueAtTime() {} },
			connect() {},
			start() { playedTones.push('start'); },
			stop() {}
		};
	}

	createGain() {
		return {
			gain: {
				setValueAtTime() {},
				exponentialRampToValueAtTime() {}
			},
			connect() {}
		};
	}
}

class FakeAudio {
	constructor(url) {
		this.url = url;
		this.volume = 1;
	}

	play() {
		customAudioCount += 1;
		return Promise.resolve();
	}
}

const document = {
	addEventListener(name, callback) {
		listeners[name] = callback;
	},
	removeEventListener() {
	}
};
const window = { AudioContext: FakeAudioContext };
const context = vm.createContext({
	Audio: FakeAudio,
	console: { warn() {} },
	document,
	window
});

vm.runInContext(
	fs.readFileSync(path.join(__dirname, '..', 'assets', 'notification-sounds.js'), 'utf8'),
	context
);

async function run() {
	const sound = window.AdvItNotificationSound;
	assert.equal(sound.presets.length, 4, 'four built-in sounds should be available');
	assert.equal(sound.play({ enabled: false, preset: 'chime' }), false, 'disabled settings must suppress playback');
	assert.equal(playedTones.length, 0, 'disabled playback must not create tones');

	assert.equal(sound.play({ enabled: true, preset: 'chime' }), true, 'incoming sound should be queued before user interaction');
	listeners.pointerdown();
	await Promise.resolve();
	assert.equal(playedTones.length, 3, 'queued chime should play after audio unlock');

	assert.equal(sound.play({ enabled: true, preset: 'digital' }), true, 'an enabled built-in sound should play');
	assert.equal(playedTones.length, 5, 'selected preset should produce its configured tones');
	sound.play({ enabled: true, customUrl: 'https://example.test/alert.mp3' });
	assert.equal(customAudioCount, 1, 'a selected custom audio URL should be played');

	console.log('Notification sound playback checks passed.');
}

run().catch(function (error) {
	console.error(error);
	process.exitCode = 1;
});
