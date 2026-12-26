@if($pages->hasPages())
<nav>
@if($pages->previousPageUrl())<a href="{{ $pages->previousPageUrl() }}">قبلی</a>@endif
<span>{{ $pages->currentPage() }} از {{ $pages->lastPage() }}</span>
@if($pages->nextPageUrl())<a href="{{ $pages->nextPageUrl() }}">بعدی</a>@endif
</nav>
@endif