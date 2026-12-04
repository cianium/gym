<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;

final class AdminAccess
{
    public const SESSION_KEY = 'admin.authenticator_proof';

    public static function proof(User $user): string
    {
        return hash('sha256', $user->id.':'.$user->getRawOriginal('totp_secret'));
    }

    public static function verified(?User $user, Request $request): bool
    {
        return $user && $user->role === 'admin' && $user->totp_enabled
            && $user->getRawOriginal('totp_secret') && $request->hasSession()
            && hash_equals(self::proof($user), (string) $request->session()->get(self::SESSION_KEY, ''));
    }

    public static function permitted(?User $user, Request $request): bool
    {
        return self::verified($user, $request) && ! $user->must_change_password;
    }
}
