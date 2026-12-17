<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\AdminStateController;
use App\Http\Middleware\ApplySecurityHeaders;
use App\Http\Middleware\VerifyAdminCsrfToken;
use App\Models\AuditLog;
use App\Models\BrandSetting;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Installer\InstallerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class AdminHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bootstrap_serializes_audit_entries_after_login(): void
    {
        $admin = $this->admin();
        $this->mock(InstallerService::class)->shouldReceive('isInstalled')->andReturn(true);
        $this->postJson('/api/v1/auth/admin/login', [
            'username' => $admin->email,
            'password' => 'SyntheticPassword123!',
        ])->assertOk()->assertJsonPath('stage', 'verify');
        $this->postJson('/api/v1/auth/admin/authenticator', [
            'code' => (new \PragmaRX\Google2FA\Google2FA)->getCurrentOtp($admin->totp_secret),
        ])->assertOk()->assertJsonPath('authenticated', true);

        $this->getJson('/api/v1/bootstrap')->assertOk()
            ->assertJsonPath('auditLogs.0.action', 'ADMIN_LOGIN_SUCCESS')
            ->assertJsonPath('auditLogs.0.createdAt', AuditLog::latest()->firstOrFail()->created_at->toIso8601String());
    }

    private function admin(): User
    {
        $this->withoutMiddleware(VerifyAdminCsrfToken::class);
        $admin = User::create([
            'name' => 'QA Owner', 'username' => 'qa-owner',
            'email' => 'qa-owner@example.test', 'phone' => '09120000432',
            'role' => 'admin', 'password' => 'SyntheticPassword123!',
        ]);
        $this->actingAsAdmin($admin);
        return $admin;
    }

    public function test_invalid_nested_products_do_not_mutate_database(): void
    {
        $this->admin();
        $this->putJson('/api/v1/admin/state-sync', [
            'products' => [['id' => 'invalid-product', 'type' => 'physical', 'title' => 'QA', 'price' => -5]],
        ])->assertUnprocessable();
        $this->assertFalse(Product::whereKey('invalid-product')->exists());
        $this->putJson('/api/v1/admin/state-sync', ['products' => ['invalid']])->assertUnprocessable();
        $this->putJson('/api/v1/admin/state-sync', ['themeColors' => ['primaryColor' => 'red']])->assertUnprocessable();
    }

    public function test_reserved_stock_cannot_be_reduced_by_either_admin_endpoint(): void
    {
        $this->admin();
        $product = Product::create([
            'id' => 'qa-stock', 'type' => 'physical', 'title' => 'QA gear',
            'price_toman' => 100, 'description' => '', 'stock' => 10,
            'reserved_stock' => 4, 'status' => 'published',
        ]);
        $payload = ['id' => $product->id, 'type' => 'physical', 'title' => 'QA gear', 'price' => 100, 'stock' => 3];
        $this->putJson('/api/v1/admin/state-sync', ['products' => [$payload]])->assertUnprocessable();
        $this->putJson('/api/v1/admin/products/' . $product->id, $payload)->assertUnprocessable();
        $this->assertSame(10, (int) $product->fresh()->stock);
        $this->deleteJson('/api/v1/admin/products/' . $product->id)->assertOk()->assertJsonPath('mode', 'archived');
        $this->assertTrue((bool) $product->fresh()->is_archived);
    }

    public function test_fulfillment_never_changes_payment_or_bank_tracking_code(): void
    {
        $this->admin();
        $order = Order::create([
            'id' => 'qa-order', 'order_number' => 'QA-ORDER', 'tracking_code' => 'QA-TRACK',
            'access_token' => str_repeat('q', 96), 'gateway' => 'zarinpal', 'payment_status' => 'pending',
            'fulfillment_status' => 'pending', 'customer_name' => 'QA Customer',
            'customer_phone' => '09120000433', 'subtotal_toman' => 100, 'total_amount_toman' => 100,
        ]);
        $this->putJson('/api/v1/admin/state-sync', [
            'orders' => [['id' => $order->id, 'fulfillmentStatus' => 'packed']],
        ])->assertUnprocessable();
        $order->update(['payment_status' => 'paid']);
        $this->putJson('/api/v1/admin/state-sync', [
            'orders' => [['id' => $order->id, 'fulfillmentStatus' => 'delivered']],
        ])->assertUnprocessable();
        $this->putJson('/api/v1/admin/state-sync', [
            'orders' => [['id' => $order->id, 'fulfillmentStatus' => 'packed', 'trackingCode' => 'FORGED', 'status' => 'failed']],
        ])->assertOk();
        $this->assertSame('packed', $order->fresh()->fulfillment_status);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('QA-TRACK', $order->fresh()->tracking_code);
    }

    public function test_partial_brand_update_preserves_shipping_settings(): void
    {
        $this->admin();
        $brand = BrandSetting::create(['brand_name' => 'QA', 'shipping_flat_rate_toman' => 123456, 'free_shipping_threshold_toman' => 7654321]);
        $this->putJson('/api/v1/admin/state-sync', ['brandConfig' => ['seoTitle' => 'QA SEO']])->assertOk();
        $this->assertSame(123456, (int) $brand->fresh()->shipping_flat_rate_toman);
        $this->assertSame(7654321, (int) $brand->fresh()->free_shipping_threshold_toman);
    }

    public function test_production_reset_is_disabled_and_admin_documents_are_not_cacheable(): void
    {
        $admin = $this->admin();
        $original = app()->environment();
        $previousReset = config('services.fitness.allow_demo_content_reset');
        config()->set('services.fitness.allow_demo_content_reset', true);
        app()->instance('env', 'production');
        try {
            $request = Request::create('/api/v1/admin/reset', 'POST');
            $request->setUserResolver(fn () => $admin);
            $result = app(AdminStateController::class)->reset($request);
            $this->assertSame(403, $result->getStatusCode());
            $this->assertSame('PRODUCTION_RESET_DISABLED', $result->getData(true)['code']);
        } finally {
            app()->instance('env', $original);
            config()->set('services.fitness.allow_demo_content_reset', $previousReset);
        }
        foreach (['/admin', '/coach/athletes', '/coach/schedule'] as $path) {
            $response = (new ApplySecurityHeaders)->handle(Request::create($path), fn () => response('ok'));
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
        }
    }
}
