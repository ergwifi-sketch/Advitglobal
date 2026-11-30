import * as THREE from '../vendor/three/three.module.min.js';

/**
 * Convert geographic latitude/longitude (degrees) to 3D Cartesian coordinates on a sphere.
 */
function latLngToVector3(lat, lng, radius) {
	const phi = (90 - lat) * (Math.PI / 180);
	const theta = (lng + 180) * (Math.PI / 180);
	const x = -(radius * Math.sin(phi) * Math.cos(theta));
	const z = radius * Math.sin(phi) * Math.sin(theta);
	const y = radius * Math.cos(phi);
	return new THREE.Vector3(x, y, z);
}

/**
 * Coarse continental landmask test (in degrees) for stylised dotted continents.
 */
function isLandDot(lat, lng) {
	const boxes = [
		// North America
		[15, 70, -168, -52],
		// South America
		[-55, 13, -82, -34],
		// Europe
		[36, 70, -11, 40],
		// Africa
		[-35, 36, -18, 52],
		// Asia
		[8, 74, 40, 148],
		// SE Asia / Indonesia
		[-10, 22, 95, 140],
		// Australia
		[-44, -10, 112, 154],
		// New Zealand
		[-47, -34, 166, 179],
		// UK / Ireland
		[50, 60, -11, 2],
		// Greenland
		[60, 83, -72, -14],
		// Japan
		[30, 45, 129, 146]
	];
	for (let i = 0; i < boxes.length; i++) {
		const b = boxes[i];
		if (lat >= b[0] && lat <= b[1] && lng >= b[2] && lng <= b[3]) {
			// Subtle organic coastline edge shaping using deterministic trig hash.
			const edgeNoise = Math.sin(lat * 0.45) * Math.cos(lng * 0.35);
			return edgeNoise > -0.68;
		}
	}
	return false;
}

/**
 * Build a low-poly airplane mesh oriented along +Z forward.
 */
function createLowPolyAirplane(accentColor) {
	const group = new THREE.Group();

	const bodyMat = new THREE.MeshStandardMaterial({
		color: 0xffffff,
		roughness: 0.35,
		metalness: 0.25
	});
	const wingMat = new THREE.MeshStandardMaterial({
		color: accentColor,
		roughness: 0.4,
		metalness: 0.2
	});
	const darkMat = new THREE.MeshStandardMaterial({
		color: 0x0a1f44,
		roughness: 0.5
	});

	// Fuselage
	const fuselageGeo = new THREE.ConeGeometry(0.032, 0.22, 6);
	fuselageGeo.rotateX(Math.PI / 2);
	const fuselage = new THREE.Mesh(fuselageGeo, bodyMat);
	group.add(fuselage);

	// Main swept wings
	const wingGeo = new THREE.BoxGeometry(0.24, 0.008, 0.055);
	const wings = new THREE.Mesh(wingGeo, wingMat);
	wings.position.set(0, 0, -0.01);
	group.add(wings);

	// Tail stabilizer
	const hTailGeo = new THREE.BoxGeometry(0.09, 0.006, 0.03);
	const hTail = new THREE.Mesh(hTailGeo, bodyMat);
	hTail.position.set(0, 0.004, -0.09);
	group.add(hTail);

	// Vertical fin
	const vTailGeo = new THREE.BoxGeometry(0.008, 0.045, 0.035);
	const vTail = new THREE.Mesh(vTailGeo, wingMat);
	vTail.position.set(0, 0.025, -0.09);
	group.add(vTail);

	// Cockpit visor
	const cabinGeo = new THREE.BoxGeometry(0.028, 0.018, 0.04);
	const cabin = new THREE.Mesh(cabinGeo, darkMat);
	cabin.position.set(0, 0.018, 0.04);
	group.add(cabin);

	return group;
}

/**
 * Build curved elevated flight path between two surface vectors.
 */
function createArcCurve(startVec, endVec, radius) {
	const dist = startVec.distanceTo(endVec);
	const mid = startVec.clone().add(endVec).multiplyScalar(0.5);
	const altitude = radius + Math.min(0.95, 0.22 + dist * 0.28);
	mid.normalize().multiplyScalar(altitude);
	return new THREE.QuadraticBezierCurve3(startVec, mid, endVec);
}

/**
 * Initialize Three.js 3D Flight Globe inside the hero stage.
 */
