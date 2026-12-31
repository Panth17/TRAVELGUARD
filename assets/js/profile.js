
(() => {
 'use strict';

 const $ = (s, r = document) => r.querySelector(s);
 const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

 const message = $('#pf-message');
 let csrf = '';
 let state = {};
 let tripSubmitting = false;

 const api = async (path, method = 'GET', body = null) => {
  const opt = {
   method,
   headers: { Accept: 'application/json' }
  };

  if (body) {
   opt.headers['Content-Type'] = 'application/json';
   opt.headers['X-CSRF-Token'] = csrf;
   opt.body = JSON.stringify(body);
  }

  const res = await fetch(path, opt);
  const json = await res.json();

  if (!res.ok || json.status !== 'success') {
   throw new Error(json.error?.message || 'Request failed.');
  }

  return json.data || {};
 };

 const say = (text, kind = 'success') => {
  if (!message) return;
  message.hidden = false;
  message.dataset.kind = kind;
  message.textContent = text;
 };

 const prefMap = () =>
  Object.fromEntries(
   (state.preferences || []).map(x => [
    x.preference_key,
    x.preference_value
   ])
  );

 const esc = s =>
  String(s ?? '').replace(/[&<>"']/g, c => ({
   '&': '&amp;',
   '<': '&lt;',
   '>': '&gt;',
   '"': '&quot;',
   "'": '&#39;'
  }[c]));

 const tripForm = $('#pf-trip');

 const resetTripForm = () => {
  tripForm.reset();
  if (tripForm.elements.trip_id) {
   tripForm.elements.trip_id.value = '';
  }
  $('#pf-trip-submit').textContent = 'Create trip';
  $('#pf-trip-cancel').hidden = true;
 };

 const render = () => {
  const p = state.profile || {};
  const f = $('#pf-profile');

  ['display_name', 'email', 'first_name', 'last_name',
   'phone_number', 'country_code'].forEach(k => {
   if (f.elements[k]) f.elements[k].value = p[k] || '';
  });

  const pm = prefMap();

  ['region', 'units'].forEach(k => {
   if (pm[k]) $('#pf-preferences').elements[k].value = pm[k];
  });

  $('#pf-preferences').elements.notifications.checked =
   (pm.notifications ?? '1') === '1';

  ['travel_types'].forEach(k => {
   let vals = [];
   try {
    vals = JSON.parse(pm[k] || '[]');
   } catch {}

   $$('input[name=travel_types]').forEach(x => {
    x.checked = vals.includes(x.value);
   });
  });

  const interests = (() => {
   try {
    return JSON.parse(pm.travel_interests || '[]').join(', ');
   } catch {
    return '';
   }
  })();

  $('#pf-preferences').elements.travel_interests.value = interests;

  const access = (() => {
   try {
    return JSON.parse(pm.accessibility || '[]').join(', ');
   } catch {
    return '';
   }
  })();

  $('#pf-preferences').elements.accessibility.value = access;

  const tripSel = tripForm.elements.destination_id;

  tripSel.innerHTML =
   '<option value="">No destination selected</option>' +
   (state.destinations || []).map(d =>
    `<option value="${Number(d.id)}">${esc(d.city)}, ${esc(d.country)}</option>`
   ).join('');

  const sel = $('#pf-destination');

  sel.innerHTML =
   '<option value="">Choose a published destination</option>' +
   (state.destinations || []).map(d =>
    `<option value="${Number(d.id)}">${esc(d.city)}, ${esc(d.country)}</option>`
   ).join('');

  $('#pf-saved').innerHTML =
   (state.saved_destinations || []).length
    ? state.saved_destinations.map(d => `
       <div class="pf-list-row">
        <div>
         <strong>${esc(d.city)}, ${esc(d.country)}</strong>
         <small>${esc(d.region || 'Saved destination')}</small>
        </div>
        <button class="btn btn--outline btn--sm"
         data-unsave="${Number(d.id)}" type="button">Remove</button>
       </div>
      `).join('')
    : '<p class="text-muted">You have not saved any destinations yet.</p>';

  $('#pf-trips').innerHTML =
   (state.trips || []).length
    ? state.trips.map(t => `
       <div class="pf-list-row">
        <div>
         <strong>${esc(t.name)}</strong>
         <small>
          ${esc(t.start_date || 'Date not set')} –
          ${esc(t.end_date || 'Date not set')} ·
          ${esc(t.trip_status)}
         </small>
        </div>
        <div class="pf-actions">
         <button class="btn btn--outline btn--sm"
          data-edit-trip="${Number(t.id)}" type="button">Edit</button>
         <button class="btn btn--outline btn--sm"
          data-delete-trip="${Number(t.id)}" type="button">Delete</button>
        </div>
       </div>
      `).join('')
    : '<p class="text-muted">No trips yet. Create your first trip above.</p>';

  $('#pf-activity').innerHTML =
   (state.recent_activity || []).length
    ? state.recent_activity.map(a => `
       <div class="pf-list-row">
        <div>
         <strong>${esc(a.description)}</strong>
         <small>${esc(a.activity_code)} · ${esc(a.created_at)}</small>
        </div>
       </div>
      `).join('')
    : '<p class="text-muted">No recent account activity.</p>';
 };

 const refresh = async () => {
  state = await api('api/workspace.php');
  render();
 };

 (async () => {
  try {
   const auth = await api('api/auth.php');
   csrf = auth.csrf_token;
   await refresh();
  } catch (e) {
   say(e.message, 'error');
  }
 })();

 $('#pf-profile').addEventListener('submit', async ev => {
  ev.preventDefault();

  const f = ev.currentTarget;
  const body = Object.fromEntries(new FormData(f));
  body.action = 'save_profile';

  try {
   await api('api/workspace.php', 'POST', body);
   say('Profile updated successfully.');
   await refresh();
  } catch (e) {
   say(e.message, 'error');
  }
 });

 $('#pf-password').addEventListener('submit', async ev => {
  ev.preventDefault();

  const f = ev.currentTarget;
  const b = Object.fromEntries(new FormData(f));

  if (b.new_password !== b.confirm_password) {
   say('New password and confirmation do not match.', 'error');
   return;
  }

  try {
   await api('api/auth.php', 'POST', {
    action: 'change_password',
    current_password: b.current_password,
    new_password: b.new_password
   });

   f.reset();
   say('Password changed. Other active sessions have been invalidated.');
  } catch (e) {
   say(e.message, 'error');
  }
 });

 $('#pf-preferences').addEventListener('submit', async ev => {
  ev.preventDefault();

  const f = ev.currentTarget;

  const body = {
   action: 'save_preferences',
   region: f.elements.region.value,
   units: f.elements.units.value,
   notifications: f.elements.notifications.checked ? 1 : 0,
   travel_types: $$('input[name=travel_types]:checked', f).map(x => x.value),
   travel_interests: f.elements.travel_interests.value
    .split(',').map(x => x.trim()).filter(Boolean),
   accessibility: f.elements.accessibility.value
    .split(',').map(x => x.trim()).filter(Boolean)
  };

  try {
   await api('api/workspace.php', 'POST', body);
   say('Travel preferences saved.');
   await refresh();
  } catch (e) {
   say(e.message, 'error');
  }
 });

 $('#pf-save-destination').addEventListener('submit', async ev => {
  ev.preventDefault();

  try {
   const id = Number($('#pf-destination').value);

   if (!id) {
    say('Please select a destination.', 'error');
    return;
   }

   await api('api/workspace.php', 'POST', {
    action: 'save_destination',
    destination_id: id
   });

   say('Destination saved.');
   await refresh();
  } catch (e) {
   say(e.message, 'error');
  }
 });

 $('#pf-saved').addEventListener('click', async ev => {
  const b = ev.target.closest('[data-unsave]');
  if (!b) return;

  try {
   await api('api/workspace.php', 'POST', {
    action: 'unsave_destination',
    destination_id: Number(b.dataset.unsave)
   });

   say('Saved destination removed.');
   await refresh();
  } catch (e) {
   say(e.message, 'error');
  }
 });

 tripForm.addEventListener('submit', async ev => {
  ev.preventDefault();

  if (tripSubmitting) return;

  const submitButton = $('#pf-trip-submit');
  const originalText = submitButton.textContent;

  tripSubmitting = true;
  submitButton.disabled = true;
  submitButton.textContent = 'Saving...';

  const b = Object.fromEntries(new FormData(tripForm));
  const editing = Number(b.trip_id || 0) > 0;
  const tripIdBeforeSave = Number(b.trip_id || 0);
  const destinationId = Number(b.destination_id || 0);

  delete b.destination_id;

  b.action = editing ? 'update_trip' : 'create_trip';

  try {
   // Keep the selected status in the request.
   // The API must also accept and save this field.
   if (!b.trip_status) {
    b.trip_status = 'draft';
   }

   const result = await api('api/workspace.php', 'POST', b);

   const tripId = editing
    ? tripIdBeforeSave
    : Number(result.trip_id || 0);

   if (destinationId && tripId) {
    try {
     await api('api/workspace.php', 'POST', {
      action: 'add_trip_destination',
      trip_id: tripId,
      destination_id: destinationId
     });
    } catch (destinationError) {
     resetTripForm();
     await refresh();
     say(
      'Trip saved, but destination linking failed: ' +
      destinationError.message,
      'error'
     );
     return;
    }
   }

   resetTripForm();

   say(editing ? 'Trip updated successfully.' : 'Trip created successfully.');

   await refresh();

  } catch (e) {
   say(e.message, 'error');
  } finally {
   tripSubmitting = false;
   submitButton.disabled = false;

   if (!$('#pf-trip-cancel').hidden) {
    submitButton.textContent = 'Update trip';
   } else {
    submitButton.textContent = 'Create trip';
   }
  }
 });

 $('#pf-trip-cancel').addEventListener('click', () => {
  resetTripForm();
 });

 $('#pf-trips').addEventListener('click', async ev => {
  const edit = ev.target.closest('[data-edit-trip]');
  const del = ev.target.closest('[data-delete-trip]');

  if (edit) {
   const t = (state.trips || []).find(
    x => Number(x.id) === Number(edit.dataset.editTrip)
   );

   if (!t) return;

   [
    'trip_id',
    'name',
    'start_date',
    'end_date',
    'trip_status',
    'notes'
   ].forEach(k => {
    if (tripForm.elements[k]) {
     tripForm.elements[k].value = t[k] ?? '';
    }
   });

   $('#pf-trip-submit').textContent = 'Update trip';
   $('#pf-trip-cancel').hidden = false;

   tripForm.scrollIntoView({
    behavior: 'smooth',
    block: 'center'
   });
  }

  if (del && confirm('Delete this trip?')) {
   try {
    await api('api/workspace.php', 'POST', {
     action: 'delete_trip',
     trip_id: Number(del.dataset.deleteTrip)
    });

    say('Trip deleted.');
    await refresh();
   } catch (e) {
    say(e.message, 'error');
   }
  }
 });

})();
