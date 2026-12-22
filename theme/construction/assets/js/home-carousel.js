/** Homepage projects. Touch and trackpad scrolling stay native. */
(() => {
	'use strict';

	const viewport = document.querySelector('[data-home-projects-marquee]');
	const track = document.querySelector('[data-home-projects-track]');
	if (!viewport || !track || !track.children.length) return;

	const cards = Array.from(track.children);
	const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
	const autoplaySpeed = 32; // px/s
	const coastTime = 280; // ms
	let visible = false;
	let ready = false;
	let hovering = false;
	let focused = false;
	let touching = false;
	let drag = null;

	// Keep just a viewport and three extra cards at each end. Copies link to
	// the original project and never participate in keyboard navigation.
	let step = 0;
	let padding = 0;
	const wrap = (index) => ((index % cards.length) + cards.length) % cards.length;

	function copyCard(index) {
		const copy = cards[wrap(index)].cloneNode(true);
		copy.setAttribute('aria-hidden', 'true');
		copy.querySelector('.construction-home-projects__body').remove();
		copy.querySelector('[data-project-open]').tabIndex = -1;
		return copy;
	}

	function layout() {
		const width = cards[0].getBoundingClientRect().width;
		if (!width) return;
		const nextStep = width + parseFloat(window.getComputedStyle(track).columnGap);
		const count = Math.ceil(viewport.clientWidth / nextStep) + 3;
		if (count === padding && nextStep === step) return;

		const position = step ? viewport.scrollLeft / step - padding : 0;
		step = nextStep;
		if (count !== padding) {
			track.querySelectorAll(':scope > [aria-hidden]').forEach((card) => card.remove());
			padding = count;
			for (let i = 0; i < count; i++) {
				track.prepend(copyCard(-i - 1));
				track.append(copyCard(i));
			}
		}
		viewport.scrollLeft = (padding + wrap(position)) * step;
	}

	function recenter() {
		if (!step || focused) return;
		const left = viewport.scrollLeft;
		const remaining = viewport.scrollWidth - viewport.clientWidth - left;
		if (left >= step && remaining >= step) return;
		// Move by whole project lists, keeping the visible fraction of a card.
		viewport.scrollLeft = (padding + wrap(left / step - padding)) * step;
	}

	// A single animation loop handles autoplay and the tail of a mouse flick.
	let frame;
	let timer;
	let lastTime;
	let remainder = 0;
	let velocity = 0;

	function canMove() {
		return visible && !document.hidden && !motion.matches && !drag && !touching && !focused &&
			!document.body.classList.contains('has-project-modal');
	}

	function stop() {
		window.clearTimeout(timer);
		window.cancelAnimationFrame(frame);
		frame = undefined;
		velocity = 0;
		viewport.classList.remove('is-coasting');
	}

	function start(speed = 0) {
		velocity = speed;
		if (velocity) viewport.classList.add('is-coasting');
		lastTime = performance.now();
		remainder = 0;
		frame = window.requestAnimationFrame(tick);
	}

	function updatePlayback() {
		window.clearTimeout(timer);
		if (!canMove() || (!velocity && (hovering || !ready))) {
			stop();
		} else if (frame === undefined) {
			timer = window.setTimeout(start, 700);
		}
	}

	function tick(time) {
		const elapsed = Math.max(0, Math.min(time - lastTime, 48));
		lastTime = time;
		if (velocity) {
			// Integrate exponential decay independently of the display refresh rate.
			const decay = Math.exp(-elapsed / coastTime);
			remainder += velocity * coastTime * (1 - decay);
			velocity *= decay;
		} else {
			remainder += elapsed * autoplaySpeed / 1000;
		}

		const pixels = Math.trunc(remainder);
		remainder -= pixels;
		if (pixels) viewport.scrollLeft += pixels;
		if (velocity && Math.abs(velocity) < 0.02) {
			stop();
			updatePlayback();
			return;
		}
		frame = window.requestAnimationFrame(tick);
	}

	// Capture only after horizontal movement, so a normal click opens a project.
	let suppressClickUntil = 0;
	viewport.addEventListener('pointerdown', (event) => {
		if (event.pointerType !== 'mouse' || !event.isPrimary || event.button !== 0) return;
		event.preventDefault();
		stop();
		suppressClickUntil = 0;
		drag = { id: event.pointerId, x: event.clientX, y: event.clientY, time: performance.now(), speed: 0, moved: false };
	});

	window.addEventListener('pointermove', (event) => {
		if (event.pointerId !== drag?.id) return;
		const delta = drag.x - event.clientX;
		if (!delta) return;
		if (!drag.moved) {
			if (Math.abs(delta) < 6 || Math.abs(delta) <= Math.abs(event.clientY - drag.y)) return;
			drag.moved = true;
			viewport.setPointerCapture(drag.id);
			viewport.classList.add('is-dragging');
		}

		const now = performance.now();
		const elapsed = now - drag.time;
		const sample = delta / Math.max(elapsed, 8);
		// Smooth noisy mouse events, but follow a direction change immediately.
		const weight = drag.speed * sample > 0 ? 1 - Math.exp(-elapsed / 35) : 1;
		drag.speed += (sample - drag.speed) * weight;
		drag.time = now;
		drag.x = event.clientX;
		viewport.scrollLeft += delta;
	});

	function release(event) {
		if (event.pointerId !== drag?.id) return;
		const { moved, speed, time } = drag;
		drag = null;
		viewport.classList.remove('is-dragging');
		const now = performance.now();
		if (moved) suppressClickUntil = now + 400;

		// Holding still for 100 ms before release stops the card in place.
		const flick = Math.max(-3.5, Math.min(3.5, speed)) * Math.max(0, 1 - (now - time) / 100);
		if (event.type === 'pointerup' && Math.abs(flick) > 0.08 && canMove()) start(flick);
		else updatePlayback();
	}

	window.addEventListener('pointerup', release);
	window.addEventListener('pointercancel', release);
	viewport.addEventListener('lostpointercapture', release);
	viewport.addEventListener('click', (event) => {
		if (!event.detail || performance.now() >= suppressClickUntil) return;
		event.preventDefault();
		event.stopPropagation();
		suppressClickUntil = 0;
	}, true);

	// Native momentum keeps postponing autoplay until scrolling settles.
	viewport.addEventListener('scroll', () => {
		recenter();
		if (touching) suppressClickUntil = performance.now() + 400;
		if (frame === undefined) updatePlayback();
	});
	viewport.addEventListener('wheel', (event) => {
		if (!event.deltaX && !event.shiftKey) return;
		stop();
		updatePlayback();
	}, { passive: true });
	function onTouch(event) {
		touching = event.touches.length > 0;
		if (event.type === 'touchstart') suppressClickUntil = 0;
		updatePlayback();
	}
	for (const type of ['touchstart', 'touchend', 'touchcancel']) {
		viewport.addEventListener(type, onTouch, { passive: true });
	}
	for (const type of ['pointerenter', 'pointerleave']) {
		viewport.addEventListener(type, (event) => {
			if (event.pointerType !== 'mouse') return;
			hovering = type === 'pointerenter';
			updatePlayback();
		});
	}
	viewport.addEventListener('focusin', (event) => {
		focused = event.target.matches(':focus-visible');
		updatePlayback();
	});
	viewport.addEventListener('focusout', () => {
		focused = false;
		updatePlayback();
	});

	document.addEventListener('visibilitychange', updatePlayback);
	motion.addEventListener('change', updatePlayback);
	new MutationObserver(updatePlayback).observe(document.body, { attributeFilter: ['class'] });
	new IntersectionObserver(([entry]) => {
		visible = entry.isIntersecting;
		updatePlayback();
	}).observe(viewport);

	layout();
	new ResizeObserver(layout).observe(viewport);
	const covers = track.querySelectorAll('.construction-home-projects__media img');
	Promise.allSettled(Array.from(covers, (image) => image.decode())).then(() => {
		ready = true;
		updatePlayback();
	});
})();
