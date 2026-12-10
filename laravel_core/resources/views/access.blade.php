@php
    $admin = str_starts_with($mode, 'admin-');
    $register = str_ends_with($mode, '-register');
    $title = $admin
        ? ($register ? 'ثبت‌نام مدیر' : 'ورود مدیر')
        : ($register ? 'ثبت‌نام مشتری' : 'ورود مشتری');
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#101013">
    <title>{{ $title }} | GYM</title>
    <link rel="stylesheet" href="/assets/account-access.css?v=5">
    <script defer src="/assets/account-access.js?v=4"></script>
<link rel="icon" href="/assets/gym-favicon.png"><meta name="application-name" content="GYM"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap"><link rel="stylesheet" href="/assets/gym-brand.css?v=2"></head>
<body class="gym-access-page">
<main class="gym-access-shell">
    <nav class="gym-access-nav" aria-label="راهنمای دسترسی">
        <a href="/" class="gym-access-wordmark" aria-label="GYM، صفحهٔ اصلی" lang="en" dir="ltr"><img src="/assets/gym-logo-dark.svg" class="gym-brand-logo" alt="GYM"></a>
        <a href="{{ $admin ? '/athlete/login' : '/shop' }}">{{ $admin ? 'ورود مشتری' : 'ادامهٔ مرور فروشگاه' }}</a>
    </nav>

    <section class="gym-access-card" aria-labelledby="access-title">
        <div class="gym-access-heading">
            <span class="gym-access-kicker">{{ $admin ? 'پنل مدیریت' : 'حساب ورزشکار' }}</span>
            <h1 id="access-title">{{ $title }}</h1>
        </div>
        @if ($admin)
            <p data-admin-stage tabindex="-1" aria-live="polite">مرحلهٔ ۱ از ۲ · {{ $register ? 'اطلاعات ثبت‌نام' : 'اطلاعات ورود' }}</p>
            <p data-admin-description>{{ $register ? 'نام کاربری، شماره موبایل یا ایمیل، لایسنس و رمز عبور خود را وارد کنید.' : 'نام کاربری و رمز عبور خود را وارد کنید. در مرحلهٔ بعد کد شش‌رقمی لازم است.' }}</p>
            <form method="post" data-admin-start hidden>
                @if ($register)
                    <label>نام کاربری
                        <input name="username" required dir="ltr" autocomplete="username" minlength="3" maxlength="40"
                            pattern="[a-zA-Z][a-zA-Z0-9_.\-]{2,39}" aria-describedby="username-hint" autocapitalize="none" spellcheck="false">
                    </label>
                    <small id="username-hint">۳ تا ۴۰ نویسه. با حرف انگلیسی آغاز کنید.</small>
                    <label>شماره موبایل یا ایمیل
                        <input name="contact" required dir="ltr" maxlength="190" placeholder="09123456789 / name@example.com" autocapitalize="none" spellcheck="false">
                    </label>
                    <label>کلید لایسنس
                        <input name="license" type="password" dir="ltr" required minlength="64" maxlength="64" pattern="[a-fA-F0-9]{64}" autocomplete="off" spellcheck="false">
                    </label>
                    <div class="gym-access-password">
                        <label>رمز عبور
                            <input name="password" type="password" dir="ltr" required minlength="12" maxlength="72"
                                autocomplete="new-password" aria-describedby="password-hint">
                        </label>
                        <button type="button" class="gym-access-reveal" data-toggle-password="password" aria-label="نمایش یا پنهان کردن رمز عبور" aria-pressed="false">نمایش</button>
                    </div>
                    <small id="password-hint">حداقل ۱۲ نویسه، شامل حرف و عدد.</small>
                    <div class="gym-access-password">
                        <label>تکرار رمز عبور
                            <input name="password_confirmation" type="password" dir="ltr" required minlength="12" maxlength="72" autocomplete="new-password">
                        </label>
                        <button type="button" class="gym-access-reveal" data-toggle-password="password_confirmation" aria-label="نمایش یا پنهان کردن تکرار رمز عبور" aria-pressed="false">نمایش</button>
                    </div>
                @else
                    <label>نام کاربری
                        <input name="username" required dir="ltr" minlength="3" maxlength="40" autocomplete="username"
                            pattern="[a-zA-Z][a-zA-Z0-9_.\-]{2,39}" autocapitalize="none" spellcheck="false">
                    </label>
                    <div class="gym-access-password">
                        <label>رمز عبور
                            <input name="password" type="password" dir="ltr" required maxlength="255" autocomplete="current-password">
                        </label>
                        <button type="button" class="gym-access-reveal" data-toggle-password="password" aria-label="نمایش یا پنهان کردن رمز عبور" aria-pressed="false">نمایش</button>
                    </div>
                @endif
                <button class="gym-access-primary" type="submit">{{ $register ? 'ادامه و راه‌اندازی تأیید دومرحله‌ای' : 'ادامه و وارد کردن کد تأیید' }}</button>
            </form>

            <form method="post" data-admin-code hidden>
                <div data-admin-enrollment hidden class="gym-access-enrollment">
                    <p>در Google Authenticator یا برنامهٔ سازگار با TOTP، کد QR را اسکن کنید یا کلید زیر را دستی وارد کنید. سپس کد شش‌رقمی برنامه را بنویسید. حساب جدید فقط پس از تأیید کد فعال می‌شود.</p>
                    <img width="232" height="232" alt="کد QR فعال‌سازی Google Authenticator" data-admin-qr>
                    <label>کلید راه‌اندازی دستی
                        <input dir="ltr" readonly autocomplete="off" autocapitalize="none" spellcheck="false" data-admin-secret>
                    </label>
                    <button type="button" class="gym-access-secondary" data-copy-secret>رونوشت کلید</button>
                </div>
                <label>کد ۶ رقمی Google Authenticator
                    <input class="gym-access-otp" name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                        pattern="[0-9۰-۹٠-٩]{6}" required>
                </label>
                <button class="gym-access-primary" type="submit">{{ $register ? 'فعال‌سازی حساب و ورود' : 'تأیید کد و ورود به پنل' }}</button>
                <a class="gym-access-secondary" href="{{ $register ? '/admin/register' : '/admin/login' }}">بازگشت به مرحلهٔ اول</a>
            </form>
            <p class="gym-access-error" role="alert" data-access-error></p>
            <p class="gym-access-status" role="status" data-access-status></p>
            <p hidden data-setup-link><a href="/install">رفتن به راه‌اندازی اولیه</a></p>
            <footer data-access-footer>
                <a href="{{ $register ? '/admin/login' : '/admin/register' }}">{{ $register ? 'ورود با حساب مدیر' : 'ثبت‌نام با کلید لایسنس' }}</a>
            </footer>
        @else
            <p data-customer-stage aria-live="polite">شماره موبایل</p>
            <p>{{ $register ? 'برای ساخت حساب، شماره موبایل خود را تأیید کنید. اگر حسابی ندارید، نام و نام خانوادگی را در مرحلهٔ بعد وارد کنید.' : 'تنها با شماره موبایل و کد پیامکی وارد شوید. اگر حسابی ندارید، پس از تأیید شماره، نام و نام خانوادگی شما دریافت می‌شود.' }}</p>
            <div data-customer-access data-access-mode="{{ $mode }}"></div>
            <footer>
                <a href="{{ $register ? '/athlete/login' : '/athlete/register' }}">{{ $register ? 'قبلاً ثبت‌نام کرده‌اید؟ ورود' : 'حساب ندارید؟ ثبت‌نام' }}</a>
                <a href="/admin/login" class="gym-access-role-link">ورود مدیر</a>
            </footer>
        @endif
        <noscript><p>برای ادامه، جاوااسکریپت مرورگر را فعال کنید.</p></noscript>
    </section>
    <p class="gym-access-note">دسترسی امن به حساب GYM</p>
</main>
</body>
</html>
