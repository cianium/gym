@extends('club-layout')
@section('title','اعلان‌های من')
@section('content')
<nav><a href="{{ auth()->user()->role==='admin'?'/coach/studio':'/athlete/memberships' }}">بازگشت به پنل</a></nav>
<section>
<p>پیامک خدماتی با رضایت شما به شمارهٔ تأییدشده ارسال می‌شود. متن خصوصی اعلان داخل پیامک قرار نمی‌گیرد.</p>
<form method="post" action="/notifications">
@csrf
<button name="action" value="{{ $enabled?'disable':'enable' }}">{{ $enabled?'لغو پیامک خدماتی':'فعال کردن پیامک خدماتی' }}</button>
<button name="action" value="all" class="secondary">خواندن همه</button>
</form>
@forelse($messages as $message)
<article class="entry">
<strong>{{ $message->topic }}</strong>
<small>{{ $message->brand_name ?: $message->name }} · <bdi>{{ $message->created_at }}</bdi> · GYM-{{ $message->id }}</small>
<p>{{ $message->body }}</p>
@if(!$message->read_at)
<form method="post" action="/notifications">@csrf
<input type="hidden" name="message" value="{{ $message->id }}"><button name="action" value="read">خواندم</button>
</form>
@else
<small>خوانده شده</small>
@endif
</article>
@empty
<p>اعلانی ندارید.</p>
@endforelse
@include('club-pages',['pages'=>$messages])
</section>
@endsection