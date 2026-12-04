(() => {
  'use strict';

  const byId = id => document.getElementById(id);
  const number = new Intl.NumberFormat('fa-IR');
  const dateTime = new Intl.DateTimeFormat('fa-IR', { dateStyle: 'medium', timeStyle: 'short' });
  const calendar = new Intl.DateTimeFormat('fa-IR', { dateStyle: 'medium', timeZone: 'UTC' });
  const payments = {
    pending: 'در انتظار پرداخت', processing: 'در حال پردازش', verification_pending: 'در حال بررسی پرداخت',
    paid: 'پرداخت‌شده', completed: 'پرداخت‌شده', failed: 'پرداخت ناموفق', cancelled: 'لغوشده',
    refunded: 'وجه بازگردانده شد', refund_required: 'در انتظار بازگشت وجه',
    reconciliation_required: 'نیازمند بررسی پرداخت',
  };
  const fulfillment = {
    pending: 'در انتظار آماده‌سازی', packed: 'بسته‌بندی‌شده', shipped: 'ارسال‌شده', delivered: 'تحویل‌شده',
    reconciliation_required: 'نیازمند بررسی', refund_required: 'در انتظار بازگشت وجه',
  };
  const bookingStatuses = { requested: 'در انتظار تأیید', confirmed: 'تأییدشده', cancelled: 'لغوشده', completed: 'انجام‌شده' };
  const sections = new Set(['profile', 'training', 'orders', 'appointments', 'messages', 'saved']);
  const refreshOnOpen = new Set(['orders', 'appointments', 'messages', 'saved']);
  const loaded = new Set();
  const loading = new Set();
  let athlete;
  let csrf = '';
  let selected = 'profile';
  let plans = [];
  let today = '';
  let orderPage = 1;
  let bookingPending = false;

  function element(tag, value, className) {
    const node = document.createElement(tag);
    if (value !== undefined) node.textContent = value;
    if (className) node.className = className;
    return node;
  }

  function button(label, action) {
    const control = element('button', label);
    control.type = 'button';
    control.onclick = () => action(control);
    return control;
  }

  function link(label, href) {
    const anchor = element('a', label, 'action');
    anchor.href = href;
    return anchor;
  }

  function date(value, time = true) {
    if (!value) return 'نامشخص';
    const parsed = new Date(!time && /^\d{4}-\d{2}-\d{2}$/.test(value) ? value + 'T12:00:00Z' : value);
    return Number.isNaN(parsed.getTime()) ? 'نامشخص' : (time ? dateTime : calendar).format(parsed);
  }

  function feedback(node, message = '', kind = 'info') {
    node.dataset.kind = kind;
    node.textContent = message;
  }

  const sectionFeedback = key => byId(key).querySelector('[data-feedback]');
  const formFeedback = form => form.querySelector('[data-feedback]');
  const resultUrl = id => '/payment/result?orderId=' + encodeURIComponent(id);

  async function request(path, { method = 'GET', body } = {}) {
    const requestAthlete = path.startsWith('athlete/') ? athlete : null;
    let response;
    try {
      response = await fetch('/api/v1/' + path, {
        method, cache: 'no-store', credentials: 'same-origin',
        headers: {
          Accept: 'application/json',
          ...(method === 'GET' ? {} : { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }),
        },
        ...(body === undefined ? {} : { body: JSON.stringify(body) }),
      });
    } catch {
      throw new Error('ارتباط با سرور برقرار نشد. دوباره تلاش کنید.');
    }
    const data = await response.json().catch(() => ({}));
    if (requestAthlete && athlete !== requestAthlete) {
      throw new Error('نشست شما پایان یافته است. دوباره وارد شوید.');
    }
    if (!response.ok) {
      const fieldError = Object.values(data.errors || {}).flat().find(message => typeof message === 'string' && !message.startsWith('validation.'));
      const error = new Error(data.error || fieldError || (response.status === 429
        ? 'درخواست‌های زیادی ارسال شد. کمی بعد دوباره تلاش کنید.'
        : 'درخواست انجام نشد. اطلاعات را بررسی کنید و دوباره تلاش کنید.'));
      error.status = response.status;
      error.code = data.code;
      if (response.status === 401 && athlete && path.startsWith('athlete/')) showGuest('نشست شما پایان یافته است. دوباره وارد شوید.');
      throw error;
    }
    return data;
  }

  function post(path, body = {}) {
    return request('athlete/' + path, { method: 'POST', body });
  }

  async function run(control, status, action) {
    if (control.disabled) return;
    control.disabled = true;
    feedback(status, 'در حال انجام…');
    try { await action(); }
    catch (error) { feedback(status, error.message, 'error'); }
    finally { control.disabled = false; }
  }

  function activeTab() {
    const hash = location.hash.slice(1);
    return sections.has(hash) ? hash : selected;
  }

  function showGuest(message = '') {
    if (athlete) {
      for (const id of ['welcome', 'profile-name', 'profile-phone', 'profile-email', 'profile-verification',
        'verify-number', 'plans', 'progress-history', 'order-list', 'booking-list', 'available-slots', 'conversation', 'saved-list']) {
        byId(id).replaceChildren();
      }
      for (const form of document.querySelectorAll('#dashboard form')) form.reset();
      byId('progress-form').elements.training_plan_id.replaceChildren();
      byId('progress-form').elements.session_day.replaceChildren();
      byId('appointment-note').value = '';
      plans = [];
    }
    athlete = null;
    csrf = '';
    loaded.clear();
    byId('lookup-form').reset();
    byId('lookup-result').replaceChildren();
    byId('dashboard').hidden = true;
    byId('logout').hidden = true;
    byId('startup').hidden = !message;
    feedback(byId('startup'), message);
    byId('guest').hidden = false;
    byId('recover').hidden = false;
    document.querySelector('[data-login]').href = '/athlete/login?tab=' + encodeURIComponent(activeTab());
    if (location.hash === '#recover') byId('recover').open = true;
  }

  function renderProfile() {
    byId('welcome').textContent = 'سلام، ' + athlete.name;
    byId('profile-name').textContent = athlete.name;
    byId('profile-phone').textContent = athlete.phone || 'ثبت نشده';
    byId('profile-verification').textContent = athlete.phone_verified ? 'تأییدشده' : 'در انتظار تأیید';
    byId('verify-phone').hidden = athlete.phone_verified || !athlete.phone;
    byId('verify-number').textContent = athlete.phone || '';
    byId('profile-email-row').hidden = !athlete.email;
    byId('profile-email').textContent = athlete.email || '';
  }

  async function start() {
    const status = byId('startup');
    byId('startup-retry').hidden = true;
    status.hidden = false;
    feedback(status, 'در حال بررسی نشست…');
    try {
      const result = await request('athlete/me');
      if (!result.athlete || !result.csrfToken) throw new Error('پاسخ نشست حساب ناقص است. دوباره تلاش کنید.');
      athlete = result.athlete;
      csrf = result.csrfToken;
      renderProfile();
      status.hidden = true;
      byId('guest').hidden = true;
      byId('dashboard').hidden = false;
      byId('logout').hidden = false;
      byId('recover').hidden = false;
      activate();
    } catch (error) {
      if (error.status === 401) showGuest();
      else {
        feedback(status, error.message, 'error');
        byId('startup-retry').hidden = false;
      }
    }
  }

  const loaders = {
    training: loadTraining,
    orders: () => loadOrders(orderPage),
    appointments: loadAppointments,
    messages: loadMessages,
    saved: loadSaved,
  };

  function activate(focus = false) {
    if (location.hash === '#recover') {
      byId('recover').open = true;
      if (focus) byId('recover').querySelector('summary').focus();
    }
    if (!athlete) {
      if (!byId('guest').hidden) document.querySelector('[data-login]').href = '/athlete/login?tab=' + encodeURIComponent(activeTab());
      return;
    }
    const next = activeTab();
    if (next !== selected && refreshOnOpen.has(next)) loaded.delete(next);
    selected = next;
    for (const section of sections) byId(section).hidden = selected !== section;
    document.querySelectorAll('.section-nav a').forEach(anchor => {
      if (anchor.hash === '#' + selected) anchor.setAttribute('aria-current', 'page');
      else anchor.removeAttribute('aria-current');
    });
    if (focus && sections.has(location.hash.slice(1))) byId(selected).querySelector('h2').focus();
    if (!loaded.has(selected)) refresh(selected);
  }

  async function refresh(key) {
    if (!loaders[key] || loading.has(key)) return;
    const host = byId(key);
    const control = host.querySelector('[data-refresh]');
    const status = sectionFeedback(key);
    loading.add(key);
    host.setAttribute('aria-busy', 'true');
    control.disabled = true;
    feedback(status, 'در حال بارگیری…');
    try {
      await loaders[key]();
      loaded.add(key);
      if (status.textContent === 'در حال بارگیری…') feedback(status);
    } catch (error) {
      feedback(status, error.message, 'error');
    } finally {
      host.removeAttribute('aria-busy');
      control.disabled = false;
      loading.delete(key);
    }
  }

  function fillOptions(select, items, previous) {
    select.replaceChildren(...items.map(([value, label]) => {
      const option = element('option', label);
      option.value = value;
      return option;
    }));
    if (items.some(([value]) => value === previous)) select.value = previous;
  }

  function loadPlanOptions() {
    const form = byId('progress-form');
    const select = form.elements.training_plan_id;
    const available = plans.filter(plan => Array.isArray(plan.sessions) && plan.sessions.some(session => session.day)
      && (!plan.starts_on || plan.starts_on <= today));
    fillOptions(select, available.map(plan => [String(plan.id), plan.title]), select.value);
    form.hidden = !available.length;
    if (available.length) loadDays();
  }

  function loadDays() {
    const form = byId('progress-form');
    const plan = plans.find(item => String(item.id) === form.elements.training_plan_id.value);
    const input = form.elements.performed_on;
    const select = form.elements.session_day;
    const days = (plan?.sessions || []).filter(session => session.day);
    fillOptions(select, days.map(session => [session.day, session.day]), select.value);
    input.min = plan?.starts_on || '';
    input.max = plan?.ends_on && plan.ends_on < today ? plan.ends_on : today;
    if (!input.value || input.value < input.min || input.value > input.max) input.value = input.max;
    byId('progress-hint').textContent = 'ثبت دوباره برای همان برنامه، روز تمرینی و تاریخ، گزارش قبلی را به‌روزرسانی می‌کند.';
  }

  async function loadTraining() {
    const results = await Promise.allSettled([request('athlete/plans'), loadHistory()]);
    if (results[0].status === 'rejected') throw results[0].reason;
    plans = results[0].value.plans;
    today = results[0].value.today;
    const cards = plans.map(plan => {
      const card = element('article', undefined, 'card');
      card.append(element('h3', plan.title));
      if (plan.starts_on || plan.ends_on) {
        card.append(element('p', [plan.starts_on && 'از ' + date(plan.starts_on, false), plan.ends_on && 'تا ' + date(plan.ends_on, false)].filter(Boolean).join(' '), 'meta'));
      }
      if (plan.description) card.append(element('p', plan.description, 'copy-text'));
      for (const session of plan.sessions || []) {
        const detail = element('details');
        detail.append(element('summary', session.day));
        const exercises = element('ul');
        for (const exercise of session.exercises || []) {
          const info = [exercise.name, exercise.sets && number.format(exercise.sets) + ' ست', exercise.reps && exercise.reps + ' تکرار'];
          exercises.append(element('li', info.filter(Boolean).join(' · ')));
        }
        detail.append(exercises);
        card.append(detail);
      }
      return card;
    });
    byId('plans').replaceChildren(...(cards.length ? cards : [element('p', 'هنوز برنامهٔ منتشرشده‌ای ندارید.')]));
    loadPlanOptions();
    if (results[1].status === 'rejected') feedback(byId('history-feedback'), results[1].reason.message, 'error');
  }

  async function loadHistory() {
    const { progress } = await request('athlete/progress');
    const records = progress.map(entry => {
      const card = element('article', undefined, 'card');
      card.append(element('h3', entry.session_day), element('p', date(entry.performed_on, false), 'meta'));
      if (entry.effort != null) card.append(element('p', 'سختی: ' + number.format(entry.effort) + ' از ۱۰'));
      if (entry.notes) card.append(element('p', entry.notes, 'copy-text'));
      return card;
    });
    byId('progress-history').replaceChildren(...(records.length ? records : [element('p', 'هنوز گزارشی ثبت نکرده‌اید.')]));
    feedback(byId('history-feedback'));
  }

  async function loadOrders(page) {
    const host = byId('order-list');
    if (!athlete.phone_verified) {
      host.replaceChildren(element('p', 'برای مشاهدهٔ سفارش‌ها شمارهٔ حساب را تأیید کنید.'));
      byId('order-pages').hidden = true;
      return;
    }
    const result = await request('athlete/orders?page=' + page);
    orderPage = page;
    const cards = result.orders.map(order => orderCard(order));
    host.replaceChildren(...(cards.length ? cards : [element('p', 'در این صفحه سفارشی برای نمایش وجود ندارد.')]));
    if (!cards.length && page === 1) host.append(link('مشاهدهٔ فروشگاه', '/shop'));
    byId('order-pages').hidden = page === 1 && !result.has_more;
    byId('previous-orders').disabled = page === 1;
    byId('next-orders').disabled = !result.has_more;
    byId('order-page').textContent = 'صفحهٔ ' + number.format(page);
  }

  function orderCard(order, token) {
    const card = element('article', undefined, 'card');
    const identifier = element('bdi', order.number || order.orderNumber || order.id);
    const heading = element('h3', 'سفارش ');
    heading.append(identifier);
    card.append(heading);
    const status = order.payment_status || order.status;
    const summary = [date(order.created_at || order.createdAt), payments[status] || 'وضعیت نامشخص',
      number.format(order.amount_toman ?? order.totalAmount) + ' تومان'];
    const shipment = order.fulfillment_status || order.fulfillmentStatus;
    if (shipment && order.items.some(item => item.type === 'physical') && ['paid', 'completed'].includes(status)) {
      summary.push(fulfillment[shipment] || 'ارسال نامشخص');
    }
    card.append(element('p', summary.join(' · '), 'meta'));
    const items = element('ul');
    for (const item of order.items) {
      const row = element('li', item.title + ' × ' + number.format(item.qty));
      if (token && item.downloadToken) {
        const statusBox = element('p', undefined, 'feedback');
        statusBox.setAttribute('role', 'status');
        row.append(' ', button('دانلود برنامه', control => run(control, statusBox, async () => {
          await window.GymOrderDownload.save(item.downloadToken, token);
          feedback(statusBox, 'دانلود آغاز شد.');
        })), statusBox);
      }
      if (item.downloadStatus && item.downloadStatus !== 'available') {
        row.append(element('p', window.GymOrderDownload.unavailable[item.downloadStatus], 'meta'));
      }
      items.append(row);
    }
    if (order.items.length) card.append(items);
    if (!token || !athlete) card.append(link('جزئیات سفارش', resultUrl(order.id)));
    return card;
  }

  async function loadAppointments() {
    const data = await request('athlete/consultations/bookings');
    const history = data.bookings.map(booking => {
      const card = element('article', undefined, 'card');
      card.append(element('h3', bookingStatuses[booking.status] || 'وضعیت نامشخص'), element('p', date(booking.starts_at), 'meta'));
      if (booking.coach_note) card.append(element('p', 'یادداشت مربی: ' + booking.coach_note, 'copy-text'));
      if (booking.can_cancel) card.append(button('لغو جلسه', control => changeBooking(control, 'consultations/bookings/' + encodeURIComponent(booking.id) + '/cancel')));
      return card;
    });
    byId('booking-list').replaceChildren(...(history.length ? history : [element('p', 'هنوز جلسه‌ای رزرو نکرده‌اید.')]));
    byId('booking-controls').hidden = !athlete.phone_verified;
    if (!athlete.phone_verified) {
      feedback(sectionFeedback('appointments'), 'برای رزرو جلسه، شمارهٔ حساب را تأیید کنید.');
      return;
    }

    const { slots } = await request('athlete/consultations/slots');
    const cards = slots.map(slot => {
      const card = element('article', undefined, 'card');
      card.append(element('h3', date(slot.starts_at)), element('p', 'پایان: ' + date(slot.ends_at), 'meta'));
      card.append(button('درخواست این زمان', control => changeBooking(control, 'consultations/bookings', {
        slot_id: slot.id, note: byId('appointment-note').value.trim() || null,
      })));
      return card;
    });
    byId('available-slots').replaceChildren(...(cards.length ? cards : [element('p', 'در حال حاضر زمان آزادی وجود ندارد.')]));
  }

  async function changeBooking(control, path, body) {
    if (bookingPending) return;
    if (!body && !window.confirm('این جلسه لغو شود؟')) return;
    const status = sectionFeedback('appointments');
    bookingPending = true;
    try {
      await run(control, status, async () => {
        await post(path, body);
        if (body && byId('appointment-note').value.trim() === (body.note || '')) byId('appointment-note').value = '';
        feedback(status, body ? 'درخواست جلسه ثبت شد و در انتظار تأیید مربی است.' : 'جلسه لغو شد.', 'success');
        try { await loadAppointments(); }
        catch { feedback(status, 'تغییر ثبت شد. برای دیدن آخرین فهرست، تازه‌سازی کنید.', 'error'); }
        status.tabIndex = -1;
        status.focus();
      });
    } finally { bookingPending = false; }
  }

  async function loadMessages() {
    const { messages } = await request('athlete/messages');
    const conversation = byId('conversation');
    const cards = messages.map(message => {
      const mine = String(message.sender_id) === String(athlete.id);
      const card = element('article', undefined, 'card');
      card.dataset.mine = mine;
      card.append(element('p', (mine ? 'شما' : 'مربی') + ' · ' + date(message.created_at), 'meta'));
      card.append(element('p', message.body, 'copy-text'));
      return card;
    });
    conversation.replaceChildren(...(cards.length ? cards : [element('p', 'هنوز پیامی در این گفت‌وگو ثبت نشده است.')]));
    conversation.scrollTop = conversation.scrollHeight;
    byId('message-form').hidden = false;
    const lastUnread = messages.filter(message => String(message.sender_id) !== String(athlete.id) && !message.read_by_athlete_at).at(-1);
    if (lastUnread && selected === 'messages' && !document.hidden) {
      await post('messages/read', { through_id: lastUnread.id }).catch(() => {});
    }
  }

  async function loadSaved() {
    const ids = window.GymSavedPosts?.ids() || [];
    const host = byId('saved-list');
    if (!ids.length) {
      host.replaceChildren(element('p', 'در این تب هنوز پستی ذخیره نکرده‌اید.'));
      return;
    }
    const data = await request('bootstrap');
    const posts = new Map((data.posts || []).map(post => [post.id, post]));
    const cards = [...ids].reverse().filter(id => posts.has(id)).map(id => {
      const post = posts.get(id);
      const card = element('article', undefined, 'card');
      card.append(element('h3', post.title));
      const actions = element('div', undefined, 'card-actions');
      actions.append(link('مشاهدهٔ پست', '/explore?post=' + encodeURIComponent(id)));
      const remove = button('حذف از ذخیره‌ها', () => {
        if (window.GymSavedPosts.ids().includes(id)) window.GymSavedPosts.toggle(id);
        card.remove();
        if (!host.children.length) host.append(element('p', 'در این تب هنوز پستی ذخیره نکرده‌اید.'));
        feedback(sectionFeedback('saved'), 'پست از ذخیره‌ها حذف شد.', 'success');
      });
      remove.setAttribute('aria-label', 'حذف از ذخیره‌ها: ' + post.title);
      actions.append(remove);
      card.append(actions);
      return card;
    });
    host.replaceChildren(...(cards.length ? cards : [element('p', 'پست‌های ذخیره‌شده دیگر در دسترس نیستند.')]));
  }

  byId('startup-retry').onclick = start;
  byId('logout').onclick = () => run(byId('logout'), byId('startup'), async () => {
    byId('startup').hidden = false;
    await post('logout');
    location.replace('/athlete');
  });
  window.addEventListener('hashchange', () => activate(true));
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && athlete && selected === 'messages') refresh('messages');
  });
  for (const key of Object.keys(loaders)) byId(key).querySelector('[data-refresh]').onclick = () => refresh(key);

  function pageOrders(offset) {
    const status = sectionFeedback('orders');
    if (loading.has('orders')) return;
    loading.add('orders');
    feedback(status, 'در حال بارگیری…');
    loadOrders(orderPage + offset).then(() => feedback(status))
      .catch(error => feedback(status, error.message, 'error')).finally(() => loading.delete('orders'));
  }

  byId('previous-orders').onclick = () => pageOrders(-1);
  byId('next-orders').onclick = () => pageOrders(1);
  const progressForm = byId('progress-form');
  progressForm.elements.training_plan_id.onchange = loadDays;
  progressForm.onsubmit = event => {
    event.preventDefault();
    const status = formFeedback(progressForm);
    run(progressForm.querySelector('[type=submit]'), status, async () => {
      const data = Object.fromEntries(new FormData(progressForm));
      data.training_plan_id = Number(data.training_plan_id);
      data.effort = data.effort === '' ? null : Number(data.effort);
      await post('progress', data);
      feedback(status, 'گزارش ذخیره شد.', 'success');
      try { await loadHistory(); } catch { feedback(byId('history-feedback'), 'گزارش ثبت شد. برای تازه‌سازی سوابق دوباره تلاش کنید.', 'error'); }
    });
  };

  const messageForm = byId('message-form');
  messageForm.onsubmit = event => {
    event.preventDefault();
    const status = formFeedback(messageForm);
    const field = messageForm.elements.body;
    run(messageForm.querySelector('[type=submit]'), status, async () => {
      const text = field.value;
      if (!text.trim()) throw new Error('متن پیام را وارد کنید.');
      await post('messages', { body: text.trim() });
      if (field.value === text) field.value = '';
      feedback(status, 'پیام ارسال شد.', 'success');
      try { await loadMessages(); } catch { feedback(sectionFeedback('messages'), 'پیام ارسال شد. برای دیدن آخرین گفتگو، تازه‌سازی کنید.', 'error'); }
    });
  };

  const verifyStatus = byId('verify-phone').querySelector('[data-feedback]');
  byId('request-code').onclick = () => run(byId('request-code'), verifyStatus, async () => {
    try {
      await post('phone/otp/request');
      feedback(verifyStatus, 'کد پیامکی درخواست شد.');
    } catch (error) {
      if (error.code !== 'OTP_PROVIDER_UNKNOWN') throw error;
      feedback(verifyStatus, error.message, 'error');
    }
    byId('verify-form').hidden = false;
    byId('verify-form').elements.code.focus();
  });
  byId('verify-form').onsubmit = event => {
    event.preventDefault();
    const form = event.target;
    run(form.querySelector('[type=submit]'), verifyStatus, async () => {
      await post('phone/verify', { code: form.elements.code.value });
      form.reset();
      athlete.phone_verified = true;
      renderProfile();
      loaded.delete('orders');
      loaded.delete('appointments');
      feedback(sectionFeedback('profile'), 'شمارهٔ حساب تأیید شد.', 'success');
      refresh(selected);
    });
  };

  const lookup = byId('lookup-form');
  lookup.onsubmit = event => {
    event.preventDefault();
    const status = formFeedback(lookup);
    run(lookup.querySelector('[type=submit]'), status, async () => {
      byId('lookup-result').replaceChildren();
      csrf ||= (await request('auth/session')).csrfToken;
      const body = Object.fromEntries(new FormData(lookup));
      try {
        const data = await request('customer/orders/lookup', { method: 'POST', body });
        byId('lookup-result').append(orderCard(data.paymentOrder, body.accessToken));
        feedback(status, 'سفارش پیدا شد.', 'success');
      } finally { lookup.elements.accessToken.value = ''; }
    });
  };

  window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload();
  });
  start();
})();
