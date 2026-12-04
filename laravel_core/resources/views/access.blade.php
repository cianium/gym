@php
    $admin = str_starts_with($mode, 'admin-');
    $register = str_ends_with($mode, '-register');
    $title = $admin
        ? ($register ? 'ثبت‌نام مربی' : 'ورود مربی و ادمین')
        : 'ورود و ثبت‌نام مشتری';
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#101010">
    <title>{{ $title }} | Gym</title>
    <link rel="stylesheet" href="/assets/barber-auth-ui.css?v=1">
    <script defer src="/assets/account-access.js?v=1"></script>
    <script defer src="/assets/barber-auth-ui.js?v=1"></script>
</head>
<body class="gym-access-page customer-auth-stage {{ $admin ? 'customer-auth-owner-stage' : '' }}">
<main class="gym-access-shell customer-auth-container">
    <section class="gym-access-card customer-auth-glass {{ $admin ? 'customer-auth-owner' : 'customer-auth-customer' }} {{ $admin && $register ? 'owner-auth-phase-setup' : '' }}" aria-labelledby="access-title">
        @if ($admin)
            <a class="customer-auth-back" href="/">← بازگشت به سایت</a>
        @endif
        <div class="customer-auth-brand" aria-label="GYM">
            <svg width="48" height="48" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 24h14M5 24h2m34 0h2"/><rect x="7" y="13" width="6" height="22" rx="2"/><rect x="13" y="9" width="5" height="30" rx="2"/><rect x="30" y="9" width="5" height="30" rx="2"/><rect x="35" y="13" width="6" height="22" rx="2"/></svg>
            <span lang="en" dir="ltr">GYM</span><small lang="en" dir="ltr">FITNESS</small>
        </div>
        <h1 id="access-title" class="customer-auth-title" tabindex="-1">{{ $title }}</h1>
        @if ($admin)
            <p class="customer-auth-subtitle" data-admin-description>{{ $register ? 'برای ساخت حساب، کلید دعوت و اطلاعات ورود را وارد کنید.' : 'ابتدا شناسه و رمز عبور را وارد کنید.' }}</p>
            <form data-admin-start class="customer-auth-form">
                @if ($register)
                    <div class="owner-auth-progress" aria-label="مرحله ۱ از ۲"><span class="is-current" aria-current="step">۱. ساخت حساب</span><span>۲. امنیت حساب</span></div>
                @endif
                @if ($register)
                    <label>نام کاربری
                        <input name="username" required dir="ltr" autocomplete="username" minlength="3" maxlength="40"
                            pattern="[a-zA-Z][a-zA-Z0-9_.\-]{2,39}" aria-describedby="username-hint" autocapitalize="none" spellcheck="false">
                    </label>
                    <small id="username-hint">۳ تا ۴۰ نویسه. با حرف انگلیسی آغاز کنید.</small>
                    <label>شماره موبایل یا ایمیل
                        <input name="contact" required dir="ltr" maxlength="190" autocapitalize="none" spellcheck="false">
                    </label>
                    <label>کلید لایسنس
                        <input name="license" type="password" dir="ltr" required maxlength="64" autocomplete="off" spellcheck="false">
                    </label>
                    <label>رمز عبور
                        <input name="password" type="password" dir="ltr" required minlength="12" maxlength="72"
                            autocomplete="new-password" aria-describedby="password-hint">
                    </label>
                    <small id="password-hint">حداقل ۱۲ نویسه، شامل حرف و عدد.</small>
                    <label>تکرار رمز عبور
                        <input name="password_confirmation" type="password" dir="ltr" required minlength="12" maxlength="72" autocomplete="new-password">
                    </label>
                @else
                    <label>نام کاربری، شماره موبایل یا ایمیل
                        <input name="username" required dir="ltr" maxlength="190" autocomplete="username"
                            autocapitalize="none" spellcheck="false">
                    </label>
                    <label>رمز عبور
                        <input name="password" type="password" dir="ltr" required maxlength="255" autocomplete="current-password">
                    </label>
                @endif
                <label class="customer-auth-consent"><input type="checkbox" data-show-password>نمایش رمز عبور</label>
                <button class="gym-access-primary customer-auth-primary" type="submit">ادامه</button>
            </form>

            <form data-admin-code class="customer-auth-form" hidden>
                <div data-admin-enrollment hidden class="gym-access-enrollment">
                    @if ($register)
                        <div class="owner-auth-progress" aria-label="مرحله ۲ از ۲"><span>۱. ساخت حساب</span><span class="is-current" aria-current="step">۲. امنیت حساب</span></div>
                    @endif
                    <p>در Google Authenticator کد QR را اسکن کنید یا کلید زیر را دستی وارد کنید. سپس کد شش‌رقمی برنامه را بنویسید.</p>
                    <img width="232" height="232" alt="کد QR فعال‌سازی Google Authenticator" data-admin-qr>
                    <label>کلید راه‌اندازی دستی
                        <input dir="ltr" readonly autocomplete="off" data-admin-secret>
                    </label>
                    <button type="button" class="gym-access-secondary customer-auth-secondary" data-copy-secret>رونوشت کلید</button>
                </div>
                <label>کد ۶ رقمی Google Authenticator
                    <input name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                        pattern="[0-9۰-۹٠-٩]{6}" required>
                </label>
                <button class="gym-access-primary customer-auth-primary" type="submit">تأیید و ورود به پنل</button>
                <a class="gym-access-secondary customer-auth-secondary" href="{{ $register ? '/admin/register' : '/admin/login' }}">بازگشت به مرحلهٔ اول</a>
            </form>
            <p class="gym-access-error" role="alert" data-access-error></p>
            <p class="gym-access-status" role="status" data-access-status></p>
            <p hidden data-setup-link><a href="/install">رفتن به راه‌اندازی اولیه</a></p>
            <footer data-access-footer class="owner-auth-support-actions">
                <a class="owner-auth-text-action" href="{{ $register ? '/admin/login' : '/admin/register' }}">{{ $register ? 'ورود با حساب مربی' : 'ثبت‌نام با کلید لایسنس' }}</a>
            </footer>
        @else
            <p class="customer-auth-subtitle" data-customer-description>برای ادامه، شماره موبایل خود را وارد کنید.</p>
            <div data-customer-access></div>
            <div class="customer-auth-footer"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/></svg>ورود امن با کد یک‌بارمصرف</div>
            <a class="customer-auth-home" href="/">← بازگشت به سایت</a>
            <footer><a href="/admin/login" class="customer-auth-text-action">ورود مربی و مدیر</a></footer>
        @endif
        <noscript><p>برای ادامه، جاوااسکریپت مرورگر را فعال کنید.</p></noscript>
    </section>
</main>
</body>
</html>
