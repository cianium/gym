<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>مدیریت ورزشکاران و برنامه‌ها | GYM</title><meta name="robots" content="noindex,nofollow"><link rel="stylesheet" href="/assets/fitness-portals.css?v=20261203-coach"><link rel="icon" href="/assets/gym-favicon.png"><meta name="application-name" content="GYM"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap"><link rel="stylesheet" href="/assets/gym-brand.css?v=2"></head><body class="coach-portal"><main><a class="gym-portal-brand" href="/"><img src="/assets/gym-logo-dark.svg" alt="GYM"></a><nav aria-label="ابزارهای مربی"><a href="/admin">پنل مدیریت</a>@if(\App\Services\ClubPlatform::permitted(request()))
<a href="/admin/platform">سوپرادمین</a>
@endif
<a href="/notifications">اعلان‌ها</a><a href="/coach/studio">عملکرد و مدیریت باشگاه</a><a href="/coach/schedule">جلسات مشاوره و پیام‌ها</a><a href="/coach/exercises">بانک حرکات ورزشی</a><a href="/athlete">پنل ورزشکار</a></nav><h1>مدیریت ورزشکاران و برنامه‌های تمرینی</h1><p id="message" class="coach-feedback" role="status">در حال بارگیری…</p><button id="retry" type="button" class="secondary" hidden>تلاش دوباره</button><section id="authError" hidden><h2>ورود مدیریت لازم است</h2><p>ابتدا از پنل مدیریت وارد شوید و سپس این صفحه را باز کنید.</p><a href="/admin">رفتن به پنل مدیریت</a></section><div id="content" hidden><section><h2>ثبت ورزشکار جدید</h2><form id="athleteForm"><div class="grid"><label>نام کامل<input name="name" maxlength="150" required></label><label>ایمیل<input name="email" type="email" dir="ltr" maxlength="190" required></label><label>شماره تماس<input name="phone" type="tel" dir="ltr" autocomplete="tel" maxlength="20" required></label><label>رمز اولیه (حداقل ۱۲ نویسه)<input name="password" type="password" minlength="12" autocomplete="new-password" required></label></div><button>ثبت ورزشکار</button></form><h2>ورزشکاران</h2><div id="athletes"></div></section><section><h2>ساخت / ویرایش برنامه تمرینی</h2><form id="planForm"><input type="hidden" name="plan_id"><div class="grid"><label>ورزشکار<select name="athlete_id" id="athleteSelect" required></select></label><label>عنوان برنامه<input name="title" maxlength="180" required></label><label>وضعیت<select name="status"><option value="draft">پیش‌نویس</option><option value="published">منتشرشده</option><option value="archived">آرشیو</option></select></label><label>شروع<input name="starts_on" type="date"></label><label>پایان<input name="ends_on" type="date"></label></div><label>توضیحات<textarea name="description" maxlength="10000" rows="3"></textarea></label><div id="sessions"></div><button type="button" class="secondary" id="addDay">افزودن روز تمرین</button><button type="submit">ذخیره برنامه</button><button type="button" class="secondary" id="resetPlan">برنامه جدید</button></form></section><section><h2>برنامه‌های ثبت‌شده</h2><div id="plans"></div><nav id="planPages" aria-label="صفحه‌های برنامه‌ها" hidden><button type="button" id="prevPlans" class="secondary">قبلی</button><span id="planPage"></span><button type="button" id="nextPlans" class="secondary">بعدی</button></nav></section><section><h2>گزارش پیشرفت ورزشکار</h2><label>ورزشکار<select id="progressAthlete"></select></label><button id="showProgress">نمایش گزارش‌ها</button><div id="progress" role="status"></div></section></div><footer class="gym-portal-footer">تمامی حقوق برای GYM محفوظ است.</footer></main><script>
'use strict';let csrf='',athletes=[],plans=[],planPage=1;const $=id=>document.getElementById(id);const msg=(t,kind='info')=>{$('message').textContent=t;$('message').dataset.kind=kind};const node=(tag,text)=>{const n=document.createElement(tag);n.textContent=String(text??'');return n};const option=(v,t)=>{const n=node('option',t);n.value=v;return n};
async function api(path,method='GET',body){const r=await fetch('/api/v1/'+path,{method,credentials:'same-origin',headers:{'Accept':'application/json','Content-Type':'application/json',...(csrf?{'X-CSRF-Token':csrf}:{})},...(body!==undefined?{body:JSON.stringify(body)}:{})});const d=await r.json().catch(()=>({}));if(!r.ok)throw Error(d.message||d.error||'خطای سرور ('+r.status+')');return d}
function addExercise(container,ex={}){
    const row=node('div');row.className='item exercise';
    const selectedId=document.createElement('input');selectedId.type='hidden';selectedId.dataset.field='exercise_id';selectedId.value=ex.exercise_id||'';row.append(selectedId);
    let nameInput;
    for(const [key,label,type] of [['name','نام حرکت','text'],['sets','ست','number'],['reps','تکرار','text']]){
        const l=node('label',label),input=document.createElement('input');input.dataset.field=key;input.type=type;input.value=ex[key]??'';
        if(key==='name'){input.required=true;input.maxLength=180;nameInput=input}
        if(key==='sets'){input.min='1';input.max='30'}
        if(key==='reps')input.maxLength=60;
        l.append(input);row.append(l)
    }
    const lookup=node('button','جست‌وجو در بانک حرکات');lookup.type='button';lookup.className='secondary';
    const status=node('p','');status.setAttribute('role','status');
    const choices=document.createElement('select');choices.hidden=true;choices.setAttribute('aria-label','انتخاب حرکت از بانک');
    let found=[];
    nameInput.addEventListener('input',()=>{selectedId.value='';choices.hidden=true;found=[];status.textContent=''});
    lookup.onclick=async()=>{
        const q=nameInput.value.trim();
        if(q.length<2){status.textContent='حداقل دو حرف فارسی یا انگلیسی از نام حرکت وارد کنید.';return}
        lookup.disabled=true;choices.hidden=true;status.textContent='در حال جست‌وجو…';
        try{
            const result=await api('admin/exercises?q='+encodeURIComponent(q.slice(0,100)));
            if(!row.isConnected||nameInput.value.trim()!==q)return;
            found=result.data||[];choices.replaceChildren(option('','انتخاب حرکت'),...found.map(item=>option(item.id,item.name_fa ? item.name_fa+" — "+item.name : item.name)));
            choices.hidden=!found.length;status.textContent=found.length?'نتیجه‌ها: '+result.total+'؛ حداکثر ۲۴ حرکت نمایش داده می‌شود.':'حرکتی پیدا نشد؛ می‌توانید نام دلخواه را نگه دارید.';
        }catch(error){status.textContent='بانک حرکات در دسترس نیست؛ ورود دستی همچنان ممکن است.'}
        finally{lookup.disabled=false}
    };
    choices.onchange=()=>{const match=found.find(item=>item.id===choices.value);if(match){nameInput.value=match.name_fa && /[\u0600-\u06ff]/.test(nameInput.value) ? match.name_fa : match.name;selectedId.value=match.id;status.textContent='حرکت از بانک انتخاب شد.';choices.hidden=true}};
    row.append(lookup,status,choices);
    const remove=node('button','حذف حرکت');remove.type='button';remove.className='secondary';remove.onclick=()=>row.remove();row.append(remove);container.append(row)
}
function addDay(day={}){const wrap=node('fieldset');wrap.className='day';const legend=node('legend','روز تمرین');wrap.append(legend);const label=node('label','نام روز');const inp=document.createElement('input');inp.className='dayName';inp.required=true;inp.maxLength=80;inp.value=day.day||'';label.append(inp);wrap.append(label);const exercises=node('div');exercises.className='exercises';wrap.append(exercises);for(const ex of day.exercises||[{}])addExercise(exercises,ex);const add=node('button','افزودن حرکت');add.type='button';add.className='secondary';add.onclick=()=>addExercise(exercises);const remove=node('button','حذف روز');remove.type='button';remove.className='secondary';remove.onclick=()=>wrap.remove();wrap.append(add,remove);$('sessions').append(wrap)}
function readSessions(){return [...document.querySelectorAll('.day')].map(day=>({day:day.querySelector('.dayName').value.trim(),exercises:[...day.querySelectorAll('.exercise')].map(row=>{const f=k=>row.querySelector('[data-field="'+k+'"]').value.trim();return {name:f('name'),sets:f('sets')?Number(f('sets')):null,reps:f('reps')||null,...(f('exercise_id')?{exercise_id:f('exercise_id')}:{})}})}))}
function resetPlan(){$('planForm').reset();$('planForm').elements.plan_id.value='';$('sessions').replaceChildren();addDay()}
const planStatus = {draft: 'پیش‌نویس', published: 'منتشرشده', archived: 'آرشیو'};
const persian = new Intl.NumberFormat('fa-IR');
function renderAthletes() {
    const host = $('athletes');
    host.replaceChildren();
    for (const athlete of athletes) {
        const item = node('div', athlete.name + ' — ' + athlete.email + ' — ' + athlete.phone);
        item.className = 'item';
        host.append(item);
    }
    if (!athletes.length) host.append(node('p', 'هنوز ورزشکاری ثبت نشده است.'));
    for (const id of ['athleteSelect', 'progressAthlete']) {
        const select = $(id);
        const previous = select.value;
        select.replaceChildren(option('', 'انتخاب ورزشکار'), ...athletes.map(a => option(a.id, a.name + ' (' + a.email + ')')));
        if (athletes.some(a => String(a.id) === previous)) select.value = previous;
        select.disabled = !athletes.length;
    }
    $('showProgress').disabled = !$('progressAthlete').value;
    $('planForm').querySelector('[type="submit"]').disabled = !athletes.length;
}
function renderPlans() {
    const host = $('plans');
    host.replaceChildren();
    for (const plan of plans) {
        const athleteName = athletes.find(a => a.id === plan.athlete_id)?.name || 'ورزشکار ' + persian.format(plan.athlete_id);
        const item = node('div', plan.title + ' — ' + athleteName + ' — ' + (planStatus[plan.status] || plan.status));
        item.className = 'item';
        const edit = node('button', 'ویرایش');
        edit.type = 'button';
        edit.setAttribute('aria-label', 'ویرایش ' + plan.title);
        edit.onclick = () => {
            resetPlan();
            const form = $('planForm');
            for (const key of ['athlete_id', 'title', 'description', 'status', 'starts_on', 'ends_on']) {
                form.elements[key].value = plan[key] ?? '';
            }
            form.elements.plan_id.value = plan.id;
            $('sessions').replaceChildren();
            for (const session of plan.sessions || []) addDay(session);
            form.elements.title.focus();
        };
        item.append(edit);
        host.append(item);
    }
    if (!plans.length) host.append(node('p', 'هنوز برنامه‌ای ثبت نشده است.'));
}
async function loadPlans(page = planPage) {
    $('prevPlans').disabled = $('nextPlans').disabled = true;
    try {
        const { plans: result } = await api('admin/training-plans?page=' + page);
        plans = result.data;
        planPage = result.current_page;
        $('planPages').hidden = result.last_page <= 1;
        $('planPage').textContent = persian.format(planPage) + ' از ' + persian.format(result.last_page);
        renderPlans();
        $('prevPlans').disabled = planPage <= 1;
        $('nextPlans').disabled = planPage >= result.last_page;
    } catch (error) {
        $('prevPlans').disabled = planPage <= 1;
        $('nextPlans').disabled = false;
        throw error;
    }
}
async function refresh() {
    const { athletes: records } = await api('admin/athletes');
    athletes = records;
    renderAthletes();
    await loadPlans();
}
function handleForm(id, action) {
    const form = $(id);
    const submit = form.querySelector('button:not([type]),button[type="submit"]');
    form.onsubmit = async event => {
        event.preventDefault();
        if (submit.disabled) return;
        submit.disabled = true;
        msg('در حال ذخیره…');
        try { await action(form); }
        catch (error) { msg(error.message, 'error'); }
        finally { submit.disabled = false; }
    };
}
$('addDay').onclick = () => addDay();
$('resetPlan').onclick = resetPlan;
$('prevPlans').onclick = () => loadPlans(planPage - 1).catch(error => msg(error.message, 'error'));
$('nextPlans').onclick = () => loadPlans(planPage + 1).catch(error => msg(error.message, 'error'));

