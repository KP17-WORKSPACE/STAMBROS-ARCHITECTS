    <section class="intro section-pad" id="about">
      <div class="container intro-grid">
        <div class="intro-heading">
          <p class="eyebrow">{{ $c['eyebrow'] ?? '' }}</p>
          <h2>{{ fmt($c['heading'] ?? '') }}</h2>
          @if (!empty($c['link_label']))
          <a class="text-link" href="{{ site_link($c['link_url'] ?? '') }}">{{ $c['link_label'] }} <span>↗</span></a>
          @endif
        </div>
        <div class="intro-copy">
          <p class="lead">{{ fmt($c['lead'] ?? '') }}</p>
          <p>{{ fmt($c['text'] ?? '') }}</p>
          @if (!empty($c['meta_value']))
          <div class="intro-meta"><span>{{ $c['meta_label'] ?? '' }}</span><strong>{{ $c['meta_value'] }}</strong></div>
          @endif
        </div>
        <div class="intro-photo"><x-img :src="$c['image'] ?? ''" :alt="$c['image_alt'] ?? ''" sizes="(max-width:1050px) 100vw, 500px"/></div>
      </div>
    </section>
