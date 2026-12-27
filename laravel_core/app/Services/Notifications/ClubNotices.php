<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class ClubNotices
{
    public static function ready(): bool
    {
        return config('services.gym_platform.sms_enabled') === true
            && (int)config('services.gym_platform.body_id') > 0 && filled(config('services.gym_platform.token'));
    }

    private static function recipient(int $id): ?string
    {
        $row = DB::table('gym_sms_consent as s')->join('users as u','u.id','=','s.user_id')
            ->where('s.user_id',$id)->where('s.enabled',1)->whereNotNull('u.phone_verified_at')
            ->first(['u.phone','s.phone_digest']);
        if (!$row || $row->phone_digest !== hash('sha256',(string)$row->phone)) return null;
        return BookingSmsOutbox::normalizePhone((string)$row->phone);
    }

    public static function add(int $club,int $user,string $key,string $topic,string $body,bool $sms=true): void
    {
        DB::table('gym_inbox')->upsert([[
            'club_id'=>$club,'user_id'=>$user,'event_key'=>$key,'topic'=>$topic,'body'=>$body,
            'sms'=>$sms && self::ready() && self::recipient($user) ? 'queued':'off','created_at'=>now(),
        ]],['event_key'],['event_key']);
    }

    public static function reminders(): void
    {
        $today = today()->toDateString();
        $week = today()->addDays(7)->toDateString();
        DB::table('gym_clubs')->where('license_state','active')->whereBetween('license_until',[$today,$week])
            ->chunkById(200,function ($clubs) {
                foreach ($clubs as $club) self::add($club->id,$club->owner_id,"license-end:{$club->id}:{$club->license_until}",
                    'یادآوری لایسنس','تاریخ پایان لایسنس باشگاه '.$club->license_until.' است.');
            });
        DB::table('gym_terms')->whereNull('cancelled_at')->whereBetween('ends_on',[$today,$week])
            ->where('starts_on','<=',$today)->chunkById(200,function ($terms) {
                foreach ($terms as $term) self::add($term->club_id,$term->athlete_id,"term-end:{$term->id}",
                    'پایان عضویت','عضویت '.$term->title.' در تاریخ '.$term->ends_on.' به پایان می‌رسد.');
            });
    }

    public static function dispatch(): void
    {
        $table = fn()=>DB::table('gym_inbox');
        $table()->where('sms','sending')->where('claimed_at','<',now()->subMinutes(5))->update(['sms'=>'unknown']);
        if (!self::ready()) return;
        $table()->where('sms','queued')->where('created_at','<',now()->subDay())->update(['sms'=>'cancelled']);
        foreach ($table()->where('sms','queued')->orderBy('id')->limit(20)->get() as $row) {
            $job = fn() => DB::table('gym_inbox')->where('id',$row->id);
            if (!$job()->where('sms','queued')->update(['sms'=>'sending','claimed_at'=>now()])) continue;
            $phone = self::recipient($row->user_id);
            if (!$phone) {
                $job()->update(['sms'=>'cancelled']);
                continue;
            }
            try {
                $response = Http::timeout(8)->withoutRedirecting()->acceptJson()->post(
                    'https://console.melipayamak.com/api/send/shared/'.rawurlencode(config('services.gym_platform.token')),
                    ['bodyId'=>(int)config('services.gym_platform.body_id'),'to'=>$phone,'args'=>['GYM-'.$row->id,$row->topic]]
                );
                $result = MeliPayamakReceipt::classify($response);
            } catch (\Throwable) {
                $result = ['state'=>'unknown','receipt'=>null];
            }
            $job()->where('sms','sending')->update(['sms'=>$result['state'],'receipt'=>$result['receipt']]);
        }
    }
}
