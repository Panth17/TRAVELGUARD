/* Purposeful page reveals: progressive enhancement, no content hidden by base CSS. */
(() => {
  'use strict';
  const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const gsap = window.gsap;
  const ScrollTrigger = window.ScrollTrigger;
  if (reduced || !gsap || !ScrollTrigger) return;

  try {
    gsap.registerPlugin(ScrollTrigger);
    gsap.config({ nullTargetWarn: false });

    const hero = document.querySelector('.pub-hero__copy');
    const heroPanel = document.querySelector('.pub-hero-panel');
    const pageHero = document.querySelector('.pub-page-hero .tg-container');
    if (hero) gsap.from(hero, { autoAlpha: 0, y: 22, duration: .75, ease: 'power3.out', clearProps: 'opacity,visibility,transform' });
    if (heroPanel) gsap.from(heroPanel, { autoAlpha: 0, y: 24, duration: .8, delay: .12, ease: 'power3.out', clearProps: 'opacity,visibility,transform' });
    if (pageHero) gsap.from(pageHero, { autoAlpha: 0, y: 18, duration: .65, ease: 'power2.out', clearProps: 'opacity,visibility,transform' });

    const revealSelectors = [
      '.pub-section-heading',
      '.pub-detail-section',
      '.pub-method-panel',
      '.pub-editorial__image',
      '.pub-editorial__copy',
      '.pub-map-panel',
      '.pub-map-aside',
      '.pub-coming-panel',
      '.pub-about-intro',
      '.pub-source-section',
      '.pub-limitations'
    ];
    revealSelectors.forEach((selector) => {
      document.querySelectorAll(selector).forEach((element) => {
        gsap.from(element, {
          autoAlpha: 0, y: 20, duration: .65, ease: 'power2.out',
          clearProps: 'opacity,visibility,transform',
          scrollTrigger: { trigger: element, start: 'top 91%', once: true }
        });
      });
    });

    ['.pub-signal-grid', '.pub-steps', '.pub-destination-grid', '.pub-feature-grid', '.pub-checklist-grid'].forEach((selector) => {
      document.querySelectorAll(selector).forEach((group) => {
        if (!group.children.length) return;
        gsap.from(Array.from(group.children), {
          autoAlpha: 0, y: 18, duration: .55, stagger: .075, ease: 'power2.out',
          clearProps: 'opacity,visibility,transform',
          scrollTrigger: { trigger: group, start: 'top 90%', once: true }
        });
      });
    });

    window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
  } catch (error) {
    // Animation errors never prevent the public page from remaining readable.
    console.warn('TravelGuard motion enhancements disabled:', error);
    ScrollTrigger.getAll().forEach((trigger) => trigger.kill());
    gsap.killTweensOf('*');
    document.querySelectorAll('.pub-hero__copy,.pub-hero-panel,.pub-page-hero .tg-container').forEach((element) => {
      element.style.removeProperty('opacity');
      element.style.removeProperty('visibility');
      element.style.removeProperty('transform');
    });
  }
})();
