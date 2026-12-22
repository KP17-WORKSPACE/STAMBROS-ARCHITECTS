@extends('layouts.inner')
@section('page')
  @include('site.partials.page-head', ['heading' => 'Projects', 'text' => 'Selected architecture and interior work.'])
  @forelse ($categories as $category)
  <section class="projects section-pad" id="{{ $category->slug }}"><div class="container"><h2 class="block-title">{{ $category->name }}</h2>@if ($category->description)<p>{{ $category->description }}</p>@endif<div class="project-row">@foreach ($category->projects as $project)@include('site.partials.project-card')@endforeach</div></div></section>
  @empty
  <section class="section-pad"><div class="container"><p>Project pages are being prepared. <a class="text-link" href="{{ site_link('#projects') }}">See selected work</a></p></div></section>
  @endforelse
@endsection
