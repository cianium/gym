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
</style>
</head>
<body class="coach-portal"><main class="studio">
<a class="gym-portal-brand" href="/"><img src="/assets/gym-logo-dark.svg" alt="GYM"></a>
<h1>@yield('title')</h1>
@if(session('notice'))<p role="status" id="message">{{ session('notice') }}</p>@endif
@if($errors->any())<div role="alert" id="message" data-kind="error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@yield('content')
</main></body></html>