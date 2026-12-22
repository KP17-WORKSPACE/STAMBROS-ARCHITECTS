@if (!empty($c['image']))
@push('preload')
  <link rel="preload" as="image" href="{{ media_url($c['image']) }}">
@endpush
@endif
    <section class="hero">
      <div class="hero-image" role="img" aria-label="{{ $c['image_alt'] ?? '' }}"@if (!empty($c['image'])) style="background-image:url('{{ media_url($c['image']) }}')"@endif></div>
      <div class="hero-shade"></div>
      <div class="container hero-content">
        <p class="eyebrow light">{{ $c['eyebrow'] ?? '' }}@if (!empty($c['eyebrow_right'])) <span></span> {{ $c['eyebrow_right'] }}@endif</p>
        <h1>{{ fmt($c['heading'] ?? '') }}</h1>
        <p class="hero-copy">{{ fmt($c['text'] ?? '') }}</p>
        <div class="hero-actions">
          @if (!empty($c['button_label']))
          <a class="btn btn-primary" href="{{ site_link($c['button_url'] ?? '') }}">{{ $c['button_label'] }} <span>↗</span></a>
          @endif
          @if (!empty($c['button2_label']))
          <a class="btn btn-outline-light" href="{{ site_link($c['button2_url'] ?? '') }}">{{ $c['button2_label'] }}</a>
          @endif
        </div>
      </div>
      <div class="hero-foot container"><span>{{ $c['foot_left'] ?? '' }}</span><span class="hero-foot-line"></span><span>{{ $c['foot_right'] ?? '' }}</span></div>
      <a class="scroll-cue" href="#about" aria-label="Scroll to about section">↓</a>
    </section>
