<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use App\Services\Auth\AdminAccess;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Keep HTTP test throttles separate from local installations.
        config(['cache.default' => 'array']);
    }

    protected function actingAsAdmin(User $user): static
    {
        if (! $user->totp_enabled) {
            $user->forceFill(['totp_enabled' => true, 'totp_secret' => 'JBSWY3DPEHPK3PXP'])->save();
        }

        return $this->actingAs($user)->withSession([AdminAccess::SESSION_KEY => AdminAccess::proof($user)]);
    }
}
