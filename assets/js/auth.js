(() => {
  const forms = document.querySelectorAll('[data-auth-form]');
  if (!forms.length) return;
  let csrf = '';
  const api = `${window.TG_API_BASE || 'api'}/auth.php`;
  async function init() {
    try { const r=await fetch(api,{credentials:'same-origin',headers:{Accept:'application/json'}}); const j=await r.json(); csrf=j?.data?.csrf_token || ''; }
    catch (_) { csrf=''; }
  }
  const message=(form,text,ok=false)=>{const el=form.querySelector('[data-auth-message]');if(el){el.textContent=text;el.style.color=ok?'#16865d':'#c24141';}};
  init().then(() => forms.forEach(form => form.addEventListener('submit', async event => {
    event.preventDefault();
    const action=form.dataset.authForm, fd=new FormData(form), data={action};
    for (const [k,v] of fd.entries()) data[k]=v;
    if((action==='register'||action==='reset') && data.password!==data.confirm_password){message(form,'Passwords do not match.');return;}
    if(action==='register' && !data.terms){message(form,'Please accept the terms to continue.');return;}
    const button=form.querySelector('[type="submit"]'); if(button)button.disabled=true;
    try {
      const response=await fetch(api,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify(data)});
      const result=await response.json();
      if(!response.ok || result.status!=='success') throw new Error(result?.error?.message || result?.message || 'Request failed.');
      if(result.data?.csrf_token)csrf=result.data.csrf_token;
      if(action==='login'||action==='register'){location.href=(window.TG_APP_URL || 'app.php');return;}
      message(form,result.data?.message || 'If the account is eligible, recovery instructions will be sent when email delivery is configured.',true);
      form.reset();
    } catch(error){message(form,error.message || 'Unable to complete the request.');}
    finally{if(button)button.disabled=false;}
  })));
})();
