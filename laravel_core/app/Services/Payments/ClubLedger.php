<?php

declare(strict_types=1);

namespace App\Services\Payments;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ClubLedger
{
    public static function paid()
    {
        return DB::table('gym_journal as j')->whereColumn('j.term_id','t.id')
            ->selectRaw("COALESCE(SUM(CASE WHEN kind IN ('payment','wallet') THEN amount_irr ELSE 0 END),0) - COALESCE(SUM(CASE WHEN kind='refund' THEN amount_irr ELSE 0 END),0)");
    }

    public static function history(int $athlete)
    {
        return DB::table('gym_journal as j')->join('gym_terms as t','t.id','=','j.term_id')
            ->where('t.athlete_id',$athlete)->whereIn('j.kind',['deposit','wallet']);
    }

    public static function balance(int $club,int $athlete): int
    {
        $totals = self::history($athlete)->where('j.club_id',$club)
            ->selectRaw('kind, SUM(amount_irr) as total')->groupBy('kind')->pluck('total','kind');
        return (int)($totals['deposit'] ?? 0)-(int)($totals['wallet'] ?? 0);
    }

    // Always acquire the club lock before reading any mutable wallet or term state.
    public static function locked(int $club,int $term,int $athlete)
    {
        DB::table('gym_clubs')->lockForUpdate()->find($club);
        $row = DB::table('gym_terms as t')->where('t.club_id',$club)->where('t.athlete_id',$athlete)
            ->where('t.id',$term)->select('t.*')->selectSub(self::paid(),'paid')->first();
        abort_unless($row,404);
        $row->due = $row->cancelled_at ? 0 : $row->fee_irr-(int)$row->paid;
        return $row;
    }

    public static function write(object $term,string $kind,int $amount,string $memo,?string $key=null): void
    {
        if ($kind==='wallet' && ($amount > $term->due || $amount > self::balance($term->club_id,$term->athlete_id))) {
            throw ValidationException::withMessages(['amount'=>'اعتبار یا ماندهٔ شهریه کافی نیست.']);
        }
        abort_unless($amount>0 && $amount%10===0,422);
        DB::table('gym_journal')->insert([
            'club_id'=>$term->club_id,'actor_id'=>$term->athlete_id,'term_id'=>$term->id,
            'event_key'=>$key ?? (string)Str::uuid(),'amount_irr'=>$amount,'kind'=>$kind,
            'debit'=>$kind==='deposit'?'cash':'member_wallet',
            'credit'=>$kind==='deposit'?'member_wallet':'receivable',
            'memo'=>$memo,'created_at'=>now(),
        ]);
    }
}