handleForm('athleteForm', async form => {
    await api('admin/athletes', 'POST', Object.fromEntries(new FormData(form)));
    form.reset();
    try { await refresh(); }
    catch { msg('ورزشکار ثبت شد. تازه‌سازی فهرست انجام نشد.', 'error'); return; }
    msg('ورزشکار ثبت شد');
});
handleForm('planForm', async form => {
    const data = Object.fromEntries(new FormData(form));
    const id = data.plan_id;
    delete data.plan_id;
    data.athlete_id = Number(data.athlete_id);
    data.starts_on ||= null;
    data.ends_on ||= null;
    data.sessions = readSessions();
    if (!data.sessions.length || data.sessions.some(session => !session.exercises.length)) {
        throw Error('برای هر روز حداقل یک حرکت وارد کنید.');
    }
    await api(id ? 'admin/training-plans/' + id : 'admin/training-plans', id ? 'PUT' : 'POST', data);
    resetPlan();
    try { await loadPlans(id ? planPage : 1); }
    catch { msg('برنامه ذخیره شد. تازه‌سازی فهرست انجام نشد.', 'error'); return; }
    msg('برنامه ذخیره شد');
});
$('progressAthlete').onchange = () => {
    $('progress').replaceChildren();
    $('showProgress').disabled = !$('progressAthlete').value;
};
$('showProgress').onclick = async () => {
    const id = $('progressAthlete').value;
    if (!id) return;
    $('showProgress').disabled = true;
    $('progress').replaceChildren(node('p', 'در حال بارگیری گزارش‌ها…'));
    try {
        const { progress } = await api('admin/athletes/' + encodeURIComponent(id) + '/progress');
        if ($('progressAthlete').value !== id) return;
        $('progress').replaceChildren(...progress.map(entry => {
            const item = node('div', entry.performed_on + ' | ' + entry.session_day + ' | سختی ' + (entry.effort ?? '—') + ' | ' + (entry.notes || ''));
            item.className = 'item';
            return item;
        }));
        if (!progress.length) $('progress').append(node('p', 'گزارشی ثبت نشده است.'));
    } catch (error) {
        if ($('progressAthlete').value === id) $('progress').replaceChildren(node('p', error.message));
    } finally {
        if ($('progressAthlete').value === id) $('showProgress').disabled = false;
    }
};
async function start() {
    $('retry').hidden = true;
    msg('در حال بارگیری…');
    try {
        const session = await api('auth/session');
        if (!session.authenticated || session.mustChangePassword) {
            msg('');
            $('authError').hidden = false;
            return;
        }
        csrf = session.csrfToken;
        await refresh();
        resetPlan();
        $('content').hidden = false;
        msg('');
    } catch (error) {
        msg(error.message, 'error');
        $('retry').hidden = false;
    }
}
$('retry').onclick = start;
start();
</script></body></html>
