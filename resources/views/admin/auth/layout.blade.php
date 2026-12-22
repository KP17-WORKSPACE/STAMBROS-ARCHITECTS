<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>@yield('title')</title><link rel="stylesheet" href="{{ asset_v('css/admin.css') }}"></head>
<body class="auth"><main class="card"><h1>@yield('title')</h1>@include('admin.partials.flash')@yield('content')</main></body></html>
