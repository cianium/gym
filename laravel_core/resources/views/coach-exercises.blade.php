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
<link rel="stylesheet" href="/assets/gym-exercises.css?v=2">
<script defer src="/assets/gym-muscles.js?v=1"></script>
</head>
<body class="coach-portal"><main>
<a class="gym-portal-brand" href="/"><img src="/assets/gym-logo-dark.svg" alt="GYM"></a>
<nav aria-label="ابزارهای مربی"><a href="/admin">پنل مدیریت</a><a href="/coach/athletes">ورزشکاران و برنامه‌ها</a><a href="/coach/schedule">مشاوره و پیام‌ها</a></nav>
<h1>بانک حرکات ورزشی</h1>
<p>نام فارسی یا انگلیسی حرکت را جست‌وجو کنید. برای محدود کردن نتایج، عضله، سطح یا تجهیزات را انتخاب کنید.</p>
<section aria-label="جست‌وجو و فیلتر">
@if ($errors->any())
<p role="alert">فیلتر نامعتبر است. دوباره انتخاب کنید.</p>
@endif
@php
    $labelFor = static fn ($value) => \App\Services\Training\PersianExerciseLabels::FACETS[$value] ?? $value ?? 'نامشخص';
@endphp
<form method="get" action="{{ route('coach.exercises') }}">
<fieldset class="muscle-picker">
<legend>انتخاب عضله روی بدن</legend>
<p>عضله را روی نقشه یا از فهرست انتخاب کنید و دکمهٔ جست‌وجو را بزنید. انتخاب دوبارهٔ همان عضله فیلتر را پاک می‌کند.</p>
<div class="body-pair">
<figure>
<svg viewBox="0 0 120 300" role="group" aria-label="جلوی بدن">
<g fill="#383f49"><ellipse cx="60" cy="21" rx="13" ry="17"/>
<path  d="M60 33H54L52 41L30 49Q19 54 21 75L18 104Q9 114 5 142L1 159L9 163L16 143L31 104L34 82L42 123Q22 158 35 207L37 217Q28 237 39 277L30 293H49L53 219L60 164Z"/><path transform="translate(120 0) scale(-1 1)" d="M60 33H54L52 41L30 49Q19 54 21 75L18 104Q9 114 5 142L1 159L9 163L16 143L31 104L34 82L42 123Q22 158 35 207L37 217Q28 237 39 277L30 293H49L53 219L60 164Z"/></g>
<g role="button" tabindex="0" data-muscle="neck" aria-label="{{ $labelFor('neck') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'neck' ? 'true' : 'false' }}"><title>{{ $labelFor('neck') }}</title><path d="M55 32 L55 43 48 48 60 54 72 48 65 43 65 32Z"/></g>
<g role="button" tabindex="0" data-muscle="chest" aria-label="{{ $labelFor('chest') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'chest' ? 'true' : 'false' }}"><title>{{ $labelFor('chest') }}</title><path d="M59 55 Q29 39 35 78 Q50 85 59 77Z"/><path transform="translate(120 0) scale(-1 1)" d="M59 55 Q29 39 35 78 Q50 85 59 77Z"/></g>
<g role="button" tabindex="0" data-muscle="shoulders" aria-label="{{ $labelFor('shoulders') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'shoulders' ? 'true' : 'false' }}"><title>{{ $labelFor('shoulders') }}</title><path d="M43 48 Q18 47 23 78 L34 68Z"/><path transform="translate(120 0) scale(-1 1)" d="M43 48 Q18 47 23 78 L34 68Z"/></g>
<g role="button" tabindex="0" data-muscle="biceps" aria-label="{{ $labelFor('biceps') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'biceps' ? 'true' : 'false' }}"><title>{{ $labelFor('biceps') }}</title><path d="M33 73 Q17 82 20 106 Q32 103 33 73Z"/><path transform="translate(120 0) scale(-1 1)" d="M33 73 Q17 82 20 106 Q32 103 33 73Z"/></g>
<g role="button" tabindex="0" data-muscle="forearms" aria-label="{{ $labelFor('forearms') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'forearms' ? 'true' : 'false' }}"><title>{{ $labelFor('forearms') }}</title><path d="M19 106 Q8 113 6 143 L13 144 28 107Z"/><path transform="translate(120 0) scale(-1 1)" d="M19 106 Q8 113 6 143 L13 144 28 107Z"/></g>
<g role="button" tabindex="0" data-muscle="abdominals" aria-label="{{ $labelFor('abdominals') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'abdominals' ? 'true' : 'false' }}"><title>{{ $labelFor('abdominals') }}</title><path d="M40 82 L59 82 V146 L45 134Z"/><path transform="translate(120 0) scale(-1 1)" d="M40 82 L59 82 V146 L45 134Z"/></g>
<g role="button" tabindex="0" data-muscle="adductors" aria-label="{{ $labelFor('adductors') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'adductors' ? 'true' : 'false' }}"><title>{{ $labelFor('adductors') }}</title><path d="M47 147 L59 151 56 196Z"/><path transform="translate(120 0) scale(-1 1)" d="M47 147 L59 151 56 196Z"/></g>
<g role="button" tabindex="0" data-muscle="quadriceps" aria-label="{{ $labelFor('quadriceps') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'quadriceps' ? 'true' : 'false' }}"><title>{{ $labelFor('quadriceps') }}</title><path d="M33 143 Q24 171 38 212 L52 212 46 154Z"/><path transform="translate(120 0) scale(-1 1)" d="M33 143 Q24 171 38 212 L52 212 46 154Z"/></g>
</svg>
<figcaption>جلو</figcaption></figure>
<figure>
<svg viewBox="0 0 120 300" role="group" aria-label="پشت بدن">
<g fill="#383f49"><ellipse cx="60" cy="21" rx="13" ry="17"/>
<path  d="M60 33H54L52 41L30 49Q19 54 21 75L18 104Q9 114 5 142L1 159L9 163L16 143L31 104L34 82L42 123Q22 158 35 207L37 217Q28 237 39 277L30 293H49L53 219L60 164Z"/><path transform="translate(120 0) scale(-1 1)" d="M60 33H54L52 41L30 49Q19 54 21 75L18 104Q9 114 5 142L1 159L9 163L16 143L31 104L34 82L42 123Q22 158 35 207L37 217Q28 237 39 277L30 293H49L53 219L60 164Z"/></g>
<g role="button" tabindex="0" data-muscle="traps" aria-label="{{ $labelFor('traps') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'traps' ? 'true' : 'false' }}"><title>{{ $labelFor('traps') }}</title><path d="M54 38 L39 48 60 76 81 48 66 38Z"/></g>
<g role="button" tabindex="0" data-muscle="middle back" aria-label="{{ $labelFor('middle back') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'middle back' ? 'true' : 'false' }}"><title>{{ $labelFor('middle back') }}</title><path d="M37 53 L59 79 59 97 38 78Z"/><path transform="translate(120 0) scale(-1 1)" d="M37 53 L59 79 59 97 38 78Z"/></g>
<g role="button" tabindex="0" data-muscle="lats" aria-label="{{ $labelFor('lats') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'lats' ? 'true' : 'false' }}"><title>{{ $labelFor('lats') }}</title><path d="M34 79 L58 100 44 117Z"/><path transform="translate(120 0) scale(-1 1)" d="M34 79 L58 100 44 117Z"/></g>
<g role="button" tabindex="0" data-muscle="triceps" aria-label="{{ $labelFor('triceps') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'triceps' ? 'true' : 'false' }}"><title>{{ $labelFor('triceps') }}</title><path d="M28 66 Q14 88 20 105 L29 102 34 78Z"/><path transform="translate(120 0) scale(-1 1)" d="M28 66 Q14 88 20 105 L29 102 34 78Z"/></g>
<g role="button" tabindex="0" data-muscle="lower back" aria-label="{{ $labelFor('lower back') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'lower back' ? 'true' : 'false' }}"><title>{{ $labelFor('lower back') }}</title><path d="M59 102 L44 120 42 135 59 130Z"/><path transform="translate(120 0) scale(-1 1)" d="M59 102 L44 120 42 135 59 130Z"/></g>
<g role="button" tabindex="0" data-muscle="glutes" aria-label="{{ $labelFor('glutes') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'glutes' ? 'true' : 'false' }}"><title>{{ $labelFor('glutes') }}</title><path d="M59 133 Q34 128 35 161 Q58 169 59 156Z"/><path transform="translate(120 0) scale(-1 1)" d="M59 133 Q34 128 35 161 Q58 169 59 156Z"/></g>
<g role="button" tabindex="0" data-muscle="abductors" aria-label="{{ $labelFor('abductors') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'abductors' ? 'true' : 'false' }}"><title>{{ $labelFor('abductors') }}</title><path d="M40 130 Q22 146 29 177 L34 164Z"/><path transform="translate(120 0) scale(-1 1)" d="M40 130 Q22 146 29 177 L34 164Z"/></g>
<g role="button" tabindex="0" data-muscle="hamstrings" aria-label="{{ $labelFor('hamstrings') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'hamstrings' ? 'true' : 'false' }}"><title>{{ $labelFor('hamstrings') }}</title><path d="M34 163 Q28 180 38 215 L51 214 57 164Z"/><path transform="translate(120 0) scale(-1 1)" d="M34 163 Q28 180 38 215 L51 214 57 164Z"/></g>
<g role="button" tabindex="0" data-muscle="calves" aria-label="{{ $labelFor('calves') }}" aria-pressed="{{ ($filters['muscle'] ?? '') === 'calves' ? 'true' : 'false' }}"><title>{{ $labelFor('calves') }}</title><path d="M39 219 Q25 235 41 277 L47 277 Q58 240 50 219Z"/><path transform="translate(120 0) scale(-1 1)" d="M39 219 Q25 235 41 277 L47 277 Q58 240 50 219Z"/></g>
</svg>
<figcaption>پشت</figcaption></figure>
</div>
<output aria-live="polite"></output>
</fieldset>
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
<a class="movement" href="/assets/gym-movements/{{ $exercise['id'] }}.svg" target="_blank" rel="noopener">
<img src="/assets/gym-movements/{{ $exercise['id'] }}.svg" loading="lazy" decoding="async" alt="مراحل حرکت {{ $exercise['name_fa'] }}">
<span>مشاهدهٔ تصویر بزرگ‌تر · از چپ به راست</span>
</a>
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
