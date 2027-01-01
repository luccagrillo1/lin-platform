// Injects themes/lin/assets/css/mobile-native.css (and the local block-3026, block-3266
// and news CSS) into staging pages and pixel-diffs with and without, at 390 and 1440 px.
// GET-only. Usage: node mobile-native-inject.mjs [out-dir]. See docs/theme/audits/2026-12-22-mobile-native.md.
import { chromium } from 'playwright';
import fs from 'fs'; import { PNG } from 'pngjs'; import pixelmatch from 'pixelmatch';
const OUT=process.argv[2]||'/tmp/mobile-native';
const S='https://staging-c59c-livinginsandpointcom.wpcomstaging.com';
const W=new URL('../../themes/lin/assets/css', import.meta.url).pathname;
const PAGES={about:'/about/',home:'/',contact:'/contact/',post:'/lis-foodie-scavenger-hunt-clue-2/',login:'/account/login/',news:'/all-posts/'};
const LOCAL=['block-3026.css','block-3266.css','news.css'];
fs.mkdirSync(OUT,{recursive:true});
const b=await chromium.launch();
const results=[];
async function shot(name,path,width,after){
  const mobile=width<768;
  const ctx=await b.newContext({viewport:{width,height:900},deviceScaleFactor:1,isMobile:mobile,hasTouch:mobile,reducedMotion:'reduce'});
  await ctx.addInitScript(()=>{let s=42;Math.random=()=>{s=(s*16807)%2147483647;return (s-1)/2147483646;};});
  // never write: block non-GET
  await ctx.route('**/*',r=>{const q=r.request(); if(q.method()!=='GET'&&q.method()!=='HEAD') return r.abort();
    const u=q.url(); if(after){for(const f of LOCAL){ if(u.includes('/themes/lin/assets/css/'+f)) return r.fulfill({contentType:'text/css',body:fs.readFileSync(W+'/'+f,'utf8')});}}
    return r.continue();});
  const p=await ctx.newPage();
  await p.goto(S+path+'?nc=mn'+Date.now(),{waitUntil:'networkidle',timeout:90000});
  await p.addStyleTag({content:'*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}'});
  if(after) await p.addStyleTag({content:fs.readFileSync(W+'/mobile-native.css','utf8')});
  await p.evaluate(async()=>{for(let y=0;y<document.body.scrollHeight;y+=600){window.scrollTo(0,y);await new Promise(r=>setTimeout(r,120));}window.scrollTo(0,0);});
  await p.waitForLoadState('networkidle'); await p.waitForTimeout(2500);
  const info=await p.evaluate(()=>{const pg=document.querySelector('#page.site');return {pageMinH:pg&&getComputedStyle(pg).minHeight, tap:getComputedStyle(document.documentElement).webkitTapHighlightColor, btnTouch:(()=>{const e=document.querySelector('.wp-block-button__link,button');return e&&[getComputedStyle(e).touchAction,getComputedStyle(e).userSelect]})()}});
  const file=OUT+'/'+name+'-'+width+'-'+(after?'after':'before')+'.png';
  await p.screenshot({path:file,fullPage:true});
  await ctx.close(); return {file,info};
}
for(const [name,path] of Object.entries(PAGES)) for(const w of [390,1440]){
  const a=await shot(name,path,w,false); const c=await shot(name,path,w,true);
  const A=PNG.sync.read(fs.readFileSync(a.file)), C=PNG.sync.read(fs.readFileSync(c.file));
  let diff='size '+A.width+'x'+A.height+' vs '+C.width+'x'+C.height;
  if(A.width===C.width&&A.height===C.height){const D=new PNG({width:A.width,height:A.height}); const n=pixelmatch(A.data,C.data,D.data,A.width,A.height,{threshold:0.1}); diff=n; if(n) fs.writeFileSync(OUT+'/'+name+'-'+w+'-diff.png',PNG.sync.write(D));}
  const r={name,w,diff,before:a.info,after:c.info}; console.log(JSON.stringify(r)); results.push(r);
}
fs.writeFileSync(OUT+'/results.json',JSON.stringify(results,null,1));
await b.close();
