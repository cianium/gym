<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Training\CoachPerformance;
use App\Services\Payments\ClubLedger;
use Illuminate\Http\Request;
use App\Services\ClubPlatform;
use App\Services\Notifications\ClubNotices;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ClubStudioController
{
    private const ACCOUNTS = [
        'issue' => ['receivable','membership_billed'],
        'cancel' => ['membership_billed','receivable'],
        'payment' => ['cash','receivable'],
        'refund' => ['receivable','cash'],
        'expense' => ['expense','cash'],
        'reverse' => ['cash','expense'],
    ];

    private function terms(?int $club, ?int $athlete = null)
    {
        $paid = ClubLedger::paid();
        return DB::table('gym_terms as t')->join('users as u','u.id','=','t.athlete_id')
            ->join('gym_clubs as c','c.id','=','t.club_id')
            ->when($club, fn ($q) => $q->where('t.club_id',$club))
            ->when($athlete, fn ($q) => $q->where('t.athlete_id',$athlete))
            ->select('t.*','u.name as member','c.name as club_name','c.address','c.logo_key','c.brand_name','c.accent','c.license_state','c.license_until')
            ->selectSub($paid,'paid')->orderByDesc('t.starts_on')->orderByDesc('t.id');
    }

    public function mine(Request $request)
    {
        $id = $request->user()->id;
        $terms = $this->terms(null,$id)->paginate(20)->withQueryString();
        $plans = DB::table('gym_meals')->whereIn('term_id',$terms->pluck('id'))->where('published',1)
            ->orderByDesc('day')->get()->groupBy('term_id');
        $visits = DB::table('gym_visits')->whereIn('term_id',$terms->pluck('id'))->orderByDesc('id')
            ->get()->groupBy('term_id');
        $history = ClubLedger::history($id)->join('gym_clubs as c','c.id','=','j.club_id')
            ->select('j.kind','j.amount_irr','j.created_at','j.memo','c.name')->orderByDesc('j.id')
            ->paginate(15,['*'],'ledger')->withQueryString();
        $wallets = $terms->getCollection()->pluck('club_id')->unique()->mapWithKeys(fn($club)=>[$club=>ClubLedger::balance($club,$id)]);
        $payments = DB::table('gym_payments as p')->join('gym_terms as t','t.id','=','p.term_id')
            ->where('t.athlete_id',$id)->whereIn('p.status',['initiated','pending'])
            ->select('p.id','p.amount_irr','p.created_at','t.title')->orderByDesc('p.created_at')->get();
        $isCoach = $request->user()->phone_verified_at && DB::table('gym_team')->where('user_id',$id)
            ->where(fn($q)=>$q->where('attendance',1)->orWhere('nutrition',1))->exists();
        return view('club-memberships',compact('isCoach','terms','plans','visits','history','wallets','payments'));
    }

    public function index(Request $request, CoachPerformance $performance)
    {
        $v = $request->validate([
            'club'=>['nullable','integer','min:1'], 'athlete'=>['nullable','integer','min:1'],
            'days'=>['sometimes','integer','in:7,28,90'], 'q'=>['nullable','string','max:80'],
            'from'=>['nullable','date_format:Y-m-d','after_or_equal:2000-01-01','before:2100-01-01'],
            'until'=>['nullable','date_format:Y-m-d','after_or_equal:2000-01-01','before:2100-01-01'],
            'export'=>['sometimes','in:csv'],
            'filter'=>['nullable','in:active,due,ending,expired,future,cancelled'],
        ]);
        $owner = $request->user()->id;
        $report = $performance->report($owner, isset($v['athlete']) ? (int)$v['athlete'] : null, (int)($v['days'] ?? 28));
        $clubs = DB::table('gym_clubs')->where('owner_id',$owner)->orderBy('name')->get();
        $club = isset($v['club']) ? $clubs->firstWhere('id',(int)$v['club']) : $clubs->first();
        abort_if(isset($v['club']) && !$club,404);
        $data = compact('clubs','club','report');
        if (!$club) return view('club-studio',$data);
        $today = today()->toDateString();
        $week = today()->addDays(7)->toDateString();
        $terms = $this->terms($club->id);
        $active = (clone $terms)->whereNull('t.cancelled_at')->where('t.starts_on','<=',$today)->where('t.ends_on','>=',$today);
        $counts = ['active'=>(clone $active)->count(), 'ending'=>(clone $active)->where('t.ends_on','<=',$week)->count()];
        $filter = $v['filter'] ?? '';
        if ($filter === 'cancelled') $terms->whereNotNull('t.cancelled_at');
        elseif ($filter) $terms->whereNull('t.cancelled_at');
        if ($filter === 'due') $terms->havingRaw('paid < fee_irr');
        if ($filter === 'expired') $terms->where('t.ends_on','<',$today);
        if ($filter === 'future') $terms->where('t.starts_on','>',$today);
        if (in_array($filter,['active','ending'],true)) $terms = $active;
        if ($filter === 'ending') $terms->where('t.ends_on','<=',$week);
        if (!empty($v['q'])) $terms->where('u.name','like','%'.$v['q'].'%');
        $terms = $terms->paginate(15,['*'],'members')->withQueryString();
        $journal = DB::table('gym_journal')->where('club_id',$club->id);
        $totals = (clone $journal)->selectRaw('kind, SUM(amount_irr) as total')->groupBy('kind')->pluck('total','kind');
        $billed = (int)($totals['issue'] ?? 0) - (int)($totals['cancel'] ?? 0);
        $wallets = (int)($totals['deposit'] ?? 0) - (int)($totals['wallet'] ?? 0);
        $received = (int)($totals['wallet'] ?? 0) + (int)($totals['payment'] ?? 0) - (int)($totals['refund'] ?? 0);
        $expenses = (int)($totals['expense'] ?? 0) - (int)($totals['reverse'] ?? 0);
        $from = $v['from'] ?? null;
        $until = $v['until'] ?? null;
        $this->reject($from && $until && $until < $from,'پایان بازه باید پس از شروع باشد.');
        if ($from) $journal->where('created_at','>=',$from.' 00:00:00');
        if ($until) $journal->where('created_at','<',\Illuminate\Support\Carbon::parse($until)->addDay()->toDateString());
        if (isset($v['export'])) {
            return response()->streamDownload(static function () use ($journal) {
                $out = fopen('php://output','wb');
                fputcsv($out,['entry','club','term','date','kind','debit','credit','IRR','reversal_of','actor'],',','"','');
                foreach ($journal->orderBy('id')->cursor() as $row) {
                    fputcsv($out,[$row->id,$row->club_id,$row->term_id,$row->created_at,$row->kind,
                        $row->debit,$row->credit,$row->amount_irr,$row->reversal_of,$row->actor_id],',','"','');
                }
                fclose($out);
            },'gym-journal-'.$club->id.'.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
        }
        $flow = (clone $journal)->selectRaw('kind, SUM(amount_irr) as total')->groupBy('kind')->pluck('total','kind');
        $journal = $journal->orderByDesc('id')->paginate(20,['*'],'events')->withQueryString();
        $reversed = DB::table('gym_journal')->where('club_id',$club->id)->whereIn('reversal_of',$journal->pluck('id'))->pluck('reversal_of');
        $users = DB::table('users')->where('role','athlete')->orderBy('name')->get(['id','name']);
        return view('club-studio',$data + compact('wallets','flow','users','terms','counts','journal','received','expenses','billed','reversed'));
    }

    public function club(Request $request)
    {
        $owner = $request->user()->id;
        $v = $request->validate([
            'id'=>['nullable','integer','min:1'],
            'name'=>['required','string','max:120'],
            'address'=>['nullable','string','max:255'],
            'open'=>['required','boolean'],
        ]);
        $id = $v['id'] ?? null;
        $request->validate(['name'=>Rule::unique('gym_clubs')->where('owner_id',$owner)->ignore((int)$id)]);
        unset($v['id']);
        $v['updated_at'] = now();
        if ($id) {
            $query = DB::table('gym_clubs')->where('owner_id',$owner)->where('id',$id);
            abort_unless($query->exists(),404);
            $query->update($v);
        } else {
            $v['license_state'] = config('services.gym_platform.admins') ? 'pending' : 'legacy';
            $id = DB::table('gym_clubs')->insertGetId($v + ['owner_id'=>$owner,'created_at'=>now()]);
        }
        return redirect()->route('club.studio',['club'=>$id])->with('notice','مشخصات باشگاه ذخیره شد.');
    }

    private function reject(bool $condition, string $reason): void
    {
        if ($condition) throw ValidationException::withMessages(['action'=>$reason]);
    }

    public function post(Request $request, int $club)
    {
        $v = $request->validate([
            'event_key'=>['required','uuid'], 'kind'=>['required',Rule::in(array_keys(self::ACCOUNTS))],
            'memo'=>['required','string','max:200'],
            'amount'=>['required_if:kind,issue,payment,refund,expense','integer','between:1,10000000000'],
            'term'=>['required_if:kind,payment,refund,cancel','integer','min:1'],
            'expense'=>['required_if:kind,reverse','integer','min:1'],
            'athlete_id'=>['required_if:kind,issue','integer','min:1'],
            'starts_on'=>['required_if:kind,issue','date_format:Y-m-d','after_or_equal:2000-01-01','before:2100-01-01'],
            'duration'=>['required_if:kind,issue','integer','between:1,1095'],
            'title'=>['required_if:kind,issue','string','max:120'],
        ]);
        $owner = $request->user()->id;
        DB::transaction(function () use ($owner,$club,$v) {
            $record = DB::table('gym_clubs')->where('owner_id',$owner)->lockForUpdate()->find($club);
            abort_unless($record,404);
            $events = DB::table('gym_journal')->where('club_id',$club);
            if ((clone $events)->where('event_key',$v['event_key'])->exists()) return;
            $kind = $v['kind'];
            if (in_array($kind,['issue','payment','expense'],true)) ClubPlatform::requireActive($club);
            $amount = (int)($v['amount'] ?? 0) * 10;
            $termId = $reversal = null;
            $terms = DB::table('gym_terms')->where('club_id',$club);
            if ($kind === 'issue') {
                $this->reject(!$record->open,'ثبت عضویت جدید در این باشگاه متوقف است.');
                abort_unless(DB::table('users')->where('role','athlete')->where('id',$v['athlete_id'])->exists(),404);
                $end = \Illuminate\Support\Carbon::parse($v['starts_on'])->addDays((int)$v['duration']-1)->toDateString();
                $this->reject($terms->where('athlete_id',$v['athlete_id'])->whereNull('cancelled_at')
                    ->where('starts_on','<=',$end)->where('ends_on','>=',$v['starts_on'])->exists(),'این بازه با عضویت قبلی هم‌پوشانی دارد.');
                $termId = DB::table('gym_terms')->insertGetId([
                    'club_id'=>$club,'athlete_id'=>$v['athlete_id'],'title'=>$v['title'],
                    'starts_on'=>$v['starts_on'],'ends_on'=>$end,'fee_irr'=>$amount,'created_at'=>now(),'updated_at'=>now(),
                ]);
            } elseif ($kind === 'reverse') {
                $expense = (clone $events)->where('kind','expense')->find($v['expense']);
                abort_unless($expense,404);
                $reversal = $expense->id;
                $this->reject((clone $events)->where('reversal_of',$reversal)->exists(),'هزینه قبلاً برگشت خورده است.');
                $amount = $expense->amount_irr;
            } elseif ($kind !== 'expense') {
                $term = $this->terms($club)->where('t.id',$v['term'])->first();
                abort_unless($term,404);
                $termId = $term->id;
                $this->reject((bool)$term->cancelled_at,'عضویت لغو شده است.');
                $paid = (int)$term->paid;
                $this->reject($kind==='payment' && $amount > $term->fee_irr-$paid,'مبلغ بیشتر از مانده شهریه است.');
                $this->reject($kind==='refund' && $amount > $paid,'مبلغ بیشتر از دریافتی است.');
                if ($kind==='cancel') {
                    $this->reject($paid!==0,'پیش از لغو، دریافتی را مسترد و ثبت کنید.');
                    $amount = $term->fee_irr;
                    $terms->where('id',$termId)->update(['cancelled_at'=>now(),'updated_at'=>now()]);
                }
            }
            if ($termId) {
                $recipient = $kind==='issue' ? $v['athlete_id'] : $term->athlete_id;
                $topic = ['issue'=>'ثبت عضویت','payment'=>'ثبت شهریه','refund'=>'استرداد شهریه','cancel'=>'لغو عضویت'][$kind];
                ClubNotices::add($club,(int)$recipient,'journal:'.$club.':'.$v['event_key'],$topic,
                    $topic.' · اشتراک شماره '.$termId.' · '.number_format(intdiv($amount,10)).' تومان');
            }
            [$debit,$credit] = self::ACCOUNTS[$kind];
            DB::table('gym_journal')->insert([
                'club_id'=>$club,'term_id'=>$termId,'actor_id'=>$owner,'event_key'=>$v['event_key'],
                'amount_irr'=>$amount,'kind'=>$kind,'debit'=>$debit,'credit'=>$credit,
                'memo'=>$v['memo'],'reversal_of'=>$reversal,'created_at'=>now(),
            ]);
        },3);
        return redirect()->route('club.studio',['club'=>$club])->with('notice','عملیات ثبت شد.');
    }
}
