@php($seo = $seo ?? [])
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f2eb">
  @include('site.partials.seo')
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://images.unsplash.com">
  @stack('preload')
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset_v('css/site.css') }}">
  @stack('styles')
</head>
<body>
  @if (!empty($preview))
    <p class="preview-bar">Preview. Visitors cannot see unpublished changes.</p>
  @endif
  <a class="skip-link" href="#main">Skip to content</a>
  @include('site.partials.header')

  <main id="main">
    @yield('content')
  </main>

  @include('site.partials.footer')
  <script src="{{ asset_v('js/site.js') }}" defer></script>
</body>
</html>
