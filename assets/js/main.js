/* TRAVELGUARD - main.js (Phase 2A) */
(() => {
  'use strict';

  const doc = document.documentElement;
  const body = document.body;
  window.TravelGuard = Object.freeze({ basePath: body.dataset.basePath || '' });

  /* ---------- Header: scrolled state ---------- */
  const header = document.querySelector('[data-header]');
  const onScroll = () => {
    if (header) header.classList.toggle('is-scrolled', window.scrollY > 8);
  };
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ---------- Mobile drawer ---------- */
  initDrawer();

  function initDrawer() {
    const toggle = document.querySelector('[data-nav-toggle]');
    const drawer = document.querySelector('[data-drawer]');
    const overlay = document.querySelector('[data-drawer-overlay]');
    if (!toggle || !drawer) return;

    const closeButton = drawer.querySelector('[data-drawer-close]');
    const desktop = window.matchMedia('(min-width: 1100px)');
    const isOpen = () => drawer.classList.contains('is-open');
    const focusables = () => Array.from(drawer.querySelectorAll('a[href], button:not([disabled])'));

    const open = () => {
      if (isOpen()) return;
      drawer.removeAttribute('inert');
      drawer.classList.add('is-open');
      if (overlay) overlay.classList.add('is-open');
      doc.classList.add('drawer-open');
      toggle.setAttribute('aria-expanded', 'true');
      (closeButton || focusables()[0] || drawer).focus();
    };

    const close = (restoreFocus = true) => {
      if (!isOpen()) return;
      drawer.classList.remove('is-open');
      if (overlay) overlay.classList.remove('is-open');
      doc.classList.remove('drawer-open');
      drawer.setAttribute('inert', '');
      toggle.setAttribute('aria-expanded', 'false');
      if (restoreFocus) toggle.focus();
    };

    toggle.addEventListener('click', () => (isOpen() ? close() : open()));
    if (closeButton) closeButton.addEventListener('click', () => close());
    if (overlay) overlay.addEventListener('click', () => close());

    drawer.addEventListener('click', (event) => {
      const link = event.target.closest('a');
      // Real links close the drawer; disabled "soon" links leave it open.
      if (link && !link.hasAttribute('data-soon')) close(false);
    });

    document.addEventListener('keydown', (event) => {
      if (!isOpen()) return;

      if (event.key === 'Escape') {
        event.preventDefault();
        close();
        return;
      }

      if (event.key === 'Tab') {
        const items = focusables();
        if (!items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
    });

    const onViewportChange = (event) => {
      if (event.matches) close(false);
    };
    if (desktop.addEventListener) desktop.addEventListener('change', onViewportChange);
    else desktop.addListener(onViewportChange);
  }

  /* ---------- Links to pages that do not exist yet ---------- */
  const liveRegion = document.querySelector('[data-live-region]');
  document.addEventListener('click', (event) => {
    const target = event.target.closest('[data-soon]');
    if (!target) return;

    event.preventDefault();
    // Prefer an explicit label: link text can include extra pieces such as the "Soon" pill.
    const label = (target.getAttribute('aria-label') || target.dataset.label || target.textContent || '').replace(/\s+/g, ' ').trim();
    const message = (label || 'This page') + ' is coming soon.';

    if (liveRegion) liveRegion.textContent = message;
    // components.js listens for this event and shows a short toast.
    document.dispatchEvent(new CustomEvent('tg:soon', { detail: { label, message } }));
  });

  /* ---------- Reveal on scroll (Phase 1 markup; replaced by GSAP in Phase 2B) ---------- */
  const revealItems = document.querySelectorAll('[data-reveal]');
  if ('IntersectionObserver' in window && revealItems.length) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    revealItems.forEach((el) => observer.observe(el));
  } else {
    revealItems.forEach((el) => el.classList.add('is-visible'));
  }

  /* ---------- System status panel (calls api/health.php) ---------- */
  const panel = document.querySelector('[data-system-status]');
  if (panel) initStatusPanel(panel);

  function initStatusPanel(root) {
    const list = root.querySelector('[data-status-list]');
    const summary = root.querySelector('[data-status-summary]');
    const refresh = root.querySelector('[data-status-refresh]');
    const endpoint = root.dataset.healthUrl;
    if (!list || !summary || !endpoint) return;

    const text = (tag, className, value) => {
      const el = document.createElement(tag);
      el.className = className;
      el.textContent = value; // textContent only: never inject server data as HTML
      return el;
    };

    const buildItem = (check) => {
      const li = document.createElement('li');
      li.className = 'status-item ' + (check.ok ? 'is-ok' : 'is-fail');

      const dot = text('span', 'status-item__dot', '');
      const bodyEl = document.createElement('div');
      bodyEl.className = 'status-item__body';
      bodyEl.appendChild(text('div', 'status-item__label', check.label));
      if (check.detail) bodyEl.appendChild(text('div', 'status-item__detail', check.detail));
      if (check.hint) bodyEl.appendChild(text('div', 'status-item__hint', 'Fix: ' + check.hint));

      li.append(dot, bodyEl, text('span', 'status-item__state', check.ok ? 'Pass' : 'Fail'));
      return li;
    };

    const setSummary = (label, state) => {
      summary.textContent = label;
      summary.className = 'pill' + (state ? ' pill--' + state : '');
    };

    const run = async () => {
      setSummary('Checking\u2026');
      if (refresh) refresh.disabled = true;

      try {
        const response = await fetch(endpoint, {
          headers: { Accept: 'application/json' },
          cache: 'no-store',
          credentials: 'same-origin',
        });
        const data = await response.json(); // 503 responses also carry JSON
        if (!data || !Array.isArray(data.checks)) throw new Error('Unexpected response');

        list.replaceChildren(...data.checks.map(buildItem));
        const failed = data.checks.filter((c) => !c.ok).length;
        setSummary(
          failed === 0 ? 'All systems operational' : failed + (failed === 1 ? ' check failing' : ' checks failing'),
          failed === 0 ? 'ok' : 'fail'
        );
      } catch (error) {
        list.replaceChildren(buildItem({ ok: false, label: 'Health endpoint unreachable', hint: 'Open api/health.php directly and check the browser console.' }));
        setSummary('Unreachable', 'fail');
      } finally {
        if (refresh) refresh.disabled = false;
      }
    };

    if (refresh) refresh.addEventListener('click', run);
    run();
  }
})();
