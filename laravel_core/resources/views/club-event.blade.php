@csrf
<input type="hidden" name="event_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
<input type="hidden" name="kind" value="{{ $kind }}">
@if(in_array($kind,['payment','refund','cancel'],true))
<input type="hidden" name="term" value="{{ $term->id }}">
@endif
@if(!in_array($kind,['cancel','reverse'],true))
<label>مبلغ به تومان<input name="amount" type="number" inputmode="numeric" min="1" max="10000000000" required value="{{ $defaultAmount ?? '' }}"></label>
@endif
<label>شرح یا شمارهٔ رسید<input name="memo" required maxlength="200"></label>
<button type="submit" @class(['danger'=>in_array($kind,['refund','cancel','reverse'],true)])>{{ $labels[$kind] }}</button>