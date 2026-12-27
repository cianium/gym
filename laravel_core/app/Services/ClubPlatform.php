<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Auth\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ClubPlatform
{
    public static function permitted(Request $request): bool
    {
        return AdminAccess::permitted($request->user(),$request)
            && in_array((string)$request->user()->id, config('services.gym_platform.admins',[]),true);
    }

    public static function state(object $club): string
    {
        if ($club->license_state !== 'active') return $club->license_state;
        return $club->license_until >= today()->toDateString() ? 'active' : 'expired';
    }

    public const LABELS = ['active'=>'فعال','expired'=>'منقضی','pending'=>'در انتظار صدور',
        'suspended'=>'تعلیق','revoked'=>'باطل','legacy'=>'قدیمی، بدون محدودیت'];

    public static function requireActive(int $club): void
    {
        $row = DB::table('gym_clubs')->find($club);
        abort_unless($row,404);
        if (!in_array(self::state($row),['legacy','active'],true)) {
            throw ValidationException::withMessages(['license'=>'لایسنس باشگاه فعال نیست. با مدیریت تماس بگیرید.']);
        }
    }

    public static function audit(object $club, int $actor, string $action, array $new, string $reason): int
    {
        $old = array_intersect_key((array)$club,$new);
        return DB::table('gym_audit')->insertGetId([
            'club_id'=>$club->id,'actor_id'=>$actor,'action'=>$action,
            'changes'=>json_encode(['old'=>$old,'new'=>$new],JSON_THROW_ON_ERROR),
            'reason'=>$reason,'created_at'=>now(),
        ]);
    }
}
