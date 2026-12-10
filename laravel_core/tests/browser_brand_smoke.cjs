/* Synthetic preview only; never use production accounts or APIs. */
const assert=require('node:assert/strict');
const fs=require('node:fs');
const {chromium}=require(process.env.GYM_PLAYWRIGHT_PATH||'playwright');
const origin='http://127.0.0.1:8765';
const routes=[
 ['home','/docs/index.html','#root header'],
 ['shop','/docs/index.html#/shop','#root header'],
 ['explore','/docs/index.html#/explore','#root header'],
 ['account','/docs/index.html#/account','#root header'],
 ['cart','/docs/index.html#/cart','#root header'],
 ['admin','/docs/index.html#/admin','[data-testid="admin-layout"]'],
 ['athlete','/docs/athlete.html','main'],
 ['register','/docs/athlete-register.html','main'],
 ['coach','/docs/coach-athletes.html','main'],
 ['schedule','/docs/coach-schedule.html','main'],
 ['review','/docs/review.html','main']
];
(async()=>{
 fs.mkdirSync('browser-qa',{recursive:true});
 const browser=await chromium.launch({headless:true});
 const results=[];
 try{
 for(const viewport of [{width:360,height:800},{width:768,height:1024},{width:1440,height:900}]){
  for(const [name,path,selector] of routes){
   const context=await browser.newContext({viewport,locale:'fa-IR',reducedMotion:'reduce'});
   const page=await context.newPage(),errors=[];
   const key=viewport.width+'-'+name;
   page.on('pageerror',e=>errors.push('JS: '+e.message));
   page.on('response',r=>{if(r.url().startsWith(origin)&&r.status()>=400)errors.push('HTTP '+r.status()+': '+r.url())});
   page.on('requestfailed',r=>{if(r.url().startsWith(origin)&&r.failure()?.errorText!=='net::ERR_ABORTED')errors.push('Request: '+r.url()+' '+r.failure()?.errorText)});
   try{
    await page.goto(origin+path,{waitUntil:'domcontentloaded'});
    await page.locator(selector).first().waitFor({state:'visible',timeout:12000});
    if(name==='home'||name==='shop'||name==='explore'||name==='account'||name==='admin'||name==='review'||['athlete','register','coach','schedule'].includes(name)){
     await page.locator('img[alt="GYM"]').first().waitFor({state:'visible',timeout:5000});
     assert.ok(await page.locator('img[alt="GYM"]').first().evaluate(img=>img.complete&&img.naturalWidth>0),'Logo failed to load');
    }
    await page.evaluate(()=>document.fonts.ready);
    await page.waitForTimeout(300);
    const metrics=await page.evaluate(()=>({
     viewport:innerWidth,scrollWidth:document.documentElement.scrollWidth,
     direction:document.documentElement.dir,
     title:document.title,
     noindex:document.querySelector('meta[name=robots]')?.content||'',
     primary:getComputedStyle(document.documentElement).getPropertyValue('--gym-orange').trim().toLowerCase()
    }));
    assert.equal(metrics.direction,'rtl');
    assert.match(metrics.title,/GYM/i);
    assert.match(metrics.noindex,/noindex/i);
    assert.equal(metrics.primary,'#ff581f');
    assert.ok(metrics.scrollWidth<=metrics.viewport+2,'Horizontal overflow: '+metrics.scrollWidth+' / '+metrics.viewport);
    assert.deepEqual(errors,[]);
    results.push({key,ok:true,metrics});
   }catch(e){results.push({key,ok:false,error:String(e),errors});}
   finally{await page.screenshot({path:'browser-qa/'+key+'.png',fullPage:false,timeout:5000}).catch(()=>{});await context.close();}
  }
 }
 }finally{await browser.close();fs.writeFileSync('browser-qa/results.json',JSON.stringify(results,null,2));}
 console.log(JSON.stringify(results,null,2));
 assert.ok(results.length===33&&results.every(r=>r.ok),'One or more browser preview checks failed');
})().catch(e=>{console.error(e);process.exitCode=1;});
