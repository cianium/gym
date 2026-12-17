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
<p>جست‌وجو بر اساس نام انگلیسی، عضله هدف، سطح و تجهیزات. اطلاعات پایه؛ تصاویر و راهنمای تمرین هنوز اضافه نشده‌اند.</p>
<section aria-label="جست‌وجو و فیلتر">
@if ($errors->any())
<p role="alert">فیلتر نامعتبر است. دوباره انتخاب کنید.</p>
@endif
<form method="get" action="{{ route('coach.exercises') }}">
<div class="grid">
<label>نام حرکت<input name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" dir="auto" placeholder="Squat"></label>
@foreach (['category' => 'دسته', 'equipment' => 'تجهیزات', 'level' => 'سطح', 'muscle' => 'عضله'] as $key => $label)
<label>{{ $label }}<select name="{{ $key }}"><option value="">همه</option>
@foreach ($catalog['facets'][$key] as $value)
<option value="{{ $value }}" @selected(($filters[$key] ?? '') === $value)>{{ $value }}</option>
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
<h3 dir="ltr">{{ $exercise['name'] }}</h3>
<dl><dt>دسته</dt><dd dir="ltr">{{ $exercise['category'] }}</dd><dt>سطح</dt><dd dir="ltr">{{ $exercise['level'] }}</dd><dt>تجهیزات</dt><dd dir="auto">{{ $exercise['equipment'] ?? 'نامشخص' }}</dd><dt>عضلات اصلی</dt><dd dir="ltr">{{ implode(', ', $exercise['primaryMuscles']) }}</dd><dt>عضلات کمکی</dt><dd dir="ltr">{{ implode(', ', $exercise['secondaryMuscles']) ?: '—' }}</dd></dl>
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
