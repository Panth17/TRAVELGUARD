/* TRAVELGUARD - dashboard.js (Phase 2C)
 *
 * Front-end behaviour for dashboard.php. All data comes from the page itself and
 * is DEMO data. Each module is isolated: if Chart.js or Leaflet fails to load, the
 * rest of the dashboard keeps working and a text fallback is shown instead.
 */
(() => {
  'use strict';

  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const cssVar = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

  const run = (name, fn) => {
    try {
      fn();
    } catch (error) {
      console.warn('TravelGuard dashboard: ' + name + ' unavailable.', error);
    }
  };

  run('greeting', initGreeting);
  run('date', initDate);
  run('counters', initCounters);
  run('chart', initChart);
  run('map', initMap);

  /* ---------- Greeting and date (client clock) ---------- */
  function initGreeting() {
    const el = document.querySelector('[data-greeting]');
    if (!el) return;
    const hour = new Date().getHours();
    el.textContent = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
  }

  function initDate() {
    const el = document.querySelector('[data-today]');
    if (!el || !window.Intl) return;
    const now = new Date();
    el.textContent = new Intl.DateTimeFormat('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(now);
    el.setAttribute('datetime', now.toISOString().slice(0, 10));
  }

  /* ---------- Statistic counters (final value is already in the HTML) ---------- */
  function initCounters() {
    if (reduceMotion) return;
    const counters = Array.from(document.querySelectorAll('[data-count]'));
    const duration = 900;
    const start = performance.now();

    counters.forEach((el) => { el.textContent = format(el, 0); });

    const tick = (now) => {
      const t = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - t, 3);
      counters.forEach((el) => { el.textContent = format(el, Math.round(Number(el.dataset.count) * eased)); });
      if (t < 1) window.requestAnimationFrame(tick);
    };
    window.requestAnimationFrame(tick);

    function format(el, value) {
      const pad = Number(el.dataset.pad) || 0;
      return pad > 0 ? String(value).padStart(pad, '0') : String(value);
    }
  }

  /* ---------- Risk distribution donut (Chart.js) ---------- */
  function initChart() {
    const canvas = document.getElementById('risk-chart');
    if (!canvas) return;

    const fallback = document.querySelector('[data-chart-fallback]');
    const fail = () => {
      if (fallback) fallback.classList.add('is-visible');
      const wrap = canvas.closest('.db-donut');
      if (wrap) wrap.hidden = true;
    };

    if (!window.Chart) {
      fail();
      return;
    }

    const values = JSON.parse(canvas.dataset.values || '[]');
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const colors = [cssVar('--risk-low'), cssVar('--risk-moderate'), cssVar('--risk-high'), cssVar('--risk-critical')];

    // Percentage labels drawn on each arc (the legend lists them as text too).
    const percentLabels = {
      id: 'percentLabels',
      afterDatasetsDraw(chart) {
        const { ctx } = chart;
        const meta = chart.getDatasetMeta(0);
        ctx.save();
        ctx.font = '600 12px ' + (cssVar('--font') || 'sans-serif');
        ctx.fillStyle = cssVar('--color-surface');
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        meta.data.forEach((arc, i) => {
          const p = arc.tooltipPosition();
          ctx.fillText(values[i] + '%', p.x, p.y);
        });
        ctx.restore();
      },
    };

    new window.Chart(canvas, {
      type: 'doughnut',
      data: {
        labels,
        datasets: [{ data: values, backgroundColor: colors, borderColor: cssVar('--color-surface'), borderWidth: 3, hoverOffset: 4 }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        cutout: '68%',
        animation: reduceMotion ? false : { duration: 900, easing: 'easeOutCubic' },
        plugins: {
          legend: { display: false },
          tooltip: { callbacks: { label: (item) => ' ' + item.label + ': ' + item.parsed + '% (sample)' } },
        },
      },
      plugins: [percentLabels],
    });
  }

  /* ---------- Global risk map (Leaflet + OpenStreetMap) ---------- */
  function initMap() {
    const el = document.getElementById('risk-map');
    if (!el) return;

    const fallback = document.querySelector('[data-map-fallback]');
    const fail = () => {
      el.hidden = true;
      if (fallback) fallback.classList.add('is-visible');
      const details = document.querySelector('.db-details');
      if (details) details.open = true;
    };

    const L = window.L;
    if (!L) {
      fail();
      return;
    }

    let markers;
    try {
      markers = JSON.parse(el.dataset.markers || '[]');
    } catch (error) {
      fail();
      return;
    }

    const map = L.map(el, {
      worldCopyJump: true,
      minZoom: 1,
      maxZoom: 7,
      zoomSnap: 0.5,
      scrollWheelZoom: false, // enabled only while the map has focus, so page scrolling is not trapped
      zoomControl: true,
    });

    // Offline-safe base: land outline drawn below the tile pane (Natural Earth, public domain).
    map.createPane('land');
    map.getPane('land').style.zIndex = 150;
    if (el.dataset.land && window.fetch) {
      window.fetch(el.dataset.land)
        .then((response) => (response.ok ? response.json() : Promise.reject(new Error('land outline unavailable'))))
        .then((geo) => {
          L.geoJSON(geo, {
            pane: 'land',
            interactive: false,
            style: { fillColor: cssVar('--color-surface'), fillOpacity: 1, color: cssVar('--color-border'), weight: 1 },
          }).addTo(map);
        })
        .catch(() => { /* the tile layer (or an empty map) still works */ });
    }

    // OpenStreetMap tiles. Attribution is required by the OSM tile usage policy.
    if (el.dataset.tiles) {
      L.tileLayer(el.dataset.tiles, {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
      }).addTo(map);
    }

    const levelPattern = /^[a-z]+$/;
    const group = L.featureGroup();

    markers.forEach((m) => {
      const level = levelPattern.test(m.level) ? m.level : 'moderate';
      const title = m.name + ', ' + m.country + ': sample score ' + m.score + ' (' + m.label + ' risk, demo data)';

      const marker = L.marker([m.lat, m.lng], {
        icon: L.divIcon({
          className: 'map-dot-wrap',
          html: '<span class="map-dot map-dot--' + level + '"></span>',
          iconSize: [24, 24],
          iconAnchor: [12, 12],
          popupAnchor: [0, -12],
        }),
        title,
        alt: title,
        keyboard: true,
      });

      // Popup built with DOM text nodes (no HTML from data is ever parsed).
      const popup = document.createElement('div');
      const heading = document.createElement('strong');
      heading.textContent = m.name + ', ' + m.country;
      const detail = document.createElement('span');
      detail.textContent = 'Sample score ' + m.score + ' \u00B7 ' + m.label + ' risk';
      const note = document.createElement('span');
      note.textContent = 'Demo data, not live.';
      popup.append(heading, detail, document.createElement('br'), note);

      marker.bindPopup(popup);
      group.addLayer(marker);
    });

    group.addTo(map);
    if (markers.length) map.fitBounds(group.getBounds(), { padding: [32, 32], maxZoom: 3 });
    else map.setView([20, 10], 1.5);

    map.on('focus', () => map.scrollWheelZoom.enable());
    map.on('blur', () => map.scrollWheelZoom.disable());

    // Keep the map correct when the card resizes (sidebar collapse, rotation, breakpoints).
    if (window.ResizeObserver) {
      new window.ResizeObserver(() => map.invalidateSize()).observe(el);
    }
  }
})();
