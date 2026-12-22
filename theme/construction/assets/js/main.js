/**
 * Construction front-end script.
 */
(() => {
	'use strict';

	const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	document.querySelectorAll('a[href^="#"]').forEach((link) => {
		link.addEventListener('click', (event) => {
			const id = link.getAttribute('href');
			if (!id || id === '#') {
				return;
			}
			const target = document.querySelector(id);
			if (!target) {
				return;
			}
			event.preventDefault();
			target.scrollIntoView({ behavior: 'smooth', block: 'start' });
		});
	});

	// Mobile drawer: nav links + language switcher.
	(() => {
		const root = document.querySelector('[data-construction-drawer]');
		const toggle = document.querySelector('[data-construction-menu-open]');
		if (!root || !toggle) {
			return;
		}

		// Header uses backdrop-filter, which traps position:fixed children.
		// Keep the drawer on <body> so it covers the full viewport.
		if (root.parentElement !== document.body) {
			document.body.appendChild(root);
		}

		const closeButtons = root.querySelectorAll('[data-construction-menu-close]');
		const drawer = root.querySelector('.construction-drawer');
		let closeTimer = 0;

		// CSS decides when the toggle shows (the breakpoint differs per language),
		// so the drawer may open whenever the toggle is visible.
		const toggleVisible = () => window.getComputedStyle(toggle).display !== 'none';

		const setOpen = (open) => {
			if (open && !toggleVisible()) {
				return;
			}

			window.clearTimeout(closeTimer);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			document.body.classList.toggle('construction-menu-open', open);

			if (open) {
				root.hidden = false;
				// Next frame so the slide-in transition can run.
				requestAnimationFrame(() => {
					root.classList.add('is-open');
				});
				if (drawer) {
					const focusTarget = drawer.querySelector('[data-construction-menu-close]') || drawer;
					focusTarget.focus();
				}
				return;
			}

			root.classList.remove('is-open');
			closeTimer = window.setTimeout(() => {
				root.hidden = true;
			}, 320);
			toggle.focus();
		};

		toggle.addEventListener('click', () => {
			const willOpen = toggle.getAttribute('aria-expanded') !== 'true';
			setOpen(willOpen);
		});

		closeButtons.forEach((btn) => {
			btn.addEventListener('click', () => setOpen(false));
		});

		document.addEventListener('keydown', (event) => {
			if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
				setOpen(false);
			}
		});

		window.addEventListener('resize', () => {
			if (toggle.getAttribute('aria-expanded') === 'true' && !toggleVisible()) {
				setOpen(false);
			}
		});
	})();

	/**
	 * Shared project modal (projects page + homepage teaser).
	 */
	const ensureProjectModal = () => {
		let modal = document.querySelector('.construction-project-modal');
		if (!modal) {
			modal = document.createElement('div');
			modal.className = 'construction-project-modal';
			modal.hidden = true;
			modal.setAttribute('role', 'dialog');
			modal.setAttribute('aria-modal', 'true');
			modal.innerHTML = `
				<div class="construction-project-modal__backdrop" data-modal-close="1"></div>
				<div class="construction-project-modal__dialog" role="document">
					<div class="construction-project-modal__body"></div>
				</div>
			`;
			document.body.appendChild(modal);
		}
		return modal;
	};

	// Buttons, keys and swipes all use the same pair of photos and selection.
	const bindProjectGallery = (body, images, cover) => {
		const stage = body.querySelector('.construction-project-viewer__stage');
		const slides = stage.querySelector('.construction-project-viewer__slides');
		const thumbs = body.querySelectorAll('[data-image-index]');
		const wrap = (i) => (i + images.length) % images.length;
		let index = 0;
		let tween = null;
		let drag = null;

		// Use a cached cover or thumbnail while the requested full photo loads.
		const photo = (i, preview) => {
			const image = new Image();
			image.className = 'construction-project-viewer__stage-img';
			image.alt = images[i].alt;
			image.draggable = false;
			image.decoding = 'async';
			image.fetchPriority = 'high';
			const fallback = preview || thumbs[i].querySelector('img').currentSrc || images[i].thumb;
			if (fallback && fallback !== images[i].full) {
				image.style.backgroundImage = `url("${fallback}")`;
				image.onload = () => { image.style.backgroundImage = ''; };
			}
			image.src = images[i].full;
			return image;
		};

		slides.append(photo(0, cover?.currentSrc));
		if (images.length < 2) return;
		stage.classList.add('is-swipeable');

		// Only request the adjacent photo once the user chooses a direction.
		const prepare = (next, side) => {
			let incoming = slides.children[1];
			if (incoming?.getAttribute('src') !== images[next].full) {
				incoming?.remove();
				incoming = photo(next);
				incoming.setAttribute('aria-hidden', 'true');
				slides.append(incoming);
			}
			incoming.style.left = `${side * 100}%`;
		};

		const settle = (next, side, offset = 0) => {
			const changing = next !== index;
			if (changing) {
				prepare(next, side);
				thumbs[index].classList.remove('is-active');
				thumbs[next].classList.add('is-active');
				index = next;
			}
			const [current, incoming] = slides.children;
			const finish = () => {
				if (changing) {
					current.remove();
					incoming.removeAttribute('aria-hidden');
					incoming.style.left = '';
				} else {
					incoming.remove();
				}
				slides.style.transform = '';
				tween = null;
			};
			if (!window.gsap || reduceMotion) {
				finish();
				return;
			}
			tween = window.gsap.fromTo(slides, { x: 0, xPercent: offset }, {
				xPercent: changing ? -side * 100 : 0,
				duration: offset ? 0.22 : 0.38,
				ease: offset ? 'power2.out' : 'power2.inOut',
				onComplete: finish,
			});
		};

		const show = (next, side = wrap(next - index) <= images.length / 2 ? 1 : -1) => {
			if (drag || next === index) return;
			tween?.progress(1);
			settle(next, side);
		};

		stage.addEventListener('pointerdown', (event) => {
			if (!event.isPrimary || event.button !== 0 || drag) return;
			tween?.progress(1);
			stage.setPointerCapture(event.pointerId);
			drag = {
				id: event.pointerId, x: event.clientX, y: event.clientY,
				width: stage.clientWidth, start: event.timeStamp, offset: 0, side: 0,
			};
		});

		stage.addEventListener('pointermove', (event) => {
			if (event.pointerId !== drag?.id) return;
			const dx = event.clientX - drag.x;
			if (!drag.side) {
				const dy = event.clientY - drag.y;
				if (Math.max(Math.abs(dx), Math.abs(dy)) < 6) return;
				if (Math.abs(dy) >= Math.abs(dx)) {
					drag = null;
					return;
				}
				stage.classList.add('is-dragging');
			}

			// Dragging left reveals the next photo on the right, and vice versa.
			const side = -Math.sign(dx);
			if (side && side !== drag.side) {
				prepare(wrap(index + side), side);
				drag.side = side;
			}
			drag.offset = Math.max(-100, Math.min(100, dx / drag.width * 100));
			slides.style.transform = `translateX(${drag.offset}%)`;
		});

		const release = (event) => {
			if (event.pointerId !== drag?.id) return;
			const { side, offset, width, start } = drag;
			drag = null;
			if (!side) return;
			stage.classList.remove('is-dragging');
			const distance = Math.abs(offset) * width / 100;
			const flick = distance >= 24 && event.timeStamp - start < 220;
			const change = event.type === 'pointerup' && (flick || distance >= Math.min(width * 0.16, 80));
			settle(change ? wrap(index + side) : index, side, offset);
		};
		stage.addEventListener('pointerup', release);
		stage.addEventListener('pointercancel', release);
		stage.addEventListener('lostpointercapture', release);

		return { show, step: (side) => show(wrap(index + side), side) };
	};

	const bindProjectModal = ({
		getCards,
		titleSelector,
		textSelector,
		getCardImages,
		labelClose,
		labelPrev,
		labelNext,
		hashSync = false,
		openPageUrl = '',
		openPageLabel = '',
	}) => {
		const modal = ensureProjectModal();
		const modalBody = modal.querySelector('.construction-project-modal__body');
		const modalDialog = modal.querySelector('.construction-project-modal__dialog');
		const layers = [modal.querySelector('.construction-project-modal__backdrop'), modalDialog];
		let activeCard = null;
		let gallery = null;
		let lastFocus = null;
		let ownsOpen = false;

		const setHash = (slug) => {
			if (!hashSync) {
				return;
			}
			const next = slug ? `#${slug}` : location.pathname + location.search;
			if (history.replaceState) {
				history.replaceState(null, '', next);
			} else if (slug) {
				location.hash = slug;
			}
		};

		const setBodyLock = (locked) => {
			const root = document.documentElement;
			if (locked) {
				const scrollbarWidth = window.innerWidth - root.clientWidth;
				if (scrollbarWidth > 0) {
					root.style.setProperty('--project-scrollbar-width', `${scrollbarWidth}px`);
				}
			} else {
				root.style.removeProperty('--project-scrollbar-width');
			}
			root.classList.toggle('has-project-modal', locked);
			document.body.classList.toggle('has-project-modal', locked);
		};

		const escapeHtml = (value) =>
			String(value)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/"/g, '&quot;');

		const buildDetailMarkup = (images) => {
			const thumbs = images
				.map(
					(item, i) => `<button type="button" class="construction-project-viewer__thumb${i === 0 ? ' is-active' : ''}" data-image-index="${i}" aria-label="${i + 1}">
						<img src="${escapeHtml(item.thumb)}" srcset="${escapeHtml(item.srcset || '')}" sizes="90px" decoding="async" fetchpriority="low" alt="">
					</button>`
				)
				.join('');
			const pageHref = openPageUrl;
			const openPage =
				pageHref && openPageLabel
					? `<p class="construction-project-viewer__open-page"><a href="${escapeHtml(pageHref)}">${escapeHtml(openPageLabel)} →</a></p>`
					: '';
			return `
				<div class="construction-project-viewer__media">
					<figure class="construction-project-viewer__stage">
						<div class="construction-project-viewer__slides"></div>
					</figure>
					<div class="construction-project-viewer__thumbs">${thumbs}</div>
				</div>
				<div class="construction-project-viewer__meta">
					<div class="construction-project-viewer__controls">
						<button type="button" class="construction-project-viewer__nav" data-nav="prev" aria-label="${escapeHtml(labelPrev)}"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15.5 6 8.5 12l7 6"/></svg></button>
						<button type="button" class="construction-project-viewer__nav" data-nav="next" aria-label="${escapeHtml(labelNext)}"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m8.5 6 7 6-7 6"/></svg></button>
						<button type="button" class="construction-project-viewer__close" data-nav="close" aria-label="${escapeHtml(labelClose)}"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
					</div>
					<h2 class="construction-project-viewer__title" id="construction-project-modal-title"></h2>
					<div class="construction-project-viewer__text"></div>
					${openPage}
				</div>
			`;
		};

		const animateOpen = (animate) => {
			const gsap = window.gsap;
			modal.hidden = false;
			modal.classList.add('is-open');
			ownsOpen = true;

			if (!gsap || reduceMotion) {
				return;
			}

			// Fading the parent would hide the backdrop blur until the last frame.
			gsap.killTweensOf(layers);
			if (!animate) {
				gsap.set(layers, { clearProps: 'opacity' });
				return;
			}
			gsap.fromTo(layers, { opacity: 0 }, {
				opacity: 1,
				duration: 0.16,
				ease: 'power1.out',
				clearProps: 'opacity',
			});
		};

		const animateClose = (onDone) => {
			const gsap = window.gsap;
			const finish = () => {
				modal.classList.remove('is-open');
				modal.hidden = true;
				gallery = null;
				if (modalBody) {
					modalBody.innerHTML = '';
				}
				setBodyLock(false);
				ownsOpen = false;
				if (typeof onDone === 'function') {
					onDone();
				}
			};

			if (!gsap || reduceMotion || !modalDialog) {
				finish();
				return;
			}
			gsap.killTweensOf(layers);
			gsap.to(layers, {
				opacity: 0,
				duration: 0.12,
				ease: 'power1.in',
				onComplete: finish,
			});
		};

		const closeProject = () => {
			if (!activeCard) {
				return;
			}
			activeCard.classList.remove('is-active');
			activeCard = null;
			setHash('');
			animateClose(() => {
				if (lastFocus && typeof lastFocus.focus === 'function') {
					lastFocus.focus({ preventScroll: true });
				}
			});
		};

		const openProject = (card, { animate = true } = {}) => {
			if (!card || !modalBody || card === activeCard) {
				return;
			}
			const cardImages = getCardImages(card);
			if (cardImages.length === 0) {
				return;
			}

			if (!ownsOpen) {
				lastFocus = document.activeElement;
				setBodyLock(true);
			}
			if (activeCard) {
				activeCard.classList.remove('is-active');
			}
			activeCard = card;
			activeCard.classList.add('is-active');
			const titleEl = card.querySelector(titleSelector);
			const textEl = card.querySelector(textSelector);
			const bodyEl =
				card.querySelector('.construction-project-card__body') ||
				card.querySelector('.construction-home-projects__body');
			const title = titleEl ? titleEl.textContent.trim() : '';
			const text = textEl ? textEl.textContent.trim() : '';
			const bodyHtml = bodyEl ? bodyEl.innerHTML.trim() : '';
			const slug = card.id || card.getAttribute('data-project-slug') || '';

			modalBody.innerHTML = buildDetailMarkup(cardImages);
			const cover = card.querySelector('.construction-project-card__cover img, .construction-home-projects__media img');
			gallery = bindProjectGallery(modalBody, cardImages, cover);
			modal.setAttribute('aria-labelledby', 'construction-project-modal-title');
			const titleNode = modalBody.querySelector('.construction-project-viewer__title');
			const textNode = modalBody.querySelector('.construction-project-viewer__text');
			if (titleNode) {
				titleNode.textContent = title;
			}
			if (textNode) {
				if (bodyHtml) {
					textNode.innerHTML = bodyHtml;
				} else {
					textNode.textContent = text;
				}
			}
			setHash(slug);
			animateOpen(animate);
			modalDialog.scrollTop = 0;

			const closeBtn = modalBody.querySelector('[data-nav="close"]');
			if (closeBtn) {
				closeBtn.focus({ preventScroll: true });
			}
		};

		const openBySlug = (slug, options) => {
			const card = getCards().find(
				(node) => node.id === slug || node.getAttribute('data-project-slug') === slug
			);
			openProject(card, options);
		};

		modal.addEventListener('click', (event) => {
			if (!ownsOpen || !modal.classList.contains('is-open')) {
				return;
			}
			if (event.target.closest('[data-modal-close], [data-nav="close"]')) {
				event.preventDefault();
				closeProject();
				return;
			}
			const thumb = event.target.closest('[data-image-index]');
			if (thumb && modal.contains(thumb)) {
				event.preventDefault();
				gallery?.show(Number(thumb.dataset.imageIndex));
				return;
			}
			const nav = event.target.closest('[data-nav]');
			if (!nav || !modal.contains(nav)) {
				return;
			}
			const action = nav.getAttribute('data-nav');
			if (action === 'prev') {
				gallery?.step(-1);
			} else if (action === 'next') {
				gallery?.step(1);
			}
		});

		document.addEventListener('keydown', (event) => {
			if (!ownsOpen || !modal.classList.contains('is-open')) {
				return;
			}
			if (event.key === 'Escape') {
				event.preventDefault();
				closeProject();
			} else if (event.key === 'ArrowLeft') {
				event.preventDefault();
				gallery?.step(-1);
			} else if (event.key === 'ArrowRight') {
				event.preventDefault();
				gallery?.step(1);
			}
		});

		return {
			openProject,
			openBySlug,
			closeProject,
			syncFromHash: ({ animate = false } = {}) => {
				if (!hashSync) {
					return;
				}
				const slug = (location.hash || '').replace(/^#/, '');
				if (!slug) {
					if (ownsOpen && modal.classList.contains('is-open')) {
						closeProject();
					}
					return;
				}
				openBySlug(slug, { animate });
			},
		};
	};

	// Projekti page modal.
	const projectsRoot = document.querySelector('.construction-projects');
	if (projectsRoot && projectsRoot.querySelector('.construction-project-card')) {
		const grid = projectsRoot.querySelector('.construction-projects__grid');
		const legacyViewer = projectsRoot.querySelector('.construction-project-viewer');
		if (legacyViewer) {
			legacyViewer.hidden = true;
			legacyViewer.innerHTML = '';
		}

		const projectsModal = bindProjectModal({
			getCards: () => Array.from(projectsRoot.querySelectorAll('.construction-project-card')),
			titleSelector: '.construction-project-card__title',
			textSelector: '.construction-project-card__text',
			getCardImages: (card) => Array.from(card.querySelectorAll('a.construction-lightbox[href]'), (link) => {
				const img = link.querySelector('img');
				const full = link.getAttribute('href');
				return { full, thumb: img?.getAttribute('src') || full, srcset: img?.srcset, alt: img?.alt || '' };
			}).filter((image) => image.full),
			labelClose: projectsRoot.getAttribute('data-label-close') || 'Close',
			labelPrev: projectsRoot.getAttribute('data-label-prev') || 'Previous',
			labelNext: projectsRoot.getAttribute('data-label-next') || 'Next',
			hashSync: true,
		});

		if (grid) {
			grid.addEventListener('click', (event) => {
				const card = event.target.closest('.construction-project-card');
				if (!card || !grid.contains(card)) {
					return;
				}
				const link = event.target.closest('a.construction-lightbox');
				if (link) {
					event.preventDefault();
				}
				projectsModal.openProject(card);
			});
		}

		if (location.hash) {
			projectsModal.syncFromHash({ animate: false });
		}
		window.addEventListener('hashchange', () => projectsModal.syncFromHash({ animate: false }));
	} else if (typeof window.GLightbox === 'function' && document.querySelector('.construction-projects__grid .construction-lightbox')) {
		// Legacy flat gallery fallback.
		const triggers = Array.from(document.querySelectorAll('.construction-projects__grid .construction-lightbox'));
		const realItems = triggers.map((node) => ({
			href: node.getAttribute('href'),
			type: 'image',
		}));

		if (realItems.length > 0) {
			const elements =
				realItems.length === 1
					? realItems
					: [realItems[realItems.length - 1], ...realItems, realItems[0]];

			const lightbox = window.GLightbox({
				elements,
				touchNavigation: true,
				loop: false,
				openEffect: 'fade',
				closeEffect: 'fade',
				slideEffect: 'slide',
				dragAutoSnap: true,
				preload: true,
			});

			let jumping = false;
			const lastCloneIndex = elements.length - 1;
			const firstRealIndex = realItems.length === 1 ? 0 : 1;
			const lastRealIndex = realItems.length === 1 ? 0 : realItems.length;

			const jumpWithoutSlide = (index) => {
				jumping = true;
				const previousEffect = lightbox.settings.slideEffect;
				lightbox.settings.slideEffect = 'none';
				lightbox.goToSlide(index);
				lightbox.settings.slideEffect = previousEffect;
				requestAnimationFrame(() => {
					jumping = false;
				});
			};

			lightbox.on('slide_changed', ({ current }) => {
				if (jumping || realItems.length < 2) {
					return;
				}
				if (current.index === lastCloneIndex) {
					jumpWithoutSlide(firstRealIndex);
				} else if (current.index === 0) {
					jumpWithoutSlide(lastRealIndex);
				}
			});

			triggers.forEach((node, index) => {
				node.addEventListener('click', (event) => {
					event.preventDefault();
					lightbox.openAt(realItems.length === 1 ? 0 : index + 1);
				});
			});
		}
	}

	// Homepage: open the same project modal over glass (stay on index).
	const homeProjects = document.querySelector('[data-home-projects]');
	if (homeProjects) {
		const homeModal = bindProjectModal({
			getCards: () => Array.from(homeProjects.querySelectorAll('.construction-home-projects__card:not([aria-hidden])')),
			titleSelector: '.construction-home-projects__name',
			textSelector: '.construction-home-projects__blurb',
			getCardImages: (card) => JSON.parse(card.querySelector('.construction-home-projects__body').dataset.images),
			labelClose: homeProjects.getAttribute('data-label-close') || 'Close',
			labelPrev: homeProjects.getAttribute('data-label-prev') || 'Previous',
			labelNext: homeProjects.getAttribute('data-label-next') || 'Next',
			hashSync: false,
			openPageUrl: homeProjects.getAttribute('data-projects-url') || '',
			openPageLabel: homeProjects.getAttribute('data-label-open-page') || '',
		});

		// Bubble phase so marquee drag can suppress the synthetic click first.
		document.addEventListener('click', (event) => {
			const link = event.target.closest('[data-project-open]');
			if (!link || !homeProjects.contains(link) || event.defaultPrevented) {
				return;
			}
			if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
				return;
			}
			const slug = link.getAttribute('data-project-open');
			if (!slug) {
				return;
			}
			event.preventDefault();
			homeModal.openBySlug(slug);
		});
	}

	const gsap = window.gsap;

	/**
	 * FAQ accordion via GSAP.
	 * Keep <details open> always so the browser never display:none's the panel
	 * (that unmount-style jump on close). Visual state is height + aria only.
	 */
	if (!gsap) {
		return;
	}

	document.querySelectorAll('.construction-faq-item').forEach((details) => {
		const summary = details.querySelector('summary');
		const panel = details.querySelector('.construction-faq-item__panel');
		if (!summary || !panel) {
			return;
		}

		let expanded = false;
		let animating = false;

		const setCollapsed = () => {
			expanded = false;
			details.classList.remove('is-open');
			summary.setAttribute('aria-expanded', 'false');
			panel.setAttribute('aria-hidden', 'true');
			panel.setAttribute('inert', '');
			gsap.set(panel, { height: 0, overflow: 'hidden' });
		};

		const setExpanded = () => {
			expanded = true;
			details.classList.add('is-open');
			summary.setAttribute('aria-expanded', 'true');
			panel.setAttribute('aria-hidden', 'false');
			panel.removeAttribute('inert');
			gsap.set(panel, { height: 'auto', overflow: 'hidden' });
		};

		// Always keep native open so content stays in the layout tree.
		details.open = true;
		summary.setAttribute('role', 'button');

		if (details.classList.contains('is-open')) {
			setExpanded();
		} else {
			setCollapsed();
		}

		summary.addEventListener('click', (event) => {
			event.preventDefault();
			event.stopPropagation();

			if (animating) {
				return;
			}

			if (reduceMotion) {
				if (expanded) {
					setCollapsed();
				} else {
					setExpanded();
				}
				return;
			}

			animating = true;
			gsap.killTweensOf(panel);

			if (!expanded) {
				details.classList.add('is-open');
				summary.setAttribute('aria-expanded', 'true');
				panel.setAttribute('aria-hidden', 'false');
				panel.removeAttribute('inert');
				expanded = true;

				gsap.fromTo(
					panel,
					{ height: 0, overflow: 'hidden' },
					{
						height: 'auto',
						duration: 0.4,
						ease: 'power2.out',
						onComplete: () => {
							animating = false;
						},
					}
				);
				return;
			}

			gsap.to(panel, {
				height: 0,
				duration: 0.35,
				ease: 'power2.inOut',
				overflow: 'hidden',
				onComplete: () => {
					details.classList.remove('is-open');
					summary.setAttribute('aria-expanded', 'false');
					panel.setAttribute('aria-hidden', 'true');
					panel.setAttribute('inert', '');
					expanded = false;
					animating = false;
				},
			});
		});
	});
})();
