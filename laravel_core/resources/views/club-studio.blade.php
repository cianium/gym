@extends('club-layout')
@section('title','مربی و مدیریت باشگاه')
@section('content')
@php
$labels=['deposit'=>'شارژ آنلاین','wallet'=>'پرداخت از کیف پول','issue'=>'ثبت عضویت','payment'=>'ثبت دریافت','refund'=>'ثبت استرداد','cancel'=>'لغو عضویت','expense'=>'ثبت هزینه','reverse'=>'برگشت هزینه'];
$filters=['active'=>'فعال','ending'=>'پایان تا ۷ روز','future'=>'آینده','expired'=>'منقضی','due'=>'بدهکار','cancelled'=>'لغوشده'];
@endphp
<nav><a href="/coach/team">تیم، حضور و تغذیه</a><a href="/coach/athletes">برنامه‌ها و شاگردان</a><a href="/coach/schedule">جلسات و پیام‌ها</a><a href="#performance">تحلیل عملکرد</a><a href="#clubs">باشگاه‌ها</a>@if($club)<a href="#members">اشتراک‌ها</a><a href="#finance">امور مالی</a>@endif</nav>
@include('club-performance')
<section id="clubs">
<h2>باشگاه‌ها و شعب</h2>
<nav>@foreach($clubs as $item)<a href="?club={{ $item->id }}#clubs">{{ $item->name }}</a>@endforeach</nav>
@foreach($club ? [null,$club] : [null] as $edit)
<details @if(!$club) open @endif><summary>{{ $edit ? 'ویرایش مشخصات '.$edit->name : 'ایجاد باشگاه یا شعبه' }}</summary>
<form method="post" action="/coach/studio/clubs" class="fields">
@csrf
@if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
<label>نام<input required maxlength="120" name="name" value="{{ $edit->name ?? '' }}"></label>
<label>نشانی<input maxlength="255" name="address" value="{{ $edit->address ?? '' }}"></label>
<label>پذیرش<select name="open"><option value="1">باز</option><option value="0" @selected($edit && !$edit->open)>بسته</option></select></label>
<button>ذخیرهٔ باشگاه</button></form></details>
@endforeach
</section>
@if($club)
<section>
@include('club-identity',['brand'=>$club])
<p>لایسنس · {{ \App\Services\ClubPlatform::LABELS[\App\Services\ClubPlatform::state($club)] }} · {{ $club->license_until ?? 'بدون تاریخ' }}</p>
<details><summary>هویت بصری این باشگاه</summary>
<form method="post" class="fields" action="/coach/studio/{{ $club->id }}/brand" enctype="multipart/form-data">
@csrf
<label>نام نمایشی<input name="brand_name" maxlength="100" value="{{ $club->brand_name }}"></label>
<label>رنگ شاخص<input type="color" name="accent" value="{{ $club->accent }}"></label>
<label>لوگو تا ۵۱۲ کیلوبایت<input type="file" accept="image/png,image/jpeg,image/webp" name="logo"></label>
@if($club->logo_key)<label><input type="checkbox" name="remove" value="1"> پاک کردن لوگو</label>@endif
<button>ذخیرهٔ هویت بصری</button>
</form>
</details>
</section>
<section id="members">
<h2>{{ $club->name }} · اشتراک‌ها</h2>
<p>{{ $club->address }} · {{ $counts['active'] }} فعال · {{ $counts['ending'] }} در آستانهٔ پایان</p>
<p>فعال بودن براساس تاریخ است. ماندهٔ شهریه جدا محاسبه می‌شود. ثبت دریافت و استرداد فقط برای مبالغی است که قبلاً جابه‌جا شده‌اند.</p>
@if($club->open)
<details><summary>عضویت جدید</summary>@include('club-issue',['renew'=>null])</details>
@else
<p>پذیرش و تمدید بسته است.</p>
@endif
<form method="get" class="fields" action="/coach/studio#members">
<input type="hidden" name="club" value="{{ $club->id }}">
<label>نام ورزشکار<input name="q" maxlength="80" value="{{ request('q') }}"></label>
<label>وضعیت<select name="filter"><option value="">همه</option>@foreach($filters as $key=>$label)<option value="{{ $key }}" @selected(request('filter')===$key)>{{ $label }}</option>@endforeach</select></label>
<button>جست‌وجو</button></form>
@forelse($terms as $term)
<article class="item"><h3>{{ $term->member }} · اشتراک شمارهٔ {{ $term->id }}</h3>
@include('club-term')
@if(!$term->cancelled_at)
@if($club->open)<details><summary>تمدید با دورهٔ جدید</summary>@include('club-issue',['renew'=>$term])</details>@endif
@foreach(['payment','refund','cancel'] as $kind)
@continue(($kind==='payment' && $term->paid >= $term->fee_irr) || ($kind==='refund' && !$term->paid) || ($kind==='cancel' && $term->paid))
<details><summary>{{ $labels[$kind] }}</summary><form method="post" action="/coach/studio/{{ $club->id }}" class="fields">
@include('club-event')
</form></details>
@endforeach
@endif
</article>
@empty
<p>عضویتی با این مشخصات پیدا نشد.</p>
@endforelse
@include('club-pages',['pages'=>$terms])
</section>
<section id="finance">
<h2>امور مالی · {{ $club->name }}</h2>
<p>تمام دوره‌ها · تومان · مستقل از سفارش‌های فروشگاه</p>
<div class="tiles">
@foreach(['شهریهٔ صادرشده'=>$billed,'دریافت خالص'=>$received,'مطالبات'=>$billed-$received,'هزینهٔ خالص'=>$expenses,'اعتبار کیف پول‌ها'=>$wallets,'خالص جریان نقدی'=>$received+$wallets-$expenses] as $label=>$value)
<div>{{ $label }}<strong><bdi>{{ number_format(intdiv($value,10)) }}</bdi></strong></div>
@endforeach
</div>
<details><summary>هزینهٔ جدید</summary><form method="post" action="/coach/studio/{{ $club->id }}" class="fields">
@include('club-event',['kind'=>'expense'])
</form></details>
<h3>گردش حساب</h3>
<form action="/coach/studio#finance" method="get" class="fields">
<input type="hidden" name="club" value="{{ $club->id }}">
<label>از تاریخ ثبت<input type="date" name="from" value="{{ request('from') }}"></label>
<label>تا تاریخ ثبت<input type="date" name="until" value="{{ request('until') }}"></label>
<button>نمایش گردش</button>
<button name="export" value="csv" class="secondary">دریافت CSV به ریال</button>
</form>
<p>مبالغ ثبت‌شده در بازهٔ انتخابی به تومان، قبل از کسر برگشت‌ها</p>
<div class="tiles">
@foreach($labels as $type=>$caption)
<div>{{ $caption }}<strong>{{ number_format(intdiv((int)($flow[$type] ?? 0),10)) }}</strong></div>
@endforeach
</div>
@forelse($journal as $entry)
<div class="entry">
<bdi>#{{ $entry->id }}</bdi> · {{ $labels[$entry->kind] }} · {{ number_format(intdiv($entry->amount_irr,10)) }} تومان
@if($entry->term_id) · اشتراک {{ $entry->term_id }} @endif
@if($entry->reversal_of) · سند اصلی {{ $entry->reversal_of }} @endif
<p>{{ $entry->memo }} · <bdi>{{ $entry->created_at }}</bdi> · کاربر {{ $entry->actor_id }}</p>
@if($entry->kind==='expense' && !$reversed->contains($entry->id))
<details><summary>برگشت این هزینه</summary><form method="post" action="/coach/studio/{{ $club->id }}" class="fields">
<input type="hidden" name="expense" value="{{ $entry->id }}">
@include('club-event',['kind'=>'reverse'])
</form></details>
@endif
</div>
@empty
<p>هنوز سندی ثبت نشده است.</p>
@endforelse
@include('club-pages',['pages'=>$journal])
</section>
@endif
@endsection