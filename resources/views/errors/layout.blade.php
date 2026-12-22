{{-- Stands alone: it must also work when the database is down. --}}
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>{{ $title }}</title>
  <link rel="stylesheet" href="{{ asset('css/site.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pages.css') }}">
</head>
<body>
  <main class="page-head" style="min-height:100vh"><div class="container"><p class="eyebrow">{{ $code }}</p><h1>{{ $title }}</h1><p class="intro-text">{{ $text }}</p><a class="text-link" href="{{ url('/') }}">Go to the homepage</a></div></main>
</body>
</html>
