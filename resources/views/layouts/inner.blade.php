@extends('layouts.site')
@push('styles')<link rel="stylesheet" href="{{ asset_v('css/pages.css') }}">@endpush
@section('content')
  <div class="inner">@yield('page')</div>
  @include('site.sections.quote_band', ['c' => ['eyebrow' => 'Your next chapter starts here', 'heading' => $ctaHeading ?? 'Have a place in mind?', 'text' => $ctaText ?? "Let's turn your ideas into a thoughtful space.", 'button_label' => 'Discuss your project', 'button_url' => '#contact']])
@endsection
