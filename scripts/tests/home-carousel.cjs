// Run with: node scripts/tests/home-carousel.cjs
// Check controller behavior; browser scrolling/rendering is verified separately.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

class Events {
  listeners = {};
  addEventListener(type, callback) { (this.listeners[type] ||= []).push(callback); }
  emit(type, data = {}) {
    const event = { type, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; }, stopPropagation() {}, ...data };
    (this.listeners[type] || []).forEach(callback => callback(event));
    return event;
  }
}
class Element extends Events {
  children = [];
  attributes = {};
  classes = new Set();
  classList = { contains: name => this.classes.has(name), add: name => this.classes.add(name), remove: name => this.classes.delete(name) };
  scrollLeft = 0;
  clientWidth = 1400;
  constructor(kind = '', image = null) { super(); this.kind = kind; this.image = image; }
  append(node) { node.parent = this; this.children.push(node); }
  prepend(node) { node.parent = this; this.children.unshift(node); }
  remove() { this.parent.children.splice(this.parent.children.indexOf(this), 1); }
  setAttribute(key, value) { this.attributes[key] = value; }
  getBoundingClientRect() { return { width: 300 }; }
  get scrollWidth() { return this.track.children.length * 320 - 20; }
  querySelector(selector) {
    const kind = selector === '[data-project-open]' ? 'link' : 'details';
    return this.children.find(node => node.kind === kind);
  }
  querySelectorAll(selector) {
    if (selector === ':scope > [aria-hidden]') return this.children.filter(card => card.attributes['aria-hidden']);
    if (selector === '.construction-home-projects__media img') return this.children.map(card => card.image);
    throw new Error('Unexpected selector ' + selector);
  }
  cloneNode() {
    const clone = new Element(this.kind, this.image && { ...this.image });
    clone.project = this.project;
    this.children.forEach(child => clone.append(child.cloneNode()));
    return clone;
  }
  contains(node) { return this === node || this.querySelectorAll('*').includes(node); }
  matches() { return !!this.keyboardFocused; }
  setPointerCapture(id) { this.capture = id; }
}
async function fixture(cardCount = 3, width = 1400) {
  let now = 0, nextId = 0, decodeImages, intersection, mutation, resize;
  const decoding = new Promise(resolve => { decodeImages = resolve; });
  const frames = new Map(), timers = new Map();
  const marquee = new Element(), track = new Element(), body = new Element();
  marquee.clientWidth = width;
  marquee.track = track;
  for (let i = 0; i < cardCount; i++) {
    const card = new Element('card', { loading: 'eager', decode: () => decoding });
    card.append(new Element('details'));
    const link = new Element('link');
    card.project = i;
    card.append(link);
    track.append(card);
  }
  const motion = Object.assign(new Events(), { matches: false });
  const window = Object.assign(new Events(), {
    innerWidth: width, matchMedia: () => motion,
    getComputedStyle: () => ({ columnGap: '20px' }),
    requestAnimationFrame: callback => { frames.set(++nextId, callback); return nextId; },
    cancelAnimationFrame: id => frames.delete(id),
    setTimeout: (callback, delay) => { timers.set(++nextId, { callback, at: now + delay }); return nextId; },
    clearTimeout: id => timers.delete(id),
  });
  const document = Object.assign(new Events(), {
    hidden: false, body,
    querySelector: selector => selector === '[data-home-projects-marquee]' ? marquee : track,
  });
  const source = fs.readFileSync(path.join(__dirname, '../../theme/construction/assets/js/home-carousel.js'), 'utf8');
  vm.runInNewContext(source, {
    ResizeObserver: class { constructor(callback) { resize = callback; } observe() {} },
    document, window, performance: { now: () => now },
    IntersectionObserver: class { constructor(callback) { intersection = callback; } observe() {} },
    MutationObserver: class { constructor(callback) { mutation = callback; } observe() {} },
  });
  const advance = milliseconds => {
    now += milliseconds;
    [...timers].filter(([, timer]) => timer.at <= now).forEach(([id, timer]) => { timers.delete(id); timer.callback(); });
  };
  const renderFrame = (ms = 16) => { now += ms; [...frames].forEach(([id, callback]) => { frames.delete(id); callback(now); }); };
  return { marquee, track, body, motion, window, document, frames, advance, renderFrame,
    resize: value => { marquee.clientWidth = value; resize(); },
    visible: value => intersection([{ isIntersecting: value }]),
    modal: value => { if (value) body.classes.add('has-project-modal'); else body.classes.delete('has-project-modal'); mutation(); },
    decode: async () => { decodeImages(); await new Promise(resolve => setImmediate(resolve)); },
  };
}
async function run() {
  const f = await fixture();
  const { marquee: m, track, frames, advance } = f;
  f.visible(true);
  advance(1000);
  assert.equal(frames.size, 0, 'autoplay must wait for cover images');
  const originals = track.children.filter(card => !card.attributes['aria-hidden']);
  const copies = track.children.filter(card => card.attributes['aria-hidden']);
  assert.equal(originals.length, 3);
  assert(originals.every(card => card.querySelector('.construction-home-projects__body')));
  assert(copies.every(card => !card.querySelector('.construction-home-projects__body') && card.querySelector('[data-project-open]').tabIndex === -1));
  assert(track.children.every((card, i, all) => i === 0 || card.project === (all[i-1].project + 1) % 3));
  await f.decode();
  advance(700);
  assert.equal(frames.size, 1);
  const initialPosition = m.scrollLeft;
  f.renderFrame(); f.renderFrame(); f.renderFrame();
  assert(m.scrollLeft > initialPosition, 'autoplay moves along the native scroll container');

  m.emit('pointerenter', { pointerType: 'mouse' });
  advance(1000);
  assert.equal(frames.size, 0, 'hover pauses autoplay');
  m.emit('pointerleave', { pointerType: 'mouse' });
  advance(700);
  assert.equal(frames.size, 1);
  const pointer = { isPrimary: true, button: 0, pointerId: 1, pointerType: 'touch', clientX: 300, clientY: 100 };
  m.emit('pointerdown', pointer); m.emit('touchstart', { touches: [pointer] });
  f.window.emit('pointercancel', pointer);
  advance(1200);
  assert.equal(frames.size, 0, 'pointer cancellation must not restart while touch remains held');
  m.emit('touchend', { touches: [] });
  for (let i = 0; i < 8; i++) { advance(500); m.emit('scroll'); }
  advance(699);
  assert.equal(frames.size, 0, 'swipe momentum keeps autoplay paused');
  advance(1);
  assert.equal(frames.size, 1);

  const count = track.children.length;
  m.emit('wheel', { deltaX: 30 });
  for (const left of [0, -95.5, m.scrollWidth - m.clientWidth, 100000, 37.25]) {
    m.scrollLeft = left; m.emit('scroll');
    assert(m.scrollLeft >= 960 && m.scrollWidth - m.clientWidth - m.scrollLeft >= 960);
    const phase = value => ((value % 960) + 960) % 960;
    assert(Math.abs(phase(left) - phase(m.scrollLeft)) < .001, 'edge wrapping preserves the visible card position');
    assert.equal(track.children.length, count, 'swipes do not insert new slides');
  }
  m.emit('pointerdown', { ...pointer, pointerType: 'mouse' });
  const before = m.scrollLeft;
  f.window.emit('pointermove', { ...pointer, pointerType: 'mouse', clientX: 200 });
  f.window.emit('pointerup', { ...pointer, pointerType: 'mouse' });
  assert.equal(m.scrollLeft, before + 100, 'mouse drag follows the pointer');
  assert(m.emit('click', { detail: 1 }).defaultPrevented, 'drag release must not open a project');
  f.renderFrame();
  assert(m.scrollLeft > before + 100, 'release continues in the drag direction');
  m.emit('pointerdown', { ...pointer, pointerType: 'mouse' });
  assert.equal(frames.size, 0, 'another press stops inertia immediately');
  f.window.emit('pointerup', { ...pointer, pointerType: 'mouse' });
  assert(!m.emit('click', { detail: 1 }).defaultPrevented, 'the next ordinary click still opens a project');
  assert(!m.emit('click', { detail: 0 }).defaultPrevented, 'keyboard activation is never suppressed');

  advance(700);
  assert(!m.emit('wheel', { deltaX: 0, deltaY: 100 }).defaultPrevented, 'vertical wheel scrolling remains native');
  assert.equal(frames.size, 1);
  const link = originals[0].querySelector('[data-project-open]');
  link.keyboardFocused = true;
  m.emit('focusin', { target: link });
  advance(1000);
  assert.equal(frames.size, 0, 'keyboard focus holds the card still');
  m.emit('focusout', { relatedTarget: null });
  advance(700);
  assert.equal(frames.size, 1);
  f.visible(false); advance(1000); assert.equal(frames.size, 0);
  f.visible(true); advance(700); assert.equal(frames.size, 1);
  f.modal(true); advance(1000); assert.equal(frames.size, 0);
  f.modal(false); advance(700); assert.equal(frames.size, 1);
  f.document.hidden = true; f.document.emit('visibilitychange'); assert.equal(frames.size, 0);
  f.document.hidden = false; f.document.emit('visibilitychange'); advance(700); assert.equal(frames.size, 1);
  f.motion.matches = true; f.motion.emit('change'); advance(1000); assert.equal(frames.size, 0);
  const reducedPosition = m.scrollLeft;
  m.emit('pointerdown', { ...pointer, pointerType: 'mouse' });
  f.window.emit('pointermove', { ...pointer, pointerType: 'mouse', clientX: 250 });
  f.window.emit('pointerup', { ...pointer, pointerType: 'mouse' });
  assert.equal(m.scrollLeft, reducedPosition + 50, 'reduced motion retains manual dragging');
  assert.equal(frames.size, 0, 'reduced motion disables simulated inertia');
  f.resize(1400);
  assert.equal(track.children.length, count, 'height-only resizing preserves the track');
  const phase = m.scrollLeft % 960;
  f.resize(360);
  assert(track.children.length < count, 'a mobile viewport needs fewer copies');
  assert(Math.abs((m.scrollLeft % 960) - phase) < 0.001, 'resizing preserves project position');
  const many = await fixture(100, 1104);
  assert(many.track.children.length < 120, 'copies depend on viewport width, not project count');

  const single = await fixture(1, 3840);
  assert(single.marquee.scrollWidth - single.marquee.scrollLeft - single.marquee.clientWidth > 320, 'one card still fills a wide viewport with buffered repeats');

  const mouse = { ...pointer, pointerType: 'mouse' };
  const flick = (test, dx, hold = 0, release = 'pointerup') => {
    test.marquee.emit('pointerdown', mouse);
    test.advance(20);
    test.window.emit('pointermove', { ...mouse, clientX: mouse.clientX - dx });
    test.advance(hold);
    test.window.emit(release, { ...mouse, clientX: mouse.clientX - dx });
    return test.marquee.scrollLeft;
  };
  const glide = async (dx, ms) => {
    const test = await fixture(9);
    test.visible(true);
    await test.decode();
    test.marquee.emit('pointerenter', mouse);
    const start = flick(test, dx);
    let previous = start, step = Infinity;
    for (let i = 0; i < 250 && test.frames.size; i++) {
      test.renderFrame(ms);
      const travelled = (test.marquee.scrollLeft - previous) * Math.sign(dx);
      assert(travelled >= 0 && travelled <= step + 1, 'a flick decelerates without reversing');
      step = travelled;
      previous = test.marquee.scrollLeft;
    }
    test.advance(1000);
    assert.equal(test.frames.size, 0, 'inertia settles and hover still pauses autoplay');
    return Math.abs(previous - start);
  };
  const fast = await glide(50, 16);
  assert(fast > 500 && fast < 800, 'a fast flick coasts by a few cards');
  assert(Math.abs(fast - await glide(-50, 8)) <= 1, 'direction and refresh rate preserve travel distance');
  assert(await glide(10, 16) < fast / 2, 'slow drags travel less');
  const test = await fixture(9);
  test.visible(true);
  test.marquee.emit('pointerenter', mouse);
  flick(test, 50, 150);
  assert.equal(test.frames.size, 0, 'holding still before release stops movement');
  flick(test, 50, 0, 'pointercancel');
  assert.equal(test.frames.size, 0, 'cancelled gestures never launch inertia');
  flick(test, -40);
  assert.equal(test.frames.size, 1, 'manual inertia works while full covers are loading');
  test.marquee.emit('wheel', { deltaX: 4 });
  assert.equal(test.frames.size, 0, 'trackpad input takes over from mouse inertia');
  flick(test, 40);
  test.modal(true);
  assert.equal(test.frames.size, 0, 'a project opening interrupts inertia');
  console.log('Home carousel passed: preloading, repeat coverage, momentum, mouse dragging, click safety, hover/focus, modal/visibility and reduced motion.');
}
run().catch(error => { console.error(error); process.exitCode = 1; });
