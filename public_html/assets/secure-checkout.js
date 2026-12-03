/* ARASH 2.3.2 — verified purchase gate for the retained compiled storefront.
 * Server authorization is authoritative. This UI is strictly a convenience.
 * Avoid persisting credentials, OTPs, or CSRF tokens in localStorage.
 */
(() => {
  'use strict';
  const api = async (path, method = 'GET', data = null, csrf = '') => {
    const response = await fetch(`/api/v1/athlete/${path}`, {
      method, credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        ...(data !== null ? {'Content-Type': 'application/json'} : {}),
        ...(csrf ? {'X-CSRF-Token': csrf} : {})
      },
      ...(data !== null ? {body: JSON.stringify(data)} : {}),
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) {
      const error = new Error(result.error || result.message || 'ارتباط با سرور ناموفق بود.');
      error.code = result.code || '';
      error.status = response.status;
      throw error;
    }
    return result;
  };
  const getMe = async () => {
    try { return await api('me'); }
    catch (error) {
      if (error.status === 401) return null;
      throw error;
    }
  };
  const normalizePhone = input => {
    const persian = '۰۱۲۳۴۵۶۷۸۹', arabic = '٠١٢٣٤٥٦٧٨٩';
    const digits = String(input || '').replace(/[۰-۹٠-٩]/g, c => {
      const pi = persian.indexOf(c);
      return String(pi >= 0 ? pi : arabic.indexOf(c));
    }).replace(/\D/g, '');
    if (digits.startsWith('0098')) return '0' + digits.slice(4);
    if (digits.startsWith('98')) return '0' + digits.slice(2);
    return digits;
  };

  const modal = ({ title, content, setup }) => new Promise((resolve, reject) => {
    const previous = document.activeElement;
    const cover = document.createElement('div');
    cover.className = 'arash-verify-backdrop';
    cover.innerHTML = `<div class="arash-verify-dialog" role="dialog" aria-modal="true" aria-labelledby="arash-verify-title">
      <div class="arash-verify-heading"><h2 id="arash-verify-title"></h2><button type="button" class="arash-verify-close" aria-label="بستن">×</button></div>
      <p class="arash-verify-intro"></p><div class="arash-verify-content"></div>
      <p class="arash-verify-error" role="alert" aria-live="assertive"></p>
      <button type="button" class="arash-verify-cancel">انصراف و بازگشت به سبد خرید</button></div>`;
    cover.querySelector('h2').textContent = title;
    cover.querySelector('.arash-verify-intro').textContent = content;
    const host = cover.querySelector('.arash-verify-content');
    const errorBox = cover.querySelector('.arash-verify-error');
    let done = false;
    const finish = (value, error = null) => {
      if (done) return;
      done = true;
      document.removeEventListener('keydown', keydown, true);
      cover.remove();
      document.body.classList.remove('arash-verify-open');
      previous?.focus?.();
      if (error) reject(error); else resolve(value);
    };
    const cancel = () => finish(null, new Error('فرایند احراز هویت خرید لغو شد.'));
    const keydown = event => {
      if (event.key === 'Escape') { event.preventDefault(); cancel(); }
      if (event.key === 'Tab') {
        const targets = [...cover.querySelectorAll('button:not([disabled]),input:not([disabled]),a[href]')]
          .filter(el => el.getClientRects().length);
        if (!targets.length) return;
        const first = targets[0], last = targets[targets.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
      }
    };
    cover.querySelector('.arash-verify-close').addEventListener('click', cancel);
    cover.querySelector('.arash-verify-cancel').addEventListener('click', cancel);
    document.body.appendChild(cover);
    document.body.classList.add('arash-verify-open');
    document.addEventListener('keydown', keydown, true);
    cover.querySelector('.arash-verify-close').focus();
    const showError = message => { errorBox.textContent = message || ''; };
    try { setup({host, showError, finish}); } catch (e) { finish(null, e); }
  });

  const loginWithSms = (phone, name) => modal({
    title: 'تأیید موبایل برای خرید',
    content: 'کد پیامکی را وارد کنید تا پرداخت با همین شماره ادامه پیدا کند.',
    setup({host, finish}) {
      window.FitnessAccess.mountCustomer(host, {
        initialPhone: phone,
        initialName: name,
        checkout: true,
        onDone: () => finish(true),
      });
    }
  });

  let active = null;
  const verify = async (customerPhone, name) => {
    let me = await getMe();
    if (!me?.athlete?.phone_verified) {
      await loginWithSms(customerPhone, name);
      me = await getMe();
    }
    if (!me?.athlete?.phone_verified || !me.csrfToken) throw Error('شماره موبایل حساب هنوز تأیید نشده است.');
    if (normalizePhone(me.athlete.phone) !== normalizePhone(customerPhone)) {
      throw Error(`شماره موبایل سفارش باید با شماره تأییدشده حساب (${me.athlete.phone}) یکسان باشد. لطفاً شماره فرم خرید را اصلاح کنید.`);
    }
    return {csrfToken: me.csrfToken};
  };
  window.FitnessCheckoutAuth = Object.freeze({
    requireVerified(phone, name) {
      if (!active) active = verify(phone, name).finally(() => {active = null;});
      return active;
    }
  });
})();
