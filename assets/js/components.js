/* TRAVELGUARD - components.js (Phase 2D)
 *
 * Behaviour for the shared UI components documented on components.php and used
 * across the landing page and dashboard. Everything is driven by data-* attributes:
 *
 *   dropdowns   [data-dropdown] > [data-dropdown-toggle] + [data-dropdown-panel]   (panel role="menu" = arrow-key menu)
 *   modals      <dialog class="modal" id="x">   opened by [data-modal-open="x"], closed by [data-modal-close]
 *   toasts      [data-toast="success|error|warning|info"]  or  window.TGComponents.toast({...})
 *   tabs        [data-tabs]
 *   tooltips    [data-tooltip="text"]
 *   alerts      [data-alert-dismiss], [data-alerts-reset]
 *   forms       [data-validate-form], [data-toggle-password], [data-demo-loading], [data-filter-input]
 *
 * Every module is independent: if one fails the others (and the page) keep working.
 * Nothing here talks to a server. All content is demonstration content.
 */
(() => {
  'use strict';

  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const doc = document.documentElement;
  const $ = (selector, scope = document) => scope.querySelector(selector);
  const $$ = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));
  const run = (name, fn) => {
    try { fn(); } catch (error) { console.warn('TravelGuard components: ' + name + ' unavailable.', error); }
  };

  let uid = 0;
  const nextId = (prefix) => prefix + '-' + (++uid);

  /* Static icon markup for generated UI (toasts). Paths match includes/icons.php. */
  const ICONS = {
    info: '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
    success: '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
    warning: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    error: '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
    close: '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
  };
  const svg = (name, extraClass = '') =>
    '<svg class="icon ' + extraClass + '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + ICONS[name] + '</svg>';

  /* ======================================================================
     Toasts
     ====================================================================== */
  const TOAST_MAX = 3;
  // Informational messages leave on their own after about 4 seconds; problems stay a little longer.
  const TOAST_DURATION = { info: 4000, success: 4000, warning: 6000, error: 8000 };
  let toastRegion = null;

  function getToastRegion() {
    if (toastRegion && document.body.contains(toastRegion)) return toastRegion;
    toastRegion = document.createElement('div');
    toastRegion.className = 'toast-region';
    toastRegion.setAttribute('role', 'region');
    toastRegion.setAttribute('aria-label', 'Messages');
    document.body.appendChild(toastRegion);
    return toastRegion;
  }

  function removeToast(el) {
    if (!el || !el.parentNode || el.classList.contains('is-leaving')) return;
    window.clearTimeout(el._timer);
    el.classList.add('is-leaving');
    const done = () => el.remove();
    if (reduceMotion) done();
    else {
      el.addEventListener('transitionend', (event) => { if (event.target === el && event.propertyName === 'max-height') done(); });
      window.setTimeout(done, 500); // safety net if the transition never fires
    }
  }

  /**
   * Show a toast. options:
   *   type      success | error | warning | info
   *   title, message
   *   duration  ms, 0 = stays until dismissed (default depends on type)
   *   compact   smaller, single-line style
   *   group     only one toast per group is shown (a new one replaces the old one)
   *   silent    hide from assistive tech (use when the text is announced elsewhere)
   */
  function toast(options = {}) {
    const type = ['success', 'error', 'warning', 'info'].includes(options.type) ? options.type : 'info';
    const region = getToastRegion();
    const key = (options.title || '') + '|' + (options.message || '');
    const live = () => $$('.toast', region).filter((t) => !t.classList.contains('is-leaving'));

    // A repeated message does not stack: the existing one stays and its timer restarts.
    const duplicate = live().find((t) => t.dataset.key === key);
    if (duplicate) {
      if (duplicate._restart) duplicate._restart();
      return duplicate;
    }
    if (options.group) live().filter((t) => t.dataset.group === options.group).forEach(removeToast);

    const el = document.createElement('div');
    el.className = 'toast toast--' + type + (options.compact ? ' toast--compact' : '');
    el.dataset.key = key;
    if (options.group) el.dataset.group = options.group;
    if (options.silent) el.setAttribute('aria-hidden', 'true');
    else el.setAttribute('role', type === 'error' || type === 'warning' ? 'alert' : 'status');

    const icon = document.createElement('span');
    icon.innerHTML = svg(type, 'toast__icon');

    const body = document.createElement('div');
    if (options.title) {
      const title = document.createElement('p');
      title.className = 'toast__title';
      title.textContent = options.title;
      body.appendChild(title);
    }
    if (options.message) {
      const message = document.createElement('p');
      message.className = 'toast__text';
      message.textContent = options.message;
      body.appendChild(message);
    }

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast__close';
    close.setAttribute('aria-label', 'Dismiss message');
    close.innerHTML = svg('close');
    close.addEventListener('click', () => removeToast(el));

    el.append(icon.firstChild, body, close);
    region.appendChild(el);

    // At most three are visible: the oldest leaves first.
    live().slice(0, -TOAST_MAX).forEach(removeToast);

    // Auto-dismiss, paused while the pointer or keyboard focus is on the toast.
    const duration = options.duration === undefined ? TOAST_DURATION[type] : options.duration;
    if (duration > 0) {
      const start = () => { window.clearTimeout(el._timer); el._timer = window.setTimeout(() => removeToast(el), duration); };
      el._restart = start;
      el.addEventListener('mouseenter', () => window.clearTimeout(el._timer));
      el.addEventListener('mouseleave', start);
      el.addEventListener('focusin', () => window.clearTimeout(el._timer));
      el.addEventListener('focusout', start);
      start();
    }
    return el;
  }

  const clearToasts = () => $$('.toast').forEach(removeToast);

  /* ======================================================================
     Dropdowns (disclosure panels and arrow-key menus)
     ====================================================================== */
  function initDropdowns() {
    const dropdowns = $$('[data-dropdown]');
    if (!dropdowns.length) return;

    const items = (panel) => $$('[role="menuitem"]:not([aria-disabled="true"]):not([disabled])', panel);
    const isMenu = (panel) => panel && panel.getAttribute('role') === 'menu';

    // Keep the panel inside the viewport. data-align="start" means "prefer the trigger's left edge".
    const place = (dropdown, panel) => {
      if (window.getComputedStyle(panel).position === 'fixed') return; // phone layout positions it itself
      panel.style.left = panel.style.right = panel.style.width = '';
      const margin = 8;
      const vw = window.innerWidth;
      const dropdownRect = dropdown.getBoundingClientRect();
      const natural = panel.offsetWidth;
      const width = Math.min(natural, vw - 2 * margin);
      if (width < natural) panel.style.width = width + 'px';
      let left = dropdown.dataset.align === 'start' ? dropdownRect.left : dropdownRect.right - width;
      left = Math.max(margin, Math.min(left, vw - margin - width));
      panel.style.right = 'auto';
      panel.style.left = Math.round(left - dropdownRect.left) + 'px';
    };

    const setOpen = (dropdown, open, { focus = null } = {}) => {
      const toggle = $('[data-dropdown-toggle]', dropdown);
      const panel = $('[data-dropdown-panel]', dropdown);
      dropdown.classList.toggle('is-open', open);
      if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open && panel) {
        place(dropdown, panel);
        if (focus === 'first' || (focus === null && isMenu(panel))) {
          const list = items(panel);
          if (list.length) window.setTimeout(() => list[0].focus(), 0);
        } else if (focus === 'last') {
          const list = items(panel);
          if (list.length) window.setTimeout(() => list[list.length - 1].focus(), 0);
        }
      }
      if (!open && focus === 'toggle' && toggle) toggle.focus();
    };

    const closeAll = (except = null) => dropdowns.forEach((d) => {
      if (d !== except && d.classList.contains('is-open')) setOpen(d, false);
    });

    dropdowns.forEach((dropdown) => {
      const toggle = $('[data-dropdown-toggle]', dropdown);
      const panel = $('[data-dropdown-panel]', dropdown);
      if (!toggle || !panel) return;
      if (isMenu(panel)) items(panel).forEach((item) => { item.tabIndex = -1; }); // arrows move focus; Tab leaves the menu

      toggle.addEventListener('click', () => {
        const willOpen = !dropdown.classList.contains('is-open');
        closeAll(dropdown);
        setOpen(dropdown, willOpen);
      });

      toggle.addEventListener('keydown', (event) => {
        if (!isMenu(panel)) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
          event.preventDefault();
          closeAll(dropdown);
          setOpen(dropdown, true, { focus: event.key === 'ArrowDown' ? 'first' : 'last' });
        }
      });

      panel.addEventListener('keydown', (event) => {
        if (!isMenu(panel)) return;
        const list = items(panel);
        const index = list.indexOf(document.activeElement);
        let target = null;
        if (event.key === 'ArrowDown') target = list[(index + 1) % list.length];
        else if (event.key === 'ArrowUp') target = list[(index - 1 + list.length) % list.length];
        else if (event.key === 'Home') target = list[0];
        else if (event.key === 'End') target = list[list.length - 1];
        if (target) {
          event.preventDefault();
          target.focus();
        }
      });

      // Leaving the dropdown with Tab closes it.
      dropdown.addEventListener('focusout', (event) => {
        if (dropdown.classList.contains('is-open') && event.relatedTarget && !dropdown.contains(event.relatedTarget)) {
          setOpen(dropdown, false);
        }
      });

      // Choosing a real action or link closes the menu and returns focus to its button.
      panel.addEventListener('click', (event) => {
        const target = event.target.closest('a, button');
        if (target && !target.hasAttribute('data-soon') && panel.contains(target)) {
          setOpen(dropdown, false, { focus: 'toggle' });
        }
      });
    });

    document.addEventListener('click', (event) => {
      if (!event.target.closest('[data-dropdown]')) closeAll();
    });

    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      const open = dropdowns.find((d) => d.classList.contains('is-open'));
      if (open) {
        event.preventDefault(); // tells other Escape handlers (mobile drawer) this key is used
        setOpen(open, false, { focus: 'toggle' });
      }
    });

    window.addEventListener('resize', () => closeAll());
  }

  /* ======================================================================
     Modals (native <dialog>)
     ====================================================================== */
  function initModals() {
    const openers = new WeakMap();

    const open = (dialog, opener) => {
      if (!dialog || dialog.open) return;
      openers.set(dialog, opener || document.activeElement);
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else dialog.setAttribute('open', ''); // very old browsers: shown, but without focus trapping
      doc.classList.add('modal-open');
    };

    const close = (dialog, returnValue = '') => {
      if (!dialog || !dialog.open) return;
      if (typeof dialog.close === 'function') dialog.close(returnValue);
      else dialog.removeAttribute('open');
    };

    document.addEventListener('click', (event) => {
      const opener = event.target.closest('[data-modal-open]');
      if (opener) {
        open(document.getElementById(opener.dataset.modalOpen), opener);
        return;
      }
      const closer = event.target.closest('[data-modal-close]');
      if (closer) {
        const dialog = closer.closest('dialog');
        const confirmed = closer.hasAttribute('data-modal-confirm');
        close(dialog, confirmed ? 'confirm' : 'cancel');
        if (confirmed && closer.dataset.toastTitle) {
          toast({ type: closer.dataset.toastType || 'success', title: closer.dataset.toastTitle, message: closer.dataset.toastMessage || '' });
        }
        return;
      }
      // Click on the backdrop (the <dialog> element itself) closes dismissible dialogs.
      if (event.target.matches && event.target.matches('dialog.modal') && event.target.dataset.dismissible !== 'false') {
        close(event.target, 'dismiss');
      }
    });

    $$('dialog.modal').forEach((dialog) => {
      dialog.addEventListener('close', () => {
        if (!$$('dialog.modal[open]').length) doc.classList.remove('modal-open');
        const opener = openers.get(dialog);
        if (opener && document.body.contains(opener)) opener.focus();
      });
    });
  }

  /* ======================================================================
     Tabs
     ====================================================================== */
  function initTabs() {
    $$('[data-tabs]').forEach((root) => {
      const tabs = $$('[role="tab"]', root);
      const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));
      if (!tabs.length) return;

      const select = (index, focus = false) => {
        tabs.forEach((tab, i) => {
          const active = i === index;
          tab.setAttribute('aria-selected', active ? 'true' : 'false');
          tab.tabIndex = active ? 0 : -1;
          if (panels[i]) panels[i].hidden = !active;
        });
        if (focus) tabs[index].focus();
      };

      tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => select(i));
        tab.addEventListener('keydown', (event) => {
          let next = null;
          if (event.key === 'ArrowRight') next = (i + 1) % tabs.length;
          else if (event.key === 'ArrowLeft') next = (i - 1 + tabs.length) % tabs.length;
          else if (event.key === 'Home') next = 0;
          else if (event.key === 'End') next = tabs.length - 1;
          if (next !== null) {
            event.preventDefault();
            select(next, true);
          }
        });
      });

      const current = tabs.findIndex((tab) => tab.getAttribute('aria-selected') === 'true');
      select(current === -1 ? 0 : current);
    });
  }

  /* ======================================================================
     Tooltips (one shared element, linked with aria-describedby while visible)
     ====================================================================== */
  function initTooltips() {
    const triggers = () => $$('[data-tooltip]');
    if (!triggers().length) return;

    const tip = document.createElement('div');
    tip.className = 'tooltip';
    tip.id = 'tg-tooltip';
    tip.setAttribute('role', 'tooltip');
    document.body.appendChild(tip);

    let current = null;
    let showTimer = null;

    const position = (trigger) => {
      const gap = 8;
      const t = trigger.getBoundingClientRect();
      const w = tip.offsetWidth;
      const h = tip.offsetHeight;
      let top = t.top - h - gap;
      if (top < 8) top = t.bottom + gap;                 // flip below when there is no room above
      let left = t.left + t.width / 2 - w / 2;
      left = Math.max(8, Math.min(left, window.innerWidth - w - 8));
      tip.style.top = Math.round(top) + 'px';
      tip.style.left = Math.round(left) + 'px';
    };

    const show = (trigger) => {
      window.clearTimeout(showTimer);
      current = trigger;
      tip.textContent = trigger.dataset.tooltip;
      trigger.setAttribute('aria-describedby', tip.id);
      position(trigger);
      tip.classList.add('is-visible');
    };

    const hide = () => {
      window.clearTimeout(showTimer);
      tip.classList.remove('is-visible');
      if (current) current.removeAttribute('aria-describedby');
      current = null;
    };

    const delayedShow = (trigger) => {
      window.clearTimeout(showTimer);
      showTimer = window.setTimeout(() => show(trigger), reduceMotion ? 0 : 120);
    };

    document.addEventListener('mouseover', (event) => {
      const trigger = event.target.closest && event.target.closest('[data-tooltip]');
      if (trigger && trigger !== current) delayedShow(trigger);
    });
    document.addEventListener('mouseout', (event) => {
      const trigger = event.target.closest && event.target.closest('[data-tooltip]');
      if (trigger && !trigger.contains(event.relatedTarget)) hide();
    });
    document.addEventListener('focusin', (event) => {
      const trigger = event.target.closest && event.target.closest('[data-tooltip]');
      if (trigger) show(trigger);
    });
    document.addEventListener('focusout', (event) => {
      if (event.target.closest && event.target.closest('[data-tooltip]')) hide();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && current) hide(); // dismissable without moving focus (WCAG 1.4.13)
    });
    document.addEventListener('click', hide, true);
    window.addEventListener('scroll', hide, { passive: true });
    window.addEventListener('resize', hide);
  }

  /* ======================================================================
     Alerts (dismiss and restore)
     ====================================================================== */
  function initAlerts() {
    document.addEventListener('click', (event) => {
      const dismiss = event.target.closest('[data-alert-dismiss]');
      if (dismiss) {
        const alert = dismiss.closest('.alert');
        if (!alert) return;
        const group = alert.parentElement;
        const finish = () => {
          alert.hidden = true;
          alert.classList.remove('is-leaving');
          // Keep keyboard focus somewhere sensible: the next alert's close button, else the restore button.
          const nextClose = group && $$('.alert:not([hidden]) [data-alert-dismiss]', group)[0];
          const restore = group && group.parentElement && $('[data-alerts-reset]', group.parentElement);
          const target = nextClose || restore;
          if (target) target.focus();
        };
        if (reduceMotion) finish();
        else {
          alert.classList.add('is-leaving');
          window.setTimeout(finish, 220);
        }
        return;
      }
      const reset = event.target.closest('[data-alerts-reset]');
      if (reset) {
        const scope = reset.closest('[data-alerts]') || document;
        $$('.alert[hidden]', scope).forEach((alert) => { alert.hidden = false; });
        toast({ type: 'info', title: 'Alerts restored', message: 'The sample alerts are visible again.', duration: 2500 });
      }
    });
  }

  /* ======================================================================
     Forms: validation demo, password toggle, loading button, switch, filter
     ====================================================================== */
  function initForms() {
    // --- Validation demo (client-side only; nothing is sent or stored) ---
    const rules = {
      required: (value, el) => (el.type === 'checkbox' ? el.checked : value.trim() !== '') || (el.dataset.msgRequired || 'This field is required.'),
      email: (value) => value === '' || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value) || 'Enter a valid email address, for example name@example.com.',
      minlength: (value, el) => value === '' || value.length >= Number(el.dataset.minlength) || 'Use at least ' + el.dataset.minlength + ' characters.',
    };

    const validateField = (el) => {
      const field = el.closest('.field');
      const error = field && $('.field-error', field);
      if (!field || !error) return true;
      let message = '';
      const checks = (el.dataset.rules || '').split(' ').filter(Boolean);
      for (const name of checks) {
        const result = rules[name] ? rules[name](el.value || '', el) : true;
        if (result !== true) { message = result; break; }
      }
      const helper = $('.help', field);
      const describedBy = [helper && helper.id, error.id].filter(Boolean);
      if (message) {
        error.textContent = message;
        error.hidden = false;
        el.setAttribute('aria-invalid', 'true');
        field.classList.add('field--error');
        el.setAttribute('aria-describedby', describedBy.join(' '));
      } else {
        error.textContent = '';
        error.hidden = true;
        el.removeAttribute('aria-invalid');
        field.classList.remove('field--error');
        el.setAttribute('aria-describedby', helper ? helper.id : '');
        if (!helper) el.removeAttribute('aria-describedby');
      }
      return !message;
    };

    const clearField = (el) => {
      const field = el.closest('.field');
      const error = field && $('.field-error', field);
      const helper = field && $('.help', field);
      if (error) { error.textContent = ''; error.hidden = true; }
      el.removeAttribute('aria-invalid');
      if (field) field.classList.remove('field--error');
      if (helper) el.setAttribute('aria-describedby', helper.id); else el.removeAttribute('aria-describedby');
    };

    $$('[data-validate-form]').forEach((form) => {
      const controls = $$('[data-rules]', form);
      controls.forEach((el) => {
        el.addEventListener('blur', () => validateField(el));
        el.addEventListener('input', () => { if (el.getAttribute('aria-invalid') === 'true') validateField(el); });
        el.addEventListener('change', () => { if (el.type === 'checkbox') validateField(el); });
      });
      form.addEventListener('submit', (event) => {
        event.preventDefault();
        const results = controls.map(validateField);
        const firstInvalid = controls.find((el) => el.getAttribute('aria-invalid') === 'true');
        if (firstInvalid) {
          firstInvalid.focus();
          toast({ type: 'error', title: 'Please check the form', message: 'Some fields need attention.' });
        } else if (results.every(Boolean)) {
          toast({ type: 'success', title: 'Form is valid', message: 'Demo only: nothing was sent or saved.' });
          form.reset();
          controls.forEach(clearField);
        }
      });
    });

    // --- Password show/hide ---
    document.addEventListener('click', (event) => {
      const button = event.target.closest('[data-toggle-password]');
      if (!button) return;
      const input = document.getElementById(button.dataset.togglePassword);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.setAttribute('aria-pressed', show ? 'true' : 'false');
      button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      button.classList.toggle('is-on', show);
    });

    // --- Loading button demo ---
    document.addEventListener('click', (event) => {
      const button = event.target.closest('[data-demo-loading]');
      if (!button || button.classList.contains('is-loading')) return;
      const label = $('.btn__label', button);
      const original = label ? label.textContent : '';
      button.classList.add('is-loading');
      button.setAttribute('aria-busy', 'true');
      button.setAttribute('aria-disabled', 'true');
      if (label) label.textContent = 'Saving\u2026';
      window.setTimeout(() => {
        button.classList.remove('is-loading');
        button.removeAttribute('aria-busy');
        button.removeAttribute('aria-disabled');
        if (label) label.textContent = original;
        toast({ type: 'success', title: 'Saved (demo)', message: 'Nothing was stored. This only shows the loading state.', duration: 3500 });
      }, reduceMotion ? 600 : 1800);
    });

    // --- Switch: mirror the state in a visible label ---
    $$('[data-switch-output]').forEach((output) => {
      const input = document.getElementById(output.dataset.switchOutput);
      if (!input) return;
      const update = () => { output.textContent = input.checked ? 'On' : 'Off'; };
      input.addEventListener('change', update);
      update();
    });

    // --- Live filter -> "no search results" state ---
    $$('[data-filter-input]').forEach((input) => {
      const root = input.closest('[data-filter]');
      if (!root) return;
      const items = $$('[data-filter-list] > li', root);
      const empty = $('[data-filter-empty]', root);
      const term = $('[data-filter-term]', root);
      const status = $('[data-filter-status]', root);
      const apply = () => {
        const query = input.value.trim().toLowerCase();
        let visible = 0;
        items.forEach((li) => {
          const match = li.textContent.toLowerCase().includes(query);
          li.hidden = !match;
          if (match) visible += 1;
        });
        if (empty) empty.hidden = visible !== 0;
        if (term) term.textContent = input.value.trim();
        if (status) status.textContent = visible === 0 ? 'No results.' : visible + (visible === 1 ? ' result.' : ' results.');
      };
      input.addEventListener('input', apply);
      $$('[data-filter-clear]', root).forEach((button) => button.addEventListener('click', () => {
        input.value = '';
        apply();
        input.focus();
      }));
      apply();
    });
  }

  /* ======================================================================
     Toast triggers + "coming soon" feedback
     ====================================================================== */
  function initToastTriggers() {
    document.addEventListener('click', (event) => {
      const trigger = event.target.closest('[data-toast]');
      if (trigger) {
        toast({
          type: trigger.dataset.toast,
          title: trigger.dataset.toastTitle || '',
          message: trigger.dataset.toastMessage || '',
          duration: trigger.dataset.toastDuration ? Number(trigger.dataset.toastDuration) : undefined,
        });
        return;
      }
      if (event.target.closest('[data-toast-clear]')) clearToasts();
    });

    // main.js and app-shell.js dispatch "tg:soon" for links to pages that do not exist yet.
    document.addEventListener('tg:soon', (event) => {
      const detail = event.detail || {};
      // One short, compact message at a time; it replaces the previous "coming soon" toast instead of stacking.
      toast({ type: 'info', message: detail.message || 'This page is coming soon.', compact: true, group: 'soon', silent: true });
    });
  }

  /* ======================================================================
     Documentation page: highlight the current section in the contents list
     ====================================================================== */
  function initToc() {
    const toc = $('[data-toc]');
    if (!toc || !('IntersectionObserver' in window)) return;
    const links = $$('a[href^="#"]', toc);
    const byId = new Map(links.map((a) => [a.getAttribute('href').slice(1), a]));
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        links.forEach((a) => a.removeAttribute('aria-current'));
        const link = byId.get(entry.target.id);
        if (link) link.setAttribute('aria-current', 'location');
      });
    }, { rootMargin: '-20% 0px -70% 0px', threshold: 0 });
    byId.forEach((_, id) => { const section = document.getElementById(id); if (section) observer.observe(section); });
  }

  /* ---------- Public API + start ---------- */
  window.TGComponents = Object.freeze({ toast, clearToasts, nextId });

  run('dropdowns', initDropdowns);
  run('modals', initModals);
  run('tabs', initTabs);
  run('tooltips', initTooltips);
  run('alerts', initAlerts);
  run('forms', initForms);
  run('toasts', initToastTriggers);
  run('toc', initToc);
})();
