<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\ApplySecurityHeaders;
use App\Http\Middleware\VerifyAdminCsrfToken;
use App\Http\Resources\BootstrapResource;
use App\Models\User;
use App\Models\Order;
use App\Policies\OrderPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class AdminRotationAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_forced_rotation_blocks_admin_operations_and_private_bootstrap_until_rotated(): void
    {
        $this->withoutMiddleware(VerifyAdminCsrfToken::class);
        $admin = User::create([
            'name' => 'QA admin', 'email' => 'qa-admin@example.test', 'phone' => '09120000991',
            'role' => 'admin', 'password' => 'OldTestPassword123!', 'must_change_password' => true,
        ]);
        $this->actingAsAdmin($admin)->getJson('/api/v1/admin/products')
            ->assertForbidden()->assertJsonPath('code', 'PASSWORD_CHANGE_REQUIRED');
        $this->getJson('/api/v1/auth/session')->assertOk()->assertJsonPath('mustChangePassword', true);
        $resource = new BootstrapResource([
            'brandConfig' => [], 'siteModules' => [], 'themeColors' => [], 'orders' => [],
        ]);
        $request = Request::create('/api/v1/bootstrap');
        $request->setUserResolver(fn () => $admin);
        $this->assertArrayNotHasKey('orders', $resource->resolve($request));
        $order = new Order(['access_token' => 'synthetic-qa-token']);
        $this->assertFalse(app(OrderPolicy::class)->view($admin, $order));
        $this->postJson('/api/v1/auth/admin/password', [
            'currentPassword' => 'OldTestPassword123!',
            'newPassword' => 'NewTestPassword123!',
        ])->assertOk();
        $this->assertFalse($admin->fresh()->must_change_password);
        $this->assertTrue(app(OrderPolicy::class)->view($admin->fresh(), $order));
        $this->actingAsAdmin($admin->fresh())->getJson('/api/v1/admin/products')->assertOk();
    }

    public function test_password_rotation_rejects_passwords_over_bcrypt_byte_limit(): void
    {
        $this->withoutMiddleware(VerifyAdminCsrfToken::class);
        $admin = User::create([
            'name' => 'Rotation limit QA', 'email' => 'rotation-limit@example.test',
            'phone' => '09120000992', 'role' => 'admin', 'password' => 'OldTestPassword123!',
        ]);
        $this->actingAsAdmin($admin);
        $original = $admin->fresh()->password;

        foreach ([str_repeat('a', 73), str_repeat('آ', 37)] as $tooLong) {
            $this->postJson('/api/v1/auth/admin/password', [
                'currentPassword' => 'OldTestPassword123!',
                'newPassword' => $tooLong,
            ])->assertUnprocessable()->assertJsonValidationErrors('newPassword');
            $this->assertSame($original, $admin->fresh()->password);
        }

        $this->postJson('/api/v1/auth/admin/password', [
            'currentPassword' => 'OldTestPassword123!',
            'newPassword' => str_repeat('a', 71).'1',
        ])->assertOk();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check(str_repeat('a', 71).'1', $admin->fresh()->password));
    }

    public function test_public_qr_camera_is_same_origin_only_and_protected_surfaces_deny_it(): void
    {
        $middleware = new ApplySecurityHeaders;
        foreach (['/', '/shop', '/profile', '/explore', '/product/example'] as $path) {
            $response = $middleware->handle(Request::create($path), fn () => response('ok'));
            $this->assertSame('camera=(self), microphone=(), geolocation=()', $response->headers->get('Permissions-Policy'));
        }
        foreach (['/api/v1/bootstrap', '/api/v1/admin/products', '/athlete', '/coach/athletes', '/install'] as $path) {
            $response = $middleware->handle(Request::create($path), fn () => response('ok'));
            $this->assertSame('camera=(), microphone=(), geolocation=()', $response->headers->get('Permissions-Policy'));
        }
        $response = $middleware->handle(Request::create('/api/v1/bootstrap'), fn () => response('ok'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $private = $middleware->handle(Request::create('/api/v1/downloads/example'), fn () => response('ok')->header('Referrer-Policy', 'no-referrer'));
        $this->assertSame('no-referrer', $private->headers->get('Referrer-Policy'));
    }
}
