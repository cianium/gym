<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\Auth\AdminAccess;

class AdminPolicy
{
    public function managePlatform(User $user): bool
    {
        return AdminAccess::permitted($user, request());
    }
}
