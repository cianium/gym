<?php

declare(strict_types=1);

use App\Services\Branding\LegacyDefaultBrand;

require dirname(__DIR__) . '/app/Services/Branding/LegacyDefaultBrand.php';

$seed = (object) [
    'brand_name' => 'پلتفرم White-Label مربی ورزشی',
    'brand_subtitle' => 'سیستم جامع برنامه‌های تمرینی و تجهیزات تخصصی',
    'seo_title' => 'پلتفرم رسمی مربیگری و برنامه‌های تمرینی',
    'seo_description' => 'برنامه‌های تمرینی علمی و تجهیزات ورزشی اورجینال',
    'canonical_domain' => 'https://coach-domain.ir',
    'footer_copyright' => 'تمامی حقوق محفوظ است.',
    'logo_url' => null,
    'favicon_url' => null,
    'share_image_url' => null,
    'theme_tokens' => '{"secondaryColor":"#D6B77D","primaryColor":"#C8A66A"}',
];
$cases = 0;
$check = static function (bool $expected, object $row) use (&$cases): void {
    if (LegacyDefaultBrand::matches($row) !== $expected) {
        throw new RuntimeException('Unexpected legacy brand classification in case ' . ($cases + 1));
    }
    ++$cases;
};
$check(true, $seed);
foreach (array_keys(get_object_vars($seed)) as $field) {
    $custom = clone $seed;
    $custom->{$field} = 'custom';
    $check(false, $custom);
}
foreach (['{}', 'null', '[]', '{"primaryColor":"#C8A66A","secondaryColor":"#D6B77D","logoUrl":"/custom.svg"}'] as $tokens) {
    $custom = clone $seed;
    $custom->theme_tokens = $tokens;
    $check(false, $custom);
}
$missing = clone $seed;
unset($missing->logo_url);
$check(false, $missing);
$gym = clone $seed;
$gym->brand_name = 'GYM';
$check(false, $gym);
echo "PASS: {$cases} legacy brand classification cases\n";
