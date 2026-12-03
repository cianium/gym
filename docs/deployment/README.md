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
4. روی runtime همان نصب، `composer install --no-dev --optimize-autoloader` را با دسترسی نوشتن به پوشهٔ کد اجرا کنید. سپس در کانتینر PHP، `php artisan optimize:clear`، `php artisan migrate --force` و `php artisan migrate:status` را اجرا کنید. PHP-FPM و زمان‌بند را با کد به‌روز راه‌اندازی کنید.
5. نسخه را از `/api/v1/install/status` بررسی کنید. پیش از بازکردن دسترسی عمومی، ورود مدیر، دریافت OTP، مسیر خرید و callback آزمایشی درگاه و بازیابی بکاپ را تأیید کنید.

اگر مجبور به بازگشت شدید، قبل از بازگرداندن هر بکاپی وضعیت سفارش‌ها و حساب‌های ساخته‌شده بعد از ارتقا را بررسی کنید. مهاجرت برگشتی برای حساب‌های ادمینِ ثبت‌شده فقط با ایمیل متوقف می‌شود، زیرا طرح 2.3.2 برای همهٔ حساب‌ها شمارهٔ تلفن می‌خواست.
