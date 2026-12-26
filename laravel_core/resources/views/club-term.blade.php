@php
$today = today()->toDateString();
$status = $term->cancelled_at ? 'لغوشده' : ($today < $term->starts_on ? 'آینده' : ($today > $term->ends_on ? 'منقضی' : 'فعال'));
$balance = $term->cancelled_at ? 0 : $term->fee_irr - (int)$term->paid;
@endphp
<b>{{ $term->title }} · {{ $status }}</b>
<p>از <bdi>{{ $term->starts_on }}</bdi> تا <bdi>{{ $term->ends_on }}</bdi>
@if($status==='فعال' && $term->ends_on <= today()->addDays(7)->toDateString()) · نزدیک پایان @endif</p>
<p>شهریه {{ number_format(intdiv($term->fee_irr,10)) }} · پرداخت خالص {{ number_format(intdiv((int)$term->paid,10)) }} · مانده {{ number_format(intdiv($balance,10)) }} تومان</p>