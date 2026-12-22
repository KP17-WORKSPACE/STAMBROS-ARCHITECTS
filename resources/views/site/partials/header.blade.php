  <header class="site-header" id="top">
    <div class="container nav-wrap">
      <a class="brand" href="{{ site_link('#top') }}" aria-label="{{ setting('site_name') }} home">
        <svg class="brand-mark" viewBox="0 0 52 52" role="img" aria-label="Abstract architectural mark">
          <path d="M5 45V30L15 20V45M19 45V12L29 4V45M33 45V24L43 14V45M2 45H49" fill="none" stroke="currentColor" stroke-width="1.8"/>
          <path d="M24 12V4M38 19V14" stroke="currentColor" stroke-width="1.4"/>
        </svg>
        <span class="brand-type"><strong>{{ setting('brand_line1') }}</strong><small>{{ setting('brand_line2') }}</small></span>
      </a>
      <button class="menu-toggle" aria-label="Open navigation" aria-expanded="false"><span></span><span></span></button>
      <nav class="main-nav" aria-label="Main navigation">
        @foreach (\App\Models\MenuItem::forLocation('header') as $item)
          @if ($item['style'] === 'button')
        <a class="nav-cta" href="{{ site_link($item['url']) }}">{{ $item['label'] }} <span>↗</span></a>
          @else
        <a href="{{ site_link($item['url']) }}">{{ $item['label'] }}</a>
          @endif
        @endforeach
      </nav>
    </div>
  </header>
