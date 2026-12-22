@extends('layouts.inner')
@section('page')
  @include('site.partials.page-head', ['heading' => $category ? $category->name : 'Journal', 'text' => $category ? $category->description : 'Ideas and guides on architecture, interiors and building.'])
  <section class="section-pad"><div class="container">
    @if ($categories->isNotEmpty())
    <nav class="chips" aria-label="Journal categories"><a href="{{ route('journal') }}" @if (!$category) aria-current="page" @endif>All</a>@foreach ($categories as $item)<a href="{{ url($item->publicPath()) }}" @if ($category && $category->is($item)) aria-current="page" @endif>{{ $item->name }}</a>@endforeach</nav>
    @endif
    @if ($articles->isEmpty())<p>The first articles are being written.</p>@else @include('site.partials.article-cards') @endif
    @if ($articles->hasPages())
    <nav class="pager" aria-label="Pages"><span>@if ($articles->currentPage() > 1)<a href="{{ $articles->currentPage() === 2 ? $articles->path() : $articles->previousPageUrl() }}">← Newer articles</a>@endif</span><span>@if ($articles->hasMorePages())<a href="{{ $articles->nextPageUrl() }}">Older articles →</a>@endif</span></nav>
    @endif
  </div></section>
@endsection
