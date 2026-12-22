    <section class="values section-pad">
      <div class="container">
        <div class="section-heading"><p class="eyebrow">{{ $c['eyebrow'] ?? '' }}</p><h2>{{ fmt($c['heading'] ?? '') }}</h2></div>
        @include('site.partials.faqs', ['faqs' => $c['items'] ?? []])
      </div>
    </section>
