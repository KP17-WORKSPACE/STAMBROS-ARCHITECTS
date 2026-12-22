    <section class="statement" id="approach">
      <div class="statement-image"@if (!empty($c['image'])) style="background-image:url('{{ media_url($c['image']) }}')"@endif></div><div class="statement-overlay"></div>
      <div class="container statement-content"><p class="eyebrow light">{{ $c['eyebrow'] ?? '' }}</p><h2>{{ fmt($c['heading'] ?? '') }}</h2><p>{{ fmt($c['text'] ?? '') }}</p>@if (!empty($c['button_label']))<a class="btn btn-primary" href="{{ site_link($c['button_url'] ?? '') }}">{{ $c['button_label'] }} <span>↗</span></a>@endif</div>
    </section>
