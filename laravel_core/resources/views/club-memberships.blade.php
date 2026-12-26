@extends('club-layout')
@section('title','عضویت و شهریهٔ باشگاه')
@section('content')
<nav><a href="/athlete#profile">بازگشت به حساب</a></nav>
@forelse($terms as $term)
<section><h2>{{ $term->club_name }}</h2><p>{{ $term->address }}</p>
@include('club-term')
</section>
@empty
<p>هنوز عضویتی برای حساب شما ثبت نشده است.</p>
@endforelse
@include('club-pages',['pages'=>$terms])
@endsection