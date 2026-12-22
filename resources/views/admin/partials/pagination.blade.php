@if ($paginator->hasPages())
<nav class="pages" aria-label="Pages">
  <span>{{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
  @if ($paginator->onFirstPage())<span class="btn ghost off">Previous</span>@else<a class="btn ghost" href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif
  @if ($paginator->hasMorePages())<a class="btn ghost" href="{{ $paginator->nextPageUrl() }}">Next</a>@else<span class="btn ghost off">Next</span>@endif
</nav>
@endif
