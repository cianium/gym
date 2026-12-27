@extends('club-layout')
@section('title','تیم باشگاه')
@section('content')
<nav><a href="{{ $owner ? '/coach/studio' : '/athlete' }}">بازگشت به پنل</a>
@foreach($clubs as $choice)<a href="?club={{ $choice->id }}">{{ $choice->name }}</a>@endforeach
</nav>
@include('club-identity',['brand'=>$club])
@if($owner)
<section><h2>مدیریت مربیان همکار</h2>
<p>مربی باید حساب ورزشکار با شمارهٔ تأییدشده داشته باشد. برای قطع دسترسی، هر دو مجوز را بردارید و ذخیره کنید.</p>
@foreach($team->prepend(null) as $person)
<form method="post" class="fields" action="/coach/team/{{ $club->id }}">
@csrf
@if($person)
<input type="hidden" name="user_id" value="{{ $person->user_id }}">
<b>{{ $person->name }} · {{ $person->user_id }}</b>
@else
<label>موبایل مربی جدید<input type="tel" name="phone" required maxlength="20"></label>
@endif
<label><input style="width:auto" type="checkbox" name="attendance" value="1" @checked($person?->attendance)> حضور و غیاب</label>
<label><input style="width:auto" type="checkbox" name="nutrition" value="1" @checked($person?->nutrition)> برنامهٔ تغذیه</label>
<button>ذخیرهٔ مجوزها</button></form>
@endforeach
</section>
@endif
@if($attendance)
<section><h2>ثبت حضور</h2>
<form action="/coach/team/{{ $club->id }}/visit" method="post">
@csrf
<input type="hidden" name="mode" value="in">
<label>کد ۱۲ رقمی کارت<input id="passcode" dir="ltr" name="code" inputmode="numeric" pattern="[0-9]{12}" required autocomplete="off"></label>
<button type="button" class="secondary" id="scan">اسکن QR</button>
<button>ثبت ورود</button>
<p id="scan-info" role="status"></p><video hidden id="preview" playsinline muted style="width:100%;max-width:380px"></video>
</form>
@forelse($visits as $visit)
<div class="entry"><b>{{ $visit->name }}</b> · ورود <bdi>{{ $visit->entered_at }}</bdi>
@if($visit->left_at)
· خروج <bdi>{{ $visit->left_at }}</bdi>
@else
<form method="post" action="/coach/team/{{ $club->id }}/visit">
@csrf
<input type="hidden" name="mode" value="out"><input type="hidden" name="visit" value="{{ $visit->id }}">
<button>ثبت خروج</button></form>
@endif
</div>
@empty
<p>ورودی ثبت نشده است.</p>
@endforelse
@include('club-pages',['pages'=>$visits])
</section>
<script src="/assets/club-scan.js" defer></script>
@endif
@if($nutrition)
<section><h2>برنامه‌ساز تغذیه</h2>
<p>برای هر عضویت در هر روز یک برنامه نمایش داده می‌شود. انتشار برنامهٔ جدید همان روز، قبلی را به پیش‌نویس تبدیل می‌کند.</p>
@php
$slots=['breakfast'=>'صبحانه','lunch'=>'ناهار','dinner'=>'شام','snack'=>'میان‌وعده'];
@endphp
@if(count($members))
<details><summary>برنامهٔ روزانهٔ جدید</summary>
@include('club-meal-form',['plan'=>null])
</details>
@endif
@foreach($plans as $plan)
<details class="entry"><summary>{{ $plan->name }} · {{ $plan->title }} · {{ $plan->day }} · {{ $plan->published?'منتشرشده':'پیش‌نویس' }}</summary>
@include('club-meal-form')
</details>
@endforeach
@include('club-pages',['pages'=>$plans])
</section>
@endif
@endsection