/* Database-backed public destination map; never invents missing risk scores. */
(() => {
  'use strict';
  const mapElement = document.getElementById('tg-public-map');
  if (!mapElement) return;
  const points = Array.isArray(window.TG_PUBLIC_MAP_POINTS) ? window.TG_PUBLIC_MAP_POINTS : [];
  const baseUrl = typeof window.TG_PUBLIC_BASE === 'string' ? window.TG_PUBLIC_BASE : '/';
  if (!window.L || !points.length) {
    mapElement.textContent = points.length ? 'The interactive map is unavailable.' : 'No published destinations with valid coordinates are available.';
    return;
  }
  const palette = { low:'#16A36A', moderate:'#E5A323', high:'#EA8735', critical:'#DC4545', unavailable:'#84939A' };
  mapElement.textContent = '';
  const map = L.map(mapElement, {scrollWheelZoom:false, zoomControl:true});
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom:18, attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
  const markerBySlug = new Map(), bounds = [];
  points.forEach(point => {
    const marker = L.circleMarker([point.lat, point.lng], {radius:8,color:'#fff',weight:2,fillColor:palette[point.key]||palette.unavailable,fillOpacity:.95}).addTo(map);
    const popup = document.createElement('div'); popup.className='pub-map-popup';
    const title=document.createElement('strong'); title.textContent=`${point.name}, ${point.country}`;
    const overall=document.createElement('p'); overall.textContent=point.score===null?'Overall travel risk: No current complete published assessment':`Overall travel risk: ${Number(point.score).toFixed(1)}/100 · ${point.level}`;
    const weather=document.createElement('p'); weather.textContent=point.weather_score===null?'Weather risk: No successful weather assessment':`Weather risk (separate): ${Number(point.weather_score).toFixed(1)}/100 · ${point.weather_level||'Unclassified'}`;
    const link=document.createElement('a'); link.textContent='Open destination'; link.href=baseUrl+'destination.php?place='+encodeURIComponent(point.slug);
    popup.append(title,overall,weather,link); marker.bindPopup(popup); markerBySlug.set(point.slug,marker); bounds.push([point.lat,point.lng]);
  });
  if(bounds.length>1)map.fitBounds(bounds,{padding:[32,32]});else map.setView(bounds[0],4);
  const list=document.getElementById('tg-map-list');
  if(list)list.addEventListener('click',event=>{const button=event.target.closest('[data-map-slug]');if(!button)return;const marker=markerBySlug.get(button.dataset.mapSlug);if(!marker)return;map.flyTo(marker.getLatLng(),5,{duration:.6});marker.openPopup();list.querySelectorAll('button').forEach(item=>item.setAttribute('aria-pressed',item===button?'true':'false'));});
  window.addEventListener('load',()=>map.invalidateSize(),{once:true});
})();
