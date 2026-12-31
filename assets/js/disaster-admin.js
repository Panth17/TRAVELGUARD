
(() => {
  'use strict';

  const $ = selector => document.querySelector(selector);
  const state = { csrf: '', events: [], destinations: [], busy: false };

  const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;',
    '"': '&quot;', "'": '&#39;'
  })[c]);

  function showMessage(text, success = false) {
    const el = $('#tg-disaster-message');
    if (!el) return;
    el.textContent = text;
    el.dataset.state = success ? 'success' : 'error';
  }

  async function api(url, options = {}) {
    const response = await fetch(url, {
      credentials: 'same-origin',
      cache: 'no-store',
      ...options
    });

    let json;
    try {
      json = await response.json();
    } catch {
      throw new Error('Invalid server response.');
    }

    if (!response.ok || json.status === 'error') {
      throw new Error(json.error?.message || json.message || 'Request failed.');
    }

    return json.data ?? json;
  }

  function renderSync(sync) {
    const el = $('#tg-disaster-summary');
    if (!el) return;

    if (!Array.isArray(sync) || !sync.length) {
      el.textContent = 'Provider sync information unavailable.';
      return;
    }

    el.innerHTML = sync.map(item => {
      const name = item.provider_code === 'usgs'
        ? 'USGS Earthquake Catalog'
        : item.provider_code === 'eonet'
          ? 'NASA EONET'
          : esc(item.provider_code);

      return `<div>
        <strong>${name}</strong>
        <span>Last success: ${esc(item.last_success_at || 'Not available')}</span>
        <span>${Number(item.records_imported || 0)} imported / ${Number(item.records_seen || 0)} seen</span>
        ${item.last_error_summary ? `<span>${esc(item.last_error_summary)}</span>` : ''}
      </div>`;
    }).join('');
  }

  function renderEvents() {
    const body = $('#tg-disaster-rows');
    if (!body) return;

    if (!state.events.length) {
      body.innerHTML = '<tr><td colspan="6">No disaster events found.</td></tr>';
      return;
    }

    body.innerHTML = state.events.map(event => {
      const id = Number(event.id);
      const destinations = state.destinations.map(d =>
        `<option value="${Number(d.id)}">${esc(d.city)}, ${esc(d.country)}</option>`
      ).join('');

      const source = /^https?:\/\//i.test(event.source_url || '')
        ? `<a href="${esc(event.source_url)}" target="_blank" rel="noopener noreferrer">View source</a>`
        : 'Source unavailable';

      return `<tr>
        <td>
          <strong>${esc(event.event_title || 'Untitled event')}</strong>
          <small>${esc(event.description || '')}</small>
          <small>${source}</small>
        </td>
        <td>${esc(event.provider_code)}<small>${esc(event.event_type)}</small></td>
        <td>${esc(event.event_at || 'Not available')}</td>
        <td>
          <strong>${esc(event.publication_status || 'draft')}</strong>
          <small>${esc(event.verification_status || 'unverified')}</small>
        </td>
        <td>
          ${esc(event.destinations || 'No destination linked')}
          <select class="tg-control" data-disaster-destination="${id}">
            <option value="">Select destination</option>
            ${destinations}
          </select>
          <button type="button" class="tg-button tg-button--secondary"
            data-disaster-associate="${id}">Associate</button>
        </td>
        <td>
          <button type="button" class="tg-button tg-button--secondary"
            data-disaster-verify="${id}">Verify event</button>
          <button type="button" class="tg-button"
            data-disaster-publish="${id}">Publish</button>
          <button type="button" class="tg-button tg-button--secondary"
            data-disaster-archive="${id}">Archive</button>
        </td>
      </tr>`;
    }).join('');
  }

  async function loadEvents() {
    const data = await api(window.TG_DISASTER_API);
    state.events = data.events || [];
    state.destinations = data.destinations || [];
    renderSync(data.sync || []);
    renderEvents();
  }

  async function post(data) {
    if (state.busy) return;
    state.busy = true;

    try {
      const result = await api(window.TG_DISASTER_API, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': state.csrf
        },
        body: JSON.stringify(data)
      });

      await loadEvents();
      return result;
    } finally {
      state.busy = false;
    }
  }

  async function init() {
    try {
      if (!window.TG_DISASTER_API || !window.TG_CSRF_API) {
        throw new Error('API configuration missing in admin.php.');
      }

      const csrf = await api(window.TG_CSRF_API);
      state.csrf = csrf.csrf_token || '';

      if (!state.csrf) throw new Error('CSRF token unavailable.');

      await loadEvents();
    } catch (error) {
      showMessage(error.message);
      const body = $('#tg-disaster-rows');
      if (body) body.innerHTML =
        `<tr><td colspan="6">${esc(error.message)}</td></tr>`;
    }
  }

  document.addEventListener('click', async event => {
    try {
      if (event.target.closest('#tg-disaster-refresh')) {
        await loadEvents();
        showMessage('Events refreshed.', true);
        return;
      }

      const associate = event.target.closest('[data-disaster-associate]');
      if (associate) {
        const id = Number(associate.dataset.disasterAssociate);
        const destinationId = Number(
          $(`[data-disaster-destination="${id}"]`)?.value || 0
        );

        if (!destinationId) {
          showMessage('Select a destination first.');
          return;
        }

        if (!confirm('Create a candidate destination association?')) return;

        const result = await post({
          action: 'manual_associate',
          event_id: id,
          destination_id: destinationId
        });

        showMessage(
          result?.distance_km != null
            ? `Candidate saved. Distance: ${Number(result.distance_km).toFixed(1)} km. Verify relevance before publishing.`
            : 'Candidate association saved. Verify relevance before publishing.',
          true
        );
        return;
      }

      const verify = event.target.closest('[data-disaster-verify]');
      if (verify) {
        if (!confirm('Verify this event against its original source?')) return;
        await post({
          action: 'verify',
          event_id: Number(verify.dataset.disasterVerify)
        });
        showMessage('Event verification saved.', true);
        return;
      }

      const publish = event.target.closest('[data-disaster-publish]');
      if (publish) {
        if (!confirm('Publish this event? It must have a verified destination association.')) return;
        await post({
          action: 'publish',
          event_id: Number(publish.dataset.disasterPublish)
        });
        showMessage('Event published.', true);
        return;
      }

      const archive = event.target.closest('[data-disaster-archive]');
      if (archive) {
        if (!confirm('Archive this event?')) return;
        await post({
          action: 'archive',
          event_id: Number(archive.dataset.disasterArchive)
        });
        showMessage('Event archived.', true);
      }
    } catch (error) {
      showMessage(error.message);
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
