/* TRAVELGUARD - app-shell.js (Phase 2C)
 *
 * Behaviour for the application layout (sidebar + topbar). Dropdowns live in components.js.
 *  - desktop: collapsible sidebar, remembered in the tg_sidebar cookie
 *  - mobile: sidebar as a left drawer (focus trap, Escape, overlay, inert when closed)
 *  - global search PREVIEW (no backend yet)
 */
(() => {
  'use strict';

  const shell = document.querySelector('[data-app-shell]');
  if (!shell) return;

  const doc = document.documentElement;
  const sidebar = shell.querySelector('[data-app-sidebar]');
  const overlay = shell.querySelector('[data-app-overlay]');
  const openButton = document.querySelector('[data-sidebar-open]');
  const closeButton = sidebar ? sidebar.querySelector('[data-sidebar-close]') : null;
  const collapseButton = sidebar ? sidebar.querySelector('[data-sidebar-collapse]') : null;
  const desktop = window.matchMedia('(min-width: 1024px)');
  const basePath = (window.TravelGuard && window.TravelGuard.basePath) || '';

  /* ---------- Sidebar: collapse (desktop) ---------- */
  const navLinks = () => (sidebar ? Array.from(sidebar.querySelectorAll('.app-nav__link')) : []);

  const setCollapsed = (collapsed, remember = true) => {
    shell.classList.toggle('is-collapsed', collapsed);
    if (collapseButton) collapseButton.setAttribute('aria-expanded', collapsed ? 'false' : 'true');

    // Native tooltips for the icon-only state.
    navLinks().forEach((link) => {
      const label = link.dataset.label;
      if (collapsed && label && !link.hasAttribute('data-soon')) link.setAttribute('title', label);
      else if (!link.hasAttribute('data-soon')) link.removeAttribute('title');
    });

    if (remember) {
      try {
        document.cookie = 'tg_sidebar=' + (collapsed ? 'collapsed' : 'expanded')
          + '; path=' + (basePath || '/') + '; max-age=31536000; SameSite=Lax';
      } catch (error) { /* cookies unavailable: the preference just is not remembered */ }
    }
  };

  if (collapseButton) {
    collapseButton.addEventListener('click', () => setCollapsed(!shell.classList.contains('is-collapsed')));
  }

  /* ---------- Sidebar: drawer (mobile) ---------- */
  const isOpen = () => sidebar.classList.contains('is-open');
  const focusables = () => Array.from(sidebar.querySelectorAll('a[href], button:not([disabled])'))
    .filter((el) => el.offsetParent !== null && !el.hasAttribute('data-sidebar-collapse'));

  const openDrawer = () => {
    if (!sidebar || isOpen() || desktop.matches) return;
    sidebar.removeAttribute('inert');
    sidebar.classList.add('is-open');
    if (overlay) overlay.classList.add('is-open');
    doc.classList.add('app-nav-open');
    if (openButton) openButton.setAttribute('aria-expanded', 'true');
    (closeButton || focusables()[0] || sidebar).focus();
  };

  const closeDrawer = (restoreFocus = true) => {
    if (!sidebar || !isOpen()) return;
    sidebar.classList.remove('is-open');
    if (overlay) overlay.classList.remove('is-open');
    doc.classList.remove('app-nav-open');
    sidebar.setAttribute('inert', '');
    if (openButton) openButton.setAttribute('aria-expanded', 'false');
    if (restoreFocus && openButton) openButton.focus();
  };

  // Closed drawer must not be reachable by keyboard; on desktop the sidebar is always live.
  const syncViewport = () => {
    if (!sidebar) return;
    if (desktop.matches) {
      closeDrawer(false);
      sidebar.removeAttribute('inert');
    } else if (!isOpen()) {
      sidebar.setAttribute('inert', '');
    }
  };
  syncViewport();
  if (desktop.addEventListener) desktop.addEventListener('change', syncViewport);
  else desktop.addListener(syncViewport);

  if (openButton) openButton.addEventListener('click', () => (isOpen() ? closeDrawer() : openDrawer()));
  if (closeButton) closeButton.addEventListener('click', () => closeDrawer());
  if (overlay) overlay.addEventListener('click', () => closeDrawer());
  if (sidebar) {
    sidebar.addEventListener('click', (event) => {
      const link = event.target.closest('a');
      if (link && !link.hasAttribute('data-soon')) closeDrawer(false);
    });
  }

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !event.defaultPrevented) {   // components.js handles open dropdowns first
      if (sidebar && isOpen()) {
        event.preventDefault();
        closeDrawer();
        return;
      }
    }

    // Keep Tab inside the open mobile drawer.
    if (event.key === 'Tab' && sidebar && isOpen()) {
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

  /* ---------- Global search preview ---------- */
  const search = document.querySelector('[data-app-search]');
  if (search) {
    const hint = search.querySelector('[data-app-search-hint]');
    let timer = null;
    search.addEventListener('submit', (event) => {
      event.preventDefault();
      const message = 'Destination search arrives in a later phase.';
      if (hint) hint.textContent = message;
      document.dispatchEvent(new CustomEvent('tg:soon', { detail: { label: 'Search', message } }));
      window.clearTimeout(timer);
      timer = window.setTimeout(() => { if (hint) hint.textContent = ''; }, 4000);
    });
  }
})();
