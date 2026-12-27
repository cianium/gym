@extends('club-layout')
@section('title','کارت ورود باشگاه')
@section('content')
<nav><a href="/athlete/memberships">عضویت‌ها</a></nav>
<section style="text-align:center">
<svg role="img" aria-label="رمز ورود یک‌بارمصرف" viewBox="0 0 {{ $size }} {{ $size }}" width="300" style="max-width:100%;background:white" shape-rendering="crispEdges"><path fill="black" d="{{ $path }}"/></svg>
<strong dir="ltr">{{ $code }}</strong>
<p>فقط به مسئول ورود نشان دهید. اعتبار تا ساعت <bdi>{{ $expiry->format('H:i:s') }}</bdi> به وقت سرور، حداکثر ۹۰ ثانیه.</p>
<form action="/athlete/memberships/{{ $term }}/pass" method="post">@csrf
<button>صدور کد جدید و ابطال قبلی</button></form>
</section>
@endsection