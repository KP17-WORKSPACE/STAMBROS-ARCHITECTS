    <section class="quote-band">
      <div class="container quote-inner"><div><p class="eyebrow light">{{ $c['eyebrow'] ?? '' }}</p><h2>{{ fmt($c['heading'] ?? '') }}</h2><p>{{ fmt($c['text'] ?? '') }}</p></div>@if (!empty($c['button_label']))<a class="btn btn-primary" href="{{ site_link($c['button_url'] ?? '') }}">{{ $c['button_label'] }} <span>↗</span></a>@endif</div>
    </section>
