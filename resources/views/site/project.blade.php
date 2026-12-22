@extends('layouts.inner')
@php($video = \App\Support\Video::embedUrl($project->video_url))
@section('page')
  @include('site.partials.page-head', ['heading' => $project->title, 'text' => $project->summary])
  @if ($project->featured_image)
  <div class="page-photo"><x-img :src="$project->featured_image" :alt="$project->image_alt ?: $project->title" :lazy="false"/></div>
  @endif
  <section class="section-pad"><div class="container page-body">
    <div class="prose">
      {!! clean_html($project->body) !!}
      @foreach (['design_approach' => 'Design approach', 'challenges' => 'Challenges', 'solutions' => 'Solutions'] as $field => $title)
        @if ($project->$field)<h2>{{ $title }}</h2>{!! clean_html($project->$field) !!}@endif
      @endforeach
    </div>
    <aside class="page-side">
      <h2>Project facts</h2>
      <dl class="facts">
        @foreach (['Category' => optional($project->category)->name, 'Location' => $project->location, 'Client' => $project->show_client ? $project->client_name : null, 'Area' => $project->area_sqft ? number_format($project->area_sqft) . ' sq. ft.' : null, 'Year' => $project->year, 'Status' => $project->project_status] as $label => $value)
          @if ($value)<dt>{{ $label }}</dt><dd>{{ $value }}</dd>@endif
        @endforeach
      </dl>
      @if ($services->isNotEmpty())<h2>Services</h2><ul>@foreach ($services as $service)<li><a href="{{ url($service->publicPath()) }}">{{ $service->name }}</a></li>@endforeach</ul>@endif
    </aside>
  </div></section>
  @if ($video)
  <section class="section-tight"><div class="container"><iframe class="video" src="{{ $video }}" title="{{ $project->title }} video" loading="lazy" allowfullscreen></iframe></div></section>
  @endif
  @if ($project->before_image && $project->after_image)
  <section class="section-tight"><div class="container"><h2 class="block-title">Before and after</h2>@include('site.partials.gallery', ['images' => [['path' => $project->before_image, 'alt' => $project->title . ' before', 'caption' => 'Before'], ['path' => $project->after_image, 'alt' => $project->title . ' after', 'caption' => 'After']]])</div></section>
  @endif
  @if ($project->images->isNotEmpty())
  <section class="section-tight"><div class="container">@include('site.partials.gallery', ['images' => $project->images])</div></section>
  @endif
  @if ($related->isNotEmpty())
  <section class="projects section-pad"><div class="container"><h2 class="block-title">Related projects</h2><div class="project-row">@foreach ($related as $item)@include('site.partials.project-card', ['project' => $item])@endforeach</div></div></section>
  @endif
  @if ($articles->isNotEmpty())
  <section class="section-pad"><div class="container"><h2 class="block-title">From the journal</h2>@include('site.partials.article-cards')</div></section>
  @endif
@endsection
