@extends('club-layout')
@section('title','مدیریت کل GYM')
@section('content')
@php
$labels = \App\Services\ClubPlatform::LABELS;
$actions = ['activate'=>'صدور یا فعال‌سازی مجدد','extend'=>'تمدید','suspend'=>'تعلیق','revoke'=>'ابطال','notify'=>'اعلان به مدیر'];
$channels = ['off'=>'بدون پیامک','queued'=>'در صف','sending'=>'در حال ارسال','accepted'=>'پذیرفته‌شده توسط سرویس','unknown'=>'نامشخص','rejected'=>'ردشده','cancelled'=>'لغو شده'];
@endphp
<nav><a href="/coach/studio">پنل مربی</a><a href="#licenses">لایسنس‌ها</a><a href="#sms">پیامک</a><a href="#audit">تاریخچه</a></nav>
<section>
<h2>نمای کلی باشگاه‌ها</h2>
<div class="tiles">
@foreach($stats as $label=>$value)
<div>{{ $label }}<strong>{{ number_format($value) }}</strong></div>
@endforeach
</div>
<h2>مالی باشگاه‌ها · کل دوره به تومان</h2>
<div class="tiles">
@foreach($money as $label=>$value)
<div>{{ $label }}<strong><bdi>{{ number_format(intdiv($value,10)) }}</bdi></strong></div>
@endforeach
</div>
</section>
<section id="licenses">
<h2>لایسنس و ارتباط با مدیران</h2>
<div class="tiles">
@foreach($labels as $key=>$label)
<div><a href="?state={{ $key }}#licenses">{{ $label }}<strong>{{ $states[$key] ?? 0 }}</strong></a></div>
@endforeach
</div>
<form method="get" action="/admin/platform#licenses" class="fields">
<label>نام باشگاه یا مدیر<input name="q" value="{{ request('q') }}" maxlength="100"></label>
<label>وضعیت<select name="state"><option value="">همه</option>
@foreach($labels as $key=>$label)
<option value="{{ $key }}" @selected(request('state')===$key)>{{ $label }}</option>
@endforeach
</select></label>
<button>جست‌وجو</button></form>
@forelse($clubs as $row)
<article class="item">
@include('club-identity',['brand'=>$row])
<p>شناسه {{ $row->id }} · مدیر {{ $row->owner }} · {{ $row->members }} عضویت فعال · {{ $row->coaches }} مربی · {{ $labels[\App\Services\ClubPlatform::state($row)] }} · <bdi>{{ $row->license_until ?? 'بدون تاریخ' }}</bdi></p>
@foreach($actions as $action=>$caption)
@continue($action==='extend' && $row->license_state!=='active')
<details><summary>{{ $caption }}</summary>
<form method="post" action="/admin/platform/clubs/{{ $row->id }}">
@csrf
<input type="hidden" name="action" value="{{ $action }}">
<input type="hidden" name="key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
<input type="hidden" name="revision" value="{{ $row->license_revision }}">
@if($action==='activate')
<label>آخرین روز اعتبار (میلادی)<input type="date" name="until" required min="{{ today()->toDateString() }}"></label>
@elseif($action==='extend')
<label>تعداد روز تمدید<input type="number" name="days" required min="1" max="1095"></label>
@elseif(in_array($action,['revoke','suspend']))
<p>پذیرش، ورود جدید، پرداخت جدید و برنامهٔ تغذیهٔ جدید متوقف می‌شوند. سوابق حفظ می‌شوند.</p>
@endif
<label>{{ $action==='notify'?'متن اعلان':'دلیل تغییر برای تاریخچهٔ داخلی' }}<textarea name="reason" required maxlength="200"></textarea></label>
<label><input name="sms" value="1" type="checkbox"> پیامک اطلاع‌رسانی با رعایت رضایت گیرنده</label>
<button @class(['danger'=>in_array($action,['revoke','suspend'])])>تأیید {{ $caption }}</button>
</form>
</details>
@endforeach
</article>
@empty
<p>باشگاهی با این مشخصات نیست.</p>
@endforelse
@include('club-pages',['pages'=>$clubs])
</section>
<section id="sms">
<h2>پیامک خدماتی باشگاه‌ها</h2>
<p>{{ \App\Services\Notifications\ClubNotices::ready()?'تنظیمات ارسال فعال است':'ارسال خاموش یا تنظیمات سرور ناقص است' }}</p>
<div class="tiles">
@foreach($channels as $key=>$title)
<div>{{ $title }}<strong>{{ $sms[$key] ?? 0 }}</strong></div>
@endforeach
</div>
<p>۳۰ مورد اخیر نیازمند پیگیری. برای نتیجهٔ نامشخص ابتدا گزارش ارائه‌دهنده را بررسی کنید.</p>
@foreach($issues as $job)
<div class="entry">GYM-{{ $job->id }} · باشگاه {{ $job->club_id }} · {{ $job->topic }} · {{ $channels[$job->sms] }}
@if($job->sms!=='unknown')
<form method="post" action="/admin/platform/sms/{{ $job->id }}">@csrf
<button name="action" value="{{ $job->sms==='queued'?'cancel':'retry' }}">{{ $job->sms==='queued'?'لغو ارسال':'تلاش مجدد' }}</button></form>
@endif
</div>
@endforeach
</section>
<section id="audit">
<h2>تاریخچه تغییرات</h2>
@foreach($audit as $log)
<details class="entry"><summary>{{ $actions[$log->action] ?? $log->action }} · باشگاه {{ $log->club_id }} · مدیر {{ $log->actor_id }} · <bdi>{{ $log->created_at }}</bdi></summary>
<p>{{ $log->reason }}</p>
@php
$change = json_decode($log->changes,true);
@endphp
@foreach($change['new'] as $field=>$value)
<p><bdi>{{ $field }}</bdi> · {{ $change['old'][$field] ?? '—' }} ← {{ $value ?? '—' }}</p>
@endforeach
</details>
@endforeach
@include('club-pages',['pages'=>$audit])
</section>
@endsection