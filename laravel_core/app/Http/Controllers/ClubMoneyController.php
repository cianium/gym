<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Payments\ClubLedger;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use App\Services\ClubPlatform;
use App\Services\Notifications\ClubNotices;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ClubMoneyController
{
    private function result(string $message)
    {
        return redirect('/athlete/memberships')->with('notice',$message);
    }

    public function pay(Request $r,int $term,PaymentService $payments)
    {
        $v = $r->validate(['purpose'=>['required','in:wallet,tuition,deposit'],'key'=>['required','uuid'],
            'amount'=>['required','integer','between:1,10000000000']]);
        $user = $r->user();
        abort_unless($user->phone_verified_at,403);
        $club = DB::table('gym_terms')->where('athlete_id',$user->id)->where('id',$term)->value('club_id');
        abort_unless($club,404);
        $gateway = $payments->driver('zarinpal');
        if ($v['purpose']!=='wallet' && config('services.zarinpal.sandbox')) return $this->result('در حالت آزمایشی پرداخت واقعی غیرفعال است.');
        if ($v['purpose']!=='wallet' && !$gateway->isConfigured()) return $this->result('درگاه زرین‌پال پیکربندی نشده است.');
        $amount = (int)$v['amount']*10;
        $id = $v['key'];
        $start = DB::transaction(function () use ($club,$term,$user,$v,$id,$amount) {
            $row = ClubLedger::locked($club,$term,$user->id);
            ClubPlatform::requireActive($club);
            if (DB::table('gym_payments')->where('id',$id)->exists() ||
                DB::table('gym_journal')->where('club_id',$club)->where('event_key',$id)->exists()) return false;
            if ($row->cancelled_at || ($v['purpose']!=='deposit' && $amount>$row->due)) {
                throw ValidationException::withMessages(['amount'=>'عضویت یا مبلغ با ماندهٔ فعلی سازگار نیست.']);
            }
            if ($v['purpose']==='wallet') {
                ClubLedger::write($row,'wallet',$amount,'پرداخت شهریه از اعتبار باشگاه',$id);
                ClubNotices::add($club,$user->id,'wallet:'.$club.':'.$id,'پرداخت شهریه','از اعتبار باشگاه '.number_format(intdiv($amount,10)).' تومان کسر شد.');
                return true;
            }
            if (DB::table('gym_payments')->where('term_id',$term)->where('purpose',$v['purpose'])
                ->whereIn('status',['starting','initiated','pending'])->where('created_at','>',now()->subMinutes(15))->exists()) {
                throw ValidationException::withMessages(['key'=>'درخواست پرداخت باز است. ابتدا وضعیت درخواست قبلی را بررسی کنید.']);
            }
            DB::table('gym_payments')->insert(['id'=>$id,'term_id'=>$term,'purpose'=>$v['purpose'],
                'amount_irr'=>$amount,'status'=>'starting','created_at'=>now(),'updated_at'=>now()]);
            return true;
        },3);
        if (!$start) return $this->result('این درخواست قبلاً ثبت شده است.');
        if ($v['purpose']==='wallet') return $this->result('پرداخت از کیف پول ثبت شد.');
        $query = DB::table('gym_payments')->where('id',$id);
        try {
            $base = rtrim((string)config('app.url'),'/');
            if (app()->isProduction() && !str_starts_with($base,'https://')) throw new \RuntimeException();
            $reply = $gateway->initiatePayment($id,intdiv($amount,10),$base.'/athlete/membership-payment/'.$id,(string)$user->phone);
            $authority = $reply['authority'] ?? '';
            if (!preg_match('/^[a-zA-Z0-9_-]{8,120}$/D',$authority)) throw new \RuntimeException();
            $query->update(['authority'=>$authority,'status'=>'initiated','updated_at'=>now()]);
            return redirect()->away('https://payment.zarinpal.com/pg/StartPay/'.rawurlencode($authority));
        } catch (\Throwable $e) {
            $query->update(['status'=>'failed','updated_at'=>now()]);
            return $this->result('درخواست بانکی ایجاد نشد. تنظیمات درگاه و اتصال را بررسی کنید.');
        }
    }

    public function callback(Request $r,string $id,PaymentService $payments)
    {
        $payment = DB::table('gym_payments')->find($id);
        abort_unless($payment && $payment->authority && $payment->authority===$r->query('Authority'),404);
        if ($r->query('Status')!=='OK') return $this->result('پرداخت تأیید نشده است. در صورت کسر وجه، استعلام بگیرید.');
        return $this->verify($payment,$payments);
    }

    public function retry(Request $r,string $id,PaymentService $payments)
    {
        $payment = DB::table('gym_payments')->whereIn('term_id',DB::table('gym_terms')
            ->where('athlete_id',$r->user()->id)->select('id'))->find($id);
        abort_unless($payment && $payment->authority,404);
        return $this->verify($payment,$payments);
    }

    private function verify(object $payment, PaymentService $payments)
    {
        if ($payment->status==='paid') return $this->result('پرداخت قبلاً تأیید شده است.');
        if (config('services.zarinpal.sandbox')) return $this->result('استعلام بانکی در حالت آزمایشی غیرفعال است.');
        $term = DB::table('gym_terms')->find($payment->term_id);
        try {
            $result = $payments->driver('zarinpal')->verifyCallback(intdiv($payment->amount_irr,10),
                ['Authority'=>$payment->authority,'Status'=>'OK']);
        } catch (\Throwable $e) {
            $result = ['retryable'=>true];
        }
        $ref = trim((string)($result['refId'] ?? ''));
        if (empty($result['verified']) || !$ref) {
            $pending = !empty($result['retryable']) || !empty($result['verified']);
            DB::table('gym_payments')->where('id',$payment->id)->where('status','<>','paid')
                ->update(['status'=>$pending?'pending':'failed','updated_at'=>now()]);
            return $this->result($pending?'نتیجه نامشخص است. دوباره استعلام بگیرید.':'بانک پرداخت را تأیید نکرد.');
        }
        $applied = DB::transaction(function () use ($term,$payment,$ref) {
            $row = ClubLedger::locked($term->club_id,$term->id,$term->athlete_id);
            $current = DB::table('gym_payments')->lockForUpdate()->find($payment->id);
            if ($current->status==='paid') return null;
            if (DB::table('gym_payments')->where('reference',$ref)->exists()
                || DB::table('payment_transactions')->where('gateway','zarinpal')->where('ref_id',$ref)->exists()) {
                return false;
            }
            DB::table('gym_payments')->where('id',$current->id)->update(['status'=>'paid','reference'=>$ref,'updated_at'=>now()]);
            ClubLedger::write($row,'deposit',$current->amount_irr,'زرین‌پال · '.$ref);
            $allocated = $current->purpose==='tuition' ? min($row->due,$current->amount_irr) : 0;
            if ($allocated>0) ClubLedger::write($row,'wallet',$allocated,'شهریه · '.$ref);
            ClubNotices::add($row->club_id,$row->athlete_id,'bank:'.$current->id,'تأیید پرداخت',
                'پرداخت '.number_format(intdiv($current->amount_irr,10)).' تومان تأیید شد. سهم شهریه '.number_format(intdiv($allocated,10)).' تومان است.');
            return $allocated;
        },3);
        if ($applied===false) return $this->result('شناسهٔ مرجع تکراری است. به بررسی مدیریت نیاز دارد.');
        return $this->result('پرداخت تأیید شد. جزئیات اعتبار و شهریه را بررسی کنید.');
    }
}
