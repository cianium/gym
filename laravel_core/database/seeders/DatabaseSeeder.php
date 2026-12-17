<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BrandSetting;
use App\Models\CoachProfile;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! BrandSetting::exists()) {
            BrandSetting::create([
                'brand_name' => 'GYM',
                'logo_url' => '/assets/gym-logo.svg',
                'favicon_url' => '/assets/gym-favicon.png',
                'share_image_url' => '/assets/gym-share.png',
                'brand_subtitle' => 'سیستم جامع برنامه‌های تمرینی و تجهیزات تخصصی',
                'seo_title' => 'GYM | برنامه تمرینی، مربیگری و تناسب اندام',
                'seo_description' => 'برنامه‌های تمرینی علمی و تجهیزات ورزشی اورجینال',
                'canonical_domain' => 'https://gym.shayran.ir',
                'footer_copyright' => 'تمامی حقوق برای GYM محفوظ است.',
                'shipping_flat_rate_toman' => 85000,
                'free_shipping_threshold_toman' => 3000000,
                'theme_tokens' => [
                    'primaryColor' => '#FF581F',
                    'secondaryColor' => '#FF824D',
                    'logoUrl' => '/assets/gym-logo.svg',
                    'faviconUrl' => '/assets/gym-favicon.png',
                ],
                'site_modules' => [
                    'digitalPrograms' => true,
                    'physicalShop' => true,
                    'exploreReels' => true,
                    'coachingRequests' => true,
                    'nfcSmartCard' => true,
                    'commentsModeration' => true,
                    'discounts' => true,
                ],
            ]);
        }

        if (! CoachProfile::exists()) {
            CoachProfile::create([
                'name' => 'آرش کاظمی',
                'english_name' => 'Arash Kazemi',
                'title' => 'مربی تخصصی هایپرتروفی و عملکرد ورزشی',
                'tagline' => 'طراحی علمی تمرین بر اساس بیومکانیک فردی',
                'bio' => 'بیش از ۱۲ سال سابقه مربیگری تخصصی.',
                'specialties' => ['هایپرتروفی', 'پاورلیفتینگ', 'تغذیه ورزشی'],
                'experience_years' => 12,
                'active_athletes' => 840,
                'programs_delivered' => 3200,
                'certifications' => [],
            ]);
        }

        // Never overwrite or republish a purchased/archived product sharing the demo ID.
        Product::firstOrCreate(
            ['id' => 'prod-digital-hypertrophy'],
            [
                'type' => 'digital',
                'title' => 'پروتکل ۱۲ هفته‌ای هایپرتروفی پیشرفته',
                'subtitle' => 'برنامه جامع دوره‌بندی‌شده با دفترچه ثبت رکورد و راهنمای تغذیه',
                'price_toman' => 1890000,
                'discount_price_toman' => 1490000,
                'description' => 'پروتکل کامل ۱۲ هفته‌ای مخصوص ورزشکاران سطح متوسط تا پیشرفته.',
                'features' => ['دفترچه PDF تعاملی', 'ویدیوهای آموزش تکنیک', 'ماشین‌حساب ماکرو'],
                'visual_preset' => 'digital-hypertrophy',
                'status' => 'published',
                'private_file_path' => 'prod-digital-hypertrophy.pdf',
            ]
        );
    }
}
