<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class BarberAuthUiTest extends TestCase
{
    public function test_four_access_routes_use_dedicated_barber_visual_shell(): void
    {
        foreach (['/admin/login','/admin/register','/athlete/login','/athlete/register'] as $path) {
            $response = $this->get($path)->assertOk()
                ->assertSee('customer-auth-stage')
                ->assertSee('/assets/barber-auth-ui.css?v=1')
                ->assertSee('/assets/barber-auth-ui.js?v=1')
                ->assertSee('/assets/account-access.js?v=1')
                ->assertSee('noindex,nofollow')
                ->assertDontSee('BarberShop');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            if (str_starts_with($path, '/admin/')) {
                $response->assertSee('data-admin-start')->assertSee('data-admin-code')->assertSee('data-show-password');
            } else {
                $response->assertSee('data-customer-access')->assertDontSee('data-admin-start');
            }
        }
        $this->get('/admin/register')->assertSee('name="license"', false);
        $this->get('/admin/login')->assertDontSee('name="license"', false);
    }
}
