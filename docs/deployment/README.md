# Deployment documentation

See the current release and staging instructions under `docs/release/`. Confirm environment-specific paths before deployment.

## ورود مربی و مشتری

پس از به‌روزرسانی کد، در `laravel_core` وابستگی‌های Composer و مهاجرت‌های پایگاه داده را نصب کنید.

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
```

برای افزودن مربی روی یک نصب آماده، از میزبان اجرا کنید.

```bash
php artisan gym:admin-license
```

کلید خروجی یک‌بارمصرف است و پس از ۲۴ ساعت منقضی می‌شود. آن را خصوصی به مربی تحویل دهید تا در `/admin/register` وارد کند. حساب پس از تأیید اولین کد Google Authenticator ساخته می‌شود. مربی‌های فعلی در اولین ورود از `/admin/login` برنامهٔ احراز هویت را فعال می‌کنند. مدیر دارای الزام تغییر رمز، پس از این مرحله همچنان باید رمز خود را تغییر دهد. برای بازیابی پس از گم شدن دستگاه، اپراتور میزبان می‌تواند `php artisan gym:reset-admin-authenticator USERNAME` را اجرا کند. ساعت سرور را با NTP همگام نگه دارید.

ورود مشتری از `/athlete/login`، ثبت‌نام از `/athlete/register` و تأیید خرید همگی از کد پیامکی استفاده می‌کنند. برای ارسال، `ATHLETE_MELIPAYAMAK_TOKEN` و `ATHLETE_MELIPAYAMAK_BODY_ID` را با الگوی تک‌پارامتری کد شش‌رقمی تنظیم کنید. بازدید عادی از فروشگاه به حساب نیاز ندارد.

## ارتقای VPS نصب‌شده

برای نصب‌های مبتنی بر Docker Compose در `/srv/gym`، ارتقا را ابتدا روی یک VPS یا پایگاه دادهٔ آزمایشی جدا تمرین کنید. اسکریپت `deploy/vps/install.sh` مخصوص راه‌اندازی تازه است.

1. روی میزبان، commit فعلی و وضعیت Git را ثبت کنید. از پایگاه داده، تنظیمات و رسانه‌های خصوصی با `bash /srv/gym/repo/deploy/vps/backup.sh` بکاپ بگیرید. وجود دایرکتوری جدید بکاپ و نتیجهٔ `sha256sum -c SHA256SUMS` را بررسی کنید.
2. صحت تنظیمات `ATHLETE_MELIPAYAMAK_TOKEN` و `ATHLETE_MELIPAYAMAK_BODY_ID` را روی محیط جداگانه بررسی کنید. ارتقا ورود مشتری و ادامهٔ خرید را به سرویس پیامک وابسته می‌کند.
3. بازهٔ نگهداری تعیین کنید. اجرای زمان‌بند را موقتاً متوقف کنید و نسخه را از روی تگ GitHub به‌روز کنید. فایل `laravel_core/.env` و مسیرهای پایدار `state/storage` و `state/cache` را حفظ کنید.
4. در بازهٔ نگهداری، ترافیک عمومی را در لایهٔ Nginx/CDN مسدود کنید (دسترسی آزمون از IP مجاز حفظ شود). سرویس‌های PHP و scheduler را متوقف کنید و DB را روشن نگه دارید. کانتینرهای عادی کد را با mount فقط‌خواندنی دریافت می‌کنند؛ Composer را در کانتینر موقت با mount قابل‌نوشتن اجرا کنید. پس از checkout کردن SHA تأییدشدهٔ نسخهٔ نهایی (نه تگ RC قدیمی) و بررسی مسیرهای نصب، از میزبان اجرا کنید:

```bash
set -euo pipefail
cd /srv/gym
compose() { docker compose -f repo/deploy/vps/compose.yml "$@"; }
compose stop php scheduler
compose build php
runtime() {
    docker run --rm --network gym_default \
      -v /srv/gym/repo:/app \
      -v /srv/gym/state/storage:/app/laravel_core/storage \
      -v /srv/gym/state/cache:/app/laravel_core/bootstrap/cache "$@"
}
runtime -e COMPOSER_ALLOW_SUPERUSER=1 gym-php:local \
  composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader
