/* TRAVELGUARD - landing.js (Phase 2B)
 *
 * Hero search PREVIEW. There is no search backend yet, so this only matches the
 * featured sample destinations already on the page and scrolls to the match.
 * The status message says so explicitly. Real search arrives in a later phase.
 *
 * Also: a shorter search placeholder on small screens, and a scroll-aware
 * highlight for the header navigation (Home / Destinations / About).
 */
(() => {
  'use strict';

  initSearchPreview();
  initNavHighlight();

  /* ---------- Hero search preview ---------- */
  function initSearchPreview() {
    const form = document.querySelector('[data-hero-search]');
    if (!form) return;

    const input = form.querySelector('input[name="q"]');
    const status = form.querySelector('[data-search-status]');
    const cards = Array.from(document.querySelectorAll('[data-destination-card]'));
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let highlightTimer = null;

    const say = (message) => {
      if (status) status.textContent = message; // textContent only: user input is never parsed as HTML
    };

    const clearHighlight = () => cards.forEach((card) => card.classList.remove('is-highlighted'));

    const search = () => {
      const query = (input.value || '').trim().toLowerCase();
      clearHighlight();
      window.clearTimeout(highlightTimer);

      if (!query) {
        say('Type a destination to preview, for example Tokyo.');
        return;
      }

      const match = cards.find((card) => (card.dataset.name || '').includes(query));
      if (!match) {
        say('\u201C' + input.value.trim() + '\u201D is not one of the featured sample destinations. Full destination search arrives in a later phase.');
        return;
      }

      const name = match.querySelector('h3');
      say('Showing ' + (name ? name.textContent : 'the destination') + ' in the featured destinations (sample data). Full search arrives in a later phase.');
      match.classList.add('is-highlighted');
      match.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
      highlightTimer = window.setTimeout(clearHighlight, 3500);
    };

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      search();
    });

    form.querySelectorAll('[data-chip]').forEach((chip) => {
      chip.addEventListener('click', () => {
        input.value = chip.dataset.chip || '';
        search();
      });
    });

    input.addEventListener('input', () => {
      if (!input.value) {
        say('');
        clearHighlight();
      }
    });

    // Long placeholder is cut off on narrow screens, so use a shorter one there.
    if (window.matchMedia) {
      const fullPlaceholder = input.getAttribute('placeholder') || '';
      const narrow = window.matchMedia('(max-width: 620px)');
      const setPlaceholder = () => input.setAttribute('placeholder', narrow.matches ? 'Search a destination' : fullPlaceholder);
      setPlaceholder();
      if (narrow.addEventListener) narrow.addEventListener('change', setPlaceholder);
      else narrow.addListener(setPlaceholder);
    }
  }

  /* ---------- Header navigation: highlight the section in view ---------- */
  function initNavHighlight() {
    if (!('IntersectionObserver' in window)) return;

    const links = Array.from(document.querySelectorAll('.primary-nav .nav-link, .drawer__nav .nav-link'))
      .filter((link) => !link.hasAttribute('data-soon'));
    if (!links.length) return;

    // Nav key of each link: '' = Home, '#destinations', '#about'.
    const keyOf = (link) => {
      const href = link.getAttribute('href') || '';
      const i = href.indexOf('#');
      return i === -1 ? '' : href.slice(i);
    };

    // Which nav item each page section belongs to.
    const sections = [
      ['.lp-hero', ''],
      ['#risk-categories', ''],
      ['#how-it-works', ''],
      ['#destinations', '#destinations'],
      ['#about', '#about'],
      ['.lp-cta-section', '#about'],
    ].map(([selector, key]) => ({ el: document.querySelector(selector), key })).filter((item) => item.el);

    let current = null;
    const apply = (key) => {
      if (key === current) return;
      current = key;
      links.forEach((link) => {
        if (keyOf(link) === key) link.setAttribute('aria-current', key === '' ? 'page' : 'location');
        else link.removeAttribute('aria-current');
      });
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const match = sections.find((item) => item.el === entry.target);
        if (match) apply(match.key);
      });
    }, { rootMargin: '-35% 0px -60% 0px', threshold: 0 });

    sections.forEach((item) => observer.observe(item.el));
  }
})();
