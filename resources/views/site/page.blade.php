@extends('layouts.site')
@unless ($page->isHome())
  @push('styles')<link rel="stylesheet" href="{{ asset_v('css/pages.css') }}">@endpush
@endunless
@section('content')
  @if (!$page->isHome() && !$sections->contains('type', 'hero'))
    @include('site.partials.page-head', ['heading' => $page->title, 'text' => $page->excerpt])
  @endif
  @foreach ($sections as $section)
    @include('site.sections.' . $section->type, ['c' => $section->contentFor($preview)])
  @endforeach
@endsection