runtime gym-php:local composer check-platform-reqs --no-dev
chown -R 33:33 /srv/gym/state/cache
runtime --user 33:33 gym-php:local php artisan optimize:clear
runtime --user 33:33 gym-php:local php artisan migrate --force
runtime --user 33:33 gym-php:local php artisan migrate:status
compose up -d --no-deps php
```

این فرمان‌ها برای layout استاندارد نصب VPS هستند و باید ابتدا روی کپی ایزوله اجرا شوند. اگر هر فرمان شکست خورد، فرایند را متوقف کنید و تا بررسی علت سرویس را عمومی نکنید. scheduler را فقط پس از موفقیت آزمون‌های پذیرش فعال کنید: `compose up -d --no-deps scheduler`. در صورت عدم دسترسی به registry یا Composer، وابستگی‌ها و image را از قبل در محیط آزمایشی آماده کنید؛ در زمان قطعی شبکه ارتقای ناقص انجام ندهید.
5. نسخه را از `/api/v1/install/status` بررسی کنید. پیش از بازکردن دسترسی عمومی، ورود مدیر، دریافت OTP، مسیر خرید و callback آزمایشی درگاه و بازیابی بکاپ را تأیید کنید.

اگر مجبور به بازگشت شدید، قبل از بازگرداندن هر بکاپی وضعیت سفارش‌ها و حساب‌های ساخته‌شده بعد از ارتقا را بررسی کنید. مهاجرت برگشتی برای حساب‌های ادمینِ ثبت‌شده فقط با ایمیل متوقف می‌شود، زیرا طرح 2.3.2 برای همهٔ حساب‌ها شمارهٔ تلفن می‌خواست.

### دروازهٔ انتشار 2.4.0

- PR #6 (admin hardening) را قبل از PR #7 بررسی و ادغام کنید؛ سپس اختلاف PR #7 را دوباره بررسی کنید. موفقیت CI باید به SHA نهایی هر مرحله مربوط باشد. وضعیت Vercel و ضرورت آن در ruleset را جدا از CI لاراول و مقصد VPS تعیین کنید؛ حفاظت شاخه را دور نزنید.
- از نصب موجود بکاپ سالم بگیرید؛ بکاپ محلی VPS شامل فایل env و پایگاه داده است و با وجود مجوز محدود، رمزگذاری‌شده نیست. نسخهٔ خارج از سرور را با رمزگذاری و کنترل دسترسی نگهداری کنید و restore را واقعاً آزمایش کنید.
- پیش از بازگشایی عمومی، مالک حساب‌های قدیمی را با مسیر خصوصی احراز کنید و TOTP را تحت نظارت فعال کنید. اولین enrollment حساب قدیمی متکی به رمز قبلی است؛ رمزهای ضعیف یا مشکوک را پیش از بازگشایی تعویض کنید.
- روی محیط مقصد، تحویل واقعی SMS، رفتار هنگام قطعی ارائه‌دهنده، ورود و بازیابی TOTP، گردش خرید و callback پرداخت، عدم دسترسی متقابل مشتریان، وضعیت scheduler و عدم cache پاسخ‌های خصوصی را آزمایش کنید.
- آزمون مرورگری واقعی روی 320، 390، 768 و 1440 پیکسل؛ کنترل صفحهٔ ورود، ثبت‌نام، مدیریت، پروفایل ورزشکار، خرید و پیام‌های خطا. تست ساختار واکنش‌گرا جایگزین پذیرش بصری نیست.
- تا ثبت نتیجهٔ همهٔ موارد بالا و تأیید SHA نهایی، وضعیت نسخه RC است. تگ 2.4.0 پایدار را پس از پذیرش ایجاد کنید. تغییر کد مستلزم CI مجدد است.
