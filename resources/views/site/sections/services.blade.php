@php($services = \App\Models\Service::published()->where('is_featured', true)->orderBy('position')->get())
    <section class="services section-pad" id="services">
      <div class="container">
        <div class="section-heading split-heading">
          <div><p class="eyebrow">{{ $c['eyebrow'] ?? '' }}</p><h2>{{ fmt($c['heading'] ?? '') }}</h2></div>
          <p>{{ fmt($c['text'] ?? '') }}</p>
        </div>
        <div class="service-grid">
          @foreach ($services as $service)
            @include('site.partials.service-card', ['number' => $loop->iteration, 'fallback' => $c['card_url'] ?? '#contact'])
          @endforeach
        </div>
      </div>
    </section>
