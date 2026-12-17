<?php
declare(strict_types=1);
use App\Services\Branding\LegacyDefaultBrand;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('brand_settings')) { return; }
        DB::transaction(function (): void {
            // Single-tenant installation; preserve ambiguous or customized data.
            $rows = DB::table('brand_settings')->lockForUpdate()->get();
            if ($rows->count() !== 1 || ! LegacyDefaultBrand::matches($rows->first())) {
                return;
            }
            $row = $rows->first();
            $domain = trim((string) $row->canonical_domain);
            $domain = in_array($domain, ['', 'https://coach-domain.ir', 'https://your-coach-domain.ir'], true) ? 'https://gym.shayran.ir' : rtrim($domain, '/');
            $share = $domain . '/assets/gym-share.png';
            $tokens = json_decode((string) $row->theme_tokens, true);
            $tokens = is_array($tokens) ? $tokens : [];
            $tokens = array_merge($tokens, [
                'primaryColor' => '#FF581F', 'secondaryColor' => '#FF824D',
                'presetName' => 'GYM Performance Orange', 'logoUrl' => '/assets/gym-logo.svg',
                'faviconUrl' => '/assets/gym-favicon.png', 'ogImageUrl' => $share,
                'ogTitle' => 'GYM | برنامه تمرینی، مربیگری و تناسب اندام', 'ogDescription' => 'GYM؛ پلتفرم مدیریت تمرین، ارتباط با مربی و فروشگاه برنامه‌ها و تجهیزات ورزشی.', 'ogSiteName' => 'GYM',
            ]);
            DB::table('brand_settings')->where('id', $row->id)->update([
                'brand_name' => 'GYM', 'seo_title' => 'GYM | برنامه تمرینی، مربیگری و تناسب اندام', 'seo_description' => 'GYM؛ پلتفرم مدیریت تمرین، ارتباط با مربی و فروشگاه برنامه‌ها و تجهیزات ورزشی.',
                'logo_url' => '/assets/gym-logo.svg', 'favicon_url' => '/assets/gym-favicon.png',
                'canonical_domain' => $domain, 'share_image_url' => $share, 'footer_copyright' => 'تمامی حقوق برای GYM محفوظ است.',
                'theme_tokens' => json_encode($tokens, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            // Only the exact stock footer is eligible; preserve partially edited copy.
            if (Schema::hasTable('page_sections')) {
                DB::table('page_sections')->where('id', 'footer-bg')
                    ->where('kicker', 'ARASH ATHLETIC LUXURY')
                    ->where('title', 'آکادمی و استودیو تخصصی عملکرد ورزشی آرش کاظمی')
                    ->where('subtitle', 'تمامی حقوق برای پلتفرم رسمی آرش کاظمی محفوظ است · طراحی موبایل‌فرست')
                    ->update([
                        'kicker' => 'GYM',
                        'title' => 'GYM',
                        'subtitle' => 'تمامی حقوق برای GYM محفوظ است.',
                    ]);
            }
        });
    }
    public function down(): void {
        // Branding values are user data. Restore a pre-release database backup
        // for exact rollback; do not overwrite with guessed historical values.
    }
};
