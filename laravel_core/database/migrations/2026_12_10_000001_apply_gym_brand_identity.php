<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('brand_settings')) { return; }
        foreach (DB::table('brand_settings')->get() as $row) {
            $tokens = json_decode((string) $row->theme_tokens, true);
            $tokens = is_array($tokens) ? $tokens : [];
            $tokens = array_merge($tokens, [
                'primaryColor' => '#FF581F', 'secondaryColor' => '#FF824D',
                'presetName' => 'GYM Performance Orange', 'logoUrl' => '/assets/gym-logo.svg',
                'faviconUrl' => '/assets/gym-favicon.png', 'ogImageUrl' => 'https://gym.shayran.ir/assets/gym-share.png',
                'ogTitle' => 'GYM | برنامه تمرینی، مربیگری و تناسب اندام', 'ogDescription' => 'GYM؛ پلتفرم مدیریت تمرین، ارتباط با مربی و فروشگاه برنامه‌ها و تجهیزات ورزشی.', 'ogSiteName' => 'GYM',
            ]);
            DB::table('brand_settings')->where('id', $row->id)->update([
                'brand_name' => 'GYM', 'seo_title' => 'GYM | برنامه تمرینی، مربیگری و تناسب اندام', 'seo_description' => 'GYM؛ پلتفرم مدیریت تمرین، ارتباط با مربی و فروشگاه برنامه‌ها و تجهیزات ورزشی.',
                'logo_url' => '/assets/gym-logo.svg', 'favicon_url' => '/assets/gym-favicon.png',
                'share_image_url' => 'https://gym.shayran.ir/assets/gym-share.png', 'footer_copyright' => 'تمامی حقوق برای GYM محفوظ است.',
                'theme_tokens' => json_encode($tokens, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        }
    }
    public function down(): void {
        // Branding values are user data. Restore a pre-release database backup
        // for exact rollback; do not overwrite with guessed historical values.
    }
};
