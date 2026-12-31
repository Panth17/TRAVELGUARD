/* TRAVELGUARD - animations.js (Phase 2B)
 *
 * GSAP + ScrollTrigger enhancements for the landing page.
 * Progressive enhancement rules:
 *  - Content is fully visible without this file (nothing is hidden in the HTML).
 *  - The only CSS-hidden elements are [data-hero] (see landing.css), which have a
 *    4s CSS failsafe; this script adds html.anim-skip whenever it will not animate.
 *  - Reduced motion: no animation is run.
 *  - Any error: animation state is cleared and everything stays visible.
 */
(() => {
  'use strict';

  const root = document.documentElement;
  const skip = () => root.classList.add('anim-skip');

  const gsap = window.gsap;
  const ScrollTrigger = window.ScrollTrigger;
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (!gsap || !ScrollTrigger || reduceMotion) {
    skip();
    return;
  }

  const q = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));
  const EASE = 'power3.out';
  const CLEAR = 'opacity,visibility,transform';

  try {
    gsap.registerPlugin(ScrollTrigger);
    gsap.config({ nullTargetWarn: false });

    heroIntro();
    scrollReveals();
    processLine();

    // Photos change layout height once loaded; recalculate trigger positions.
    window.addEventListener('load', () => ScrollTrigger.refresh());
  } catch (error) {
    console.warn('TravelGuard animations disabled:', error);
    ScrollTrigger.getAll().forEach((trigger) => trigger.kill());
    const targets = q('[data-hero], [data-anim], [data-anim-stagger] > *, [data-anim-line]');
    gsap.killTweensOf(targets);
    gsap.set(targets, { clearProps: 'all' });
    skip();
  }

  /* ---------- Hero entrance ---------- */
  function heroIntro() {
    const hero = document.querySelector('.lp-hero');
    if (!hero) {
      skip();
      return;
    }

    const photo = hero.querySelector('.lp-hero__photo');
    const photoInner = photo ? photo.querySelector('img, .lp-art') : null;

    const tl = gsap.timeline({
      defaults: { ease: EASE },
      onComplete: () => {
        // CSS keeps [data-hero] visible from here on, then inline styles are dropped.
        skip();
        gsap.set(q('[data-hero]', hero), { clearProps: CLEAR });
        if (photoInner) gsap.set(photoInner, { clearProps: 'transform' });
      },
    });

    tl.fromTo(hero.querySelector('.lp-hero__eyebrow'), { autoAlpha: 0, y: 14 }, { autoAlpha: 1, y: 0, duration: 0.6 })
      .fromTo(q('.lp-line', hero), { autoAlpha: 0, y: 32 }, { autoAlpha: 1, y: 0, duration: 0.9, stagger: 0.12 }, '-=0.3')
      .fromTo(hero.querySelector('.lp-hero__lead'), { autoAlpha: 0, y: 18 }, { autoAlpha: 1, y: 0, duration: 0.7 }, '-=0.6')
      .fromTo(hero.querySelector('.lp-hero__actions'), { autoAlpha: 0, y: 18 }, { autoAlpha: 1, y: 0, duration: 0.7 }, '-=0.5');

    if (photo) {
      tl.fromTo(photo, { autoAlpha: 0, y: 28 }, { autoAlpha: 1, y: 0, duration: 1 }, '-=0.7');
      if (photoInner) {
        // Subtle settle: the photograph eases from a slight zoom.
        tl.fromTo(photoInner, { scale: 1.08 }, { scale: 1, duration: 1.8, ease: 'power2.out' }, '<');
      }
    }

    const search = hero.querySelector('.lp-search');
    if (search) {
      tl.fromTo(search, { autoAlpha: 0, y: 24 }, { autoAlpha: 1, y: 0, duration: 0.7 }, '-=1.1');
    }
  }

  /* ---------- Scroll-triggered reveals ---------- */
  function scrollReveals() {
    q('[data-anim="up"]').forEach((el) => {
      gsap.from(el, {
        autoAlpha: 0,
        y: 24,
        duration: 0.8,
        ease: EASE,
        clearProps: CLEAR,
        scrollTrigger: { trigger: el, start: 'top 90%', once: true },
      });
    });

    q('[data-anim-stagger]').forEach((group) => {
      gsap.from(Array.from(group.children), {
        autoAlpha: 0,
        y: 28,
        duration: 0.7,
        ease: EASE,
        stagger: 0.1,
        clearProps: CLEAR,
        scrollTrigger: { trigger: group, start: 'top 88%', once: true },
      });
    });
  }

  /* ---------- "How it works" connector line ---------- */
  function processLine() {
    const line = document.querySelector('[data-anim-line]');
    if (!line) return;

    const wrap = line.parentElement;
    const mm = gsap.matchMedia();

    mm.add('(min-width: 761px)', () => {
      gsap.from(line, {
        scaleX: 0,
        duration: 1.2,
        ease: 'power2.inOut',
        clearProps: 'transform',
        scrollTrigger: { trigger: wrap, start: 'top 80%', once: true },
      });
    });
    // On small screens the connector is drawn per step in CSS (no animation).
  }
})();
