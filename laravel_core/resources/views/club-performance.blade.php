<section id="performance">
<h2>عملکرد شاگردان</h2>
@if($report['people']->isEmpty())
<p>پس از انتشار اولین برنامه، گزارش ورزشکار در این بخش نمایش داده می‌شود.</p>
@else
<form method="get" class="fields">
@if($club)<input type="hidden" name="club" value="{{ $club->id }}">@endif
<label>شاگرد مربی<select name="athlete">
@foreach($report['people'] as $person)
<option value="{{ $person->id }}" @selected($report['athlete']==$person->id)>{{ $person->name }} · {{ $person->id }}</option>
@endforeach
</select></label>
<label>بازه<select name="days">@foreach([7,28,90] as $days)<option value="{{ $days }}" @selected($report['days']==$days)>{{ $days }} روز اخیر</option>@endforeach</select></label>
<button>مقایسه با دورهٔ قبل</button></form>
<p class="muted">همهٔ برنامه‌های منتشرشده و بایگانی‌شدهٔ شما، مستقل از عضویت باشگاه. فقط ست‌های جلسات پایان‌یافته در محاسبات وارد می‌شوند.</p>
<div class="tiles">
@foreach(['reports'=>'گزارش','sessions'=>'جلسهٔ کامل','sets'=>'ست','reps'=>'تکرار','volume'=>'حجم وزنه (کیلوگرم)'] as $key=>$label)
@php
$factor = $key==='volume' ? 100 : 1;
$current = $report['periods'][1][$key] / $factor;
$before = $report['periods'][0][$key] / $factor;
@endphp
<div>{{ $label }}<strong>{{ number_format($current, $factor===100 ? 2 : 0) }}</strong>دورهٔ قبل {{ number_format($before, $factor===100 ? 2 : 0) }}</div>
@endforeach
<div>میانگین سختی از ۱۰<strong>{{ $report['effort']===null ? '—' : number_format($report['effort'],1) }}</strong>براساس گزارش‌های دارای امتیاز</div>
</div>
<p>آخرین جلسهٔ کامل در دو دوره · <bdi>{{ $report['last'] ?? 'ثبت نشده' }}</bdi></p>
@foreach($report['daily'] as $date=>$sets)
<div class="trend"><bdi>{{ $date }}</bdi><progress aria-label="تعداد ست {{ $date }}" value="{{ $sets }}" max="{{ max($report['daily']) }}"></progress>{{ $sets }} ست</div>
@endforeach
@foreach($report['moves'] as $move)
<div class="entry"><b>{{ $move['name'] }}</b> · {{ $move['sets'] }} ست · {{ $move['reps'] }} تکرار · بیشترین وزنه {{ $move['peak'] }} کیلوگرم · حجم {{ number_format($move['volume']/100,2) }} کیلوگرم</div>
@endforeach
@endif
</section>