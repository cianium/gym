<form action="/coach/team/{{ $club->id }}/meal" method="post">
@csrf
@if($plan)
<input type="hidden" name="plan" value="{{ $plan->id }}"><input type="hidden" name="term" value="{{ $plan->term_id }}">
@else
<label>عضویت<select name="term" required>
@foreach($members as $member)
<option value="{{ $member->id }}">{{ $member->name }} · {{ $member->id }} · {{ $member->starts_on }} تا {{ $member->ends_on }}</option>
@endforeach
</select></label>
@endif
<label>تاریخ<input type="date" name="day" required value="{{ $plan->day ?? today()->toDateString() }}"></label>
<label>عنوان<input name="title" maxlength="100" required value="{{ $plan->title ?? '' }}"></label>
<div class="fields">
@foreach($slots as $key=>$label)
<label>{{ $label }}<textarea rows="3" maxlength="800" name="meals[{{ $key }}]">{{ $plan ? (json_decode($plan->meals,true)[$key] ?? '') : '' }}</textarea></label>
@endforeach
</div>
<button name="mode" value="draft" class="secondary">ذخیرهٔ پیش‌نویس</button>
<button name="mode" value="publish">انتشار برای ورزشکار</button>
@if($plan && $plan->published)<button name="mode" value="withdraw" class="danger" formnovalidate>توقف نمایش</button>@endif
</form>