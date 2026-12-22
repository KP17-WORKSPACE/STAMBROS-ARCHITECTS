    <section class="values section-pad">
      <div class="container">
        <div class="section-heading"><p class="eyebrow">{{ $c['eyebrow'] ?? '' }}</p><h2>{{ fmt($c['heading'] ?? '') }}</h2></div>
        <div class="values-grid">
          @foreach ($c['items'] ?? [] as $item)
          <article><span>{{ sprintf('%02d', $loop->iteration) }}</span><h3>{{ $item['title'] ?? '' }}</h3><p>{{ $item['text'] ?? '' }}</p></article>
          @endforeach
        </div>
      </div>
    </section>