export function initAdvitHeroGlobe(stageEl, config) {
	const canvas = stageEl.querySelector('#advit-globe-canvas');
	const fallback = stageEl.querySelector('#advit-globe-fallback');
	const hudRoute = stageEl.querySelector('#advit-hud-route');
	const hudCaption = stageEl.querySelector('#advit-hud-caption');
	const labelsWrap = stageEl.querySelector('#advit-globe-labels');

	if (!canvas || !config || !Array.isArray(config.destinations) || config.destinations.length === 0) {
		return null;
	}

	const rootStyle = window.getComputedStyle(document.documentElement);
	const cssNavy = (rootStyle.getPropertyValue('--advit-navy') || '#0a1f44').trim() || '#0a1f44';
	const cssAccent = (rootStyle.getPropertyValue('--advit-accent') || '#956b00').trim() || '#956b00';

	const navyColor = new THREE.Color(cssNavy);
	const accentColor = new THREE.Color(cssAccent);

	const width = stageEl.clientWidth || 500;
	const height = stageEl.clientHeight || 440;

	const renderer = new THREE.WebGLRenderer({
		canvas: canvas,
		antialias: true,
		alpha: true,
		powerPreference: 'high-performance'
	});
	renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
	renderer.setSize(width, height, false);
	renderer.setClearColor(0x000000, 0);

	const scene = new THREE.Scene();
	const camera = new THREE.PerspectiveCamera(42, width / height, 0.1, 100);
	const baseCamZ = 4.25;
	camera.position.set(0, 0.35, baseCamZ);

	// Lighting
	const ambient = new THREE.AmbientLight(0xffffff, 0.9);
	scene.add(ambient);
	const dirLight = new THREE.DirectionalLight(0xfff1dc, 1.35);
	dirLight.position.set(4, 3, 5);
	scene.add(dirLight);
	const rimLight = new THREE.DirectionalLight(accentColor, 0.85);
	rimLight.position.set(-4, -2, -3);
	scene.add(rimLight);

	const globeRadius = 1.38;
	const worldGroup = new THREE.Group();
	scene.add(worldGroup);

	// Core Ocean Sphere
	const globeGeo = new THREE.SphereGeometry(globeRadius, 48, 36);
	const globeMat = new THREE.MeshStandardMaterial({
		color: navyColor.clone().multiplyScalar(0.85),
		roughness: 0.78,
		metalness: 0.15
	});
	const globeMesh = new THREE.Mesh(globeGeo, globeMat);
	worldGroup.add(globeMesh);

	// Soft Atmosphere Glow Shell
	const atmoGeo = new THREE.SphereGeometry(globeRadius * 1.075, 40, 28);
	const atmoMat = new THREE.MeshBasicMaterial({
		color: accentColor,
		transparent: true,
		opacity: 0.14,
		side: THREE.BackSide
	});
	const atmoMesh = new THREE.Mesh(atmoGeo, atmoMat);
	worldGroup.add(atmoMesh);

	// Subtle latitude/longitude wire ring
	const ringGeo = new THREE.RingGeometry(globeRadius * 1.18, globeRadius * 1.185, 72);
	const ringMat = new THREE.MeshBasicMaterial({
		color: accentColor,
		transparent: true,
		opacity: 0.18,
		side: THREE.DoubleSide
	});
	const orbitRing = new THREE.Mesh(ringGeo, ringMat);
	orbitRing.rotation.x = Math.PI * 0.44;
	orbitRing.rotation.y = 0.25;
	worldGroup.add(orbitRing);

	// Dotted Continents via Fibonacci sphere sampling
	const dotPositions = [];
	const totalSamples = 2400;
	const goldenAngle = Math.PI * (3 - Math.sqrt(5));
	for (let i = 0; i < totalSamples; i++) {
		const y = 1 - (i / (totalSamples - 1)) * 2;
		const r = Math.sqrt(Math.max(0, 1 - y * y));
		const theta = goldenAngle * i;
		const lat = Math.asin(y) * (180 / Math.PI);
		const lng = ((Math.atan2(Math.sin(theta) * r, Math.cos(theta) * r) * 180) / Math.PI);
		if (isLandDot(lat, lng)) {
			const v = latLngToVector3(lat, lng, globeRadius * 1.012);
			dotPositions.push(v.x, v.y, v.z);
		}
	}
	const dotsGeo = new THREE.BufferGeometry();
	dotsGeo.setAttribute('position', new THREE.Float32BufferAttribute(dotPositions, 3));
	const dotsMat = new THREE.PointsMaterial({
		color: 0xdbe6fa,
		size: 0.024,
		transparent: true,
		opacity: 0.65
	});
	const dotsPoints = new THREE.Points(dotsGeo, dotsMat);
	worldGroup.add(dotsPoints);

	// Origin & Destinations pins and curved arcs
	const originVec = latLngToVector3(config.origin.lat, config.origin.lng, globeRadius * 1.015);
	const originPinGeo = new THREE.SphereGeometry(0.038, 12, 12);
	const originPinMat = new THREE.MeshBasicMaterial({ color: 0xffffff });
	const originPin = new THREE.Mesh(originPinGeo, originPinMat);
	originPin.position.copy(originVec);
	worldGroup.add(originPin);

	const pinGeo = new THREE.SphereGeometry(0.032, 12, 12);
	const pulseRingGeo = new THREE.RingGeometry(0.045, 0.068, 24);
	const destRecords = [];
	const disposables = [globeGeo, globeMat, atmoGeo, atmoMat, ringGeo, ringMat, dotsGeo, dotsMat, originPinGeo, originPinMat, pinGeo, pulseRingGeo];

	config.destinations.forEach(function (dest) {
		const destVec = latLngToVector3(dest.lat, dest.lng, globeRadius * 1.015);
		const pinMat = new THREE.MeshBasicMaterial({ color: accentColor });
		const pinMesh = new THREE.Mesh(pinGeo, pinMat);
		pinMesh.position.copy(destVec);
		worldGroup.add(pinMesh);

		const pRingMat = new THREE.MeshBasicMaterial({
			color: accentColor,
			transparent: true,
			opacity: 0.75,
			side: THREE.DoubleSide
		});
		const pRing = new THREE.Mesh(pulseRingGeo, pRingMat);
		pRing.position.copy(destVec.clone().normalize().multiplyScalar(globeRadius * 1.02));
		pRing.lookAt(destVec.clone().multiplyScalar(2));
		worldGroup.add(pRing);

		const curve = createArcCurve(originVec, destVec, globeRadius);
		const arcPoints = curve.getPoints(64);
		const arcGeo = new THREE.BufferGeometry().setFromPoints(arcPoints);
		const arcMat = new THREE.LineDashedMaterial({
			color: accentColor,
			dashSize: 0.08,
			gapSize: 0.045,
			transparent: true,
			opacity: config.showTrail ? 0.85 : 0.25
		});
		const arcLine = new THREE.Line(arcGeo, arcMat);
		arcLine.computeLineDistances();
		worldGroup.add(arcLine);

		let labelEl = null;
		if (labelsWrap) {
			labelEl = document.createElement('div');
			labelEl.className = 'advit-globe-pin-label';
			const strong = document.createElement('strong');
			strong.textContent = dest.country;
			const small = document.createElement('small');
			small.textContent = dest.caption || '';
			labelEl.appendChild(strong);
			if (dest.caption) labelEl.appendChild(small);
			labelsWrap.appendChild(labelEl);
		}

		disposables.push(pinMat, pRingMat, arcGeo, arcMat);
		destRecords.push({
			dest: dest,
			vec: destVec,
			curve: curve,
			arcGeo: arcGeo,
			arcMat: arcMat,
			pulse: pRing,
			labelEl: labelEl
		});
	});

	// Airplane
	const airplane = createLowPolyAirplane(accentColor);
	worldGroup.add(airplane);

	// Initial orientation facing Asia/Nepal
	worldGroup.rotation.y = -2.2;
	worldGroup.rotation.x = 0.22;

	// Pointer parallax (desktop fine pointer only)
	let targetParallaxX = 0;
	let targetParallaxY = 0;
	const isFinePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
	const onPointerMove = function (e) {
		const rect = stageEl.getBoundingClientRect();
		const nx = ((e.clientX - rect.left) / Math.max(1, rect.width)) * 2 - 1;
		const ny = ((e.clientY - rect.top) / Math.max(1, rect.height)) * 2 - 1;
		targetParallaxX = nx * 0.22;
		targetParallaxY = -ny * 0.14;
	};
	if (isFinePointer) {
		stageEl.addEventListener('pointermove', onPointerMove, { passive: true });
	}

	// Visibility & Intersection pausing
	let isTabHidden = document.hidden;
	let isInViewport = true;
	let rafId = 0;

	const onVisibility = function () {
		isTabHidden = document.hidden;
		if (!isTabHidden && isInViewport && !rafId) {
			lastTime = performance.now();
			rafId = window.requestAnimationFrame(animate);
		}
	};
	document.addEventListener('visibilitychange', onVisibility);

	let io = null;
	if ('IntersectionObserver' in window) {
		io = new IntersectionObserver(function (entries) {
			isInViewport = entries.some(function (en) { return en.isIntersecting; });
			if (isInViewport && !isTabHidden && !rafId) {
				lastTime = performance.now();
				rafId = window.requestAnimationFrame(animate);
			}
		}, { threshold: 0.05 });
		io.observe(stageEl);
	}

	const onResize = function () {
		const w = stageEl.clientWidth || 500;
		const h = stageEl.clientHeight || 440;
		camera.aspect = w / h;
		camera.updateProjectionMatrix();
		renderer.setSize(w, h, false);
	};
	window.addEventListener('resize', onResize, { passive: true });

	const speedFactor = config.speed === 'slow' ? 0.58 : 1.0;
	let destIndex = 0;
	let phase = 'outbound'; // outbound -> dwell -> inbound
	let progress = 0;
	let lastTime = performance.now();
	let firstFrameRendered = false;
	const tempVec = new THREE.Vector3();

	const updateHud = function (rec) {
		if (hudRoute) {
			hudRoute.textContent = config.origin.name + ' → ' + rec.dest.country;
		}
		if (hudCaption) {
			hudCaption.textContent = rec.dest.caption || '';
		}
	};
	updateHud(destRecords[0]);

	function animate(now) {
		rafId = 0;
		if (isTabHidden || !isInViewport) {
			return;
		}

		const dt = Math.min(0.05, (now - lastTime) / 1000);
		lastTime = now;

		// Gentle globe rotation & camera drift
		worldGroup.rotation.y += dt * 0.11 * speedFactor;
		camera.position.x += (targetParallaxX + Math.sin(now * 0.0004) * 0.1 - camera.position.x) * 0.05;
		camera.position.y += (0.35 + targetParallaxY - camera.position.y) * 0.05;
		camera.lookAt(0, 0, 0);

		// Flight animation state machine
		const rec = destRecords[destIndex];
		if (phase === 'outbound') {
			progress += dt * 0.34 * speedFactor;
			if (progress >= 1) {
				progress = 1;
				phase = 'dwell';
			}
		} else if (phase === 'dwell') {
			progress += dt * 0.9 * speedFactor;
			if (progress >= 2.2) {
				progress = 1;
				phase = 'inbound';
			}
		} else {
			progress -= dt * 0.42 * speedFactor;
			if (progress <= 0) {
				progress = 0;
				phase = 'outbound';
				destIndex = (destIndex + 1) % destRecords.length;
				updateHud(destRecords[destIndex]);
			}
		}

		const t = phase === 'dwell' ? 1 : Math.max(0, Math.min(1, progress));
		const pos = rec.curve.getPointAt(t);
		const lookAheadT = phase === 'inbound' ? Math.max(0, t - 0.02) : Math.min(1, t + 0.02);
		const lookTarget = rec.curve.getPointAt(lookAheadT);

		airplane.position.copy(pos);
		airplane.lookAt(lookTarget);

		if (config.showTrail) {
			const drawCount = Math.max(2, Math.floor(t * 65));
			rec.arcGeo.setDrawRange(0, drawCount);
		}

		// Pulse active destination ring & project visible labels
		const w = stageEl.clientWidth || 500;
		const h = stageEl.clientHeight || 440;
		for (let i = 0; i < destRecords.length; i++) {
			const d = destRecords[i];
			const isCurrent = i === destIndex;
			const scale = isCurrent ? 1 + 0.38 * Math.sin(now * 0.006) : 0.85;
			d.pulse.scale.setScalar(scale);
			d.arcMat.opacity = isCurrent ? 0.95 : (config.showTrail ? 0.22 : 0.12);
			if (!isCurrent) {
				d.arcGeo.setDrawRange(0, 65);
			}

			if (d.labelEl) {
				tempVec.copy(d.vec).applyMatrix4(worldGroup.matrixWorld);
				const camDir = tempVec.clone().sub(camera.position).normalize();
				const surfNormal = tempVec.clone().normalize();
				const facingCamera = surfNormal.dot(camDir) < -0.18;

				if (facingCamera && isCurrent) {
					tempVec.project(camera);
					const sx = (tempVec.x * 0.5 + 0.5) * w;
					const sy = (-tempVec.y * 0.5 + 0.5) * h;
					d.labelEl.style.left = sx.toFixed(1) + 'px';
					d.labelEl.style.top = sy.toFixed(1) + 'px';
					d.labelEl.classList.add('is-visible');
				} else {
					d.labelEl.classList.remove('is-visible');
				}
			}
		}

		renderer.render(scene, camera);

		if (!firstFrameRendered) {
			firstFrameRendered = true;
			if (fallback) {
				fallback.classList.add('is-hidden');
			}
		}

		rafId = window.requestAnimationFrame(animate);
	}

	rafId = window.requestAnimationFrame(animate);

	const dispose = function () {
		if (rafId) window.cancelAnimationFrame(rafId);
		document.removeEventListener('visibilitychange', onVisibility);
		window.removeEventListener('resize', onResize);
		if (isFinePointer) stageEl.removeEventListener('pointermove', onPointerMove);
		if (io) io.disconnect();
		disposables.forEach(function (item) {
			if (item && typeof item.dispose === 'function') {
				item.dispose();
			}
		});
		renderer.dispose();
	};

	window.addEventListener('pagehide', dispose, { once: true });
	return { dispose: dispose };
}
