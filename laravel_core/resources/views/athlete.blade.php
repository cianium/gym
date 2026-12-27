<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#101013">
    <title>حساب ورزشکار | GYM</title>
    <link rel="stylesheet" href="/assets/athlete-portal.css?v=3">
    <script defer src="/assets/saved-posts.js?v=1"></script>
    <script defer src="/assets/order-download.js?v=1"></script>
    <script defer src="/assets/athlete-portal.js?v=3"></script>
<link rel="icon" href="/assets/gym-favicon.png"><meta name="application-name" content="GYM"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap"><link rel="stylesheet" href="/assets/gym-brand.css?v=2"></head>
<body>
<a class="skip-link" href="#main-content">رفتن به محتوای پنل</a>
<header class="site-header">
    <div class="shell header-inner">
        <a class="wordmark" href="/" lang="en" dir="ltr" aria-label="صفحهٔ اصلی GYM"><img src="/assets/gym-logo-dark.svg" class="gym-brand-logo" alt="GYM"></a>
        <nav aria-label="پیوندهای سایت">
            <a href="/shop">فروشگاه</a>
            <a href="/explore">اکسپلور</a>
            <button type="button" class="quiet" id="logout" hidden>خروج</button>
        </nav>
    </div>
</header>
<main id="main-content" class="shell" tabindex="-1">
    <p id="startup" class="callout" role="status">در حال بررسی نشست…</p>
    <button id="startup-retry" type="button" hidden>تلاش دوباره</button>

    <section id="guest" class="panel guest" hidden aria-labelledby="guest-title">
        <h1 id="guest-title">حساب ورزشکار</h1>
        <p>با شماره موبایل خود وارد شوید تا سفارش‌ها، برنامه‌ها و پیام‌های مربی را ببینید.</p>
        <a class="action primary" data-login href="/athlete/login">ورود با کد پیامکی</a>
        <a class="action" href="/shop">رفتن به فروشگاه</a>
    </section>

    <div id="dashboard" hidden>
        <header class="portal-heading">
            <h1>حساب ورزشکار</h1>
            <p id="welcome"></p>
        </header>
        <section id="verify-phone" class="panel" aria-labelledby="verify-title" hidden>
            <h2 id="verify-title">تأیید شمارهٔ حساب</h2>
            <p>برای مشاهدهٔ سفارش‌ها و رزرو جلسه، شمارهٔ <bdi id="verify-number"></bdi> را تأیید کنید.</p>
            <button id="request-code" type="button">ارسال کد پیامکی</button>
            <form id="verify-form" hidden>
                <label>کد ۶ رقمی پیامک
                    <input name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9۰-۹٠-٩]{6}" maxlength="6" required>
                </label>
                <button class="primary" type="submit">تأیید شماره</button>
            </form>
            <p data-feedback class="feedback" aria-live="polite"></p>
        </section>

        <div class="portal-layout">
            <nav class="section-nav" aria-label="بخش‌های حساب">
                <a href="#profile">حساب من</a>
                <a href="#training">تمرین و پیشرفت</a>
                <a href="#orders">سفارش‌ها</a>
                <a href="#appointments">جلسات مشاوره</a>
                <a href="#messages">پیام‌ها</a>
                <a href="#saved">ذخیره‌ها</a>
            </nav>

            <div class="workspace">
                <section id="profile" class="panel view" aria-labelledby="profile-title" hidden>
                    <h2 id="profile-title" tabindex="-1">حساب من</h2>
                    <dl class="facts">
                        <div><dt>نام و نام خانوادگی</dt><dd id="profile-name"></dd></div>
                        <div><dt>شماره موبایل</dt><dd><bdi id="profile-phone"></bdi><span id="profile-verification" class="badge"></span></dd></div>
                        <div id="profile-email-row" hidden><dt>ایمیل</dt><dd><bdi id="profile-email"></bdi></dd></div>
                    </dl>
                    <div class="profile-shortcuts">
                        <a class="action" href="/notifications">اعلان‌های من</a>
                        <a class="action" href="/athlete/memberships">عضویت و شهریهٔ باشگاه</a>
                        <a class="action" href="#training">مشاهدهٔ برنامهٔ تمرینی</a>
                        <a class="action" href="#orders">پیگیری سفارش‌ها</a>
                    </div>
                    <p data-feedback class="feedback" aria-live="polite"></p>
                </section>

                <section id="training" class="panel view" aria-labelledby="training-title" hidden>
                    <div class="section-heading">
                        <h2 id="training-title" tabindex="-1">تمرین و پیشرفت</h2>
                        <button class="quiet" type="button" data-refresh>تازه‌سازی</button>
                    </div>
                    <p data-feedback class="feedback" aria-live="polite"></p>
                    <div id="live-workout"></div>
                    <h3>برنامه‌های تمرینی</h3>
                    <div id="plans" class="stack"></div>
                    <form id="progress-form" class="subpanel" hidden>
                        <h3>ثبت گزارش تمرین</h3>
                        <div class="field-grid">
                            <label>برنامه<select name="training_plan_id" required></select></label>
                            <label>روز تمرینی<select name="session_day" required></select></label>
                            <label>تاریخ تمرین<input name="performed_on" type="date" required></label>
                            <label>سختی تمرین از ۱ تا ۱۰<input name="effort" type="number" min="1" max="10" inputmode="numeric"></label>
                        </div>
                        <p id="progress-hint" class="muted"></p>
                        <label>یادداشت اختیاری<textarea name="notes" maxlength="2000" rows="3"></textarea></label>
                        <button class="primary" type="submit">ذخیرهٔ گزارش</button>
                        <p data-feedback class="feedback" aria-live="polite"></p>
                    </form>
                    <div id="workout-chart" class="subpanel"></div>
                    <h3>سوابق تمرین</h3>
                    <div id="progress-history" class="stack"></div>
                    <p id="history-feedback" class="feedback" aria-live="polite"></p>
                </section>

                <section id="orders" class="panel view" aria-labelledby="orders-title" hidden>
                    <div class="section-heading">
                        <h2 id="orders-title" tabindex="-1">سفارش‌ها</h2>
                        <button class="quiet" type="button" data-refresh>تازه‌سازی</button>
                    </div>
                    <p data-feedback class="feedback" aria-live="polite"></p>
                    <div id="order-list" class="stack"></div>
                    <nav id="order-pages" aria-label="صفحه‌های سفارش‌ها" hidden>
                        <button type="button" id="previous-orders">قبلی</button>
                        <span id="order-page"></span>
                        <button type="button" id="next-orders">بعدی</button>
                    </nav>
                    <a href="#recover">پیگیری با توکن سفارش</a>
                </section>

                <section id="appointments" class="panel view" aria-labelledby="appointments-title" hidden>
                    <div class="section-heading">
                        <h2 id="appointments-title" tabindex="-1">جلسات مشاوره</h2>
                        <button class="quiet" type="button" data-refresh>تازه‌سازی</button>
                    </div>
                    <p>زمان‌ها بر اساس ساعت دستگاه شما نمایش داده می‌شوند.</p>
                    <p data-feedback class="feedback" aria-live="polite"></p>
                    <div id="booking-controls" hidden>
                        <h3>زمان‌های آزاد</h3>
                        <label>یادداشت اختیاری برای مربی
                            <textarea id="appointment-note" maxlength="500" rows="2"></textarea>
                        </label>
                        <div id="available-slots" class="stack"></div>
                    </div>
                    <h3>جلسات من</h3>
                    <div id="booking-list" class="stack"></div>
                </section>

                <section id="messages" class="panel view" aria-labelledby="messages-title" hidden>
                    <div class="section-heading">
                        <h2 id="messages-title" tabindex="-1">پیام‌ها</h2>
                        <button class="quiet" type="button" data-refresh>تازه‌سازی</button>
                    </div>
                    <p data-feedback class="feedback" aria-live="polite"></p>
                    <div id="conversation" role="region" aria-label="گفت‌وگو با مربی" tabindex="0" class="stack conversation"></div>
                    <form id="message-form" hidden>
                        <label>پیام به مربی<textarea name="body" maxlength="2000" rows="3" required></textarea></label>
                        <button type="submit" class="primary">ارسال پیام</button>
                        <p data-feedback class="feedback" aria-live="polite"></p>
                    </form>
                </section>

                <section id="saved" class="panel view" aria-labelledby="saved-title" hidden>
                    <div class="section-heading">
                        <h2 id="saved-title" tabindex="-1">پست‌های ذخیره‌شده</h2>
                        <button class="quiet" type="button" data-refresh>تازه‌سازی</button>
                    </div>
                    <p>پست‌هایی که در این تبِ مرورگر ذخیره کرده‌اید.</p>
                    <p data-feedback class="feedback" aria-live="polite"></p>
                    <div id="saved-list" class="stack"></div>
                    <a href="/explore">رفتن به اکسپلور</a>
                </section>
            </div>
        </div>
    </div>

    <details id="recover" class="panel recovery" hidden>
        <summary>پیگیری سفارش با توکن مالکیت</summary>
        <p>اگر سفارش در حساب شما نمایش داده نمی‌شود، شماره یا شناسهٔ سفارش و توکن دریافتی هنگام خرید را وارد کنید.</p>
        <form id="lookup-form">
            <div class="field-grid">
                <label>شماره یا شناسهٔ سفارش<input name="orderId" dir="ltr" maxlength="80" required></label>
                <label>توکن مالکیت<input type="password" dir="ltr" name="accessToken" autocomplete="off" maxlength="128" required></label>
            </div>
            <button type="submit">مشاهدهٔ سفارش</button>
            <p data-feedback class="feedback" aria-live="polite"></p>
        </form>
        <div id="lookup-result"></div>
    </details>
    <noscript><p>برای استفاده از پنل، جاوااسکریپت مرورگر را فعال کنید.</p></noscript>
</main>
</body>
</html>
