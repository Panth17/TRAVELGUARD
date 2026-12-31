(() => {
  'use strict';
  const $ = (s) => document.querySelector(s);
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const state = { csrf: '', items: [] };
  const request = async (url, options = {}) => {
    const response = await fetch(url, { credentials: 'same-origin', ...options });
    let body;
    try { body = await response.json(); } catch (_) { throw new Error('The server returned an invalid response.'); }
    if (!response.ok || body.status !== 'success') throw new Error(body?.error?.message || 'Weather request failed.');
    return body.data || {};
  };
  const fmt = (v, suffix = '') => v === null || v === undefined || v === '' ? 'Unavailable' : `${Number(v).toFixed(1)}${suffix}`;
  const statusMessage = (text, ok = false) => {
    const el = $('#tg-weather-message');
    if (el) { el.textContent = text; el.dataset.state = ok ? 'success' : 'error'; }
  };
  const render = (data) => {
    const provider = data.provider || {};
    const summary = data.summary || {};
    const providerEl = $('#tg-weather-provider-status');
    if (providerEl) {
      providerEl.textContent = !provider.configured ? 'Provider not configured' : provider.connection_status === 'last_request_succeeded' ? 'Last request succeeded' : provider.connection_status === 'last_request_failed' ? 'Last request failed' : 'Connection not tested yet';
      providerEl.dataset.state = provider.connection_status === 'last_request_succeeded' ? 'success' : provider.connection_status === 'last_request_failed' ? 'error' : 'neutral';
    }
    $('#tg-weather-summary').innerHTML = [
      ['Published destinations', summary.published_destinations ?? 0],
      ['Successful updates', summary.with_successful_update ?? 0],
      ['Destinations with failures', summary.failures ?? 0],
      ['Last successful update', summary.last_success_at || 'Not yet']
    ].map(([label, value]) => `<div class="tg-weather-stat"><span>${esc(label)}</span><strong>${esc(value)}</strong></div>`).join('');
    state.items = data.items || [];
    $('#tg-weather-rows').innerHTML = state.items.map(item => {
      const fresh = item.valid_until && Date.parse(String(item.valid_until).replace(' ', 'T') + 'Z') > Date.now();
      const freshness = item.last_error_code ? `Error: ${item.last_error_code}` : item.valid_until ? (fresh ? 'Fresh' : 'Stale') : 'No observation yet';
      const score = item.weather_risk_score === null ? 'Unavailable' : `${fmt(item.weather_risk_score)}/100 · ${esc(item.weather_risk_level || '')}`;
      const updated = item.last_success_at || 'Never';
      const condition = item.weather_condition ? `${esc(item.weather_condition)} · ${fmt(item.temperature_c, '°C')}` : 'Unavailable';
      return `<tr><td><strong>${esc(item.city)}</strong><small>${esc(item.country)}</small></td><td>${score}</td><td>${condition}</td><td>${esc(updated)}</td><td>${esc(freshness)}${item.consecutive_failures ? ` · ${Number(item.consecutive_failures)} consecutive failures` : ''}</td><td><button type="button" class="tg-button tg-button--secondary tg-weather-refresh" data-destination-id="${Number(item.id)}">Refresh now</button></td></tr>`;
    }).join('') || '<tr><td colspan="6">No published destinations are currently eligible for weather refresh.</td></tr>';
  };
  const load = async () => {
    statusMessage('Loading provider and destination status…');
    const data = await request(window.TG_WEATHER_API);
    render(data);
    statusMessage('Weather integration status loaded.', true);
  };
  const refresh = async (id, button) => {
    button.disabled = true;
    button.textContent = 'Refreshing…';
    statusMessage('Requesting a fresh Open-Meteo observation…');
    try {
      await request(window.TG_WEATHER_API, { method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-Token':state.csrf}, body: JSON.stringify({destination_id:Number(id)}) });
      await load();
      statusMessage('Weather observation refreshed successfully.', true);
    } catch (error) {
      statusMessage(error.message);
      try { await load(); } catch (_) { /* keep the actionable error */ }
    } finally {
      button.disabled = false;
      button.textContent = 'Refresh now';
    }
  };
  const init = async () => {
    try {
      const csrf = await request(window.TG_CSRF_API);
      state.csrf = csrf.csrf_token || '';
      await load();
    } catch (error) { statusMessage(error.message); }
  };
  $('#tg-weather-rows')?.addEventListener('click', event => {
    const button = event.target.closest('[data-destination-id]');
    if (button) refresh(button.dataset.destinationId, button);
  });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
