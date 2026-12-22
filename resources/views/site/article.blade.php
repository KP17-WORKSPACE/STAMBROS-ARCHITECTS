@extends('layouts.inner')
@php($video = \App\Support\Video::embedUrl($article->video_url))
@php($share = urlencode($seo['canonical']))
@section('page')
  @include('site.partials.page-head', ['heading' => $article->title, 'text' => $article->excerpt])
  @if ($article->featured_image)
  <figure class="page-photo" style="margin:0"><x-img :src="$article->featured_image" :alt="$article->image_alt ?: $article->title" :lazy="false"/></figure>
  @endif
  <section class="section-pad"><div class="container page-body">
    <article class="prose">
      @if ($article->image_caption)<p><small>{{ $article->image_caption }}</small></p>@endif
      {!! $body !!}
      @if ($video)<iframe class="video" src="{{ $video }}" title="{{ $article->title }} video" loading="lazy" allowfullscreen></iframe>@endif
      @if ($article->faqs)<h2>Questions and answers</h2>@include('site.partials.faqs', ['faqs' => $article->faqs])@endif
    </article>
    <aside class="page-side">
      <dl class="facts">
        @if ($article->author)<dt>By</dt><dd>{{ $article->author->name }}@if ($article->author->designation)<br>{{ $article->author->designation }}@endif</dd>@endif
        @if ($article->published_at)<dt>Published</dt><dd><time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->format('j F Y') }}</time></dd>@endif
        <dt>Reading time</dt><dd>{{ $article->reading_minutes }} min</dd>
      </dl>
      @if ($toc)<h2>In this article</h2><ol>@foreach ($toc as $item)<li class="{{ $item['level'] === 3 ? 'sub' : '' }}"><a href="#{{ $item['id'] }}">{{ $item['text'] }}</a></li>@endforeach</ol>@endif
      @if ($services->isNotEmpty())<h2>Related services</h2><ul>@foreach ($services as $service)<li><a href="{{ url($service->publicPath()) }}">{{ $service->name }}</a></li>@endforeach</ul>@endif
      <h2>Share</h2><ul><li><a href="https://wa.me/?text={{ $share }}" target="_blank" rel="noopener">WhatsApp</a></li><li><a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $share }}" target="_blank" rel="noopener">LinkedIn</a></li><li><a href="https://www.facebook.com/sharer/sharer.php?u={{ $share }}" target="_blank" rel="noopener">Facebook</a></li></ul>
    </aside>
  </div></section>
  @if ($projects->isNotEmpty())
  <section class="projects section-pad"><div class="container"><h2 class="block-title">Related projects</h2><div class="project-row">@foreach ($projects as $project)@include('site.partials.project-card')@endforeach</div></div></section>
  @endif
  @if ($related->isNotEmpty())
  <section class="section-pad"><div class="container"><h2 class="block-title">Read next</h2>@include('site.partials.article-cards', ['articles' => $related])</div></section>
  @endif
@endsection
