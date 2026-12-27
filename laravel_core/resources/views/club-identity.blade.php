<div class="brand-strip" style="--club-color:{{ $brand->accent }}">
@if($brand->logo_key)<img alt="نشان باشگاه" src="/club-logo/{{ $brand->logo_key }}">@endif
<div>
<h2>{{ $brand->brand_name ?: ($brand->club_name ?? $brand->name) }}</h2>
@if($brand->brand_name)<small>{{ $brand->club_name ?? $brand->name }}</small>@endif
@if(!in_array(\App\Services\ClubPlatform::state($brand),['active','legacy'],true))
<p>خدمات جدید این باشگاه موقتاً در دسترس نیست.</p>
@endif
</div></div>