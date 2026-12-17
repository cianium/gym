<?php

declare(strict_types=1);

namespace App\Services\Branding;

/** Recognizes only the unmodified legacy seed identity; ambiguity means preserve. */
final class LegacyDefaultBrand
{
    public static function matches(object $row): bool
    {
        $expected = [
            'brand_name' => 'پلتفرم White-Label مربی ورزشی',
            'brand_subtitle' => 'سیستم جامع برنامه‌های تمرینی و تجهیزات تخصصی',
            'seo_title' => 'پلتفرم رسمی مربیگری و برنامه‌های تمرینی',
            'seo_description' => 'برنامه‌های تمرینی علمی و تجهیزات ورزشی اورجینال',
            'canonical_domain' => 'https://coach-domain.ir',
            'footer_copyright' => 'تمامی حقوق محفوظ است.',
            'logo_url' => null,
            'favicon_url' => null,
            'share_image_url' => null,
        ];
        foreach ($expected as $field => $value) {
            if (! property_exists($row, $field) || $row->{$field} !== $value) {
                return false;
            }
        }
        $tokens = json_decode((string) ($row->theme_tokens ?? ''), true);
        if (! is_array($tokens)) {
            return false;
        }
        ksort($tokens);
        return $tokens === ['primaryColor' => '#C8A66A', 'secondaryColor' => '#D6B77D'];
    }
}
