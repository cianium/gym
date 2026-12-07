(() => {
  'use strict';

  async function api(path, body, csrf) {
    let response;
    try {
      response = await fetch('/api/v1/' + path, {
      method: body === undefined ? 'GET' : 'POST',
      cache: 'no-store',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        ...(body === undefined ? {} : { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }),
      },
      ...(body === undefined ? {} : { body: JSON.stringify(body) }),
      });
    } catch {
      throw new Error('ارتباط با سرور برقرار نشد. اتصال اینترنت را بررسی کنید و دوباره تلاش کنید.');
    }
    const data = await response.json().catch(() => null);
    if (response.ok && (!data || typeof data !== 'object' || Array.isArray(data))) {
      throw new Error('پاسخ سرور معتبر نیست. دوباره تلاش کنید.');
    }
    if (!response.ok) {
      const fallback = response.status === 429
        ? 'درخواست‌های زیادی ارسال شده است. کمی صبر کنید و دوباره تلاش کنید.'
        : response.status === 419 ? 'نشست شما منقضی شده است. از مرحلهٔ اول شروع کنید.'
          : 'ارتباط با سرور برقرار نشد.';
      const error = new Error(data?.error || Object.values(data?.errors || {}).flat()[0] || fallback);
      error.code = data?.code;
      error.setupRequired = data?.setupRequired;
      error.status = response.status;
      const retry = Number(response.headers?.get('Retry-After'));
      error.retryAfter = Number.isFinite(retry) && retry > 0 ? Math.min(retry, 3600) : 0;
      throw error;
    }
    return data;
  }

  function stateFor(container) {
    const status = container.querySelector('[data-access-status]');
    const error = container.querySelector('[data-access-error]');
    return {
      busy: false,
      status: text => { status.textContent = text; },
      error: text => { error.textContent = text; if (text && error.isConnected) error.scrollIntoView?.({ block: 'nearest' }); },
    };
  }

  function protect(control, state, action) {
    return async event => {
      event.preventDefault();
      if (control.disabled || state.busy) return;
      state.busy = true;
      control.disabled = true;
      const form = control.closest('form');
      form?.setAttribute('aria-busy', 'true');
      state.error('');
      state.status('در حال بررسی…');
      try {
        await action(event);
      } catch (error) {
        state.status('');
        state.error(error.message || 'دوباره تلاش کنید.');
      } finally {
        state.busy = false;
        control.disabled = false;
        form?.removeAttribute('aria-busy');
        state.afterAction?.();
      }
    };
  }

  function digits(value) {
    return value.replace(/[۰-۹٠-٩]/g, digit => String('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'.indexOf(digit) % 10));
  }

  function mobile(value) {
    return digits(value).replace(/[\s\-()]+/g, '').replace(/^(?:\+98|0098)/, '0');
  }

  function mountCustomer(host, { initialPhone = '', initialName = '', checkout = false, onDone }) {
    host.classList.add('gym-customer-access');
    const pageMode = host.dataset.accessMode;
    const standalone = !checkout && (pageMode === 'customer-login' || pageMode === 'customer-register');
    const stageLabel = standalone ? host.closest('.gym-access-card')?.querySelector('[data-customer-stage]') : null;
    host.innerHTML = `
      <form method="post" data-phone-step>
        <label>شماره موبایل
          <input name="phone" type="tel" dir="ltr" autocomplete="tel" maxlength="32" placeholder="09123456789" required>
        </label>
        <small>شماره موبایل ایران، با ۰۹ یا ‎+۹۸</small>
        <button type="submit" class="gym-access-primary">دریافت کد پیامکی</button>
      </form>
      <form method="post" data-code-step hidden>
        <p>کد پیامکی شمارهٔ <bdi data-mobile></bdi> را وارد کنید.</p>
        <label>کد ۶ رقمی پیامک
          <input class="gym-access-otp" name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9۰-۹٠-٩]{6}" required>
        </label>
        <button type="submit" class="gym-access-primary">تأیید کد و ادامه</button>
        <div class="gym-access-actions">
          <button type="button" class="gym-access-secondary" data-resend>ارسال دوباره</button>
          <button type="button" class="gym-access-secondary" data-edit>تغییر شماره</button>
        </div>
      </form>
      <form method="post" data-profile-step hidden>
        <p>برای تکمیل حساب جدید، نام و نام خانوادگی خود را وارد کنید.</p>
        <label>نام
          <input name="firstName" autocomplete="given-name" maxlength="60" required>
        </label>
        <label>نام خانوادگی
          <input name="lastName" autocomplete="family-name" maxlength="59" required>
        </label>
        <button type="submit" class="gym-access-primary">ایجاد حساب و ادامه</button>
        <button type="button" class="gym-access-secondary" data-restart>بازگشت به مرحلهٔ شماره موبایل</button>
      </form>
      <p class="gym-access-error" role="alert" data-access-error></p>
      <p class="gym-access-status" role="status" data-access-status></p>`;

    const state = stateFor(host);
    const phoneStep = host.querySelector('[data-phone-step]');
    const codeStep = host.querySelector('[data-code-step]');
    const profileStep = host.querySelector('[data-profile-step]');
    const edit = host.querySelector('[data-edit]');
    const resend = host.querySelector('[data-resend]');
    const phoneInput = phoneStep.elements.phone;
    const steps = [phoneStep, codeStep, profileStep];
    let csrf = '';
    let phone = '';
    let retryAt = 0;
    let resendTimer;
    let lastRequestedPhone = '';
    const restart = host.querySelector('[data-restart]');
    state.afterAction = updateResend;

    function updateResend() {
      clearTimeout(resendTimer);
      const seconds = Math.max(0, Math.ceil((retryAt - Date.now()) / 1000));
      resend.disabled = state.busy || seconds > 0;
      resend.textContent = seconds ? 'ارسال دوباره تا ' + seconds.toLocaleString('fa-IR') + ' ثانیه' : 'ارسال دوباره';
      if (seconds && host.isConnected) resendTimer = setTimeout(updateResend, 1000);
    }

    phoneInput.value = initialPhone;
    phoneInput.readOnly = checkout;
    edit.hidden = checkout;
    if (initialName) {
      // Prefill from the buyer details. Both fields remain editable.
      const [first, ...last] = initialName.trim().split(/\s+/);
      profileStep.elements.firstName.value = first;
      profileStep.elements.lastName.value = last.join(' ');
    }

    function showStep(step) {
      for (const form of steps) form.hidden = form !== step;
      if (stageLabel) {
        stageLabel.textContent = step === phoneStep ? 'شماره موبایل' : step === codeStep ? 'تأیید شماره موبایل' : 'تکمیل اطلاعات حساب جدید';
      }
      step.querySelector('input').focus();
    }

    async function sendCode() {
      if (phone === lastRequestedPhone && Date.now() < retryAt) {
        csrf ||= (await api('auth/session')).csrfToken;
        host.querySelector('[data-mobile]').textContent = phone;
        state.status('اگر کد قبلی هنوز معتبر است، همان را وارد کنید.');
        showStep(codeStep);
        return;
      }
      csrf = (await api('auth/session')).csrfToken;
      let sent = true;
      let delay = 120;
      try {
        await api('athlete/signin/request', { phone }, csrf);
      } catch (error) {
        if (error.code !== 'OTP_PROVIDER_UNKNOWN' && error.status !== 429) throw error;
        sent = false;
        delay = Math.max(delay, error.retryAfter || 0);
        state.error(error.status === 429 ? 'اگر کد قبلی را دریافت کرده‌اید، همان را وارد کنید. برای ارسال مجدد صبر کنید.' : error.message);
      }
      lastRequestedPhone = phone;
      retryAt = Date.now() + delay * 1000;
      host.querySelector('[data-mobile]').textContent = phone;
      codeStep.reset();
      state.status(sent ? 'کد پیامکی درخواست شد؛ ۵ دقیقه اعتبار دارد.' : '');
      showStep(codeStep);
    }

    phoneStep.onsubmit = protect(phoneStep.querySelector('[type="submit"]'), state, async () => {
      const number = mobile(phoneInput.value.trim());
      if (!/^09[0-9]{9}$/.test(number)) {
        phoneInput.focus();
        throw new Error('شماره موبایل معتبر وارد کنید؛ مانند ۰۹۱۲۳۴۵۶۷۸۹.');
      }
      if (number !== lastRequestedPhone) retryAt = 0;
      phone = number;
      await sendCode();
    });
    resend.onclick = protect(resend, state, sendCode);
    edit.onclick = () => {
      if (state.busy) return;
      state.error('');
      state.status('');
      showStep(phoneStep);
    };
    restart.onclick = edit.onclick;
    codeStep.onsubmit = protect(codeStep.querySelector('[type="submit"]'), state, async () => {
      let result;
      try {
        result = await api('athlete/signin/verify', { phone, code: digits(codeStep.elements.code.value) }, csrf);
      } catch (error) {
        if (error.status === 419) { csrf = ''; showStep(phoneStep); }
        else codeStep.elements.code.select();
        throw error;
      }
      if (!result.csrfToken || (!result.requiresProfile && result.authenticated !== true)) throw new Error('پاسخ تأیید حساب معتبر نیست.');
      csrf = result.csrfToken;
      if (result.requiresProfile) {
        lastRequestedPhone = '';
        state.status('');
        showStep(profileStep);
      } else {
        await onDone(result);
      }
    });
    profileStep.onsubmit = protect(profileStep.querySelector('[type="submit"]'), state, async () => {
      const names = Object.fromEntries(new FormData(profileStep));
      names.firstName = names.firstName.trim();
      names.lastName = names.lastName.trim();
      if (!names.firstName || !names.lastName) throw new Error('نام و نام خانوادگی را کامل وارد کنید.');
      let result;
      try {
        result = await api('athlete/signin/profile', names, csrf);
      } catch (error) {
        if (error.status === 419) { csrf = ''; showStep(phoneStep); }
        throw error;
      }
      if (result.authenticated !== true) throw new Error('پاسخ تأیید حساب معتبر نیست.');
      await onDone(result);
    });
  }

  function mountAdmin(form) {
    const card = form.closest('.gym-access-card');
    const registration = form.elements.license !== undefined;
    const challenge = card.querySelector('[data-admin-code]');
    const setup = card.querySelector('[data-setup-link]');
    const description = card.querySelector('[data-admin-description]');
    const enrollment = card.querySelector('[data-admin-enrollment]');
    const secret = card.querySelector('[data-admin-secret]');
    const status = stateFor(card);
    const stageLabel = card.querySelector('[data-admin-stage]');
    let csrf = '';
    const toggles = card.querySelectorAll('[data-toggle-password]');
    for (const toggle of toggles) {
      toggle.onclick = () => {
        const field = form.elements[toggle.dataset.togglePassword];
        if (!field) return;
        const reveal = field.type === 'password';
        field.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(reveal));
        toggle.textContent = reveal ? 'پنهان' : 'نمایش';
      };
    }
    function conceal() {
      for (const toggle of toggles) {
        const field = form.elements[toggle.dataset.togglePassword];
        if (field) field.type = 'password';
        toggle.setAttribute('aria-pressed', 'false');
        toggle.textContent = 'نمایش';
      }
    }

    form.onsubmit = protect(form.querySelector('[type="submit"]'), status, async () => {
      if (registration && form.elements.password.value !== form.elements.password_confirmation.value) {
        form.elements.password_confirmation.focus();
        throw new Error('رمز عبور و تکرار آن یکسان نیستند.');
      }
      const session = await api('auth/session');
      csrf = session.csrfToken;
      if (session.setupRequired) {
        setup.hidden = false;
        throw new Error('ابتدا نصب اولیهٔ سامانه را تکمیل کنید.');
      }
      const result = await api('auth/admin/' + (registration ? 'register' : 'login'),
        Object.fromEntries(new FormData(form)), csrf);
      if (!result.csrfToken || !['enroll', 'verify'].includes(result.stage) || (result.stage === 'enroll' && (!result.manualKey || !/^data:image\/svg\+xml;base64,[A-Za-z0-9+/=]+$/.test(result.qr)))) {
        throw new Error('پاسخ راه‌اندازی تأیید دومرحله‌ای معتبر نیست.');
      }
      csrf = result.csrfToken;
      conceal();
      form.reset();
      form.hidden = true;
      card.querySelector('[data-access-footer]').hidden = true;
      enrollment.hidden = result.stage !== 'enroll';
      if (result.stage === 'enroll') {
        card.querySelector('[data-admin-qr]').src = result.qr;
        secret.value = result.manualKey;
      }
      if (stageLabel) stageLabel.textContent = 'مرحلهٔ ۲ از ۲ · تأیید دومرحله‌ای';
      description.textContent = result.stage === 'enroll' ? 'برای فعال‌سازی حساب، ابتدا Authenticator را راه‌اندازی کنید.' : 'کد فعلی برنامهٔ Google Authenticator را وارد کنید.';
      challenge.hidden = false;
      status.status('');
      if (result.stage === 'verify') challenge.elements.code.focus();
      else if (stageLabel) stageLabel.focus();
    });

    challenge.onsubmit = protect(challenge.querySelector('[type="submit"]'), status, async () => {
      try {
        const result = await api('auth/admin/authenticator', { code: digits(challenge.elements.code.value) }, csrf);
        if (result.authenticated !== true) throw new Error('ورود تأیید نشد. دوباره تلاش کنید.');
      } catch (error) {
        if (error.code === 'ADMIN_CHALLENGE_EXPIRED' || error.status === 419) {
          secret.value = '';
          card.querySelector('[data-admin-qr]').removeAttribute('src');
          enrollment.hidden = true;
          challenge.elements.code.value = '';
          challenge.elements.code.disabled = true;
          challenge.querySelector('[type="submit"]').hidden = true;
        } else {
          challenge.elements.code.select();
        }
        throw error;
      }
      secret.value = '';
      card.querySelector('[data-admin-qr]').removeAttribute('src');
      challenge.reset();
      location.replace('/admin');
    });

    card.querySelector('[data-copy-secret]').onclick = async () => {
      if (status.busy || !secret.value) return;
      try {
        await navigator.clipboard.writeText(secret.value);
        status.status('کلید رونوشت شد.');
      } catch {
        secret.focus();
        secret.select();
        status.status('کلید انتخاب شد. آن را کپی کنید.');
      }
    };
    form.hidden = false;
    window.addEventListener('pagehide', () => {
      secret.value = '';
      card.querySelector('[data-admin-qr]').removeAttribute('src');
      conceal();
      form.reset();
      challenge.reset();
    });
    window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
  }

  window.FitnessAccess = Object.freeze({ mountCustomer });
  function mountPage() {
    const customer = document.querySelector('[data-customer-access]');
    if (customer) {
      const tab = new URLSearchParams(location.search).get('tab');
      const allowed = ['profile', 'training', 'orders', 'appointments', 'messages', 'saved'];
      mountCustomer(customer, { onDone: () => location.replace('/athlete' + (allowed.includes(tab) ? '#' + tab : '')) });
    }
    const admin = document.querySelector('[data-admin-start]');
    if (admin) mountAdmin(admin);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountPage, { once: true });
  } else {
    mountPage();
  }
})();
