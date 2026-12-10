<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>جلسات مشاوره و پیام‌ها | GYM</title>
<meta name="robots" content="noindex,nofollow">
<link rel="stylesheet" href="/assets/fitness-portals.css?v=20261203-coach">
<link rel="icon" href="/assets/gym-favicon.png"><meta name="application-name" content="GYM"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap"><link rel="stylesheet" href="/assets/gym-brand.css?v=2"></head>
<body class="coach-portal"><main><a class="gym-portal-brand" href="/"><img src="/assets/gym-logo-dark.svg" alt="GYM"></a>
<header><div><h1>مدیریت جلسات مشاوره</h1><p>زمان‌های آزاد، درخواست‌های ورزشکاران و پیام‌های خصوصی</p></div><nav aria-label="ابزارهای مربی"><a href="/admin">پنل اصلی</a><a href="/coach/athletes">برنامه‌های تمرینی</a></nav></header>
<p id="status" class="coach-feedback" role="status">در حال بارگیری…</p><button id="retry" type="button" class="alt" hidden>تلاش دوباره</button>
<section id="needAuth" hidden><h2>ورود مدیریت لازم است</h2><p>برای دیدن اطلاعات خصوصی ابتدا وارد پنل شوید.</p><a href="/admin">ورود به پنل</a></section>
<div id="dashboard" hidden>
<div class="grid">
<section><h2>افزودن زمان مشاوره</h2><p class="muted">زمان بر اساس ساعت دستگاه شما وارد می‌شود. جلسات باید ۱۵ تا ۱۸۰ دقیقه باشند.</p>
<form id="newSlot"><label>شروع جلسه<input type="datetime-local" name="start" required></label><label>پایان جلسه<input type="datetime-local" name="end" required></label><button>ثبت زمان آزاد</button></form>
<h2>زمان‌های تعریف‌شده</h2><div id="slots"></div></section>
<section><h2>درخواست‌های مشاوره</h2><div id="bookings"></div></section>
</div>
<section><h2>درخواست‌های مشاوره از سایت</h2><p class="muted">این درخواست‌ها پیش از ثبت‌نام ورزشکار دریافت شده‌اند و با رزرو قطعی تفاوت دارند.</p><div id="leads"></div></section><section><h2>گفت‌وگوی خصوصی مربی و ورزشکار</h2><label>انتخاب ورزشکار<select id="athleteId" aria-label="ورزشکار برای پیام‌رسانی"></select></label>
<button type="button" class="alt" id="loadMessages">نمایش پیام‌ها</button><div id="messages" class="messages" role="region" aria-label="پیام‌های خصوصی" tabindex="0" aria-live="polite"></div>
<form id="sendMessage"><label>پیام<textarea id="messageText" maxlength="2000" required placeholder="پاسخ خود را برای ورزشکار بنویسید..."></textarea></label><button>ارسال پیام خصوصی</button></form></section>
<section><h2>وضعیت اعلان‌های پیامکی</h2><p class="muted">موارد «نامشخص» باید از پنل سرویس‌دهنده بررسی شوند؛ ارسال دوباره خودکار انجام نمی‌شود.</p><div id="smsJobs"></div></section>
<button type="button" class="alt" id="reload">تازه‌سازی اطلاعات</button>
</div>
<footer class="gym-portal-footer">تمامی حقوق برای GYM محفوظ است.</footer></main>
<script>
'use strict';let csrf='';const $=id=>document.getElementById(id);const el=(tag,txt)=>{const n=document.createElement(tag);n.textContent=String(txt??'');return n};
const state=(txt, kind='info')=>{$('status').textContent=txt;$('status').dataset.kind=kind};
const labels={requested:'در انتظار تأیید',confirmed:'تأییدشده',completed:'انجام‌شده',cancelled:'لغوشده',new:'جدید',contacted:'پیگیری‌شده',closed:'بسته',archived:'بایگانی‌شده'};
function setMessageControls(busy = false) {
  const disabled = busy || !$('athleteId').value;
  $('loadMessages').disabled = disabled;
  $('sendMessage').querySelector('button').disabled = disabled;
}
let messageRequest = 0;

