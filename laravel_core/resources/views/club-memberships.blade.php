@extends('club-layout')
@section('title','عضویت و شهریهٔ باشگاه')
@section('content')
<nav><a href="/athlete#profile">بازگشت به حساب</a>
@if($isCoach)<a href="/coach/team">پنل مربی همکار</a>@endif
</nav>
@foreach($payments as $payment)
<form method="post" action="/athlete/membership-payment/{{ $payment->id }}/retry">
@csrf
{{ $payment->title }} · {{ number_format(intdiv($payment->amount_irr,10)) }} تومان · <bdi>{{ $payment->created_at }}</bdi>
<button>استعلام مجدد پرداخت</button>
</form>
@endforeach
@forelse($terms as $term)
<section>
@include('club-identity',['brand'=>$term])
<p>{{ $term->address }}</p>
@include('club-term')
@php
$credit = $wallets[$term->club_id];
$due = $term->fee_irr - (int)$term->paid;
@endphp
<strong>اعتبار این باشگاه · {{ number_format(intdiv($credit,10)) }} تومان</strong>
@if(!$term->cancelled_at)
@if(in_array(\App\Services\ClubPlatform::state($term),['legacy','active'],true))
@if($term->starts_on<=today()->toDateString() && $term->ends_on>=today()->toDateString())
<form action="/athlete/memberships/{{ $term->id }}/pass" method="post">
@csrf
<button>کارت QR ورود</button></form>
@endif
@if(auth()->user()->phone_verified_at)
@foreach(['wallet'=>'پرداخت از اعتبار','tuition'=>'پرداخت آنلاین شهریه','deposit'=>'شارژ کیف پول باشگاه'] as $purpose=>$label)
@continue(($purpose!=='deposit' && $due<=0) || ($purpose==='wallet' && $credit<=0))
<details><summary>{{ $label }}</summary>
<form method="post" action="/athlete/memberships/{{ $term->id }}/pay">
@csrf
<input type="hidden" name="key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
<input type="hidden" name="purpose" value="{{ $purpose }}">
<label>مبلغ به تومان<input name="amount" type="number" min="1" max="{{ $purpose==='deposit' ? 10000000000 : intdiv($purpose==='wallet' ? min($credit,$due) : $due,10) }}" required value="{{ $purpose==='deposit' ? '' : intdiv($purpose==='wallet'?min($credit,$due):$due,10) }}"></label>
<p>اعتبار فقط برای شهریهٔ همین باشگاه قابل استفاده است. مبلغ تأییدشدهٔ مازاد در کیف پول می‌ماند.</p>
<button>{{ $label }}</button></form></details>
@endforeach
@else
<p>برای پرداخت ابتدا شمارهٔ موبایل را در حساب تأیید کنید.</p>
@endif
@endif
@foreach($plans->get($term->id,[]) as $plan)
<details class="entry"><summary>{{ $plan->title }} · {{ $plan->day }}</summary>
@foreach(['breakfast'=>'صبحانه','lunch'=>'ناهار','dinner'=>'شام','snack'=>'میان‌وعده'] as $key=>$slot)
@if($text = json_decode($plan->meals,true)[$key] ?? null)
<b>{{ $slot }}</b><p style="white-space:pre-line">{{ $text }}</p>
@endif
@endforeach
</details>
@endforeach
@endif
<details><summary>سوابق حضور</summary>
@forelse($visits->get($term->id,[]) as $visit)
<p>ورود <bdi>{{ $visit->entered_at }}</bdi> · خروج <bdi>{{ $visit->left_at ?? 'ثبت نشده' }}</bdi></p>
@empty
<p>حضوری ثبت نشده است.</p>
@endforelse
</details></section>
@empty
<p>هنوز عضویتی برای حساب شما ثبت نشده است.</p>
@endforelse
@include('club-pages',['pages'=>$terms])
<section><h2>گردش کیف پول</h2>
@forelse($history as $row)
<p>{{ $row->name }} · {{ $row->kind==='deposit'?'واریز':'برداشت' }} · {{ number_format(intdiv($row->amount_irr,10)) }} تومان · {{ $row->memo }} · <bdi>{{ $row->created_at }}</bdi></p>
@empty
<p>گردشی وجود ندارد.</p>
@endforelse
@include('club-pages',['pages'=>$history])
</section>
@endsection