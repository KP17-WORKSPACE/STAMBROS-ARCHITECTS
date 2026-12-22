  <title>{{ $seo['title'] ?? setting('site_name', config('app.name')) }}</title>
@if (!empty($seo['description']))
  <meta name="description" content="{{ $seo['description'] }}">
@endif
@if (!empty($seo['keywords']))
  <meta name="keywords" content="{{ $seo['keywords'] }}">
@endif
  <meta name="author" content="{{ setting('site_name', config('app.name')) }}">
  <meta name="robots" content="{{ $seo['robots'] ?? 'noindex, nofollow' }}">
@if (!empty($seo['canonical']))
  <link rel="canonical" href="{{ $seo['canonical'] }}">
  <meta property="og:type" content="{{ $seo['og_type'] ?? 'website' }}">
  <meta property="og:site_name" content="{{ setting('site_name', config('app.name')) }}">
  <meta property="og:title" content="{{ $seo['og_title'] }}">
@if ($seo['og_description'])
  <meta property="og:description" content="{{ $seo['og_description'] }}">
@endif
  <meta property="og:url" content="{{ $seo['canonical'] }}">
@if ($seo['og_image'])
  <meta property="og:image" content="{{ $seo['og_image'] }}">
@endif
  <meta property="og:locale" content="en_IN">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $seo['og_title'] }}">
@if ($seo['og_description'])
  <meta name="twitter:description" content="{{ $seo['og_description'] }}">
@endif
@if ($seo['og_image'])
  <meta name="twitter:image" content="{{ $seo['og_image'] }}">
@endif
@endif
@foreach ($seo['schemas'] ?? [] as $schema)
  <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
