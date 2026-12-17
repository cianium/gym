<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class WhiteLabelMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (getenv('APP_ENV') !== 'testing' || getenv('ARASH_ALLOW_DESTRUCTIVE_TESTS') !== 'YES_DISPOSABLE_DATABASE'
            || ! preg_match('/^test_|_test(?:_|$)/i', (string) getenv('DB_DATABASE'))) {
            $this->markTestSkipped('Explicit disposable testing database required.');
        }
        parent::setUp();
    }

    private function seedBrand(array $overrides = []): int
    {
        return DB::table('brand_settings')->insertGetId(array_replace([
            'brand_name' => 'پلتفرم White-Label مربی ورزشی',
            'brand_subtitle' => 'سیستم جامع برنامه‌های تمرینی و تجهیزات تخصصی',
            'seo_title' => 'پلتفرم رسمی مربیگری و برنامه‌های تمرینی',
            'seo_description' => 'برنامه‌های تمرینی علمی و تجهیزات ورزشی اورجینال',
            'canonical_domain' => 'https://coach-domain.ir',
            'footer_copyright' => 'تمامی حقوق محفوظ است.',
            'theme_tokens' => json_encode(['secondaryColor' => '#D6B77D', 'primaryColor' => '#C8A66A']),
            'shipping_flat_rate_toman' => 12345,
        ], $overrides));
    }

    private function migrateBrand(): void
    {
        $migration = require database_path('migrations/2026_12_10_000001_apply_gym_brand_identity.php');
        $migration->up();
    }

    public function test_custom_brand_and_footer_are_preserved_byte_for_byte(): void
    {
        $id = $this->seedBrand([
            'brand_name' => 'Custom gym',
            'canonical_domain' => 'https://custom.example',
            'logo_url' => '/custom/logo.svg',
            'theme_tokens' => json_encode(['primaryColor' => '#123456']),
        ]);
        DB::table('page_sections')->insert(['id' => 'footer-bg', 'label' => 'Footer', 'kicker' => 'ARASH ATHLETIC LUXURY', 'title' => 'Custom footer']);
        $before = (array) DB::table('brand_settings')->find($id);
        $footer = (array) DB::table('page_sections')->where('id', 'footer-bg')->first();
        $this->migrateBrand();
        $this->assertSame($before, (array) DB::table('brand_settings')->find($id));
        $this->assertSame($footer, (array) DB::table('page_sections')->where('id', 'footer-bg')->first());
    }

    public function test_stock_identity_upgrades_once_without_overwriting_other_settings(): void
    {
        $id = $this->seedBrand();
        DB::table('page_sections')->insert(['id' => 'footer-bg', 'label' => 'Footer', 'kicker' => 'ARASH ATHLETIC LUXURY', 'title' => 'Edited footer']);
        $this->migrateBrand();
        $row = DB::table('brand_settings')->find($id);
        $this->assertSame('GYM', $row->brand_name);
        $this->assertSame('https://gym.shayran.ir', $row->canonical_domain);
        $this->assertSame(12345, (int) $row->shipping_flat_rate_toman);
        $this->assertSame('Edited footer', DB::table('page_sections')->where('id', 'footer-bg')->value('title'));
        $this->assertSame('ARASH ATHLETIC LUXURY', DB::table('page_sections')->where('id', 'footer-bg')->value('kicker'));
        $this->migrateBrand();
        $this->assertSame((array) $row, (array) DB::table('brand_settings')->find($id));
    }

    public function test_ambiguous_multiple_brand_rows_are_untouched(): void
    {
        $id = $this->seedBrand();
        $this->seedBrand(['brand_name' => 'Custom']);
        $before = (array) DB::table('brand_settings')->find($id);
        $this->migrateBrand();
        $this->assertSame($before, (array) DB::table('brand_settings')->find($id));
    }
}
