@extends('layouts.inner', ['ctaHeading' => $service->cta_heading ?: null, 'ctaText' => $service->cta_text ?: null])
@section('page')
  @include('site.partials.page-head', ['heading' => $service->name, 'text' => $service->summary])
  @if ($service->featured_image)
  <div class="page-photo"><x-img :src="$service->featured_image" :alt="$service->image_alt ?: $service->name" :lazy="false"/></div>
  @endif
  <section class="section-pad"><div class="container page-body">
    <div class="prose">{!! clean_html($service->body) !!}</div>
    <aside class="page-side">
      @if ($others->isNotEmpty())
      <h2>Other services</h2><ul>@foreach ($others as $other)<li><a href="{{ url($other->publicPath()) }}">{{ $other->name }}</a></li>@endforeach</ul>
      @endif
    </aside>
  </div></section>
  @foreach (['benefits' => 'What you get', 'process' => 'How we work'] as $field => $title)
    @if ($service->$field)
      @include('site.sections.values', ['c' => ['eyebrow' => $service->name, 'heading' => $title, 'items' => $service->$field]])
    @endif
  @endforeach
  @if ($service->gallery)
  <section class="section-pad"><div class="container">@include('site.partials.gallery', ['images' => $service->gallery])</div></section>
  @endif
  @if ($projects->isNotEmpty())
  <section class="projects section-pad"><div class="container"><h2 class="block-title">Related projects</h2><div class="project-row">@foreach ($projects as $project)@include('site.partials.project-card')@endforeach</div></div></section>
  @endif
  @if ($service->faqs)
  <section class="section-pad"><div class="container"><h2 class="block-title">Questions and answers</h2>@include('site.partials.faqs', ['faqs' => $service->faqs])</div></section>
  @endif
  @if ($articles->isNotEmpty())
  <section class="section-pad"><div class="container"><h2 class="block-title">From the journal</h2>@include('site.partials.article-cards')</div></section>
  @endif
@endsection
