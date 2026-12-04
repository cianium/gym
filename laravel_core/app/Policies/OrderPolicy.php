<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Services\Auth\AdminAccess;
use App\Services\Auth\IranianMobile;
use Illuminate\Database\Eloquent\Builder;

class OrderPolicy
{
    public function view(?User $user, Order $order, ?string $providedToken = null): bool
    {
        if ($user?->role === 'admin' && AdminAccess::verified($user, request())) {
            return ! $user->must_change_password;
        }

        return $this->owns($user, $order)
            || ($providedToken && $order->access_token && hash_equals((string) $order->access_token, $providedToken));
    }

    public function owns(?User $athlete, Order $order): bool
    {
        if (! $athlete || $athlete->role !== 'athlete' || ! $athlete->phone_verified_at) {
            return false;
        }
        if ($order->athlete_id !== null) {
            return $order->athlete_id === (int) $athlete->id;
        }

        // Compatibility for orders predating the ownership column. A newly
        // created account must not inherit purchases from a recycled number.
        $phone = IranianMobile::normalize((string) $athlete->phone);
        return $phone && $athlete->created_at && $order->created_at
            && $order->created_at->greaterThanOrEqualTo($athlete->created_at)
            && hash_equals($phone, IranianMobile::normalize((string) $order->customer_phone) ?? '');
    }

    public function visibleTo(User $athlete): Builder
    {
        $phone = IranianMobile::normalize((string) $athlete->phone);
        return Order::query()->where(function (Builder $query) use ($athlete, $phone): void {
            $query->where('athlete_id', $athlete->id);
            if ($phone && $athlete->created_at) {
                $query->orWhere(fn (Builder $legacy) => $legacy->whereNull('athlete_id')
                    ->where('created_at', '>=', $athlete->created_at)
                    ->whereIn('customer_phone', IranianMobile::variants($phone)));
            }
        });
    }
}
