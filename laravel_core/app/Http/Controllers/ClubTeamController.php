<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Auth\AdminAccess;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Http\Request;
use App\Services\ClubPlatform;
use App\Services\Notifications\ClubNotices;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ClubTeamController
{
    private function actor(Request $r): int
    {
        $user = $r->user();
        abort_unless($user && (AdminAccess::permitted($user,$r) ||
            ($user->role === 'athlete' && $user->phone_verified_at)),403);
        return (int)$user->id;
    }

    private function access(Request $r, int $club, string $ability): void
    {
        $id = $this->actor($r);
        $c = DB::table('gym_clubs')->lockForUpdate()->find($club);
        abort_unless($c && ($c->owner_id == $id || DB::table('gym_team')
            ->where('club_id',$club)->where('user_id',$id)->where($ability,true)->exists()),403);
    }

    public function index(Request $r)
    {
        $id = $this->actor($r);
        $r->validate(['club'=>['nullable','integer','min:1']]);
        $clubs = DB::table('gym_clubs')->where('owner_id',$id)->orWhereIn('id',
            DB::table('gym_team')->select('club_id')->where('user_id',$id)->where(fn($q)=>$q->where('attendance',1)->orWhere('nutrition',1)))
            ->orderBy('name')->get();
        $club = $r->filled('club') ? $clubs->firstWhere('id',(int)$r->club) : $clubs->first();
        abort_unless($club,403);
        $owner = $club->owner_id == $id;
        $team = DB::table('gym_team as g')->join('users as u','u.id','=','g.user_id')
            ->where('club_id',$club->id)->select('user_id','u.name','attendance','nutrition')->get();
        $mine = $team->firstWhere('user_id',$id);
        $attendance = $owner || $mine?->attendance;
        $nutrition = $owner || $mine?->nutrition;
        $terms = DB::table('gym_terms as t')->join('users as u','u.id','=','t.athlete_id')->where('t.club_id',$club->id);
        $visits = $attendance ? (clone $terms)->join('gym_visits as v','v.term_id','=','t.id')
            ->select('v.*','u.name')->orderByRaw('v.left_at IS NULL DESC')->orderByDesc('v.id')
            ->paginate(25,['*'],'visits')->withQueryString() : null;
        $plans = $nutrition ? (clone $terms)->join('gym_meals as m','m.term_id','=','t.id')
            ->select('m.*','u.name')->orderByDesc('m.day')->orderByDesc('m.id')
            ->paginate(20,['*'],'plans')->withQueryString() : null;
        $members = $nutrition ? $terms->whereNull('t.cancelled_at')->where('t.ends_on','>=',today()->toDateString())
            ->get(['u.name','t.id','t.starts_on','t.ends_on']) : [];
        return view('club-team',compact('clubs','club','owner','team','attendance','nutrition','visits','plans','members'));
    }

    public function manage(Request $r,int $club)
    {
        $v = $r->validate(['phone'=>['required_without:user_id','string','max:20'],'user_id'=>['required_without:phone','integer'],'attendance'=>['sometimes','boolean'],'nutrition'=>['sometimes','boolean']]);
        DB::transaction(function () use ($r,$club,$v) {
            abort_unless(DB::table('gym_clubs')->where('owner_id',$r->user()->id)->lockForUpdate()->find($club),404);
            if ($r->boolean('attendance') || $r->boolean('nutrition')) ClubPlatform::requireActive($club);
            if (isset($v['user_id'])) {
                $existing = DB::table('gym_team')->where('club_id',$club)->where('user_id',$v['user_id']);
                abort_unless($existing->exists(),404);
                $existing->update(['attendance'=>$r->boolean('attendance'),'nutrition'=>$r->boolean('nutrition'),'updated_at'=>now()]);
                return;
            }
            $user = DB::table('users')->where('role','athlete')->whereNotNull('phone_verified_at')->where('phone',$v['phone'])->first();
            if (!$user) throw ValidationException::withMessages(['phone'=>'حساب ورزشکار با شمارهٔ تأییدشده پیدا نشد.']);
            DB::table('gym_team')->updateOrInsert(['club_id'=>$club,'user_id'=>$user->id],[
                'attendance'=>$r->boolean('attendance'),'nutrition'=>$r->boolean('nutrition'),'updated_at'=>now(),
            ]);
        });
        return back()->with('notice','مجوزهای مربی ذخیره شد.');
    }

    public function pass(Request $r,int $term)
    {
        $member = DB::table('gym_terms')->where('athlete_id',$r->user()->id)->whereNull('cancelled_at')
            ->where('starts_on','<=',today()->toDateString())->where('ends_on','>=',today()->toDateString())->find($term);
        abort_unless($member,404);
        ClubPlatform::requireActive($member->club_id);
        $code = (string)random_int(100000000000,999999999999);
        $expiry = now()->addSeconds(90);
        DB::table('gym_passes')->upsert([['term_id'=>$term,'digest'=>hash('sha256',$code),'expires_at'=>$expiry]],
            ['term_id'],['digest','expires_at']);
        $matrix = Encoder::encode($code, ErrorCorrectionLevel::M())->getMatrix();
        $size = $matrix->getWidth()+8;
        $path = '';
        for ($y=0;$y<$size-8;$y++) {
            for ($x=0;$x<$size-8;$x++) {
                if ($matrix->get($x,$y)===1) $path .= 'M'.($x+4).' '.($y+4).'h1v1h-1z';
            }
        }
        return view('club-pass',compact('size','code','path','term','expiry'));
    }

    public function visit(Request $r,int $club)
    {
        $v = $r->validate(['mode'=>['required','in:in,out'],'code'=>['required_if:mode,in','digits:12'],'visit'=>['required_if:mode,out','integer']]);
        DB::transaction(function () use ($r,$club,$v) {
            $this->access($r,$club,'attendance');
            $terms = DB::table('gym_terms')->where('club_id',$club);
            if ($v['mode']==='out') {
                $count = DB::table('gym_visits')->whereIn('term_id',$terms->select('id'))
                    ->where('id',$v['visit'])->whereNull('left_at')->update(['left_at'=>now(),'released_by'=>$r->user()->id]);
                abort_unless($count,409);
                return;
            }
            ClubPlatform::requireActive($club);
            $pass = DB::table('gym_passes')->where('digest',hash('sha256',$v['code']))->where('expires_at','>',now())->lockForUpdate()->first();
            $term = $pass ? (clone $terms)->whereNull('cancelled_at')->where('starts_on','<=',today()->toDateString())
                ->where('ends_on','>=',today()->toDateString())->find($pass->term_id) : null;
            if (!$term) throw ValidationException::withMessages(['code'=>'کد نامعتبر، مصرف‌شده یا منقضی است.']);
            $same = $terms->where('athlete_id',$term->athlete_id)->select('id');
            if (DB::table('gym_visits')->whereIn('term_id',$same)->whereNull('left_at')->exists()) {
                throw ValidationException::withMessages(['code'=>'ورزشکار هنوز خارج نشده است.']);
            }
            DB::table('gym_passes')->where('term_id',$term->id)->delete();
            DB::table('gym_visits')->insert(['term_id'=>$term->id,'admitted_by'=>$r->user()->id,'entered_at'=>now()]);
        },3);
        return back()->with('notice','حضور به‌روزرسانی شد.');
    }

    public function meal(Request $r,int $club)
    {
        $v = $r->validate([
            'mode'=>['required','in:draft,publish,withdraw'],'term'=>['required','integer'],
            'plan'=>['nullable','integer','min:1','required_if:mode,withdraw'],
            'day'=>['required_unless:mode,withdraw','date_format:Y-m-d'],
            'title'=>['required_unless:mode,withdraw','string','max:100'],
            'meals'=>['required_unless:mode,withdraw','array:breakfast,lunch,dinner,snack'],
            'meals.*'=>['nullable','string','max:800'],
        ]);
        DB::transaction(function () use ($r,$club,$v) {
            $this->access($r,$club,'nutrition');
            $term = DB::table('gym_terms')->where('club_id',$club)->find($v['term']);
            abort_unless($term,404);
            $plans = DB::table('gym_meals')->where('term_id',$term->id);
            if (!empty($v['plan'])) abort_unless((clone $plans)->find($v['plan']),404);
            if ($v['mode']==='withdraw') {
                $plans->where('id',$v['plan'])->update(['published'=>false,'updated_at'=>now()]);
                return;
            }
            ClubPlatform::requireActive($club);
            if ($term->cancelled_at || $v['day']<$term->starts_on || $v['day']>$term->ends_on || !array_filter($v['meals'])) {
                throw ValidationException::withMessages(['day'=>'تاریخ باید در بازهٔ عضویت باشد و دست‌کم یک وعده وارد شود.']);
            }
            $publish = $v['mode']==='publish';
            if ($publish) (clone $plans)->where('day',$v['day'])->update(['published'=>false,'updated_at'=>now()]);
            $values = ['term_id'=>$term->id,'author_id'=>$r->user()->id,'title'=>$v['title'],'day'=>$v['day'],
                'meals'=>json_encode($v['meals'],JSON_THROW_ON_ERROR),'published'=>$publish,'updated_at'=>now()];
            if (!empty($v['plan'])) $plans->where('id',$v['plan'])->update($values);
            else $plans->insert($values+['created_at'=>now()]);
            if ($publish) ClubNotices::add($club,$term->athlete_id,'meal:'.$term->id.':'.$v['day'],'برنامه تغذیه','برنامهٔ روز '.$v['day'].' در پنل عضویت شما منتشر شد.');
        },3);
        return back()->with('notice','برنامهٔ تغذیه ذخیره شد.');
    }
}
