(() => {
 const csrf=()=>window.TG_CSRF||'';
 async function request(url,method='GET',data=null){
  const options={method,credentials:'same-origin',headers:{Accept:'application/json'}};
  if(data){options.headers['Content-Type']='application/json';options.headers['X-CSRF-Token']=csrf();options.body=JSON.stringify(data);}
  const r=await fetch(url,options);const j=await r.json();if(!r.ok||j.status!=='success')throw Error(j?.error?.message||j?.message||'Request failed.');return j.data;
 }
 const message=(form,text)=>{const el=form.querySelector('[data-form-message]');if(el)el.textContent=text;};
 const tripForm=document.querySelector('[data-create-trip]');
 if(tripForm)tripForm.addEventListener('submit',async e=>{
  e.preventDefault();const fd=new FormData(tripForm);const data=Object.fromEntries(fd.entries());
  try{const created=await request(`${window.TG_WORKSPACE_API}`,'POST',{action:'create_trip',...data});if(data.destination_id)await request(`${window.TG_WORKSPACE_API}`,'POST',{action:'add_trip_destination',trip_id:created.trip_id,destination_id:Number(data.destination_id)});message(tripForm,'Trip created. Refresh to see the updated list.');tripForm.reset();}
  catch(err){message(tripForm,err.message);}
 });
 document.querySelectorAll('[data-delete-trip]').forEach(btn=>btn.addEventListener('click',async()=>{
  btn.disabled=true;try{await request(window.TG_WORKSPACE_API,'POST',{action:'delete_trip',trip_id:Number(btn.dataset.deleteTrip)});btn.closest('article')?.remove();}
  catch(e){btn.disabled=false;alert(e.message);}
 }));
 document.querySelectorAll('[data-unsave-id]').forEach(btn=>btn.addEventListener('click',async()=>{
  btn.disabled=true;try{await request(window.TG_WORKSPACE_API,'POST',{action:'unsave_destination',destination_id:Number(btn.dataset.unsaveId)});btn.closest('article')?.remove();}
  catch(e){btn.disabled=false;alert(e.message);}
 }));
 document.querySelectorAll('[data-read-notification]').forEach(btn=>btn.addEventListener('click',async()=>{
  btn.disabled=true;try{await request(window.TG_NOTIFICATIONS_API,'POST',{notification_id:Number(btn.dataset.readNotification)});btn.textContent='Read';}
  catch(e){btn.disabled=false;alert(e.message);}
 }));
 const reportForm=document.querySelector('[data-create-report]');
 if(reportForm)reportForm.addEventListener('submit',async e=>{
  e.preventDefault();const fd=new FormData(reportForm);
  try{const result=await request(window.TG_REPORTS_API,'POST',{destination_id:Number(fd.get('destination_id'))});message(reportForm,'Report generated. Reload this page to access the download.');if(result.download_url)window.location.href=result.download_url;}
  catch(err){message(reportForm,err.message);}
 });
 const profileForm=document.querySelector('[data-profile-form]');
 if(profileForm)profileForm.addEventListener('submit',async e=>{
  e.preventDefault();const fd=new FormData(profileForm);try{await request(window.TG_WORKSPACE_API,'POST',{action:'save_profile',...Object.fromEntries(fd.entries())});message(profileForm,'Profile updated.');}catch(err){message(profileForm,err.message);}
 });

 const passwordForm=document.querySelector('[data-change-password]');
 if(passwordForm)passwordForm.addEventListener('submit',async e=>{
  e.preventDefault();const fd=new FormData(passwordForm);
  try{const r=await fetch(window.TG_AUTH_API,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf()},body:JSON.stringify({action:'change_password',...Object.fromEntries(fd.entries())})});const j=await r.json();if(!r.ok||j.status!=='success')throw Error(j?.error?.message||'Password update failed.');message(passwordForm,'Password updated. Other sessions have been invalidated.');passwordForm.reset();}
  catch(err){message(passwordForm,err.message);}
 });

 const prefsForm=document.querySelector('[data-preferences-form]');
 if(prefsForm)prefsForm.addEventListener('submit',async e=>{
  e.preventDefault();const fd=new FormData(prefsForm);try{await request(window.TG_WORKSPACE_API,'POST',{action:'save_preferences',...Object.fromEntries(fd.entries())});message(prefsForm,'Preferences saved to your account.');}catch(err){message(prefsForm,err.message);}
 });
})();
