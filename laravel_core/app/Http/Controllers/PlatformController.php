<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ClubPlatform;
use App\Services\Auth\AdminAccess;
use App\Services\Notifications\ClubNotices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PlatformController
{
    public function index(Request $r)
    {
        abort_unless(ClubPlatform::permitted($r),403);
        $r->validate(['q'=>['nullable','string','max:100'],'state'=>['nullable','in:legacy,pending,active,expired,suspended,revoked']]);
        $today = today()->toDateString();
        $week = today()->addDays(7)->toDateString();
        $clubs = DB::table('gym_clubs as c')->join('users as u','u.id','=','c.owner_id')->select('c.*','u.name as owner')
            ->selectSub(DB::table('gym_terms')->whereColumn('club_id','c.id')->whereNull('cancelled_at')
                ->where('starts_on','<=',$today)->where('ends_on','>=',$today)->selectRaw('count(*)'),'members')
            ->selectSub(DB::table('gym_team')->whereColumn('club_id','c.id')
                ->where(fn($q)=>$q->where('attendance',1)->orWhere('nutrition',1))->selectRaw('count(*)'),'coaches');
        if ($r->filled('q')) $clubs->where(fn($q)=>$q->where('c.name','like','%'.$r->q.'%')->orWhere('u.name','like','%'.$r->q.'%'));
        if ($r->filled('state')) {
            if (in_array($r->state,['expired','active'],true)) {
                $clubs->where('license_state','active')->where('license_until',$r->state==='active'?'>=':'<',$today);
            } else $clubs->where('license_state',$r->state);
        }
        $clubs = $clubs->orderByDesc('c.id')->paginate(10)->withQueryString();
        $states = DB::table('gym_clubs')->selectRaw("CASE WHEN license_state='active' AND license_until < ? THEN 'expired' ELSE license_state END AS stage, COUNT(*) AS total",[$today])
            ->groupBy('stage')->pluck('total','stage');
        $ledger = DB::table('gym_journal')->selectRaw('kind, SUM(amount_irr) AS total')->groupBy('kind')->pluck('total','kind');
        $cash = (int)($ledger['payment']??0)+(int)($ledger['deposit']??0)-(int)($ledger['refund']??0);
        $wallet = (int)($ledger['deposit']??0)-(int)($ledger['wallet']??0);
        $due = (int)($ledger['issue']??0)-(int)($ledger['cancel']??0)-$cash+$wallet;
        $cost = (int)($ledger['expense']??0)-(int)($ledger['reverse']??0);
        $terms = DB::table('gym_terms')->whereNull('cancelled_at')->where('starts_on','<=',$today)->where('ends_on','>=',$today);
        $stats = [
            'کل باشگاه‌ها'=>$states->sum(),
            'لایسنس رو به پایان (۷ روز)'=>DB::table('gym_clubs')->where('license_state','active')->whereBetween('license_until',[$today,$week])->count(),
            'عضویت فعال'=>$terms->count(),
            'عضویت رو به پایان (۷ روز)'=>$terms->where('ends_on','<=',$week)->count(),
            'ورزشکاران'=>DB::table('users')->where('role','athlete')->count(),
            'مربی همکار فعال'=>DB::table('gym_team')->where('attendance',1)->orWhere('nutrition',1)->distinct()->count('user_id'),
            'ورود امروز'=>DB::table('gym_visits')->where('entered_at','>=',$today)->count(),
            'حاضر در باشگاه'=>DB::table('gym_visits')->whereNull('left_at')->count(),
            'پرداخت باز'=>DB::table('gym_payments')->whereIn('status',['initiated','pending','starting'])->count(),
        ];
        $money = ['دریافت خالص'=>$cash,'هزینه'=>$cost,'ماندهٔ کیف پول‌ها'=>$wallet,'مطالبات'=>$due,'جریان نقدی'=>$cash-$cost];
        $sms = DB::table('gym_inbox')->selectRaw('sms,COUNT(*) AS total')->groupBy('sms')->pluck('total','sms');
        $issues = DB::table('gym_inbox')->whereIn('sms',['rejected','unknown','queued'])->orderByDesc('id')->limit(30)->get(['id','club_id','topic','sms']);
        $audit = DB::table('gym_audit')->orderByDesc('id')->paginate(15,['*'],'logs')->withQueryString();
        return view('club-platform',compact('clubs','states','stats','money','sms','issues','audit'));
    }

    public function update(Request $r,int $club)
    {
        abort_unless(ClubPlatform::permitted($r),403);
        $v = $r->validate(['action'=>['required','in:activate,extend,suspend,revoke,notify'],
            'until'=>['required_if:action,activate','nullable','date_format:Y-m-d','after_or_equal:today','before:2100-01-01'],
            'days'=>['required_if:action,extend','nullable','integer','between:1,1095'],
            'revision'=>['required','integer','min:0'],'reason'=>['required','string','max:200'],
            'key'=>['required','uuid'],'sms'=>['sometimes','boolean']]);
        DB::transaction(function () use ($r,$club,$v) {
            $row = DB::table('gym_clubs')->lockForUpdate()->find($club);
            abort_unless($row,404);
            $key = 'platform:'.$club.':'.$v['key'];
            if (DB::table('gym_inbox')->where('event_key',$key)->exists()) return;
            $action = $v['action'];
            $changes = [];
            $message = $v['reason'];
            $topic = 'پیام مدیریت';
            if ($action!=='notify') {
                if ((int)$v['revision'] !== (int)$row->license_revision) throw ValidationException::withMessages(['revision'=>'لایسنس تغییر کرده است. صفحه را تازه کنید.']);
                $until = $row->license_until;
                if ($action==='activate') $until = $v['until'];
                if ($action==='extend') {
                    if ($row->license_state!=='active') throw ValidationException::withMessages(['days'=>'برای این باشگاه ابتدا فعال‌سازی را انتخاب کنید.']);
                    $until = \Illuminate\Support\Carbon::parse(max($until,today()->subDay()->toDateString()))->addDays((int)$v['days'])->toDateString();
                }
                $state = match($action) { 'suspend'=>'suspended','revoke'=>'revoked',default=>'active' };
                $changes = ['license_state'=>$state,'license_until'=>$until,'license_revision'=>$row->license_revision+1];
                DB::table('gym_clubs')->where('id',$club)->update($changes+['updated_at'=>now()]);
                $topic = 'تغییر لایسنس';
                $message = 'وضعیت لایسنس باشگاه '.ClubPlatform::LABELS[$state].($state==='active'?' تا '.$until:'').' است.';
            }
            ClubPlatform::audit($row,$r->user()->id,$action,$changes,$v['reason']);
            ClubNotices::add($club,$row->owner_id,$key,$topic,$message,$r->boolean('sms'));
        },3);
        return back()->with('notice','تغییرات ثبت و اعلان درون‌برنامه‌ای ایجاد شد.');
    }

    public function brand(Request $r,int $club)
    {
        $v = $r->validate(['brand_name'=>['nullable','string','max:100'],'accent'=>['required','regex:/^#[0-9a-fA-F]{6}$/D'],
            'logo'=>['nullable','file','image','mimes:jpeg,png,webp','max:512','dimensions:max_width=1600,max_height=1600'],
            'remove'=>['sometimes','boolean']]);
        DB::transaction(function () use ($r,$club,$v) {
            $row = DB::table('gym_clubs')->where('owner_id',$r->user()->id)->lockForUpdate()->find($club);
            abort_unless($row,404);
            ClubPlatform::requireActive($club);
            $new = ['brand_name'=>$v['brand_name']??null,'accent'=>$v['accent']];
            if ($r->hasFile('logo')) {
                $file = $r->file('logo');
                abort_unless(in_array($file->getMimeType(),['image/jpeg','image/webp','image/png'],true),422);
                DB::table('gym_logos')->updateOrInsert(['club_id'=>$club],['mime'=>$file->getMimeType(),'image'=>base64_encode($file->get())]);
                $new['logo_key'] = (string)Str::uuid();
            } elseif ($r->boolean('remove')) {
                $new['logo_key'] = null;
                DB::table('gym_logos')->where('club_id',$club)->delete();
            }
            ClubPlatform::audit($row,$r->user()->id,'brand',$new,'ویرایش برند باشگاه');
            DB::table('gym_clubs')->where('id',$club)->update($new+['updated_at'=>now()]);
        });
        return back()->with('notice','برند باشگاه ذخیره شد.');
    }

    public function logo(string $key)
    {
        $row = DB::table('gym_logos as l')->join('gym_clubs as c','c.id','=','l.club_id')->where('logo_key',$key)->first(['l.image','l.mime']);
        abort_unless($row,404);
        return response(base64_decode($row->image),200,['Content-Type'=>$row->mime,'Content-Security-Policy'=>"default-src 'none'; sandbox"]);
    }

    private function user(Request $r): int
    {
        abort_unless($r->user()?->role==='athlete' || AdminAccess::permitted($r->user(),$r),403);
        return $r->user()->id;
    }

    public function inbox(Request $r)
    {
        $id = $this->user($r);
        $messages = DB::table('gym_inbox as i')->join('gym_clubs as c','c.id','=','i.club_id')
            ->where('i.user_id',$id)->select('i.*','c.name','c.brand_name')
            ->orderByDesc('i.id')->paginate(20);
        $enabled = DB::table('gym_sms_consent')->where('user_id',$id)->where('phone_digest',hash('sha256',(string)$r->user()->phone))->value('enabled');
        return view('club-inbox',compact('messages','enabled'));
    }

    public function preferences(Request $r)
    {
        $id = $this->user($r);
        $v = $r->validate(['action'=>['required','in:read,all,enable,disable'],'message'=>['required_if:action,read','integer']]);
        if (in_array($v['action'],['read','all'],true)) {
            DB::table('gym_inbox')->where('user_id',$id)->whereNull('read_at')
                ->when($v['action']==='read',fn($q)=>$q->where('id',$v['message']))->update(['read_at'=>now()]);
        } else {
            $enable = $v['action']==='enable';
            if ($enable && !$r->user()->phone_verified_at) throw ValidationException::withMessages(['phone'=>'ابتدا شماره موبایل را تأیید کنید.']);
            DB::table('gym_sms_consent')->updateOrInsert(['user_id'=>$id],[
                'enabled'=>$enable,'phone_digest'=>hash('sha256',(string)$r->user()->phone),'updated_at'=>now(),
            ]);
            if (!$enable) DB::table('gym_inbox')->where('user_id',$id)->where('sms','queued')->update(['sms'=>'cancelled']);
        }
        return back()->with('notice','تنظیمات اعلان به‌روز شد.');
    }

    public function queue(Request $r,int $id)
    {
        abort_unless(ClubPlatform::permitted($r),403);
        $action = $r->validate(['action'=>['required','in:retry,cancel']])['action'];
        DB::transaction(function () use ($r,$id,$action) {
            $job = DB::table('gym_inbox')->lockForUpdate()->find($id);
            abort_unless($job,404);
            abort_unless(($action==='retry' && $job->sms==='rejected') || ($action==='cancel' && $job->sms==='queued'),409);
            if ($action==='retry' && $job->created_at < now()->subDay()->toDateTimeString()) {
                throw ValidationException::withMessages(['sms'=>'مهلت تلاش مجدد این پیام گذشته است.']);
            }
            DB::table('gym_inbox')->where('id',$id)->update(['sms'=>$action==='retry'?'queued':'cancelled']);
            $club = DB::table('gym_clubs')->find($job->club_id);
            ClubPlatform::audit($club,$r->user()->id,'sms-'.$action,[],'GYM-'.$id);
        });
        return back()->with('notice','صف به‌روز شد.');
    }
}
