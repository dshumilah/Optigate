'use strict';
/* PUBLIC config only. Never expose passwords, API keys, signing keys or SMTP settings. */
const DEFAULT_CONFIG = Object.freeze({
  institutionName:'Njoro Technical Training Institute',motto:'Technology and Innovations at Best',logoUrl:'assets/njoro-logo.png',year:2026,
  links:{},auth:{mode:'unconfigured',loginUrl:null,resetUrl:null,successRedirect:null,antiforgeryFieldName:'__RequestVerificationToken'}
});
let settings = DEFAULT_CONFIG;
const byId = id => document.getElementById(id);
const setMessage=(text,error=false)=>{const el=byId('message');el.textContent=text;el.classList.toggle('error',error)};
const routeAllowed=(raw)=>{
  if(typeof raw!=='string'||!raw.trim()) return null;
  try {
    const url=new URL(raw,location.href);
    if(!['http:','https:'].includes(url.protocol)) return null;
    // Allow same-origin paths only. External links require deliberate allowlisting on your backend.
    if(url.origin!==location.origin)return null;
    return url.pathname+url.search+url.hash;
  }catch{return null;}
};
const srcAllowed=(raw)=>{
  if(typeof raw!=='string'||!raw.trim())return null;
  try{const url=new URL(raw,location.href);return url.origin===location.origin&&['http:','https:'].includes(url.protocol)?url.href:null}catch{return null}
};
const applySettings=config=>{
  settings={...DEFAULT_CONFIG,...config,links:{...DEFAULT_CONFIG.links,...(config.links||{})},auth:{...DEFAULT_CONFIG.auth,...(config.auth||{})}};
  
  // Pull Primary & Secondary Colors from appearance configuration
  if(config && config.appearance){
    if(config.appearance.primaryColor){
      document.documentElement.style.setProperty('--primary', config.appearance.primaryColor);
      document.documentElement.style.setProperty('--blue', config.appearance.primaryColor);
    }
    if(config.appearance.secondaryColor){
      document.documentElement.style.setProperty('--secondary', config.appearance.secondaryColor);
      document.documentElement.style.setProperty('--red', config.appearance.secondaryColor);
      document.documentElement.style.setProperty('--red2', config.appearance.secondaryColor);
    }
    if(config.appearance.navyColor){
      document.documentElement.style.setProperty('--navy', config.appearance.navyColor);
    }
  }

  byId('institution-title').textContent=settings.institutionName||DEFAULT_CONFIG.institutionName;
  byId('institution-motto').textContent=settings.motto||DEFAULT_CONFIG.motto;
  byId('institution-logo').src=srcAllowed(settings.logoUrl)||'assets/njoro-logo.png';
  byId('copyright').textContent=`© ${settings.year||2026} ${settings.institutionName||DEFAULT_CONFIG.institutionName}`;
  document.title=`${settings.institutionName||DEFAULT_CONFIG.institutionName} | Portal`;
  document.querySelectorAll('[data-route]').forEach(anchor=>{
    const href=routeAllowed(settings.links[anchor.dataset.route]);
    anchor.href=href||'#';anchor.classList.toggle('unavailable',!href);
    anchor.setAttribute('aria-disabled',String(!href));
    anchor.title=href?'Open '+anchor.textContent.trim():'This link has not been configured';
  });
};
async function loadSettings(){
  let source='';
  for(const url of ['/api/portal/public-config','portal-config.json']){
    try{
      const response=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
      if(!response.ok)continue;
      const config=await response.json();
      if(!config||typeof config!=='object'||Array.isArray(config))continue;
      applySettings(config);source=url;break;
    }catch{ /* Try fallback config */ }
  }
  if(!source)applySettings(DEFAULT_CONFIG);
  byId('config-status').textContent=source==='/api/portal/public-config'?'Links from system configuration':source?'Example configuration loaded':'Configuration unavailable';
}
function showView(name){
  for(const viewName of ['login','reset']){
    const view=byId(viewName+'-view');const active=viewName===name;
    view.classList.toggle('is-active',active);
    view.setAttribute('aria-hidden',String(!active));
    view.querySelectorAll('input,button').forEach(element=>{element.disabled=!active});
  }
  setMessage('');
  setTimeout(()=>{if(!matchMedia('(prefers-reduced-motion: reduce)').matches)byId(name==='login'?'login-user':'reset-user').focus()},120);
}
const getCsrfToken=()=>document.querySelector('input[name="_token"]')?.value||document.querySelector('input[name="__RequestVerificationToken"]')?.value||document.querySelector('meta[name="csrf-token"]')?.content||'';
async function postForm(url,form,btn){
  const data=new FormData(form);
  const token=getCsrfToken();
  const name=settings.auth.antiforgeryFieldName||'_token';
  if(token)data.set(name,token);
  else {setMessage('Anti-forgery token missing. Please refresh the page.',true);return;}
  const previous=btn.innerHTML;btn.disabled=true;btn.textContent='Please wait…';
  try{
    const response=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':token,'RequestVerificationToken':token},body:data,redirect:'manual'});
    if(response.type==='opaqueredirect'){setMessage('The server returned a redirect.');return;}
    const contentType=response.headers.get('content-type')||'';
    const body=contentType.includes('json')?await response.json():null;
    if(!response.ok||body?.success===false){setMessage(body?.error?.message||body?.message||`Request failed (HTTP ${response.status}).`,true);return;}
    if(form.id==='login-form'){
      const target=routeAllowed(body?.targetUrl)||routeAllowed(body?.result?.targetUrl)||routeAllowed(settings.auth.successRedirect);
      if(target){location.assign(target);return;}
      setMessage('Login request accepted. Configure the server-provided redirect to continue securely.');
    }else setMessage('If this account is eligible, the system will provide password recovery instructions.');
  }catch{setMessage('Unable to reach the server. Check the endpoint and your connection.',true)}
  finally{btn.disabled=false;btn.innerHTML=previous;}
}
function bind(){
  byId('forgot-btn').addEventListener('click',()=>showView('reset'));
  byId('back-btn').addEventListener('click',()=>showView('login'));
  byId('show-password').addEventListener('click',()=>{
    const input=byId('login-password');const show=input.type==='password';input.type=show?'text':'password';
    byId('show-password').textContent=show?'Hide':'Show';byId('show-password').setAttribute('aria-pressed',String(show));
  });
  document.querySelectorAll('[data-route]').forEach(a=>a.addEventListener('click',event=>{
    if(a.getAttribute('aria-disabled')==='true'){
      event.preventDefault();setMessage('This destination has not yet been configured in the portal settings.',true);
    }
  }));
  byId('login-form').addEventListener('submit',async event=>{
    event.preventDefault();const form=event.currentTarget;
    if(!form.reportValidity())return;
    const url=routeAllowed(settings.auth.loginUrl);
    if(settings.auth.mode!=='form-post'||!url){setMessage('Login endpoint not configured. Connect this page to the existing ASP.NET Core login action.',true);return;}
    await postForm(url,form,byId('submit-login'));
  });
  byId('reset-form').addEventListener('submit',async event=>{
    event.preventDefault();const form=event.currentTarget;
    if(!form.reportValidity())return;
    const url=routeAllowed(settings.auth.resetUrl);
    if(settings.auth.mode!=='form-post'||!url){setMessage('Password recovery endpoint not configured. Connect the existing account recovery service.',true);return;}
    await postForm(url,form,byId('submit-reset'));
  });
  showView('login');
}
document.addEventListener('DOMContentLoaded',()=>{bind();loadSettings()});
