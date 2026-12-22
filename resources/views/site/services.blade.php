@extends('layouts.inner')
@section('page')
  @include('site.partials.page-head', ['heading' => 'Services', 'text' => 'One vision. Many possibilities.'])
  <section class="services section-pad"><div class="container"><div class="service-grid">
    @foreach ($services as $service)
      @include('site.partials.service-card', ['number' => $loop->iteration])
    @endforeach
  </div></div></section>
@endsection
