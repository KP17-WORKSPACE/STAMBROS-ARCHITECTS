    <section class="page-head">
      <div class="container">
        <ol class="crumbs" aria-label="Breadcrumb"><li><a href="{{ url('/') }}">Home</a></li>@foreach ($crumbs as $name => $path)<li>@if ($loop->last)<span aria-current="page">{{ $name }}</span>@else<a href="{{ url($path) }}">{{ $name }}</a>@endif</li>@endforeach</ol>
        <h1>{{ $heading }}</h1>
        @if (!empty($text))<p class="intro-text">{{ $text }}</p>@endif
      </div>
    </section>
