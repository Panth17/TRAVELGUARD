/* TravelGuard app preview interactions. Browser-local only; no server or account calls. */
(() => {
  'use strict';

  const storage = {
    get(key, fallback) {
      try {
        const raw = window.localStorage.getItem(key);
        return raw === null ? fallback : JSON.parse(raw);
      } catch (error) {
        return fallback;
      }
    },
    set(key, value) {
      try {
        window.localStorage.setItem(key, JSON.stringify(value));
        return true;
      } catch (error) {
        return false;
      }
    }
  };

  const savedKey = 'travelguard_saved_destinations_v1';
  const defaultSaved = ['tokyo', 'bali', 'singapore'];
  const knownDestinations = new Set(['tokyo', 'bali', 'london', 'singapore', 'dubai']);
  const normalizeSaved = (value, fallback = defaultSaved) => {
    if (!Array.isArray(value)) return [...fallback];
    return [...new Set(value.filter((slug) => typeof slug === 'string' && knownDestinations.has(slug)))];
  };

  /* Saved destinations view */
  const savedView = document.querySelector('[data-saved-view]');
  if (savedView) {
    let defaults = defaultSaved;
    try {
      const configured = JSON.parse(savedView.dataset.defaultSaved || '[]');
      if (Array.isArray(configured)) defaults = normalizeSaved(configured, defaultSaved);
    } catch (error) { /* retain fallback sample list */ }

    let saved = normalizeSaved(storage.get(savedKey, defaults), defaults);
    try {
      if (window.localStorage.getItem(savedKey) === null) storage.set(savedKey, saved);
    } catch (error) { /* private browsing may block storage */ }

    const rows = Array.from(savedView.querySelectorAll('[data-saved-row]'));
    const count = savedView.querySelector('[data-saved-count]');
    const empty = savedView.querySelector('[data-saved-empty]');
    const status = document.querySelector('[data-saved-status]');

    const renderSaved = () => {
      rows.forEach((row) => {
        row.hidden = !saved.includes(row.dataset.savedRow);
      });
      const visible = rows.filter((row) => !row.hidden).length;
      if (count) count.textContent = String(visible);
      if (empty) empty.hidden = visible !== 0;
      if (status) status.textContent = storage.set(savedKey, saved)
        ? 'Your shortlist is saved in this browser only. It is not synced to an account or database.'
        : 'Browser storage is unavailable. Changes remain visible only until this page is closed.';
    };

    savedView.addEventListener('click', (event) => {
      const button = event.target.closest('[data-remove-saved]');
      if (!button) return;
      const slug = button.dataset.removeSaved;
      saved = saved.filter((item) => item !== slug);
      renderSaved();
      document.dispatchEvent(new CustomEvent('tg:saved-changed', { detail: { slugs: saved } }));
    });
    document.addEventListener('tg:saved-changed', (event) => {
      if (event.detail && Array.isArray(event.detail.slugs)) {
        saved = normalizeSaved(event.detail.slugs, defaults);
        renderSaved();
      }
    });
    window.addEventListener('storage', (event) => {
      if (event.key !== savedKey) return;
      try {
        saved = normalizeSaved(event.newValue === null ? defaults : JSON.parse(event.newValue), defaults);
      } catch (error) {
        saved = [...defaults];
      }
      renderSaved();
    });
    renderSaved();
  }

  /* Local trip drafts */
  const tripList = document.querySelector('[data-trip-list]');
  const tripForm = document.querySelector('[data-trip-form]');
  if (tripList && tripForm) {
    const tripKey = 'travelguard_trip_drafts_v1';
    const dialog = document.getElementById('create-trip-dialog');
    const openButton = document.querySelector('[data-open-trip-dialog]');
    const closeButtons = document.querySelectorAll('[data-close-trip-dialog]');
    const status = document.querySelector('[data-trip-status]');
    const error = tripForm.querySelector('[data-trip-error]');
    const count = document.querySelector('[data-trip-count]');
    const startInput = tripForm.elements.start;
    const endInput = tripForm.elements.end;
    const catalogueOptions = new Map(
      Array.from(tripForm.elements.destination.options)
        .filter((option) => option.value)
        .map((option) => {
          const parts = option.textContent.split(', ');
          return [option.value, { name: parts[0] || option.textContent, country: parts.slice(1).join(', ') }];
        })
    );
    const isValidDate = (value) => {
      if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
      const [year, month, day] = value.split('-').map(Number);
      const parsed = new Date(year, month - 1, day);
      return parsed.getFullYear() === year
        && parsed.getMonth() === month - 1
        && parsed.getDate() === day;
    };
    const storedDrafts = storage.get(tripKey, []);
    const seenDraftIds = new Set();
    let drafts = Array.isArray(storedDrafts) ? storedDrafts.filter((trip) => {
      if (!trip || typeof trip !== 'object'
        || typeof trip.id !== 'string' || !trip.id
        || !catalogueOptions.has(trip.slug)
        || !isValidDate(trip.start) || !isValidDate(trip.end)
        || trip.end < trip.start
        || seenDraftIds.has(trip.id)) return false;
      seenDraftIds.add(trip.id);
      return true;
    }).map((trip) => ({
      id: trip.id,
      slug: trip.slug,
      name: catalogueOptions.get(trip.slug).name,
      country: catalogueOptions.get(trip.slug).country,
      start: trip.start,
      end: trip.end,
      note: typeof trip.note === 'string' ? trip.note.slice(0, 180) : ''
    })) : [];
    storage.set(tripKey, drafts);

    const formatDate = (value) => {
      const date = new Date(value + 'T12:00:00');
      return date.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
    };

    const updateCount = () => {
      if (count) count.textContent = String(tripList.querySelectorAll('.av-trip-card').length);
    };

    const saveDrafts = () => {
      const saved = storage.set(tripKey, drafts);
      if (status) status.textContent = saved
        ? 'Your trip drafts are stored in this browser only. They are not uploaded or linked to an account.'
        : 'Browser storage is unavailable. New drafts remain visible only until this page is closed.';
    };

    const makeTripCard = (trip) => {
      const article = document.createElement('article');
      article.className = 'av-panel av-trip-card av-trip-card--local';
      article.dataset.localTrip = trip.id;

      const top = document.createElement('div');
      top.className = 'av-trip-card__top';
      const icon = document.createElement('span');
      icon.className = 'av-trip-icon';
      icon.textContent = '✈';
      const badge = document.createElement('span');
      badge.className = 'pub-demo-tag';
      badge.textContent = 'Local draft';
      top.append(icon, badge);

      const eyebrow = document.createElement('p');
      eyebrow.className = 'tg-eyebrow';
      eyebrow.textContent = 'Browser-only trip draft';
      const title = document.createElement('h2');
      title.textContent = trip.name;
      const country = document.createElement('p');
      country.className = 'av-trip-card__country';
      country.textContent = trip.country;
      const note = document.createElement('p');
      note.className = 'av-trip-card__note';
      note.textContent = trip.note || 'No trip note added.';
      const footer = document.createElement('div');
      footer.className = 'av-trip-card__footer';
      const dates = document.createElement('span');
      dates.textContent = formatDate(trip.start) + ' – ' + formatDate(trip.end);
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'av-trip-remove';
      remove.dataset.removeTrip = trip.id;
      remove.textContent = 'Remove draft';
      footer.append(dates, remove);
      article.append(top, eyebrow, title, country, note, footer);
      return article;
    };

    drafts.forEach((trip) => {
      if (trip && typeof trip.id === 'string' && typeof trip.name === 'string') {
        tripList.appendChild(makeTripCard(trip));
      }
    });
    updateCount();

    if (openButton && dialog && typeof dialog.showModal === 'function') {
      openButton.addEventListener('click', () => {
        if (error) { error.hidden = true; error.textContent = ''; }
        dialog.showModal();
      });
    } else if (openButton) {
      openButton.addEventListener('click', () => {
        if (status) status.textContent = 'Your browser does not support the trip dialog. Please use a modern browser.';
      });
    }

    closeButtons.forEach((button) => button.addEventListener('click', () => {
      if (dialog && dialog.open) dialog.close();
    }));

    startInput.addEventListener('change', () => {
      if (startInput.value) endInput.min = startInput.value;
      if (endInput.value && startInput.value && endInput.value < startInput.value) endInput.value = '';
    });

    tripForm.addEventListener('submit', (event) => {
      event.preventDefault();
      const data = new FormData(tripForm);
      const slug = String(data.get('destination') || '');
      const option = tripForm.elements.destination.selectedOptions[0];
      const start = String(data.get('start') || '');
      const end = String(data.get('end') || '');
      const note = String(data.get('note') || '').trim().slice(0, 180);

      if (!slug || !start || !end || end < start || !option) {
        if (error) {
          error.textContent = 'Choose a destination and enter a valid departure and return date. Return date must be on or after departure.';
          error.hidden = false;
        }
        return;
      }

      const destination = catalogueOptions.get(slug);
      if (!destination) {
        if (error) {
          error.textContent = 'That destination is not available in the current preview catalogue.';
          error.hidden = false;
        }
        return;
      }
      const trip = {
        id: String(Date.now()) + '-' + Math.random().toString(36).slice(2, 8),
        slug,
        name: destination.name,
        country: destination.country,
        start,
        end,
        note
      };
      drafts.push(trip);
      tripList.appendChild(makeTripCard(trip));
      updateCount();
      saveDrafts();
      tripForm.reset();
      endInput.min = startInput.min;
      if (dialog && dialog.open) dialog.close();
    });

    tripList.addEventListener('click', (event) => {
      const button = event.target.closest('[data-remove-trip]');
      if (!button) return;
      const id = button.dataset.removeTrip;
      drafts = drafts.filter((trip) => trip.id !== id);
      const card = Array.from(tripList.querySelectorAll('[data-local-trip]'))
        .find((item) => item.dataset.localTrip === id);
      if (card) card.remove();
      updateCount();
      saveDrafts();
    });
  }

  /* Preferences are intentionally limited to non-sensitive UI choices. */
  const preferenceForm = document.querySelector('[data-preference-form]');
  if (preferenceForm) {
    const preferenceKey = 'travelguard_ui_preferences_v1';
    const status = document.querySelector('[data-preference-status]');
    const toggles = Array.from(document.querySelectorAll('[data-preference-toggle]'));
    const defaults = { region: 'all', units: 'km', language: 'en', updates: false, reminders: false };
    const storedPreferences = storage.get(preferenceKey, {});
    const rawPreferences = storedPreferences && typeof storedPreferences === 'object' && !Array.isArray(storedPreferences)
      ? storedPreferences : {};
    const allowed = {
      region: new Set(['all', 'Asia', 'Europe', 'Middle East']),
      units: new Set(['km', 'mi']),
      language: new Set(['en'])
    };
    const preferences = {
      region: allowed.region.has(rawPreferences.region) ? rawPreferences.region : defaults.region,
      units: allowed.units.has(rawPreferences.units) ? rawPreferences.units : defaults.units,
      language: allowed.language.has(rawPreferences.language) ? rawPreferences.language : defaults.language,
      updates: rawPreferences.updates === true,
      reminders: rawPreferences.reminders === true
    };
    storage.set(preferenceKey, preferences);

    Object.keys(allowed).forEach((key) => {
      const field = preferenceForm.elements.namedItem(key);
      if (field) field.value = preferences[key];
    });
    toggles.forEach((toggle) => {
      toggle.checked = preferences[toggle.name] === true;
    });
    window.addEventListener('storage', (event) => {
      if (event.key !== preferenceKey) return;
      const nextRaw = storage.get(preferenceKey, defaults);
      Object.keys(allowed).forEach((key) => {
        const field = preferenceForm.elements.namedItem(key);
        if (field) field.value = allowed[key].has(nextRaw[key]) ? nextRaw[key] : defaults[key];
      });
      toggles.forEach((toggle) => { toggle.checked = nextRaw[toggle.name] === true; });
    });

    preferenceForm.addEventListener('submit', (event) => {
      event.preventDefault();
      const data = new FormData(preferenceForm);
      const next = {
        region: String(data.get('region') || defaults.region),
        units: String(data.get('units') || defaults.units),
        language: String(data.get('language') || defaults.language),
        updates: toggles.find((item) => item.name === 'updates')?.checked === true,
        reminders: toggles.find((item) => item.name === 'reminders')?.checked === true
      };
      const stored = storage.set(preferenceKey, next);
      if (status) status.textContent = stored
        ? 'Preferences saved on this device.'
        : 'Browser storage is unavailable. Preferences apply only while this page remains open.';
    });
  }

  /* Browser-generated text reports based on the supplied demo catalogue/configuration. */
  const reportDataNode = document.getElementById('tg-report-data');
  if (reportDataNode) {
    let reportData = {};
    try { reportData = JSON.parse(reportDataNode.textContent || '{}'); } catch (error) { reportData = {}; }
    const reportStatus = document.querySelector('[data-report-status]');

    const downloadText = (filename, text) => {
      const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
      const objectUrl = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = objectUrl;
      link.download = filename;
      document.body.appendChild(link);
      link.click();
      link.remove();
      window.setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);
    };

    const header = (title) => [
      'TRAVELGUARD',
      title,
      'Generated: ' + new Date().toLocaleString(),
      '',
      'IMPORTANT: DEMONSTRATION CONTENT ONLY',
      'This file is a project preview, not a live safety assessment or travel advisory.',
      'Do not use sample scores to make travel decisions.',
      'Always check current official government advice and trusted local sources.',
      ''
    ].join('\n');

    document.querySelectorAll('[data-download-report]').forEach((button) => {
      button.addEventListener('click', () => {
        const type = button.dataset.downloadReport;
        let filename = 'travelguard-preview-report.txt';
        let content = header('TravelGuard Preview Report');

        if (type === 'destinations') {
          filename = 'travelguard-demo-destination-overview.txt';
          content = header('Destination Overview — Sample Catalogue') +
            'Illustrative destination values from the supplied project preview:\n\n' +
            (Array.isArray(reportData.destinations) ? reportData.destinations.map((item) =>
              `${item.name}, ${item.country}: sample score ${item.score}/100 (${item.risk})`
            ).join('\n') : 'No destination catalogue is available.') +
            '\n\nThese sample scores and labels are not current or verified assessments.\n';
        } else if (type === 'checklist') {
          filename = 'travelguard-trip-preparation-checklist.txt';
          content = header('General Trip Preparation Checklist') +
            [
              '[ ] Verify passport validity, visa and entry requirements.',
              '[ ] Review official travel advice for every destination.',
              '[ ] Confirm travel insurance and emergency assistance details.',
              '[ ] Review health guidance and prescribed medication needs.',
              '[ ] Check local weather and transport close to departure.',
              '[ ] Save accommodation details and emergency contacts offline.',
              '[ ] Share the itinerary with a trusted contact.',
              '[ ] Recheck advisories during the trip.'
            ].join('\n') + '\n';
        } else if (type === 'methodology') {
          filename = 'travelguard-demo-methodology.txt';
          const weights = reportData.weights || {};
          const levels = Array.isArray(reportData.levels) ? reportData.levels : [];
          content = header('Configured Risk Model — Preview') +
            'Configured model weights:\n' +
            `Weather: ${weights.weather ?? 'n/a'}%\n` +
            `Health: ${weights.health ?? 'n/a'}%\n` +
            `Political / security: ${weights.political ?? 'n/a'}%\n` +
            `Natural disasters: ${weights.disaster ?? 'n/a'}%\n\n` +
            'Configured risk bands:\n' +
            levels.map((level) => `${level.label}: ${level.min}–${level.max}`).join('\n') +
            '\n\nLive data feeds are not connected in this build. No freshness, coverage or confidence is calculated.\n';
        }

        downloadText(filename, content);
        if (reportStatus) reportStatus.textContent = 'Prepared ' + filename + ' locally in your browser. No server request was made.';
      });
    });
  }
})();
