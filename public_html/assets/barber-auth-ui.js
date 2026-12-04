/* Dedicated page adapter. The existing account-access.js retains all API,
   CSRF, OTP, license, TOTP, session and checkout behavior. */
(() => {
  'use strict';
  const ns = 'http://www.w3.org/2000/svg';
  const icons = {
    phone: 'M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3.1-8.7A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7l.5 3.2a2 2 0 0 1-.6 2.1L7.8 10.2a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.6l3.2.5a2 2 0 0 1 1.7 2z',
    user: 'M20 21v-2a7 7 0 0 0-7-7h-2a7 7 0 0 0-7 7v2M12 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
    key: 'M21 2l-9.5 9.5M17 6l2 2M14 9l2 2M9 10a6 6 0 1 0 0 12 6 6 0 0 0 0-12z',
    shield: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM9 12l2 2 4-4'
  };
  function icon(type) {
    const svg = document.createElementNS(ns,'svg');
    for (const [k,v] of Object.entries({viewBox:'0 0 24 24',width:'20',height:'20',fill:'none',stroke:'currentColor','stroke-width':'1.8','stroke-linecap':'round','stroke-linejoin':'round','aria-hidden':'true'})) svg.setAttribute(k,v);
    const path = document.createElementNS(ns,'path'); path.setAttribute('d',icons[type]); svg.append(path); return svg;
  }
  function decorate(root) {
    root.querySelectorAll('form').forEach(form => form.classList.add('customer-auth-form'));
    root.querySelectorAll('.gym-access-primary').forEach(el => el.classList.add('customer-auth-primary'));
    root.querySelectorAll('.gym-access-secondary').forEach(el => el.classList.add('customer-auth-secondary'));
    root.querySelectorAll('[data-access-error]').forEach(el => el.classList.add('customer-auth-alert'));
    root.querySelectorAll('form label:not(.customer-auth-consent)').forEach(label => {
      const input = label.querySelector('input');
      if (!input || input.type === 'checkbox' || label.querySelector('.customer-auth-control')) return;
      const title = document.createElement('span');
      title.textContent = label.textContent.trim();
      const control = document.createElement('div'); control.className = 'customer-auth-control';
      const type = input.name === 'phone' || input.name === 'contact' ? 'phone' : ['username','firstName','lastName'].includes(input.name) ? 'user' : input.name === 'code' ? 'shield' : 'key';
      input.classList.add('customer-auth-input'); control.append(icon(type),input);
      label.classList.add('customer-auth-field'); label.replaceChildren(title,control);
    });
    root.querySelectorAll('small[id]').forEach(el => el.classList.add('owner-auth-field-hint'));
  }
  function mount() {
    const root = document.querySelector('.gym-access-page .gym-access-card');
    if (!root) return;
    decorate(root);
    const heading = root.querySelector('#access-title');
    const customer = root.querySelector('[data-customer-access]');
    const adminStart = root.querySelector('[data-admin-start]');
    if (customer) {
      const forms = [...customer.querySelectorAll('form')];
      const desc = root.querySelector('[data-customer-description]');
      const phone = customer.querySelector('[data-phone-step]');
      const otp = customer.querySelector('[data-code-step]');
      const profile = customer.querySelector('[data-profile-step]');
      const initial = phone?.querySelector('[type=submit]');
      if (initial) initial.textContent = 'ادامه';
      const otpButton = otp?.querySelector('[type=submit]');
      if (otpButton) otpButton.textContent = 'تأیید و ورود';
      const profileButton = profile?.querySelector('[type=submit]');
      if (profileButton) profileButton.textContent = 'تکمیل عضویت';
      const update = () => {
        if (!otp || !profile || !desc) return;
        heading.textContent = !otp.hidden ? 'تأیید شماره موبایل' : !profile.hidden ? 'تکمیل حساب' : 'ورود و ثبت‌نام مشتری';
        desc.textContent = !otp.hidden ? 'کد شش‌رقمی ارسال‌شده را وارد کنید.' : !profile.hidden ? 'نام و نام خانوادگی خود را تکمیل کنید.' : 'برای ادامه، شماره موبایل خود را وارد کنید.';
      };
      const observer = new MutationObserver(update);
      forms.forEach(form => observer.observe(form,{attributes:true,attributeFilter:['hidden']}));
      update();
    }
    if (adminStart) {
      const checkbox = adminStart.querySelector('[data-show-password]');
      const passwords = [...adminStart.querySelectorAll('input[type=password]')].filter(el=>el.name !== 'license');
      checkbox?.addEventListener('change',()=>passwords.forEach(el=>{el.type=checkbox.checked?'text':'password';}));
      const challenge = root.querySelector('[data-admin-code]');
      const enrollment = root.querySelector('[data-admin-enrollment]');
      const originalHeading = heading.textContent;
      const update = () => {
        if (challenge.hidden) { heading.textContent = originalHeading; return; }
        if (checkbox) checkbox.checked=false;
        passwords.forEach(el=>{el.type='password';});
        heading.textContent = enrollment.hidden ? 'تأیید دومرحله‌ای' : 'فعال‌سازی ورود دومرحله‌ای';
      };
      const observer = new MutationObserver(update);
      [challenge,enrollment].forEach(el=>observer.observe(el,{attributes:true,attributeFilter:['hidden']}));
    }
    root.querySelectorAll('[data-access-error]').forEach(error => {
      const observer = new MutationObserver(()=>{if(error.textContent.trim()) error.scrollIntoView({block:'nearest'});});
      observer.observe(error,{childList:true,characterData:true,subtree:true});
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',mount,{once:true}); else mount();
})();
