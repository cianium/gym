<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>بانک حرکات ورزشی | GYM</title>
<meta name="robots" content="noindex,nofollow">
<link rel="stylesheet" href="/assets/fitness-portals.css?v=20261203-coach">
<link rel="stylesheet" href="/assets/gym-brand.css?v=2">
<link rel="icon" href="/assets/gym-favicon.png">
<link rel="stylesheet" href="/assets/gym-exercises.css?v=1">
</head>
<body class="coach-portal"><main>
<a class="gym-portal-brand" href="/"><img src="/assets/gym-logo-dark.svg" alt="GYM"></a>
<nav aria-label="ابزارهای مربی"><a href="/admin">پنل مدیریت</a><a href="/coach/athletes">ورزشکاران و برنامه‌ها</a><a href="/coach/schedule">مشاوره و پیام‌ها</a></nav>
<h1>بانک حرکات ورزشی</h1>
<p>نام انگلیسی یا نام فارسی حرکات پرکاربرد را جست‌وجو کنید. برای محدود کردن نتایج، عضله، سطح یا تجهیزات را انتخاب کنید.</p>
<section aria-label="جست‌وجو و فیلتر">
@if ($errors->any())
<p role="alert">فیلتر نامعتبر است. دوباره انتخاب کنید.</p>
@endif
@php
    $labelFor = static fn ($value) => \App\Services\Training\PersianExerciseLabels::FACETS[$value] ?? $value ?? 'نامشخص';
@endphp
<form method="get" action="{{ route('coach.exercises') }}">
<div class="grid">
<label>نام حرکت<input name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" dir="auto" placeholder="اسکوات یا Squat"></label>
@foreach (['category' => 'دسته', 'equipment' => 'تجهیزات', 'level' => 'سطح', 'muscle' => 'عضله'] as $key => $label)
<label>{{ $label }}<select name="{{ $key }}"><option value="">همه</option>
@foreach ($catalog['facets'][$key] as $value)
<option value="{{ $value }}" @selected(($filters[$key] ?? '') === $value)>{{ $labelFor($value) }}</option>
@endforeach
</select></label>
@endforeach
</div>
<button type="submit">جست‌وجو</button>
<a href="{{ route('coach.exercises') }}">پاک کردن فیلترها</a>
</form>
</section>
<section aria-label="نتایج حرکات">
<h2>{{ number_format($catalog['total']) }} حرکت</h2>
@if (!$catalog['data'])
<p>حرکتی با این فیلترها پیدا نشد.</p>
@endif
<div class="exercise-catalog-grid">
@foreach ($catalog['data'] as $exercise)
<article class="exercise-catalog-card">
<h3 dir="auto">{{ $exercise['name_fa'] ?? $exercise['name'] }}</h3>
@if ($exercise['name_fa'])
<p dir="ltr">{{ $exercise['name'] }}</p>
@endif
<dl>
<dt>دسته</dt><dd>{{ $labelFor($exercise['category']) }}</dd>
<dt>سطح</dt><dd>{{ $labelFor($exercise['level']) }}</dd>
<dt>تجهیزات</dt><dd>{{ $labelFor($exercise['equipment']) }}</dd>
<dt>عضلات اصلی</dt><dd>{{ implode('، ', array_map($labelFor, $exercise['primaryMuscles'])) }}</dd>
<dt>عضلات کمکی</dt><dd>{{ implode('، ', array_map($labelFor, $exercise['secondaryMuscles'])) ?: '—' }}</dd>
</dl>
</article>
@endforeach
</div>
<nav aria-label="صفحه‌های حرکات" class="exercise-catalog-pages">
@if ($catalog['page'] > 1)
<a href="{{ route('coach.exercises', array_merge($filters, ['page' => $catalog['page'] - 1])) }}">قبلی</a>
@endif
<span>صفحه {{ $catalog['page'] }} از {{ $catalog['last_page'] }}</span>
@if ($catalog['page'] < $catalog['last_page'])
<a href="{{ route('coach.exercises', array_merge($filters, ['page' => $catalog['page'] + 1])) }}">بعدی</a>
@endif
</nav>
</section>
<footer class="gym-portal-footer">منبع اطلاعات پایه: Free Exercise DB</footer>
</main></body></html>
