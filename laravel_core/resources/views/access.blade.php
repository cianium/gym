@php
    $admin = str_starts_with($mode, 'admin-');
    $register = str_ends_with($mode, '-register');
    $title = $admin
        ? ($register ? 'ثبت‌نام مربی' : 'ورود مربی و ادمین')
        : ($register ? 'ثبت‌نام مشتری' : 'ورود مشتری');
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#101010">
    <title>{{ $title }} | Gym</title>
    <link rel="stylesheet" href="/assets/account-access.css?v=1">
    <script defer src="/assets/account-access.js?v=1"></script>
</head>
<body class="gym-access-page">
<main class="gym-access-shell">
    <nav class="gym-access-nav" aria-label="راهنمای دسترسی">
        <a href="/" class="gym-access-wordmark" aria-label="Gym، صفحهٔ اصلی" lang="en" dir="ltr">GYM</a>
        <a href="{{ $admin ? '/athlete/login' : '/shop' }}">{{ $admin ? 'ورود مشتری' : 'ادامهٔ مرور فروشگاه' }}</a>
    </nav>

    <section class="gym-access-card" aria-labelledby="access-title">
        <h1 id="access-title">{{ $title }}</h1>
        @if ($admin)
            <p data-admin-description>{{ $register ? 'برای ساخت حساب، کلید دعوت و اطلاعات ورود را وارد کنید.' : 'ابتدا شناسه و رمز عبور را وارد کنید.' }}</p>
            <form data-admin-start>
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
                <button class="gym-access-primary" type="submit">ادامه</button>
            </form>

            <form data-admin-code hidden>
                <div data-admin-enrollment hidden class="gym-access-enrollment">
                    <p>در Google Authenticator کد QR را اسکن کنید یا کلید زیر را دستی وارد کنید. سپس کد شش‌رقمی برنامه را بنویسید.</p>
                    <img width="232" height="232" alt="کد QR فعال‌سازی Google Authenticator" data-admin-qr>
                    <label>کلید راه‌اندازی دستی
                        <input dir="ltr" readonly autocomplete="off" data-admin-secret>
                    </label>
                    <button type="button" class="gym-access-secondary" data-copy-secret>رونوشت کلید</button>
                </div>
                <label>کد ۶ رقمی Google Authenticator
                    <input name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                        pattern="[0-9۰-۹٠-٩]{6}" required>
                </label>
                <button class="gym-access-primary" type="submit">تأیید و ورود به پنل</button>
                <a class="gym-access-secondary" href="{{ $register ? '/admin/register' : '/admin/login' }}">بازگشت به مرحلهٔ اول</a>
            </form>
            <p class="gym-access-error" role="alert" data-access-error></p>
            <p class="gym-access-status" role="status" data-access-status></p>
            <p hidden data-setup-link><a href="/install">رفتن به راه‌اندازی اولیه</a></p>
            <footer data-access-footer>
                <a href="{{ $register ? '/admin/login' : '/admin/register' }}">{{ $register ? 'ورود با حساب مربی' : 'ثبت‌نام با کلید لایسنس' }}</a>
            </footer>
        @else
            <p>شماره موبایل را وارد کنید تا کد ورود پیامک شود.</p>
            <div data-customer-access></div>
            <footer><a href="/admin/login">ورود مربی و ادمین</a></footer>
        @endif
        <noscript><p>برای ادامه، جاوااسکریپت مرورگر را فعال کنید.</p></noscript>
    </section>
</main>
</body>
</html>
