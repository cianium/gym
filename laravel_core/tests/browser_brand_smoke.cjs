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
 await checkExerciseMap(browser);
 await checkWorkout(browser);
 await checkClubScan(browser);
 }finally{await browser.close();fs.writeFileSync('browser-qa/results.json',JSON.stringify(results,null,2));}
 console.log(JSON.stringify(results,null,2));
 assert.ok(results.length===33&&results.every(r=>r.ok),'One or more browser preview checks failed');
})().catch(e=>{console.error(e);process.exitCode=1;});

async function checkExerciseMap(browser) {
 const template=fs.readFileSync('laravel_core/resources/views/coach-exercises.blade.php','utf8');
 const picker=template.match(/<fieldset class="muscle-picker">[\s\S]*?<\/fieldset>/)[0]
   .replace(/{{ \$labelFor\('([^']+)'\) }}/g,'$1').replace(/{{ .*? }}/g,'false');
 const muscles=Array.from(picker.matchAll(/data-muscle="([^"]+)"/g),m=>m[1]);
 assert.equal(new Set(muscles).size,17);
 const page=await browser.newPage({viewport:{width:360,height:940},hasTouch:true});
 try {
   await page.route(origin+'/exercise-test',route=>route.fulfill({contentType:'text/html; charset=utf-8',
     body:'<!doctype html><link rel="stylesheet" href="/docs/assets/gym-exercises.css"><form dir="rtl">'+picker+
       '<select name="muscle"><option value="">All</option>'+muscles.map(m=>'<option>'+m+'</option>').join('')+
       '</select></form><img width="330" src="/docs/assets/gym-movements/Plank.svg"><img width="330" src="/docs/assets/gym-movements/Jumping_Jacks.svg"><script defer src="/docs/assets/gym-muscles.js"></script>'}));
   await page.goto(origin+'/exercise-test');
   const select=page.locator('select');
   await page.locator('[data-muscle=chest] path').first().tap({timeout:5000});
   assert.equal(await select.inputValue(),'chest');
   await page.screenshot({path:'browser-qa/exercise-map.png'});
   for(const region of await page.locator('[data-muscle]').all()){
     await select.selectOption('');
     await region.press('Enter');
     assert.equal(await select.inputValue(),await region.getAttribute('data-muscle'));
     await region.press('Space');
     assert.equal(await select.inputValue(),'');
   }
   await select.selectOption('glutes');
   assert.equal(await page.locator('[data-muscle=glutes]').getAttribute('aria-pressed'),'true');
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=360));
   assert.ok(await page.evaluate(()=>Array.from(document.images).every(image=>{
     const canvas=document.createElement('canvas');
     const context=canvas.getContext('2d');
     context.drawImage(image,0,0,300,150);
     return context.getImageData(0,0,300,150).data.some((value,i)=>i%4===3 && value>0);
   })));
 } finally { await page.close(); }
}

async function checkWorkout(browser) {
 const page=await browser.newPage({viewport:{width:360,height:800},hasTouch:true});
 page.setDefaultTimeout(5000);
 const errors=[];
 page.on('pageerror',e=>errors.push(String(e)));
 const athletePage=fs.readFileSync('laravel_core/resources/views/athlete.blade.php','utf8');
 const today='2026-12-26';
 const exercises=[{name:'اسکوات',sets:2,reps:'8'}];
 let progress=[];
 try {
   await page.route('**/*',route=>{
     const url=new URL(route.request().url());
     if(url.origin!==origin) return route.abort();
     if(url.pathname==='/workout-test') return route.fulfill({contentType:'text/html; charset=utf-8',body:athletePage});
     if(url.pathname.startsWith('/assets/')) return route.continue({url:origin+'/public_html'+url.pathname});
     if(url.pathname.endsWith('/me')) return route.fulfill({json:{athlete:{id:5,name:'Test'},csrfToken:'fixture'}});
     if(url.pathname.endsWith('/plans')) return route.fulfill({json:{today,plans:[{id:12,title:'قدرت',session_version:'v',sessions:[{day:'اول',exercises}]}]}});
     if(url.pathname.endsWith('/progress')){
       if(route.request().method()==='GET') return route.fulfill({json:{progress}});
       const cmd=route.request().postDataJSON().workout;
       const log=progress[0]?.workout || {version:'v',revision:0,rest:60,exercises:[{name:'اسکوات',sets:[]}]};
       if(cmd.revision!==log.revision || cmd.version!=='v') return route.fulfill({status:409,json:{}});
       if(cmd.action==='add') log.exercises[0].sets.push({kg:cmd.kg,reps:cmd.reps});
       if(cmd.action==='finish') log.finished_at=today;
       log.revision++;
       progress=[{id:9,training_plan_id:12,performed_on:today,session_day:'اول',workout:log}];
       return route.fulfill({json:{progress:progress[0]}});
     }
     return route.fulfill({json:{}});
   });
   await page.goto(origin+'/workout-test#training');
   await page.locator('#plans button').first().tap();
   await page.locator('.live-set input').first().fill('42.5');
   await page.locator('.live-set [type=submit]').tap();
   await page.getByText('مکث',{exact:true}).tap();
   await page.getByText('ادامه',{exact:true}).tap();
   await page.getByText('رد کردن',{exact:true}).tap();
   assert.equal(progress[0].workout.exercises[0].sets[0].kg,42.5);
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=361));
   await page.screenshot({path:'browser-qa/live-workout.png'});
   await page.reload();
   await page.locator('#progress-history button').first().tap();
   page.once('dialog',dialog=>dialog.accept());
   await page.getByText('پایان تمرین',{exact:true}).tap();
   const bar=page.locator('#workout-chart progress');
   await bar.waitFor();
   assert.equal(await bar.evaluate(node=>node.value),42.5);
   await page.locator('#workout-chart select').last().selectOption('volume');
   assert.equal(await bar.evaluate(node=>node.value),340);
   assert.deepEqual(errors,[]);
 } finally { await page.close(); }
}

async function checkClubScan(browser) {
 const page=await browser.newPage({viewport:{width:360,height:800}});
 try {
   const markup=fs.readFileSync('laravel_core/resources/views/club-team.blade.php','utf8');
   await page.setContent(markup.slice(markup.indexOf('<label>کد ۱۲'),markup.indexOf('</form>',markup.indexOf('<label>کد ۱۲'))));
   await page.evaluate(()=>{
     window.BarcodeDetector=undefined;
     Object.defineProperty(navigator,'mediaDevices',{value:{getUserMedia:async()=>({
       getTracks:()=>[{stop(){ window.stopped=true; }}]
     })}});
     const preview=document.getElementById('preview');
     Object.defineProperty(preview,'srcObject',{value:null,writable:true});
     preview.play=async()=>{};
   });
   await page.addScriptTag({path:'public_html/assets/club-scan.js'});
   await page.click('#scan');
   assert.match(await page.textContent('#scan-info'),/کد عددی/);
   await page.fill('#passcode','۱۲۳۴۵۶ ٧٨٩٠١٢');
   assert.equal(await page.inputValue('#passcode'),'123456789012');
   await page.evaluate(()=>{
     window.BarcodeDetector=class {
       async detect(){return [{rawValue:'ignore'},{rawValue:'987654321012'}];}
     };
   });
   await page.click('#scan');
   await page.waitForFunction(()=>window.stopped===true,null,{timeout:3000});
   assert.equal(await page.inputValue('#passcode'),'987654321012');
   assert.ok(await page.isHidden('#preview'));
 } finally { await page.close(); }
}
