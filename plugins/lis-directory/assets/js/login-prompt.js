/* Sign-in card (includes/login-prompt.php). Moved as-is from Code Snippet #45
   "LIS Login Prompt v3.2" in 0.88.11. Opens only on gated clicks,
   window.lisOpenLoginCard(url) or a lis:login-required event. Posts JSON to
   lisAjax.url (/wp-json/lis/v1/login). On the WP User Manager login page it
   replaces that form inline; the form stays as the no-JS fallback. */
(function(){
var card=document.getElementById('lis-login-card');if(!card)return;
var preview=card.getAttribute('data-preview')==='1';
// Links that need an account. Matched against the link's pathname.
var GATED=[/\/add-listing\/?$/,/\/post-job-opening\/?$/,/\/my-job-postings\/?$/,/\/claim/,/^\/account\/(listings|events|saved)\/?$/];
var intended=null,lastFocus=null;
function loggedIn(){return document.body.classList.contains('logged-in');}
function show(target){
  intended=target||null;
  try{if(intended)sessionStorage.setItem('lis_intended_action',intended);}catch(e){}
  var reg=card.querySelector('.lis-lc-register');
  if(reg){reg.href='/account/register/'+(intended?'?redirect_to='+encodeURIComponent(intended):'');}
  lastFocus=document.activeElement;
  card.hidden=false;
  requestAnimationFrame(function(){requestAnimationFrame(function(){card.classList.add('is-in');var f=card.querySelector('input[name=username]');if(f)f.focus();});});
}
function hide(){if(card.classList.contains('is-inline'))return;card.classList.remove('is-in');setTimeout(function(){card.hidden=true;},300);if(lastFocus&&lastFocus.focus)lastFocus.focus();}
window.lisOpenLoginCard=function(target){if(!loggedIn())show(target||location.href);};
document.addEventListener('lis:login-required',function(e){window.lisOpenLoginCard(e&&e.detail&&e.detail.url);});
function gatedHref(el){
  if(el.closest('#lis-login-card'))return null;
  var g=el.closest('[data-requires-login],[data-lis-gated]');
  if(g)return g.getAttribute('href')||g.getAttribute('data-href')||location.href;
  var a=el.closest('a[href]');if(!a)return null;
  if(a.origin!==location.origin)return null;
  var path=a.pathname;for(var i=0;i<GATED.length;i++){if(GATED[i].test(path))return a.href;}
  return null;
}
// Capture phase on window: runs before document-level handlers (Snippet #16 / PUM).
window.addEventListener('click',function(e){
  if(loggedIn()||e.defaultPrevented||e.button!==0||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;
  var href=gatedHref(e.target);if(!href)return;
  e.preventDefault();e.stopPropagation();e.stopImmediatePropagation();
  show(href);
},true);
card.querySelector('.lis-lc-close').addEventListener('click',hide);
card.querySelector('.lis-lc-later').addEventListener('click',hide);
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!card.hidden)hide();});
var form=card.querySelector('form'),msg=card.querySelector('.lis-lc-msg'),btn=card.querySelector('.lis-lc-submit');
form.addEventListener('submit',function(e){e.preventDefault();msg.className='lis-lc-msg';msg.textContent='';
if(typeof lisAjax==='undefined'||!lisAjax.url){location.href='/account/login/'+(intended?'?redirect_to='+encodeURIComponent(intended):'');return;}
var u=form.username.value.trim(),pw=form.password.value;if(!u||!pw){msg.textContent='Enter your username or email and password.';return;}
btn.disabled=true;btn.textContent='Signing in…';
fetch(lisAjax.url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({username:u,password:pw,remember:form.remember.checked?1:0,lis_nonce:lisAjax.nonce})}).then(function(r){return r.json();}).then(function(d){if(d&&d.success){msg.className='lis-lc-msg is-ok';msg.textContent='Signed in. One moment…';try{sessionStorage.removeItem('lis_intended_action');}catch(x){}setTimeout(function(){if(intended&&intended!==location.href){location.href=intended;}else{location.reload();}},400);}else{btn.disabled=false;btn.textContent='Sign in';msg.textContent=(d&&d.data&&d.data.message)?String(d.data.message).replace(/<[^>]*>/g,''):'That username or password didn’t match.';}}).catch(function(){btn.disabled=false;btn.textContent='Sign in';msg.textContent='Couldn’t reach the server. Try again.';});});
if(card.getAttribute('data-inline')==='1'&&!loggedIn()){var wf=document.querySelector('.wpum-login-form');if(wf){var rt='';try{rt=new URL(location.href).searchParams.get('redirect_to')||'';var ru=new URL(rt,location.href);rt=ru.origin===location.origin?ru.href:'';}catch(x){rt='';}intended=rt||(location.origin+'/account/');var reg2=card.querySelector('.lis-lc-register');if(reg2&&rt){reg2.href='/account/register/?redirect_to='+encodeURIComponent(rt);}card.classList.add('is-inline','is-in');card.setAttribute('role','region');card.setAttribute('aria-label','Sign in');card.removeAttribute('aria-modal');wf.parentNode.insertBefore(card,wf);card.hidden=false;document.body.classList.add('lis-login-inline-on');}}
if(preview){setTimeout(function(){show(null);},300);}
})();
