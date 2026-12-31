(() => {
 'use strict';
 const $=s=>document.querySelector(s);
 const form=$('#tp-trip-form'), stopForm=$('#tp-stop-form'), msg=$('#tp-message');
 let csrf='', data={trips:[],stops:[],destinations:[]},busy=false;
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const money=(n,c)=>n===null||n===''?'Not set':new Intl.NumberFormat(undefined,{style:'currency',currency:c||'INR',maximumFractionDigits:0}).format(Number(n));
 const say=(s,k='success')=>{msg.hidden=false;msg.dataset.kind=k;msg.textContent=s;};
 const api=async(action,body=null)=>{const r=await fetch('api/trip-planner.php',{method:body?'POST':'GET',headers:{Accept:'application/json',...(body?{'Content-Type':'application/json','X-CSRF-Token':csrf}:{})},body:body?JSON.stringify(body):undefined});const j=await r.json();if(!r.ok||j.status!=='success')throw new Error(j.error?.message||'Request failed');return j.data||{};};
 const reset=()=>{form.reset();form.elements.trip_id.value='';$('#tp-save-trip').textContent='Create trip';$('#tp-cancel-edit').hidden=true;};
 const resetStop=()=>{stopForm.reset();stopForm.elements.stop_id.value='';$('#tp-save-stop').textContent='Add stop to itinerary';$('#tp-cancel-stop-edit').hidden=true;stopForm.elements.destination_id.disabled=false;};
 const render=()=>{
  $('#tp-stop-trip').innerHTML='<option value="">Select a trip</option>'+data.trips.map(t=>`<option value="${Number(t.id)}">${esc(t.name)}</option>`).join('');
  $('#tp-destination').innerHTML='<option value="">Select published destination</option>'+data.destinations.map(d=>`<option value="${Number(d.id)}">${esc(d.city)}, ${esc(d.country)}</option>`).join('');
  const host=$('#tp-trips');
  if(!data.trips.length){host.innerHTML='<p class="tp-empty">No trips yet. Create your first itinerary above.</p>';return;}
  host.innerHTML=data.trips.map(t=>{
   const stops=data.stops.filter(s=>Number(s.trip_id)===Number(t.id));
   const stopHtml=stops.length?`<ol class="tp-stop-list">${stops.map((s,i)=>`<li class="tp-stop"><span class="tp-stop-num">${i+1}</span><div><strong>${esc(s.city)}, ${esc(s.country)}</strong><small>${esc(s.planned_visit_date||'Date not set')} · ${esc(s.activity_title||s.transport_mode||'Stop')}</small></div><button type="button" data-edit-stop="${Number(s.id)}" data-trip="${Number(t.id)}">Edit</button><button type="button" data-remove-stop="${Number(s.id)}" data-trip="${Number(t.id)}" aria-label="Remove ${esc(s.city)}">Remove</button></li>`).join('')}</ol>`:'<p class="tp-trip-meta">No stops added yet.</p>';
   return `<article class="tp-trip-card"><div class="tp-trip-top"><div><h3>${esc(t.name)}</h3><div class="tp-trip-meta">${esc(t.origin||'Starting point not set')} · ${esc(t.start_date||'Dates not set')} – ${esc(t.end_date||'Dates not set')}<br>${esc(t.travel_mode)} · ${Number(t.stop_count)} stops</div></div><span class="tp-status ${esc(t.trip_status)}">${esc(t.trip_status)}</span></div>${stopHtml}<div class="tp-cost">Budget: ${money(t.budget_amount,t.budget_currency)} · Stop estimates: ${money(t.stop_cost,t.budget_currency)}</div><div class="tp-trip-actions"><button class="btn btn--outline btn--sm" type="button" data-edit-trip="${Number(t.id)}">Edit trip</button><button class="btn btn--outline btn--sm" type="button" data-add-stop="${Number(t.id)}">Add stop</button><button class="btn btn--outline btn--sm" type="button" data-delete-trip="${Number(t.id)}">Delete</button></div></article>`;
  }).join('');
 };
 const refresh=async()=>{data=await api();render();};
 (async()=>{try{const a=await fetch('api/auth.php',{headers:{Accept:'application/json'}}).then(r=>r.json());csrf=a.data?.csrf_token||a.csrf_token||'';if(!csrf)throw new Error('Session token unavailable. Refresh and sign in again.');await refresh();}catch(e){say(e.message,'error');}})();
 form.addEventListener('submit',async e=>{e.preventDefault();if(busy)return;busy=true;const b=Object.fromEntries(new FormData(form));const editing=Number(b.trip_id)>0;b.action=editing?'update_trip':'create_trip';const btn=$('#tp-save-trip');btn.disabled=true;try{await api(b.action,b);reset();await refresh();say(editing?'Trip updated.':'Trip created.');}catch(x){say(x.message,'error');}finally{busy=false;btn.disabled=false;}});
 $('#tp-cancel-edit').addEventListener('click',reset);
 stopForm.addEventListener('submit',async e=>{e.preventDefault();const b=Object.fromEntries(new FormData(stopForm));const editing=Number(b.stop_id)>0;b.action=editing?'update_stop':'add_stop';b.trip_id=Number(b.trip_id);if(!editing)b.destination_id=Number(b.destination_id);try{await api(b.action,b);resetStop();await refresh();say(editing?'Itinerary stop updated.':'Destination stop added to your itinerary.');}catch(x){say(x.message,'error');}});
 $('#tp-cancel-stop-edit').addEventListener('click',resetStop);
 $('#tp-trips').addEventListener('click',async e=>{
  const edit=e.target.closest('[data-edit-trip]'),add=e.target.closest('[data-add-stop]'),editStop=e.target.closest('[data-edit-stop]'),remove=e.target.closest('[data-remove-stop]'),del=e.target.closest('[data-delete-trip]');
  if(edit){const t=data.trips.find(x=>Number(x.id)===Number(edit.dataset.editTrip));if(!t)return;['trip_id','name','origin','start_date','end_date','trip_status','travel_mode','budget_amount','budget_currency','notes'].forEach(k=>{if(form.elements[k])form.elements[k].value=t[k]??'';});$('#tp-save-trip').textContent='Update trip';$('#tp-cancel-edit').hidden=false;form.scrollIntoView({behavior:'smooth',block:'center'});}
  if(add){resetStop();$('#tp-stop-trip').value=add.dataset.addStop;stopForm.scrollIntoView({behavior:'smooth',block:'center'});}
  if(editStop){const stop=data.stops.find(x=>Number(x.id)===Number(editStop.dataset.editStop));if(!stop)return;stopForm.elements.stop_id.value=stop.id;stopForm.elements.trip_id.value=stop.trip_id;stopForm.elements.destination_id.value=stop.destination_id;stopForm.elements.planned_visit_date.value=stop.planned_visit_date||'';stopForm.elements.transport_mode.value=stop.transport_mode||'other';stopForm.elements.activity_title.value=stop.activity_title||'';stopForm.elements.estimated_cost.value=stop.estimated_cost??'';stopForm.elements.currency.value=stop.currency||'INR';stopForm.elements.notes.value=stop.notes||'';stopForm.elements.destination_id.disabled=true;$('#tp-save-stop').textContent='Update stop';$('#tp-cancel-stop-edit').hidden=false;stopForm.scrollIntoView({behavior:'smooth',block:'center'});}
  if(del&&confirm('Delete this trip and all its itinerary stops?')){try{await api('delete_trip',{action:'delete_trip',trip_id:Number(del.dataset.deleteTrip)});await refresh();say('Trip deleted.');}catch(x){say(x.message,'error');}}
  if(remove&&confirm('Remove this destination stop from the itinerary?')){try{await api('delete_stop',{action:'delete_stop',trip_id:Number(remove.dataset.trip),stop_id:Number(remove.dataset.removeStop)});await refresh();say('Stop removed.');}catch(x){say(x.message,'error');}}
 });
 $('#tp-refresh').addEventListener('click',()=>refresh().catch(e=>say(e.message,'error')));
})();