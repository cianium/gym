<form method="post" action="/coach/studio/{{ $club->id }}" class="fields">
@if($renew)
<input type="hidden" name="athlete_id" value="{{ $renew->athlete_id }}">
@else
<label>ورزشکار<select name="athlete_id" required><option value="">انتخاب ورزشکار</option>
@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }} · {{ $user->id }}</option>@endforeach
</select></label>
@endif
<label>عنوان اشتراک<input name="title" maxlength="120" required value="{{ $renew->title ?? '' }}"></label>
<label>شروع (میلادی)<input type="date" name="starts_on" required value="{{ $renew ? max(today()->toDateString(), \Illuminate\Support\Carbon::parse($renew->ends_on)->addDay()->toDateString()) : today()->toDateString() }}"></label>
<label>مدت به روز<input name="duration" type="number" required min="1" max="1095" value="{{ $renew ? (int) \Illuminate\Support\Carbon::parse($renew->starts_on)->diffInDays($renew->ends_on)+1 : 30 }}"></label>
@include('club-event',['kind'=>'issue','defaultAmount'=>$renew ? intdiv($renew->fee_irr,10) : null])
</form>