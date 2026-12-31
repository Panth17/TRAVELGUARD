/* TRAVELGUARD public-page interactions — progressive enhancement only. */
(() => {
  'use strict';

  const form = document.querySelector('[data-destination-filters]');
  if (form) {
    const search = document.getElementById('destination-search');
    const region = document.getElementById('destination-region');
    const risk = document.getElementById('destination-risk');
    const sort = document.getElementById('destination-sort');
    const grid = document.getElementById('destination-grid');
    const empty = document.getElementById('destination-empty');
    const count = document.getElementById('destination-results');
    const resetButton = document.querySelector('[data-reset-filters]');
    const cards = Array.from(grid ? grid.querySelectorAll('[data-destination-card]') : []);

    const applyFilters = () => {
      const term = (search.value || '').trim().toLocaleLowerCase();
      const selectedRegion = region.value;
      const selectedRisk = risk.value;
      let visible = 0;

      cards.forEach((card) => {
        const matches = (!term || card.dataset.name.includes(term))
          && (!selectedRegion || card.dataset.region === selectedRegion)
          && (!selectedRisk || card.dataset.risk === selectedRisk);
        card.hidden = !matches;
        if (matches) visible += 1;
      });

      const sorted = [...cards].sort((a, b) => {
        if (sort.value === 'score-asc') return Number(a.dataset.score) - Number(b.dataset.score);
        if (sort.value === 'score-desc') return Number(b.dataset.score) - Number(a.dataset.score);
        return a.dataset.name.localeCompare(b.dataset.name);
      });
      sorted.forEach((card) => grid.appendChild(card));

      if (empty) empty.hidden = visible !== 0;
      if (count) count.textContent = visible + (visible === 1 ? ' destination preview' : ' destination previews');
    };

    [search, region, risk, sort].forEach((control) => {
      control.addEventListener(control === search ? 'input' : 'change', applyFilters);
    });
    form.addEventListener('reset', () => window.setTimeout(applyFilters, 0));
    if (resetButton) {
      resetButton.addEventListener('click', () => {
        form.reset();
        search.value = '';
        region.value = '';
        risk.value = '';
        sort.value = 'name';
        applyFilters();
      });
    }
    applyFilters();
  }

  const toolkit = document.querySelector('[data-toolkit]');
  if (toolkit) {
    const items = Array.from(toolkit.querySelectorAll('[data-toolkit-item]'));
    const count = document.getElementById('toolkit-progress-count');
    const bar = document.getElementById('toolkit-progress-bar');
    const reset = document.querySelector('[data-toolkit-reset]');
    const storageKey = 'travelguard_toolkit_checklist_v1';

    const readSaved = () => {
      try {
        const saved = JSON.parse(window.localStorage.getItem(storageKey) || '{}');
        return saved && typeof saved === 'object' ? saved : {};
      } catch (error) {
        return {};
      }
    };

    const writeSaved = () => {
      const state = {};
      items.forEach((item) => { state[item.dataset.toolkitItem] = item.checked; });
      try { window.localStorage.setItem(storageKey, JSON.stringify(state)); } catch (error) { /* storage may be blocked */ }
    };

    const updateProgress = () => {
      const completed = items.filter((item) => item.checked).length;
      const percentage = items.length ? Math.round((completed / items.length) * 100) : 0;
      if (count) count.textContent = completed + ' of ' + items.length;
      if (bar) bar.style.width = percentage + '%';
      writeSaved();
    };

    const saved = readSaved();
    items.forEach((item) => {
      item.checked = saved[item.dataset.toolkitItem] === true;
      item.addEventListener('change', updateProgress);
    });
    if (reset) {
      reset.addEventListener('click', () => {
        items.forEach((item) => { item.checked = false; });
        updateProgress();
      });
    }
    updateProgress();
  }

  /* Saved destinations use the authenticated account when available. */
  const savedKey = 'travelguard_saved_destinations_v1';
  const knownDestinations = new Set(Array.from(document.querySelectorAll('[data-save-destination]')).map(b=>b.dataset.saveDestination).filter(Boolean));
  let currentSavedDestinations = [];
  const syncSaveButtons = () => {
    document.querySelectorAll('[data-save-destination]').forEach((button) => {
      const isSaved = currentSavedDestinations.includes(button.dataset.saveDestination);
      button.setAttribute('aria-pressed', isSaved ? 'true' : 'false');
      button.classList.toggle('is-saved', isSaved);
      const label = button.querySelector('span');
      if (label) label.textContent = isSaved ? 'Saved' : (button.closest('.pub-detail-hero') ? 'Save destination' : 'Save');
    });
  };
  const localRead=()=>{try{const x=JSON.parse(localStorage.getItem(savedKey)||'[]');return Array.isArray(x)?x.filter(v=>typeof v==='string'&&knownDestinations.has(v)):[];}catch(_){return [];}};
  const localWrite=()=>{try{localStorage.setItem(savedKey,JSON.stringify(currentSavedDestinations));}catch(_){}};
  const accountLoad=async()=>{
    const r=await fetch(`${window.TG_API_BASE}/workspace.php`,{credentials:'same-origin'});
    if(!r.ok)throw Error('workspace_unavailable');const j=await r.json();
    currentSavedDestinations=(j?.data?.saved_destinations||[]).map(x=>x.slug).filter(Boolean);
  };
  if(window.TG_AUTHENTICATED){
    accountLoad().catch(()=>{currentSavedDestinations=[];}).finally(syncSaveButtons);
  } else {currentSavedDestinations=localRead();syncSaveButtons();}
  window.addEventListener('storage',(event)=>{if(!window.TG_AUTHENTICATED&&event.key===savedKey){currentSavedDestinations=localRead();syncSaveButtons();}});
  document.querySelectorAll('[data-save-destination]').forEach(button=>{
    button.addEventListener('click',async()=>{
      const slug=button.dataset.saveDestination;if(!slug)return;
      const wasSaved=currentSavedDestinations.includes(slug);
      if(window.TG_AUTHENTICATED){
        button.disabled=true;
        try{
          let id=Number(button.dataset.destinationId||0);
          if(!id){const lookup=await fetch(`${window.TG_API_BASE}/destinations.php?slug=${encodeURIComponent(slug)}`,{credentials:'same-origin'});const data=await lookup.json();id=Number(data?.data?.destination?.id||0);}
          if(!id)throw Error('Destination is not in the published catalogue.');
          const response=await fetch(`${window.TG_API_BASE}/workspace.php`,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':window.TG_CSRF},body:JSON.stringify({action:wasSaved?'unsave_destination':'save_destination',destination_id:id})});
          const result=await response.json();if(!response.ok||result.status!=='success')throw Error(result?.error?.message||'Could not update saved destinations.');
          currentSavedDestinations=wasSaved?currentSavedDestinations.filter(x=>x!==slug):[...currentSavedDestinations,slug];
          syncSaveButtons();document.dispatchEvent(new CustomEvent('tg:saved-changed',{detail:{slugs:currentSavedDestinations}}));
        }catch(error){button.setAttribute('title',error.message||'Unable to save destination.');}
        finally{button.disabled=false;}
      }else{
        currentSavedDestinations=wasSaved?currentSavedDestinations.filter(x=>x!==slug):[...currentSavedDestinations,slug];
        localWrite();syncSaveButtons();document.dispatchEvent(new CustomEvent('tg:saved-changed',{detail:{slugs:currentSavedDestinations}}));
      }
    });
  });
  syncSaveButtons();

})();