const date=t=>t?new Date(t).toLocaleString('fa-IR',{dateStyle:'medium',timeStyle:'short'}):'—';
async function api(path,method='GET',body){const r=await fetch('/api/v1/'+path,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json',...(csrf?{'X-CSRF-Token':csrf}:{})},...(body!==undefined?{body:JSON.stringify(body)}:{})});const d=await r.json().catch(()=>({}));if(!r.ok)throw Error(d.error||d.message||'خطای سرور: '+r.status);return d}
function button(label,fn,type='alt'){const b=el('button',label);b.type='button';b.className=type;b.onclick=async()=>{b.disabled=true;try{await fn();state('عملیات انجام شد')}catch(e){state(e.message,'error')}finally{b.disabled=false}};return b}
async function loadSlots(){const r=await api('admin/consultation-slots');const host=$('slots');host.replaceChildren();for(const s of r.slots){const box=el('div');box.className='item';box.append(el('div',date(s.starts_at)+' تا '+date(s.ends_at)));box.append(el('small',s.is_active?(s.active_booking?'رزروشده':'آزاد'):'غیرفعال'));if(s.is_active&&!s.active_booking)box.append(button('غیرفعال‌کردن',async()=>{await api('admin/consultation-slots/'+s.id+'/disable','POST');await loadSlots()}));host.append(box)}if(!r.slots.length)host.append(el('p','هنوز زمانی ثبت نشده است'))}
async function loadBookings(){const r=await api('admin/consultation-bookings');const host=$('bookings');host.replaceChildren();for(const b of r.bookings){const box=el('div');box.className='item';box.append(el('strong',(b.athlete?.name||'ورزشکار')+' · '+date(b.slot?.starts_at)));box.append(el('div','وضعیت: '+(labels[b.status]||b.status)));box.append(el('p','شماره تماس: '+(b.athlete?.phone||'—')));if(b.athlete_note)box.append(el('p','درخواست ورزشکار: '+b.athlete_note));if(b.status==='requested')box.append(button('تأیید',async()=>{await changeStatus(b.id,'confirmed')}));if(b.status==='confirmed')box.append(button('انجام شد',async()=>{await changeStatus(b.id,'completed')}));if(['requested','confirmed'].includes(b.status))box.append(button('لغو جلسه',async()=>{if(!confirm('این رزرو لغو شود؟'))return;await changeStatus(b.id,'cancelled')},'danger'));host.append(box)}if(!r.bookings.length)host.append(el('p','هنوز درخواستی ثبت نشده است'))}
async function changeStatus(id,status){await api('admin/consultation-bookings/'+id+'/status','POST',{status});await Promise.all([loadBookings(),loadSlots()])}
async function loadLeads(){const r=await api('admin/consultation-leads');const host=$('leads');host.replaceChildren();for(const lead of r.leads){const box=el('div');box.className='item';box.append(el('strong',lead.sender_name+' · '+lead.sender_phone));box.append(el('div',lead.goal_topic+' · '+(labels[lead.status]||lead.status)));if(lead.message)box.append(el('p',lead.message));if(lead.coach_notes)box.append(el('p','یادداشت مربی: '+lead.coach_notes));if(lead.status==='new')box.append(button('پیگیری شد',async()=>{await api('admin/consultation-leads/'+encodeURIComponent(lead.id)+'/status','POST',{status:'contacted'});await loadLeads()}));if(lead.status!=='closed')box.append(button('بستن درخواست',async()=>{await api('admin/consultation-leads/'+encodeURIComponent(lead.id)+'/status','POST',{status:'closed'});await loadLeads()}));host.append(box)}if(!r.leads.length)host.append(el('p','درخواست جدیدی ثبت نشده است'))}
async function loadSms(){const r=await api('admin/consultation-sms-status');const box=$('smsJobs');box.replaceChildren();box.append(el('p','پیامک‌های با نتیجه نامشخص: '+r.unknown_count));for(const job of r.recent){const n=el('div','رزرو '+job.booking_id+' · '+(job.recipient_kind==='athlete'?'ورزشکار':'مربی')+' · '+job.state+(job.last_error_code?' · '+job.last_error_code:''));n.className='item';box.append(n)}}
async function loadAthletes() {
  const { athletes } = await api('admin/athletes');
  const select = $('athleteId');
  const previous = select.value;
  const placeholder = el('option', athletes.length ? 'انتخاب ورزشکار' : 'ورزشکاری ثبت نشده است');
  placeholder.value = '';
  select.replaceChildren(placeholder, ...athletes.map(athlete => {
    const option = el('option', athlete.name + ' · ' + athlete.phone);
    option.value = athlete.id;
    return option;
  }));
  if (athletes.some(athlete => String(athlete.id) === previous)) select.value = previous;
  select.disabled = !athletes.length;
  await loadMessages();
}
async function loadMessages() {
  const request = ++messageRequest;
  const id = $('athleteId').value;
  const host = $('messages');
  setMessageControls(!!id);
  if (!id) {
    host.replaceChildren(el('p', 'برای مشاهده پیام‌ها یک ورزشکار انتخاب کنید.'));
    return;
  }
  host.replaceChildren(el('p', 'در حال بارگیری پیام‌ها…'));
  const path = 'admin/athletes/' + encodeURIComponent(id) + '/messages';
  try {
    const { messages } = await api(path);
    if (request !== messageRequest) return;
    host.replaceChildren();
    for (const message of messages) {
      const isAthlete = String(message.sender_id) === id;
      const box = el('div');
      box.className = 'bubble' + (isAthlete ? '' : ' coach');
      box.append(el('small', (isAthlete ? 'ورزشکار' : 'مربی') + ' · ' + date(message.created_at)));
      box.append(el('div', message.body));
      host.append(box);
    }
    if (!messages.length) host.append(el('p', 'هنوز پیامی ردوبدل نشده است.'));
    if (messages.some(message => String(message.sender_id) === id && !message.read_by_coach_at)) {
      await api(path + '/read', 'POST');
    }
  } catch (error) {
    if (request !== messageRequest) return;
    if (host.textContent === 'در حال بارگیری پیام‌ها…') host.replaceChildren(el('p', error.message));
    else state(error.message, 'error');
  } finally {
    if (request === messageRequest) setMessageControls();
  }
}
function handleForm(id, submit) {
  const form = $(id);
  const control = form.querySelector('button');
  form.onsubmit = async event => {
    event.preventDefault();
    if (control.disabled) return;
    control.disabled = true;
    state('در حال ذخیره…');
    try { await submit(form); }
    catch (error) { state(error.message, 'error'); }
    finally {
      if (id === 'sendMessage') setMessageControls();
      else control.disabled = false;
    }
  };
}
handleForm('newSlot', async form => {
  const start = new Date(form.elements.start.value);
  const end = new Date(form.elements.end.value);
  const minutes = (end - start) / 60000;
  if (!Number.isFinite(minutes) || minutes < 15 || minutes > 180) {
    throw Error('پایان جلسه باید ۱۵ تا ۱۸۰ دقیقه بعد از شروع باشد.');
  }
  await api('admin/consultation-slots', 'POST', { starts_at: start.toISOString(), ends_at: end.toISOString() });
  form.reset();
  try { await loadSlots(); }
  catch { state('زمان ثبت شد. تازه‌سازی فهرست انجام نشد.', 'error'); return; }
  state('زمان جدید ثبت شد');
});
handleForm('sendMessage', async () => {
  const select = $('athleteId');
  const id = select.value;
  if (!id) throw Error('ورزشکار را انتخاب کنید.');
  const field = $('messageText');
  const body = field.value.trim();
  if (!body) throw Error('متن پیام را وارد کنید.');
  select.disabled = true;
  try {
    await api('admin/athletes/' + encodeURIComponent(id) + '/messages', 'POST', { body });
    field.value = '';
    await loadMessages();
    state('پیام ارسال شد');
  } finally { select.disabled = false; }
});
$('athleteId').onchange = () => { $('messageText').value = ''; loadMessages(); };
$('loadMessages').onclick = loadMessages;
async function loadDashboard() {
  await Promise.all([loadSlots(), loadBookings(), loadAthletes(), loadSms(), loadLeads()]);
  $('dashboard').hidden = false;
  state('اطلاعات آماده است.');
}
$('reload').onclick = async () => {
  $('reload').disabled = true;
  try { await loadDashboard(); }
  catch (error) { state(error.message, 'error'); }
  finally { $('reload').disabled = false; }
};
async function start() {
  $('retry').hidden = true;
  state('در حال بارگیری…');
  try {
    const session = await api('auth/session');
    if (!session.authenticated || session.mustChangePassword) {
      $('needAuth').hidden = false;
      state('');
      return;
    }
    csrf = session.csrfToken;
    await loadDashboard();
  } catch (error) {
    state(error.message, 'error');
    $('retry').hidden = false;
  }
}
$('retry').onclick = start;
start();
</script></body></html>
