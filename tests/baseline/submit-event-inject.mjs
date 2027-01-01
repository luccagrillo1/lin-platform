// Submit an Event (4848) before migrations/2026-12-22-submit-event.php is applied:
// loads the staging page as it is (Astra's page.php), then again with what
// templates/page-plain-notitle.php changes injected (body classes, .lin-plain,
// assets/css/page-plain-notitle.css and the shared .lin-page tap rules), and
// pixel-diffs the two at 390, 768, 1024 and 1440 px. GET-only.
// Usage: node submit-event-inject.mjs [out-dir] [base-url]
import { chromium } from 'playwright';
import fs from 'fs'; import { PNG } from 'pngjs'; import pixelmatch from 'pixelmatch';
const OUT=process.argv[2]||'/tmp/submit-event-inject';
const S=process.argv[3]||'https://staging-c59c-livinginsandpointcom.wpcomstaging.com';
const PATH='/services/event-calendar/submit-an-event/';
const CSS=fs.readFileSync(new URL('../../themes/lin/assets/css/page-plain-notitle.css', import.meta.url),'utf8');
// Same as wp_add_inline_style() in themes/lin/inc/templates.php.
const TAP='.lin-page{-webkit-tap-highlight-color:transparent}'
 +'.lin-page :is(a,button,summary,label,[role="button"],input[type="submit"]){touch-action:manipulation}'
 +'.lin-page :is(button,.wp-block-button__link,[role="button"],input[type="submit"]){-webkit-user-select:none;user-select:none}';
fs.mkdirSync(OUT,{recursive:true});
const b=await chromium.launch();
async function shot(width,after){
  const mobile=width<768;
  const ctx=await b.newContext({viewport:{width,height:900},deviceScaleFactor:1,isMobile:mobile,hasTouch:mobile,reducedMotion:'reduce'});
  await ctx.addInitScript(()=>{let s=42;Math.random=()=>{s=(s*16807)%2147483647;return (s-1)/2147483646;};});
  await ctx.route('**/*',r=>{const m=r.request().method(); return (m==='GET'||m==='HEAD')?r.continue():r.abort();});
  const p=await ctx.newPage();
  const res=await p.goto(S+PATH+'?nc=se'+Date.now(),{waitUntil:'networkidle',timeout:90000});
  if(res.status()!==200) throw new Error('HTTP '+res.status());
  await p.addStyleTag({content:'*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}'});
  if(after){
    await p.evaluate(()=>{const c=document.body.classList; c.remove('page-template-default');
      c.add('page-template','page-template-templates','page-template-page-plain-notitle','page-template-templatespage-plain-notitle-php','lin-page','lin-page-page-plain-notitle');
      document.querySelector('article .entry-content').classList.add('lin-plain');});
    await p.addStyleTag({content:CSS}); await p.addStyleTag({content:TAP});
  }
  await p.evaluate(async()=>{for(let y=0;y<document.body.scrollHeight;y+=600){window.scrollTo(0,y);await new Promise(r=>setTimeout(r,120));}window.scrollTo(0,0);});
  await p.waitForLoadState('networkidle'); await p.waitForTimeout(2500);
  const h1=await p.evaluate(()=>[...document.querySelectorAll('h1')].map(e=>e.textContent.trim()));
  const file=OUT+'/'+width+'-'+(after?'after':'before')+'.png';
  await p.screenshot({path:file,fullPage:true}); await ctx.close(); return {file,h1};
}
let bad=0;
for(const w of [390,768,1024,1440]){
  const a=await shot(w,false), c=await shot(w,true);
  const A=PNG.sync.read(fs.readFileSync(a.file)), C=PNG.sync.read(fs.readFileSync(c.file));
  let diff='size '+A.width+'x'+A.height+' vs '+C.width+'x'+C.height;
  if(A.width===C.width&&A.height===C.height){const D=new PNG({width:A.width,height:A.height}); diff=pixelmatch(A.data,C.data,D.data,A.width,A.height,{threshold:0.1}); if(diff) fs.writeFileSync(OUT+'/'+w+'-diff.png',PNG.sync.write(D));}
  if(diff!==0) bad++;
  console.log(JSON.stringify({w,diff,h1Before:a.h1,h1After:c.h1}));
}
await b.close(); process.exit(bad?1:0);
