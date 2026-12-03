/* OptiGate UI interactions. Set `data-mode="live"` on <body> ONLY after
   verifying your ASP.NET Core form action, antiforgery token, and field names.
   Default is `preview`: no authentication or recovery email is sent. */
const icons={
 user:'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
 lock:'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
 eye:'<path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
 mail:'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m3 6 9 7 9-7"/>',
 gate:'<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M15 4v16M3 10h18"/>',
 fingerprint:'<path d="M4 12a8 8 0 0 1 16 0M7 12a5 5 0 0 1 10 0M10 12a2 2 0 0 1 4 0M7 15c0 3-1 5-2 6M12 15c0 3-.5 5-2 7M17 15c0 3 0 4 2 6"/>',
 clipboard:'<rect x="5" y="5" width="14" height="17" rx="2"/><rect x="9" y="2" width="6" height="5" rx="1"/><path d="M9 12h6M9 16h6"/>',
 users:'<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M17 5a3 3 0 0 1 0 6M18 15a5 5 0 0 1 3 5"/>',
 shield:'<path d="M12 2 20 5v6c0 5-3 8-8 11-5-3-8-6-8-11V5l8-3Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
 settings:'<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>'};
document.querySelectorAll('[data-icon]').forEach(el=>{const v=icons[el.dataset.icon];if(v)el.innerHTML=`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${v}</svg>`});
const loginPanel=document.getElementById('loginPanel'), resetPanel=document.getElementById('resetPanel');
function showPanel(mode){const reset=mode==='reset';loginPanel.classList.toggle('is-active',!reset);resetPanel.classList.toggle('is-active',reset);loginPanel.inert=reset;resetPanel.inert=!reset;loginPanel.setAttribute('aria-hidden',String(reset));resetPanel.setAttribute('aria-hidden',String(!reset));document.getElementById('loginStatus').textContent='';document.getElementById('resetStatus').textContent='';history.replaceState(null,'',location.pathname+location.search+(reset?'#reset':''));setTimeout(()=>document.getElementById(reset?'resetEmail':'username').focus(),390)}
document.getElementById('forgotBtn').addEventListener('click',()=>showPanel('reset'));
document.getElementById('backBtn').addEventListener('click',()=>showPanel('login'));
if(location.hash==='#reset')showPanel('reset');
document.getElementById('togglePassword').addEventListener('click',function(){const pass=document.getElementById('password');const show=pass.type==='password';pass.type=show?'text':'password';this.setAttribute('aria-label',show?'Hide password':'Show password');this.setAttribute('aria-pressed',String(show))});
const live=document.body.dataset.mode==='live';
for(const [formId,buttonId,statusId,msg] of [['loginForm','loginSubmit','loginStatus','Preview mode: connect the login form to your existing ASP.NET Core endpoint.'],['resetForm','resetSubmit','resetStatus','Preview mode: connect the reset form to your existing password recovery endpoint.']]){
 document.getElementById(formId).addEventListener('submit',function(e){if(live)return; e.preventDefault();const b=document.getElementById(buttonId),status=document.getElementById(statusId);b.disabled=true;b.classList.add('loading');status.classList.remove('error');status.textContent='';setTimeout(()=>{b.disabled=false;b.classList.remove('loading');status.textContent=msg},650)});
}
