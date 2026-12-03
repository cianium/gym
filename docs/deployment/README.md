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
