<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Dashboard') | {{ setting('site_name', 'Admin') }}</title>
  <link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">
</head>
<body>
<aside class="side" id="side">
  <a class="side-brand" href="{{ route('admin.dashboard') }}">{{ setting('site_name', 'Admin') }}</a>
  <nav aria-label="Admin">
    @foreach (\App\Admin\Registry::menu() as $group => $links)
      @php($links = array_filter($links, function ($link) { return !$link[3] || auth()->user()->can($link[3]); }))
      @if ($links)
        @if ($group)<p>{{ $group }}</p>@endif
        @foreach ($links as $link)
          @php($href = route($link[1], $link[2]))
          <a href="{{ $href }}" @if (url()->current() === $href) aria-current="page" @endif>{{ $link[0] }}</a>
        @endforeach
      @endif
    @endforeach
  </nav>
</aside>
<div class="main">
  <header class="top">
    <button class="btn ghost side-toggle" type="button" data-toggle="#side">Menu</button>
    <a href="{{ url('/') }}" target="_blank" rel="noopener">Open website</a>
    <span class="grow"></span>
    <a href="{{ route('admin.notifications') }}">Notifications @if ($unread)<b class="count">{{ $unread }}</b>@endif</a>
    <a href="{{ route('admin.profile') }}">{{ auth()->user()->name }}</a>
    <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="link">Sign out</button></form>
  </header>
  <main>
    @hasSection('crumb')<p class="crumb">@yield('crumb')</p>@endif
    <div class="head"><h1>@yield('title', 'Dashboard')</h1><div class="actions">@yield('actions')</div></div>
    @include('admin.partials.flash')
    @yield('content')
  </main>
</div>
@include('admin.partials.media-picker')
<script src="{{ asset_v('js/admin.js') }}"></script>
@stack('scripts')
</body>
</html>
