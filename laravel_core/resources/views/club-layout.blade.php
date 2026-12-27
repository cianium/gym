<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>@yield('title') | GYM</title>
<link rel="stylesheet" href="/assets/fitness-portals.css">
<link rel="stylesheet" href="/assets/gym-brand.css?v=2">
<link rel="icon" href="/assets/gym-favicon.png">
<style>
.studio .tiles,.studio .fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,13rem),1fr));gap:.75rem;align-items:end}
.studio .tiles>div{background:#161619;border:1px solid #44444a;border-radius:14px;padding:.9rem;align-self:stretch}
.studio strong{display:block;color:#ff925e;font-size:1.28rem}
.studio summary{cursor:pointer;min-height:44px;padding:.5rem 0;color:#ffb38f}
.studio progress{accent-color:#ff692d;max-width:100%;width:100%}
.studio form{margin-block:1rem}
.studio label,.studio input,.studio select{min-width:0;width:100%}
.studio .trend{display:grid;grid-template-columns:7rem minmax(0,1fr) 4rem;gap:.5rem;align-items:center;margin:.6rem 0}
.studio .entry{border-bottom:1px solid #38383c;padding:.9rem 0}
.studio bdi{font-variant-numeric:tabular-nums}
.studio a{color:#ffa07a}
.studio .brand-strip{display:flex;align-items:center;gap:14px;padding:.9rem;border-inline-start:5px solid var(--club-color);background:#19191d;border-radius:.9rem;margin:1rem 0}
.studio .brand-strip img{width:64px;height:64px;object-fit:contain}
.studio .brand-strip h2{margin:0}
.studio .tiles a{text-decoration:none;display:block}
.studio .tiles strong{font-variant-numeric:tabular-nums}
.studio textarea{max-width:100%;width:100%;min-height:84px}
.studio [type=checkbox]{width:auto}
.studio input[type=color]{height:48px}
</style>
</head>
<body class="coach-portal"><main class="studio">
<a class="gym-portal-brand" href="/"><img src="/assets/gym-logo-dark.svg" alt="GYM"></a>
<nav>
@if(\App\Services\ClubPlatform::permitted(request()))<a href="/admin/platform">سوپرادمین</a>@endif
<a href="/notifications">اعلان‌ها · {{ \Illuminate\Support\Facades\DB::table('gym_inbox')->where('user_id',auth()->id())->whereNull('read_at')->count() }}</a>
</nav>
<h1>@yield('title')</h1>
@if(session('notice'))<p role="status" id="message">{{ session('notice') }}</p>@endif
@if($errors->any())<div role="alert" id="message" data-kind="error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@yield('content')
</main></body></html>